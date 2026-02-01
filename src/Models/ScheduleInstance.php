<?php

namespace Calema\ScheduleEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleInstance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'template_id',
        'tenant_id',
        'name',
        'schedulable_type',
        'schedulable_id',
        'scheduled_at',
        'duration_minutes',
        'location',
        'instructor_id',
        'max_participants',
        'current_participants',
        'status',
        'is_exception',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_data',
        'recurrence_start_date',
        'recurrence_end_date',
        'cancellation_reason',
        'metadata',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'metadata' => 'array',
        'recurrence_data' => 'array',
        'is_exception' => 'boolean',
        'is_recurring' => 'boolean',
        'duration_minutes' => 'integer',
        'max_participants' => 'integer',
        'current_participants' => 'integer',
        'recurrence_start_date' => 'date',
        'recurrence_end_date' => 'date',
    ];

    /**
     * Get the parent schedulable model (class, event, etc.)
     */
    public function schedulable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the tenant that owns the instance
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\Calema\MultiTenancy\Models\Tenant::class);
    }

    /**
     * Get the template this instance was generated from
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'template_id');
    }

    /**
     * Get the instructor
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'instructor_id');
    }

    /**
     * Scope: Upcoming schedules
     */
    public function scopeUpcoming($query)
    {
        return $query->where('scheduled_at', '>=', now())
                     ->where('status', 'scheduled')
                     ->orderBy('scheduled_at', 'asc');
    }

    /**
     * Scope: Past schedules
     */
    public function scopePast($query)
    {
        return $query->where('scheduled_at', '<', now())
                     ->orderBy('scheduled_at', 'desc');
    }

    /**
     * Scope: Filter by status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: Filter by date range
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('scheduled_at', [$startDate, $endDate]);
    }

    /**
     * Scope: Filter by tenant
     */
    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Check if the schedule is full
     */
    public function isFull(): bool
    {
        if ($this->max_participants === null) {
            return false;
        }

        return $this->current_participants >= $this->max_participants;
    }

    /**
     * Get available spots
     */
    public function getAvailableSpotsAttribute(): ?int
    {
        if ($this->max_participants === null) {
            return null;
        }

        return max(0, $this->max_participants - $this->current_participants);
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            'scheduled' => '予定',
            'cancelled' => 'キャンセル',
            'completed' => '完了',
            'in_progress' => '進行中',
            default => $this->status
        };
    }

    /**
     * Cancel this schedule instance
     */
    public function cancel(string $reason = null): bool
    {
        $this->status = 'cancelled';
        $this->cancellation_reason = $reason;
        return $this->save();
    }

    /**
     * Mark as completed
     */
    public function complete(): bool
    {
        $this->status = 'completed';
        return $this->save();
    }

    /**
     * Check if can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return $this->status === 'scheduled' && $this->scheduled_at > now();
    }
}
