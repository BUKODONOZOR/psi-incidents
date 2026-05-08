<?php

namespace App\Exports;

use App\Models\Incident;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class IncidentsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(protected $queryBuilder) {}

    public function query()
    {
        return $this->queryBuilder->with(['creator:id,name,email', 'assignee:id,name,email']);
    }

    public function headings(): array
    {
        return [
            'ID', 'Título', 'Descripción', 'Prioridad', 'Estado',
            'Creado por', 'Asignado a', 'Fecha vencimiento', 'Creado', 'Actualizado',
        ];
    }

    public function map($incident): array
    {
        return [
            $incident->id,
            $incident->title,
            \Illuminate\Support\Str::limit(strip_tags($incident->description), 500),
            $incident->priority,
            $incident->status,
            optional($incident->creator)->name,
            optional($incident->assignee)->name,
            optional($incident->due_date)->format('Y-m-d'),
            optional($incident->created_at)->format('Y-m-d H:i'),
            optional($incident->updated_at)->format('Y-m-d H:i'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                  'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '3A8DC9']]],
        ];
    }
}
