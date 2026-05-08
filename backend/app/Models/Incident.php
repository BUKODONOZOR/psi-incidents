<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class Incident extends Model implements Auditable
{
    use HasFactory, SoftDeletes, AuditableTrait;

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];
    public const STATUSES   = ['open', 'in_progress', 'resolved', 'closed', 'cancelled'];

    protected $fillable = [
        'title', 'description', 'priority', 'status',
        'created_by', 'assigned_to', 'due_date',
    ];

    protected $casts = [
        'due_date'   => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $auditInclude = [
        'title', 'description', 'priority', 'status', 'assigned_to', 'due_date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeOverdue($q)
    {
        return $q->whereNotNull('due_date')
                 ->whereDate('due_date', '<', now()->toDateString())
                 ->whereNotIn('status', ['resolved', 'closed', 'cancelled']);
    }

    public function getIsOverdueAttribute(): bool
    {
        if (!$this->due_date) return false;
        if (in_array($this->status, ['resolved', 'closed', 'cancelled'])) return false;
        return $this->due_date->lt(now()->startOfDay());
    }
}
