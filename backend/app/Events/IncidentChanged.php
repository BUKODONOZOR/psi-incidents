<?php

namespace App\Events;

use App\Models\Incident;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IncidentChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Incident $incident, public string $action) {}

    public function broadcastOn(): array
    {
        return [new Channel('incidents')];
    }

    public function broadcastAs(): string
    {
        return 'incident.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'action'   => $this->action,
            'incident' => [
                'id'       => $this->incident->id,
                'title'    => $this->incident->title,
                'status'   => $this->incident->status,
                'priority' => $this->incident->priority,
                'assigned_to' => $this->incident->assigned_to,
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
