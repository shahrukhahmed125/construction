<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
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

        return view('stages.index', [
            'siteStageCards' => $sites->map(static fn (Site $site): array => [
                'site_id' => $site->id,
                'site_code' => $site->code,
                'site_name' => $site->name,
                'project_name' => $site->project_name,
                'stages' => $site->stages->map(static fn (SiteStage $stage): array => [
                    'key' => $stage->stage,
                    'label' => $stage->label,
                    'status' => $stage->status,
                    'progress' => $stage->progress,
                    'date_label' => $stage->date_label,
                ])->all(),
            ])->all(),
            'stageHistory' => StageHistory::with('site', 'user')->latest()->limit(25)->get(),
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

            DB::transaction(function () use ($stage, $validated, $request, $site): void {
                $stage->update([
                    'status' => $validated['status'],
                    'progress' => $validated['progress'],
                    'completed_at' => $validated['status'] === 'completed' ? now()->toDateString() : null,
                ]);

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

                if ($validated['stage'] === 'construction') {
                    $site->update(['progress' => $validated['progress']]);
                    $this->syncConstructionPhase($site, $validated);
                }
            });

            return redirect()
                ->route('stages.index')
                ->with('success', "{$stage->label} updated for {$site->name}.");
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
