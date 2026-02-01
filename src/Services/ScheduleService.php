<?php

namespace Calema\ScheduleEngine\Services;

use Calema\ScheduleEngine\Models\ScheduleTemplate;
use Calema\ScheduleEngine\Models\ScheduleInstance;
use Calema\ScheduleEngine\Models\RecurrenceRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScheduleService
{
    /**
     * Generate schedule instances from a template
     */
    public function generateInstances(ScheduleTemplate $template, ?Carbon $untilDate = null): Collection
    {
        $instances = collect();
        $startDate = Carbon::parse($template->start_date);
        $endDate = $untilDate ?? ($template->end_date ? Carbon::parse($template->end_date) : $startDate->copy()->addYear());

        // Get recurrence data
        $recurrenceData = $template->recurrence_data;
        $dayOfWeek = $recurrenceData['day_of_week'] ?? null;
        $time = $recurrenceData['time'] ?? '00:00';

        // Get recurrence rule if exists
        $rule = $template->recurrenceRules()->first();
        $exceptions = $rule ? ($rule->exceptions ?? []) : [];

        switch ($template->recurrence_pattern) {
            case 'weekly':
                $instances = $this->generateWeeklyInstances($template, $startDate, $endDate, $dayOfWeek, $time, $exceptions);
                break;

            case 'biweekly':
                $instances = $this->generateWeeklyInstances($template, $startDate, $endDate, $dayOfWeek, $time, $exceptions, 2);
                break;

            case 'monthly':
                $instances = $this->generateMonthlyInstances($template, $startDate, $endDate, $recurrenceData, $time, $exceptions);
                break;

            case 'daily':
                $instances = $this->generateDailyInstances($template, $startDate, $endDate, $time, $exceptions);
                break;
        }

        return $instances;
    }

    /**
     * Generate weekly instances
     */
    protected function generateWeeklyInstances(
        ScheduleTemplate $template,
        Carbon $startDate,
        Carbon $endDate,
        ?int $dayOfWeek,
        string $time,
        array $exceptions = [],
        int $interval = 1
    ): Collection {
        $instances = collect();

        if ($dayOfWeek === null) {
            return $instances;
        }

        $current = $startDate->copy()->next($this->getDayName($dayOfWeek));

        // If start date is already on the target day
        if ($startDate->dayOfWeek === $dayOfWeek) {
            $current = $startDate->copy();
        }

        $weekCount = 0;

        while ($current->lte($endDate)) {
            $dateString = $current->toDateString();

            if (!in_array($dateString, $exceptions)) {
                $instances->push($this->createInstanceData($template, $current, $time));
            }

            $current->addWeeks($interval);
            $weekCount++;

            // Safety limit: don't generate more than 520 weeks (10 years)
            if ($weekCount > 520) {
                break;
            }
        }

        return $instances;
    }

    /**
     * Generate daily instances
     */
    protected function generateDailyInstances(
        ScheduleTemplate $template,
        Carbon $startDate,
        Carbon $endDate,
        string $time,
        array $exceptions = []
    ): Collection {
        $instances = collect();
        $current = $startDate->copy();

        $dayCount = 0;

        while ($current->lte($endDate)) {
            $dateString = $current->toDateString();

            if (!in_array($dateString, $exceptions)) {
                $instances->push($this->createInstanceData($template, $current, $time));
            }

            $current->addDay();
            $dayCount++;

            // Safety limit: don't generate more than 3650 days (10 years)
            if ($dayCount > 3650) {
                break;
            }
        }

        return $instances;
    }

    /**
     * Generate monthly instances
     */
    protected function generateMonthlyInstances(
        ScheduleTemplate $template,
        Carbon $startDate,
        Carbon $endDate,
        array $recurrenceData,
        string $time,
        array $exceptions = []
    ): Collection {
        $instances = collect();
        $dayOfMonth = $recurrenceData['day_of_month'] ?? 1;

        $current = $startDate->copy()->day($dayOfMonth);

        // If start date is after the target day in the month, move to next month
        if ($startDate->day > $dayOfMonth) {
            $current->addMonth();
        }

        $monthCount = 0;

        while ($current->lte($endDate)) {
            $dateString = $current->toDateString();

            if (!in_array($dateString, $exceptions)) {
                $instances->push($this->createInstanceData($template, $current, $time));
            }

            $current->addMonth();
            $monthCount++;

            // Safety limit: don't generate more than 120 months (10 years)
            if ($monthCount > 120) {
                break;
            }
        }

        return $instances;
    }

    /**
     * Create instance data array
     */
    protected function createInstanceData(ScheduleTemplate $template, Carbon $date, string $time): array
    {
        list($hour, $minute) = explode(':', $time);

        $scheduledAt = $date->copy()->setTime((int)$hour, (int)$minute);

        return [
            'template_id' => $template->id,
            'tenant_id' => $template->tenant_id,
            'schedulable_type' => $template->schedulable_type,
            'schedulable_id' => $template->schedulable_id,
            'scheduled_at' => $scheduledAt,
            'duration_minutes' => $template->duration_minutes,
            'location' => $template->location,
            'instructor_id' => $template->instructor_id,
            'max_participants' => $template->max_participants,
            'status' => 'scheduled',
            'metadata' => $template->metadata,
        ];
    }

    /**
     * Save generated instances to database
     */
    public function saveInstances(Collection $instances): int
    {
        $count = 0;

        DB::transaction(function () use ($instances, &$count) {
            foreach ($instances as $instanceData) {
                // Check if instance already exists
                $exists = ScheduleInstance::where('template_id', $instanceData['template_id'])
                    ->where('scheduled_at', $instanceData['scheduled_at'])
                    ->exists();

                if (!$exists) {
                    ScheduleInstance::create($instanceData);
                    $count++;
                }
            }
        });

        return $count;
    }

    /**
     * Get day name from day of week number
     */
    protected function getDayName(int $dayOfWeek): string
    {
        return match($dayOfWeek) {
            0 => 'Sunday',
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            default => 'Monday',
        };
    }

    /**
     * Get schedule instances for calendar view (includes virtual instances from recurring schedules and templates)
     */
    public function getCalendarInstances(int $tenantId, Carbon $startDate, Carbon $endDate, ?string $type = null, ?array $classIds = null): Collection
    {
        // Check if is_recurring column exists (for backward compatibility)
        $hasRecurringColumn = Schema::hasColumn('schedule_instances', 'is_recurring');

        // Get single (non-recurring) instances from database
        $query = ScheduleInstance::forTenant($tenantId)
            ->betweenDates($startDate, $endDate)
            ->with(['schedulable', 'instructor', 'template'])
            ->orderBy('scheduled_at');

        // Only filter by is_recurring if the column exists
        if ($hasRecurringColumn) {
            $query->where(function ($q) {
                $q->where('is_recurring', false)
                  ->orWhereNull('is_recurring');
            });
        }

        if ($type) {
            $query->where('schedulable_type', $type);
        }

        if ($classIds !== null) {
            $query->where(function ($q) use ($classIds) {
                $q->where(function ($subQ) use ($classIds) {
                    $subQ->where('schedulable_type', 'Calema\\ClassManagement\\Models\\ClassCourse')
                        ->whereIn('schedulable_id', $classIds);
                });
            });
        }

        $singleInstances = $query->get();

        // Generate virtual instances from recurring schedules (new method)
        $recurringVirtuals = $hasRecurringColumn
            ? $this->generateVirtualInstancesFromRecurring($tenantId, $startDate, $endDate, $classIds)
            : collect();

        // Generate virtual instances from active templates (legacy support)
        $templateVirtuals = $this->generateVirtualInstances($tenantId, $startDate, $endDate, $classIds);

        // Merge all virtual instances
        $allVirtuals = $recurringVirtuals->concat($templateVirtuals);

        // Remove duplicates (single instances and recurring with same date/time)
        $singleKeys = $singleInstances->map(function ($instance) {
            return $instance->schedulable_id . '_' . $instance->scheduled_at->toDateTimeString();
        })->toArray();

        $filteredVirtuals = $allVirtuals->filter(function ($virtual) use ($singleKeys) {
            $key = $virtual->schedulable_id . '_' . $virtual->scheduled_at->toDateTimeString();
            return !in_array($key, $singleKeys);
        });

        return $singleInstances->concat($filteredVirtuals)->sortBy('scheduled_at')->values();
    }

    /**
     * Generate virtual instances from recurring schedules (is_recurring = true)
     */
    protected function generateVirtualInstancesFromRecurring(int $tenantId, Carbon $startDate, Carbon $endDate, ?array $classIds = null): Collection
    {
        $query = ScheduleInstance::forTenant($tenantId)
            ->where('is_recurring', true)
            ->where('recurrence_start_date', '<=', $endDate)
            ->where(function ($q) use ($startDate) {
                $q->whereNull('recurrence_end_date')
                  ->orWhere('recurrence_end_date', '>=', $startDate);
            })
            ->with(['schedulable', 'instructor']);

        if ($classIds !== null) {
            $query->where('schedulable_type', 'Calema\\ClassManagement\\Models\\ClassCourse')
                  ->whereIn('schedulable_id', $classIds);
        }

        $recurringSchedules = $query->get();
        $virtualInstances = collect();

        foreach ($recurringSchedules as $recurring) {
            $recurrenceStart = $recurring->recurrence_start_date;
            $recurrenceEnd = $recurring->recurrence_end_date ?? $endDate;

            $effectiveStart = $startDate->gt($recurrenceStart) ? $startDate : $recurrenceStart;
            $effectiveEnd = $endDate->lt($recurrenceEnd) ? $endDate : $recurrenceEnd;

            $instances = $this->generateRecurringOccurrences($recurring, $effectiveStart, $effectiveEnd);

            foreach ($instances as $scheduledAt) {
                $virtual = new ScheduleInstance([
                    'tenant_id' => $recurring->tenant_id,
                    'name' => $recurring->name,
                    'schedulable_type' => $recurring->schedulable_type,
                    'schedulable_id' => $recurring->schedulable_id,
                    'scheduled_at' => $scheduledAt,
                    'duration_minutes' => $recurring->duration_minutes,
                    'location' => $recurring->location,
                    'instructor_id' => $recurring->instructor_id,
                    'max_participants' => $recurring->max_participants,
                    'status' => 'scheduled',
                ]);
                $virtual->id = null;
                $virtual->is_virtual = true;
                $virtual->is_recurring = true;
                $virtual->recurring_parent_id = $recurring->id;
                $virtual->virtual_id = 'recurring_' . $recurring->id . '_' . $scheduledAt->format('Y-m-d_H-i');
                $virtual->setRelation('schedulable', $recurring->schedulable);
                $virtual->setRelation('instructor', $recurring->instructor);
                $virtual->current_participants = 0;
                $virtualInstances->push($virtual);
            }
        }

        return $virtualInstances;
    }

    /**
     * Generate occurrence dates for a recurring schedule
     */
    protected function generateRecurringOccurrences(ScheduleInstance $recurring, Carbon $startDate, Carbon $endDate): array
    {
        $occurrences = [];
        $recurrenceData = $recurring->recurrence_data ?? [];
        $time = $recurrenceData['time'] ?? '00:00';
        list($hour, $minute) = explode(':', $time);

        switch ($recurring->recurrence_pattern) {
            case 'daily':
                $current = $startDate->copy()->setTime((int)$hour, (int)$minute);
                if ($current->lt($startDate)) {
                    $current->addDay();
                }
                while ($current->lte($endDate)) {
                    $occurrences[] = $current->copy();
                    $current->addDay();
                }
                break;

            case 'weekly':
            case 'biweekly':
                $dayOfWeek = $recurrenceData['day_of_week'] ?? 0;
                $interval = $recurring->recurrence_pattern === 'biweekly' ? 2 : 1;

                $current = $startDate->copy();
                if ($current->dayOfWeek !== $dayOfWeek) {
                    $current = $current->next($this->getDayName($dayOfWeek));
                }
                $current->setTime((int)$hour, (int)$minute);

                while ($current->lte($endDate)) {
                    if ($current->gte($startDate)) {
                        $occurrences[] = $current->copy();
                    }
                    $current->addWeeks($interval);
                }
                break;

            case 'monthly':
                $dayOfMonth = $recurrenceData['day_of_month'] ?? 1;
                $current = $startDate->copy()->day($dayOfMonth)->setTime((int)$hour, (int)$minute);

                if ($current->lt($startDate)) {
                    $current->addMonth();
                }

                while ($current->lte($endDate)) {
                    $occurrences[] = $current->copy();
                    $current->addMonth();
                }
                break;
        }

        return $occurrences;
    }

    /**
     * Generate virtual instances from active templates for calendar display
     */
    protected function generateVirtualInstances(int $tenantId, Carbon $startDate, Carbon $endDate, ?array $classIds = null): Collection
    {
        $query = ScheduleTemplate::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where('start_date', '<=', $endDate)
            ->where(function ($q) use ($startDate) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', $startDate);
            })
            ->with(['schedulable', 'instructor']);

        if ($classIds !== null) {
            $query->where('schedulable_type', 'Calema\\ClassManagement\\Models\\ClassCourse')
                  ->whereIn('schedulable_id', $classIds);
        }

        $templates = $query->get();
        $virtualInstances = collect();

        foreach ($templates as $template) {
            $templateStart = Carbon::parse($template->start_date);
            $templateEnd = $template->end_date ? Carbon::parse($template->end_date) : $endDate;

            $effectiveStart = $startDate->gt($templateStart) ? $startDate : $templateStart;
            $effectiveEnd = $endDate->lt($templateEnd) ? $endDate : $templateEnd;

            $instances = $this->generateInstances($template, $effectiveEnd);

            foreach ($instances as $instanceData) {
                $scheduledAt = $instanceData['scheduled_at'];
                if ($scheduledAt->gte($effectiveStart) && $scheduledAt->lte($effectiveEnd)) {
                    $virtual = new ScheduleInstance($instanceData);
                    $virtual->id = null;
                    $virtual->is_virtual = true;
                    $virtual->virtual_id = 'virtual_' . $template->id . '_' . $scheduledAt->format('Y-m-d_H-i');
                    $virtual->setRelation('schedulable', $template->schedulable);
                    $virtual->setRelation('instructor', $template->instructor);
                    $virtual->setRelation('template', $template);
                    $virtual->current_participants = 0;
                    $virtualInstances->push($virtual);
                }
            }
        }

        return $virtualInstances;
    }

    /**
     * Cancel a schedule instance
     */
    public function cancelInstance(ScheduleInstance $instance, string $reason = null): bool
    {
        if (!$instance->canBeCancelled()) {
            return false;
        }

        return $instance->cancel($reason);
    }

    /**
     * Update a schedule instance (creates an exception from template)
     */
    public function updateInstance(ScheduleInstance $instance, array $data): ScheduleInstance
    {
        // Mark as exception if it has a template
        if ($instance->template_id) {
            $data['is_exception'] = true;
        }

        $instance->update($data);
        return $instance->fresh();
    }
}
