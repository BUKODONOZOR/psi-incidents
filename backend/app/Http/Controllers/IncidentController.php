<?php

namespace App\Http\Controllers;

use App\Events\IncidentChanged;
use App\Exports\IncidentsExport;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('incidents.view', 'web'), 403);

        $q = Incident::query()->with(['creator:id,name,email', 'assignee:id,name,email']);

        $this->applyFilters($q, $request);

        $sort = $request->string('sort', 'created_at')->toString();
        $dir  = strtolower($request->string('direction', 'desc')->toString()) === 'asc' ? 'asc' : 'desc';
        $allowedSort = ['id','title','priority','status','due_date','created_at','updated_at'];
        if (!in_array($sort, $allowedSort, true)) $sort = 'created_at';
        $q->orderBy($sort, $dir);

        $perPage = min((int) $request->integer('per_page', 15), 100);

        return IncidentResource::collection($q->paginate($perPage)->appends($request->query()));
    }

    public function store(StoreIncidentRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $data['status']     = $data['status'] ?? 'open';

        $incident = Incident::create($data);
        $incident->load(['creator:id,name,email', 'assignee:id,name,email']);

        broadcast(new IncidentChanged($incident, 'created'))->toOthers();

        return (new IncidentResource($incident))->response()->setStatusCode(201);
    }

    public function show(Request $request, Incident $incident)
    {
        abort_unless($request->user()->hasPermissionTo('incidents.view', 'web'), 403);
        $incident->load(['creator:id,name,email', 'assignee:id,name,email']);
        return new IncidentResource($incident);
    }

    public function update(UpdateIncidentRequest $request, Incident $incident)
    {
        $incident->update($request->validated());
        $incident->load(['creator:id,name,email', 'assignee:id,name,email']);

        broadcast(new IncidentChanged($incident, 'updated'))->toOthers();

        return new IncidentResource($incident);
    }

    public function destroy(Request $request, Incident $incident)
    {
        abort_unless($request->user()->hasPermissionTo('incidents.delete', 'web'), 403);
        $incident->delete();

        broadcast(new IncidentChanged($incident, 'deleted'))->toOthers();

        return response()->json(['message' => 'Incidente eliminado']);
    }

    public function audits(Request $request, Incident $incident)
    {
        abort_unless($request->user()->hasPermissionTo('audits.view', 'web') || $request->user()->hasRole('admin'), 403);

        return response()->json(
            $incident->audits()->with('user:id,name,email')->latest()->limit(50)->get()
        );
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasPermissionTo('incidents.export', 'web'), 403);

        $query = Incident::query()->with(['creator:id,name,email', 'assignee:id,name,email']);
        $this->applyFilters($query, $request);

        $filename = 'incidentes_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
            fputcsv($out, ['ID','Título','Descripción','Prioridad','Estado','Creado por','Asignado','Vencimiento','Creado','Actualizado']);
            $query->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id, $r->title,
                        \Illuminate\Support\Str::limit(strip_tags($r->description), 500),
                        $r->priority, $r->status,
                        optional($r->creator)->name,
                        optional($r->assignee)->name,
                        optional($r->due_date)->format('Y-m-d'),
                        optional($r->created_at)->format('Y-m-d H:i'),
                        optional($r->updated_at)->format('Y-m-d H:i'),
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportXlsx(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('incidents.export', 'web'), 403);

        $query = Incident::query();
        $this->applyFilters($query, $request);

        return Excel::download(new IncidentsExport($query), 'incidentes_'.now()->format('Ymd_His').'.xlsx');
    }

    protected function applyFilters($q, Request $request): void
    {
        if ($s = $request->string('search')->trim()->toString()) {
            // Use FULLTEXT only on MySQL/MariaDB; LIKE fallback elsewhere
            $driver = config('database.default');
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $q->whereRaw('MATCH(title, description) AGAINST(? IN BOOLEAN MODE)', [$s.'*']);
            } else {
                $q->where(function ($qq) use ($s) {
                    $qq->where('title', 'like', "%{$s}%")
                       ->orWhere('description', 'like', "%{$s}%");
                });
            }
        }
        if ($p = $request->input('priority')) {
            $q->whereIn('priority', (array) $p);
        }
        if ($st = $request->input('status')) {
            $q->whereIn('status', (array) $st);
        }
        if ($a = $request->input('assigned_to')) {
            $q->whereIn('assigned_to', (array) $a);
        }
        if ($from = $request->input('date_from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $q->whereDate('created_at', '<=', $to);
        }
        if ($request->boolean('only_overdue')) {
            $q->overdue();
        }
        if ($request->boolean('only_mine') && $request->user()) {
            $q->where(function ($qq) use ($request) {
                $qq->where('created_by', $request->user()->id)
                   ->orWhere('assigned_to', $request->user()->id);
            });
        }
    }
}
