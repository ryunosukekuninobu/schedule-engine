<?php

namespace Calema\ScheduleEngine\Http\Controllers;

use App\Http\Controllers\Controller;
use Calema\ScheduleEngine\Models\ScheduleTemplate;
use Calema\ScheduleEngine\Models\RecurrenceRule;
use Calema\ScheduleEngine\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleTemplateController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService
    ) {}

    /**
     * Show the form for creating a new template
     */
    public function create(): View
    {
        $user = auth()->user();

        // 生徒はスケジュール作成不可
        if ($user->hasRole('student')) {
            abort(403, '生徒ユーザはスケジュールを作成できません。');
        }

        return view('schedule-engine::templates.create');
    }

    /**
     * Store a newly created template from web form
     */
    public function storeWeb(Request $request): RedirectResponse
    {
        $user = auth()->user();

        // 生徒はスケジュール作成不可
        if ($user->hasRole('student')) {
            abort(403, '生徒ユーザはスケジュールを作成できません。');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'recurrence_pattern' => 'required|in:daily,weekly,biweekly,monthly',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'time' => 'required',
            'duration_minutes' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'location' => 'nullable|string',
            'max_participants' => 'nullable|integer|min:1',
            'schedulable_type' => 'required|string',
            'schedulable_id' => 'required|integer',
            'auto_generate' => 'nullable|boolean',
        ]);

        $tenantId = auth()->user()->tenant_id;

        DB::beginTransaction();
        try {
            // Prepare recurrence data
            $recurrenceData = [
                'time' => $validated['time'],
            ];

            if (in_array($validated['recurrence_pattern'], ['weekly', 'biweekly'])) {
                $recurrenceData['day_of_week'] = $validated['day_of_week'] ?? 1;
            }

            $template = ScheduleTemplate::create([
                'tenant_id' => $tenantId,
                'schedulable_type' => $validated['schedulable_type'],
                'schedulable_id' => $validated['schedulable_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'recurrence_pattern' => $validated['recurrence_pattern'],
                'recurrence_data' => $recurrenceData,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'duration_minutes' => $validated['duration_minutes'],
                'location' => $validated['location'] ?? null,
                'max_participants' => $validated['max_participants'] ?? null,
                'is_active' => true,
            ]);

            // Create recurrence rule
            $this->createRecurrenceRule($template, $request);

            // Auto-generate instances if requested
            if ($request->get('auto_generate')) {
                $untilDate = Carbon::parse($validated['start_date'])->addMonths(3);
                $instances = $this->scheduleService->generateInstances($template, $untilDate);
                $count = $this->scheduleService->saveInstances($instances);
            }

            DB::commit();

            return redirect()
                ->route('schedules.calendar')
                ->with('success', '繰り返しスケジュールを作成しました' . (isset($count) ? "（{$count}件生成）" : ''));
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->withErrors(['error' => 'スケジュールの作成に失敗しました: ' . $e->getMessage()]);
        }
    }

    /**
     * Display a listing of templates
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        $templates = ScheduleTemplate::forTenant($tenantId)
            ->with(['schedulable', 'instructor', 'recurrenceRules'])
            ->when($request->get('active_only'), function ($query) {
                $query->active();
            })
            ->when($request->get('type'), function ($query, $type) {
                $query->where('schedulable_type', $type);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($templates);
    }

    /**
     * Store a newly created template
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'schedulable_type' => 'required|string',
            'schedulable_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'recurrence_pattern' => 'required|in:daily,weekly,biweekly,monthly',
            'recurrence_data' => 'required|array',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'duration_minutes' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'max_participants' => 'nullable|integer|min:1',
            'metadata' => 'nullable|array',
        ]);

        $tenantId = auth()->user()->tenant_id;

        DB::beginTransaction();
        try {
            $template = ScheduleTemplate::create([
                ...$validated,
                'tenant_id' => $tenantId,
                'is_active' => true,
            ]);

            // Create recurrence rule if needed
            $this->createRecurrenceRule($template, $request);

            DB::commit();

            return response()->json([
                'message' => 'スケジュールテンプレートを作成しました',
                'template' => $template->load(['recurrenceRules']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'スケジュールテンプレートの作成に失敗しました',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified template
     */
    public function show(ScheduleTemplate $template): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($template->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(
            $template->load(['schedulable', 'instructor', 'recurrenceRules', 'instances'])
        );
    }

    /**
     * Update the specified template
     */
    public function update(Request $request, ScheduleTemplate $template): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($template->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'recurrence_data' => 'sometimes|array',
            'end_date' => 'nullable|date',
            'duration_minutes' => 'sometimes|integer|min:1',
            'location' => 'nullable|string',
            'instructor_id' => 'nullable|exists:users,id',
            'max_participants' => 'nullable|integer|min:1',
            'is_active' => 'sometimes|boolean',
            'metadata' => 'nullable|array',
        ]);

        $template->update($validated);

        return response()->json([
            'message' => 'スケジュールテンプレートを更新しました',
            'template' => $template->fresh()->load(['recurrenceRules']),
        ]);
    }

    /**
     * Remove the specified template
     */
    public function destroy(ScheduleTemplate $template): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($template->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            // Optionally cancel future instances
            $template->instances()
                ->upcoming()
                ->update(['status' => 'cancelled', 'cancellation_reason' => 'テンプレートが削除されました']);

            $template->delete();

            DB::commit();

            return response()->json([
                'message' => 'スケジュールテンプレートを削除しました',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'スケジュールテンプレートの削除に失敗しました',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate instances from template
     */
    public function generate(Request $request, ScheduleTemplate $template): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;

        if ($template->tenant_id !== $tenantId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'until_date' => 'nullable|date',
        ]);

        $untilDate = $validated['until_date'] ?? null;
        $untilDate = $untilDate ? Carbon::parse($untilDate) : null;

        $instances = $this->scheduleService->generateInstances($template, $untilDate);
        $count = $this->scheduleService->saveInstances($instances);

        return response()->json([
            'message' => "{$count}件のスケジュールを生成しました",
            'count' => $count,
        ]);
    }

    /**
     * Create recurrence rule for template
     */
    protected function createRecurrenceRule(ScheduleTemplate $template, Request $request): void
    {
        $recurrenceData = $request->get('recurrence_data', []);

        $ruleData = [
            'template_id' => $template->id,
            'frequency' => $template->recurrence_pattern === 'biweekly' ? 'weekly' : $template->recurrence_pattern,
            'interval' => $template->recurrence_pattern === 'biweekly' ? 2 : 1,
        ];

        if (isset($recurrenceData['day_of_week'])) {
            $ruleData['by_day'] = [$recurrenceData['day_of_week']];
        }

        if (isset($recurrenceData['day_of_month'])) {
            $ruleData['by_month_day'] = [$recurrenceData['day_of_month']];
        }

        if ($request->has('exceptions')) {
            $ruleData['exceptions'] = $request->get('exceptions');
        }

        RecurrenceRule::create($ruleData);
    }
}
