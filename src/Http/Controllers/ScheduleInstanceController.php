<?php

namespace Calema\ScheduleEngine\Http\Controllers;

use App\Http\Controllers\Controller;
use Calema\ScheduleEngine\Models\ScheduleInstance;
use Calema\ScheduleEngine\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleInstanceController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService
    ) {}

    /**
     * Show the form for creating a new instance
     */
    public function create(Request $request): View
    {
        $user = auth()->user();

        // 生徒はスケジュール作成不可
        if ($user->hasRole('student')) {
            abort(403, '生徒ユーザはスケジュールを作成できません。');
        }

        return view('schedule-engine::instances.create');
    }

    /**
     * Store a newly created instance from web form
     */
    public function storeWeb(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // 生徒はスケジュール作成不可
        if ($user->hasRole('student')) {
            abort(403, '生徒ユーザはスケジュールを作成できません。');
        }

        $validated = $request->validate([
            'scheduled_date' => 'required|date',
            'scheduled_time' => 'required',
            'duration_minutes' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'max_participants' => 'nullable|integer|min:1',
            'schedulable_type' => 'nullable|string',
            'schedulable_id' => 'nullable|integer',
        ]);

        $tenantId = auth()->user()->tenant_id;

        try {
            // Combine date and time
            $scheduledAt = Carbon::parse($validated['scheduled_date'] . ' ' . $validated['scheduled_time']);

            $instance = ScheduleInstance::create([
                'tenant_id' => $tenantId,
                'schedulable_type' => $validated['schedulable_type'] ?? null,
                'schedulable_id' => $validated['schedulable_id'] ?? null,
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $validated['duration_minutes'],
                'location' => $validated['location'] ?? null,
                'max_participants' => $validated['max_participants'] ?? null,
                'status' => 'scheduled',
            ]);

            return redirect()
                ->route('schedules.calendar')
                ->with('success', 'スケジュールを作成しました');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'スケジュールの作成に失敗しました: ' . $e->getMessage()]);
        }
    }

    /**
     * Display a listing of instances
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $instances = ScheduleInstance::forTenant($tenantId)
            ->with(['schedulable', 'instructor', 'template'])
            ->when($request->get('status'), function ($query, $status) {
                $query->byStatus($status);
            })
            ->when($request->get('start_date') && $request->get('end_date'), function ($query) use ($request) {
                $query->betweenDates($request->get('start_date'), $request->get('end_date'));
            })
            ->when($request->get('type'), function ($query, $type) {
                $query->where('schedulable_type', $type);
            })
            ->when($request->get('upcoming'), function ($query) {
                $query->upcoming();
            })
            ->orderBy('scheduled_at', 'asc')
            ->paginate($request->get('per_page', 30));

        return response()->json($instances);
    }

    /**
     * Store a newly created instance
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'schedulable_type' => 'nullable|string',
            'schedulable_id' => 'nullable|integer',
            'scheduled_at' => 'nullable|date',
            'scheduled_date' => 'nullable|date',
            'scheduled_time' => 'nullable',
            'duration_minutes' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'max_participants' => 'nullable|integer|min:1',
            'metadata' => 'nullable|array',
        ]);

        $tenantId = auth()->user()->tenant_id;

        try {
            // Handle scheduled_at from API or combine scheduled_date + scheduled_time from form
            if (isset($validated['scheduled_at'])) {
                $scheduledAt = Carbon::parse($validated['scheduled_at']);
            } elseif (isset($validated['scheduled_date']) && isset($validated['scheduled_time'])) {
                $scheduledAt = Carbon::parse($validated['scheduled_date'] . ' ' . $validated['scheduled_time']);
            } else {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'scheduled_at または scheduled_date と scheduled_time が必要です',
                    ], 422);
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['error' => '日付と時刻を入力してください']);
                }
            }

            $instance = ScheduleInstance::create([
                'tenant_id' => $tenantId,
                'schedulable_type' => $validated['schedulable_type'],
                'schedulable_id' => $validated['schedulable_id'],
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $validated['duration_minutes'],
                'location' => $validated['location'] ?? null,
                'instructor_id' => $validated['instructor_id'] ?? null,
                'max_participants' => $validated['max_participants'] ?? null,
                'metadata' => $validated['metadata'] ?? null,
                'status' => 'scheduled',
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'スケジュールを作成しました',
                    'instance' => $instance,
                ], 201);
            } else {
                return redirect()
                    ->route('schedules.calendar')
                    ->with('success', 'スケジュールを作成しました');
            }
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'スケジュールの作成に失敗しました',
                    'error' => $e->getMessage(),
                ], 500);
            } else {
                return back()
                    ->withInput()
                    ->withErrors(['error' => 'スケジュールの作成に失敗しました: ' . $e->getMessage()]);
            }
        }
    }

    /**
     * Display the specified instance
     */
    public function show(ScheduleInstance $instance): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($instance->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(
            $instance->load(['schedulable', 'instructor', 'template'])
        );
    }

    /**
     * Update the specified instance
     */
    public function update(Request $request, ScheduleInstance $instance): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($instance->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'scheduled_at' => 'sometimes|date',
            'duration_minutes' => 'sometimes|integer|min:1',
            'location' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'max_participants' => 'nullable|integer|min:1',
            'status' => 'sometimes|in:scheduled,cancelled,completed,in_progress',
            'metadata' => 'nullable|array',
        ]);

        $instance = $this->scheduleService->updateInstance($instance, $validated);

        return response()->json([
            'message' => 'スケジュールを更新しました',
            'instance' => $instance,
        ]);
    }

    /**
     * Cancel the specified instance
     */
    public function destroy(Request $request, ScheduleInstance $instance): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($instance->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reason = $request->get('reason');

        if ($this->scheduleService->cancelInstance($instance, $reason)) {
            return response()->json([
                'message' => 'スケジュールをキャンセルしました',
            ]);
        }

        return response()->json([
            'message' => 'スケジュールをキャンセルできません',
        ], 400);
    }
}
