<?php

namespace Calema\ScheduleEngine\Http\Controllers;

use App\Http\Controllers\Controller;
use Calema\ScheduleEngine\Models\ScheduleInstance;
use Calema\ScheduleEngine\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleInstanceController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService
    ) {}

    /**
     * Display a listing of instances
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = session('tenant_id');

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
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'schedulable_type' => 'required|string',
            'schedulable_id' => 'required|integer',
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'max_participants' => 'nullable|integer|min:1',
            'metadata' => 'nullable|array',
        ]);

        $tenantId = session('tenant_id');

        $instance = ScheduleInstance::create([
            ...$validated,
            'tenant_id' => $tenantId,
            'status' => 'scheduled',
        ]);

        return response()->json([
            'message' => 'スケジュールを作成しました',
            'instance' => $instance,
        ], 201);
    }

    /**
     * Display the specified instance
     */
    public function show(ScheduleInstance $instance): JsonResponse
    {
        $tenantId = session('tenant_id');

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
        $tenantId = session('tenant_id');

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
        $tenantId = session('tenant_id');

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
