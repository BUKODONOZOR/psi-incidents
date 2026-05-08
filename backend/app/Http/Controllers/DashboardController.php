<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('incidents.view', 'web'), 403);

        return Cache::remember('dashboard:metrics', now()->addMinutes(2), function () {
            $byStatus = Incident::select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')->pluck('total', 'status');

            $byPriority = Incident::select('priority', DB::raw('COUNT(*) as total'))
                ->groupBy('priority')->pluck('total', 'priority');

            $overdue = Incident::overdue()->count();
            $total   = Incident::count();

            // Trend last 14 days
            $trend = Incident::selectRaw('DATE(created_at) as day, COUNT(*) as total')
                ->where('created_at', '>=', now()->subDays(13)->startOfDay())
                ->groupBy('day')->orderBy('day')
                ->get();

            // Top assignees (open work)
            $topAssignees = Incident::select('assigned_to', DB::raw('COUNT(*) as total'))
                ->whereNotNull('assigned_to')
                ->whereIn('status', ['open', 'in_progress'])
                ->groupBy('assigned_to')->orderByDesc('total')->limit(5)
                ->with('assignee:id,name,email')
                ->get()->map(fn($r) => [
                    'user'  => $r->assignee?->name ?? '—',
                    'total' => $r->total,
                ]);

            return [
                'total'         => $total,
                'overdue'       => $overdue,
                'by_status'     => $byStatus,
                'by_priority'   => $byPriority,
                'trend_14d'     => $trend,
                'top_assignees' => $topAssignees,
                'generated_at'  => now()->toIso8601String(),
            ];
        });
    }
}
