<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Support\StageDelayAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StageController extends Controller
{
    /**
     * Render construction stages matrix and history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $sites = Site::with('project', 'stages')
            ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('sites.id', $user->visibleSites()->modelKeys() ?: [0]))
            ->orderBy('name')->get();
        $sites->each->ensureStages();
        $sites->load('stages');

        // Sort: sites with delays first, then active work, then the rest
        $sites = $sites->sortByDesc(function (Site $site): int {
            $delayCount = $site->stages->filter(fn (SiteStage $s): bool => $s->is_overdue)->count();
            $activeCount = $site->stages->filter(fn (SiteStage $s): bool => in_array($s->status, ['in_progress', 'under_review', 'approved'], true))->count();

            return ($delayCount * 100) + ($activeCount * 10);
        })->values();

        $siteStageCards = $sites->map(static fn (Site $site): array => [
            'site_id' => $site->id,
            'site_code' => $site->code,
            'site_name' => $site->name,
            'project_name' => $site->project_name,
            'delay_count' => $site->stages->filter(fn (SiteStage $s): bool => $s->is_overdue)->count(),
            'active_count' => $site->stages->filter(fn (SiteStage $s): bool => in_array($s->status, ['in_progress', 'under_review', 'approved'], true))->count(),
            'stages' => $site->stages->map(static fn (SiteStage $stage): array => [
                'stage_id' => $stage->id,
                'key' => $stage->stage,
                'label' => $stage->label,
                'status' => $stage->status,
                'progress' => $stage->progress,
                'date_label' => $stage->date_label,
                'planned_duration_days' => $stage->planned_duration_days,
                'started_at' => $stage->started_at?->toDateString(),
                'planned_end_date' => $stage->planned_end_date?->toDateString(),
                'completed_at' => $stage->completed_at?->toDateString(),
                'is_overdue' => $stage->is_overdue,
                'delay_days' => $stage->delay_days,
                'delay_reason' => $stage->delay_reason,
                'delay_acknowledged_at' => $stage->delay_acknowledged_at?->toDateTimeString(),
            ])->all(),
        ])->all();

        $allSiteStages = $sites->flatMap->stages;

        return view('stages.index', [
            'siteStageCards' => $siteStageCards,
            'stageHistory' => StageHistory::with('site', 'user')->latest()->limit(25)->get(),
            'progressSites' => $sites->map(static fn (Site $site): array => [
                'id' => $site->id,
                'code' => $site->code,
                'name' => $site->name,
                'stages' => $site->stages->mapWithKeys(static fn (SiteStage $stage): array => [
                    $stage->stage => ['status' => $stage->status, 'progress' => $stage->progress, 'label' => $stage->label],
                ])->all(),
            ])->values()->all(),
            'stageStats' => [
                'sites' => $sites->count(),
                'delayed' => $allSiteStages->where('is_overdue', true)->count(),
                'active' => $allSiteStages->whereIn('status', ['in_progress', 'under_review', 'approved'])->count(),
                'completed' => $allSiteStages->where('status', 'completed')->count(),
            ],
        ]);
    }

    /**
     * Store a stage progress update and record transition history.
     */
    public function update(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'stage' => ['required', 'string', 'in:'.implode(',', array_keys(SiteStage::configuredStages()))],
            'status' => ['required', 'string', 'in:not_started,in_progress,under_review,approved,completed,on_hold'],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $user = $request->user();

        $requiresApproval = in_array($validated['status'], ['approved', 'completed'], true);

        if ($requiresApproval && ! $user->canApproveStages()) {
            return back()->with('error', 'Only a Project Manager, HOD or Administrator can approve or complete a stage.');
        }

        if (! $requiresApproval && ! $user->canUpdatePhaseActuals() && ! $user->isManagement()) {
            return back()->with('error', 'Your role cannot update construction stages.');
        }

        if (! $user->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to update stages for this site.');
        }

        try {
            $site = Site::findOrFail($validated['site_id']);
            $site->ensureStages();

            $stage = $site->stages()->where('stage', $validated['stage'])->firstOrFail();

            $isDelayAlert = false;
            $delayDays = 0;

            DB::transaction(function () use ($stage, $validated, $request, $site, &$isDelayAlert, &$delayDays): void {
                $updateData = [
                    'status' => $validated['status'],
                    'progress' => $validated['progress'],
                    'completed_at' => $validated['status'] === 'completed' ? now()->toDateString() : null,
                ];

                // Auto-track started_at when stage transitions to active states
                $activeStatuses = ['in_progress', 'under_review', 'approved'];
                if (in_array($validated['status'], $activeStatuses, true) && $stage->started_at === null) {
                    $updateData['started_at'] = now()->toDateString();

                    // Calculate planned_end_date if duration is set
                    if ($stage->planned_duration_days !== null) {
                        $updateData['planned_end_date'] = now()->addDays($stage->planned_duration_days)->toDateString();
                    }
                }

                // Clear delay acknowledgment if stage is completed
                if ($validated['status'] === 'completed' && $stage->delay_acknowledged_at !== null) {
                    $updateData['delay_acknowledged_at'] = now();
                }

                $stage->update($updateData);

                StageHistory::create([
                    'site_id' => $stage->site_id,
                    'site_stage_id' => $stage->id,
                    'stage_label' => $stage->label,
                    'from_status' => $stage->getOriginal('status'),
                    'to_status' => $validated['status'],
                    'from_progress' => (int) $stage->getOriginal('progress'),
                    'to_progress' => $validated['progress'],
                    'user_id' => $request->user()->id,
                    'actor' => $request->user()->name.' ('.$request->user()->role.')',
                    'remarks' => $validated['remarks'] ?? null,
                ]);

                // Check for delay after update
                $stage->refresh();
                if ($stage->is_overdue && $stage->delay_acknowledged_at === null) {
                    $isDelayAlert = true;
                    $delayDays = $stage->delay_days;

                    StageHistory::create([
                        'site_id' => $stage->site_id,
                        'site_stage_id' => $stage->id,
                        'stage_label' => $stage->label,
                        'from_status' => $validated['status'],
                        'to_status' => $validated['status'],
                        'from_progress' => $validated['progress'],
                        'to_progress' => $validated['progress'],
                        'user_id' => $request->user()->id,
                        'actor' => $request->user()->name.' ('.$request->user()->role.')',
                        'remarks' => 'Stage exceeded planned duration by '.$delayDays.' days',
                        'delay_days' => $delayDays,
                        'is_delay_alert' => true,
                    ]);
                }

                if ($validated['stage'] === 'construction') {
                    $site->update(['progress' => $validated['progress']]);
                    $this->syncConstructionPhase($site, $validated);
                }
            });

            $message = "{$stage->label} updated for {$site->name}.";
            if ($isDelayAlert) {
                $message .= " WARNING: Stage is {$delayDays} days overdue. Please acknowledge the delay.";
            }

            return redirect()
                ->route('stages.index')
                ->with('success', $message);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Acknowledge a stage delay with a reason.
     */
    public function acknowledgeDelay(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'delay_reason' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $stage = SiteStage::with('site')->findOrFail($id);

        if (! $request->user()->canAccessSite((int) $stage->site_id)) {
            return back()->with('error', 'You are not authorized to acknowledge delays for this site.');
        }

        try {
            StageDelayAlert::acknowledge($stage, $validator->validated()['delay_reason'], $request->user());

            return redirect()
                ->route('stages.index')
                ->with('success', "Delay for {$stage->label} acknowledged.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Keep the site's "Construction" phase timeline in sync with stage updates.
     * Approved baseline dates are never overwritten — they are set manually.
     *
     * @param  array<string, mixed>  $validated
     */
    private function syncConstructionPhase(Site $site, array $validated): void
    {
        $phase = PhaseTimeline::firstOrNew([
            'site_id' => $site->id,
            'phase_name' => 'Construction',
        ]);

        $started = $validated['status'] !== 'not_started' || $validated['progress'] > 0;

        if (! $phase->exists && ! $started) {
            return;
        }

        if ($phase->actual_start_date === null && $started) {
            $phase->actual_start_date = now()->toDateString();
        }

        $phase->progress = $validated['progress'];

        if ($validated['status'] === 'completed' && $phase->actual_end_date === null) {
            $phase->actual_end_date = now()->toDateString();
        }

        $phase->save();
    }
}
