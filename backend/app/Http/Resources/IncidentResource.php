<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class IncidentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'priority'    => $this->priority,
            'status'      => $this->status,
            'due_date'    => $this->due_date?->toDateString(),
            'is_overdue'  => $this->is_overdue,
            'creator'  => $this->whenLoaded('creator', fn() => [
                'id'   => $this->creator->id,
                'name' => $this->creator->name,
                'email'=> $this->creator->email,
            ]),
            'assignee' => $this->whenLoaded('assignee', fn() => $this->assignee ? [
                'id'   => $this->assignee->id,
                'name' => $this->assignee->name,
                'email'=> $this->assignee->email,
            ] : null),
            'created_by'  => $this->created_by,
            'assigned_to' => $this->assigned_to,
            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),
        ];
    }
}
