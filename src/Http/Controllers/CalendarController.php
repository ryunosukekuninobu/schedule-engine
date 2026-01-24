<?php

namespace Calema\ScheduleEngine\Http\Controllers;

use App\Http\Controllers\Controller;
use Calema\ScheduleEngine\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService
    ) {}

    /**
     * Get calendar view data
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Parse dates directly from request (FullCalendar sends ISO 8601 format)
            $start = $request->input('start');
            $end = $request->input('end');
            $type = $request->input('type');
            $myClassesOnly = $request->input('my_classes_only', false);

            if (!$start || !$end) {
                return response()->json([
                    'error' => 'start and end parameters are required',
                    'received' => $request->all()
                ], 422);
            }

            // Fix URL decoding issue: + becomes space, so convert back
            $start = str_replace(' ', '+', $start);
            $end = str_replace(' ', '+', $end);

            $tenantId = auth()->user()->tenant_id;
            $startDate = Carbon::parse($start);
            $endDate = Carbon::parse($end);

            // Get user's classes if filtering by my classes
            $userClassIds = null;
            if ($myClassesOnly) {
                $user = auth()->user();

                // Check if user is a student
                if ($user->hasRole('student')) {
                    $userClassIds = \Calema\ClassManagement\Models\ClassEnrollment::where('user_id', $user->id)
                        ->where('status', 'active')
                        ->pluck('class_course_id')
                        ->toArray();
                }
                // Check if user is a teacher/instructor
                elseif ($user->hasRole('teacher')) {
                    // Get classes where user is an instructor in schedule instances
                    $userClassIds = \Calema\ScheduleEngine\Models\ScheduleInstance::where('instructor_id', $user->id)
                        ->where('schedulable_type', 'Calema\\ClassManagement\\Models\\ClassCourse')
                        ->distinct()
                        ->pluck('schedulable_id')
                        ->toArray();
                }
            }

            $instances = $this->scheduleService->getCalendarInstances($tenantId, $startDate, $endDate, $type, $userClassIds);

            // Format for FullCalendar or similar libraries
            $events = $instances->map(function ($instance) {
                return [
                    'id' => $instance->id,
                    'title' => $instance->schedulable?->name ?? 'スケジュール',
                    'start' => $instance->scheduled_at->toIso8601String(),
                    'end' => $instance->scheduled_at->copy()->addMinutes($instance->duration_minutes)->toIso8601String(),
                    'backgroundColor' => $this->getStatusColor($instance->status),
                    'borderColor' => $this->getStatusColor($instance->status),
                    'extendedProps' => [
                        'status' => $instance->status,
                        'status_display' => $instance->status_display,
                        'location' => $instance->location,
                        'instructor' => $instance->instructor?->name,
                        'participants' => [
                            'current' => $instance->current_participants,
                            'max' => $instance->max_participants,
                            'available' => $instance->available_spots,
                        ],
                        'is_full' => $instance->isFull(),
                        'is_exception' => $instance->is_exception,
                        'schedulable_type' => $instance->schedulable_type,
                    ],
                ];
            });

            return response()->json($events->values());
        } catch (\Exception $e) {
            \Log::error('Calendar API error: ' . $e->getMessage(), [
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => $e->getMessage(),
                'request' => $request->all()
            ], 500);
        }
    }

    /**
     * Get status color for calendar display
     */
    protected function getStatusColor(string $status): string
    {
        return match($status) {
            'scheduled' => '#3b82f6', // blue
            'cancelled' => '#ef4444', // red
            'completed' => '#10b981', // green
            'in_progress' => '#f59e0b', // amber
            default => '#6b7280', // gray
        };
    }

    /**
     * Show calendar view
     */
    public function show()
    {
        return view('schedule-engine::calendar.index');
    }
}
