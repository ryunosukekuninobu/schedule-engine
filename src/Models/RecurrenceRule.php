<?php

namespace Calema\ScheduleEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurrenceRule extends Model
{
    protected $fillable = [
        'template_id',
        'frequency',
        'interval',
        'by_day',
        'by_month_day',
        'by_month',
        'exceptions',
    ];

    protected $casts = [
        'by_day' => 'array',
        'by_month_day' => 'array',
        'by_month' => 'array',
        'exceptions' => 'array',
        'interval' => 'integer',
    ];

    /**
     * Get the template this rule belongs to
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'template_id');
    }

    /**
     * Check if a date is an exception
     */
    public function isException(string $date): bool
    {
        return in_array($date, $this->exceptions ?? []);
    }

    /**
     * Add an exception date
     */
    public function addException(string $date): bool
    {
        $exceptions = $this->exceptions ?? [];

        if (!in_array($date, $exceptions)) {
            $exceptions[] = $date;
            $this->exceptions = $exceptions;
            return $this->save();
        }

        return false;
    }

    /**
     * Remove an exception date
     */
    public function removeException(string $date): bool
    {
        $exceptions = $this->exceptions ?? [];

        $key = array_search($date, $exceptions);
        if ($key !== false) {
            unset($exceptions[$key]);
            $this->exceptions = array_values($exceptions);
            return $this->save();
        }

        return false;
    }

    /**
     * Get frequency display name
     */
    public function getFrequencyDisplayAttribute(): string
    {
        return match($this->frequency) {
            'daily' => '毎日',
            'weekly' => '毎週',
            'monthly' => '毎月',
            default => $this->frequency
        };
    }
}
