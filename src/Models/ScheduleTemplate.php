<?php

namespace Calema\ScheduleEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ScheduleTemplate extends Model
{
    protected $fillable = [
        'tenant_id',
        'schedulable_type',
        'schedulable_id',
        'name',
        'description',
        'recurrence_pattern',
        'recurrence_data',
        'start_date',
        'end_date',
        'duration_minutes',
        'location',
        'instructor_id',
        'max_participants',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'recurrence_data' => 'array',
        'metadata' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'duration_minutes' => 'integer',
        'max_participants' => 'integer',
    ];

    /**
     * Get the parent schedulable model (class, event, etc.)
     */
    public function schedulable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the tenant that owns the template
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\Calema\MultiTenancy\Models\Tenant::class);
    }

    /**
     * Get the instructor
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'instructor_id');
    }

    /**
     * Get all schedule instances generated from this template
     */
    public function instances(): HasMany
    {
        return $this->hasMany(ScheduleInstance::class, 'template_id');
    }

    /**
     * Get recurrence rules
     */
    public function recurrenceRules(): HasMany
    {
        return $this->hasMany(RecurrenceRule::class, 'template_id');
    }

    /**
     * Scope: Active templates only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Filter by tenant
     */
    public function scopeForTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Get the day of week from recurrence data
     */
    public function getDayOfWeek(): ?int
    {
        return $this->recurrence_data['day_of_week'] ?? null;
    }

    /**
     * Get the time from recurrence data
     */
    public function getTime(): ?string
    {
        return $this->recurrence_data['time'] ?? null;
    }

    /**
     * Get display name for recurrence pattern
     */
    public function getRecurrencePatternDisplayAttribute(): string
    {
        return match($this->recurrence_pattern) {
            'weekly' => '毎週',
            'biweekly' => '隔週',
            'monthly' => '毎月',
            'daily' => '毎日',
            default => 'カスタム'
        };
    }

    /**
     * Get day name in Japanese
     */
    public function getDayNameAttribute(): ?string
    {
        $dayOfWeek = $this->getDayOfWeek();
        if ($dayOfWeek === null) {
            return null;
        }

        $days = ['日', '月', '火', '水', '木', '金', '土'];
        return $days[$dayOfWeek] ?? null;
    }
}
