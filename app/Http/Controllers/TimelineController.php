<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TimelineController extends Controller
{
    /**
     * Render phase timelines and variance table.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('timelines.index', [
            'phases' => PhaseTimeline::with('site', 'siteStage')
                ->when(! $user->seesAllSites(), fn ($q) => $q->whereIn('site_id', $user->visibleSites()->modelKeys() ?: [0]))
                ->latest('approved_start_date')->latest('id')->get(),
        ]);
    }

    /**
     * Show the form for creating a phase timeline.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canManageProjects(), 403);

        return view('timelines.form', [
            'phase' => null,
            'sites' => $this->siteOptions($request->user()),
            'canEditBaseline' => true,
            'canEditActuals' => true,
        ]);
    }

    /**
     * Store a new phase timeline.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if (! $this->stageBelongsToSite($validated)) {
            return back()->with('error', 'The selected stage does not belong to the chosen site.')->withInput();
        }

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to manage timelines for this site.')->withInput();
        }

        try {
            PhaseTimeline::create($validated);

            return redirect()
                ->route('timelines.index')
                ->with('success', 'Phase timeline created successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing a phase timeline.
     */
    public function edit(Request $request, int $id): View
    {
        abort_unless($request->user()->canManageProjects() || $request->user()->canUpdatePhaseActuals() || $request->user()->isManagement(), 403);

        $phase = PhaseTimeline::with('site.stages')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $phase->site_id), 403);

        return view('timelines.form', [
            'phase' => $phase,
            'sites' => $this->siteOptions($request->user()),
            'canEditBaseline' => $request->user()->canEditPhaseBaseline(),
            'canEditActuals' => $request->user()->canUpdatePhaseActuals() || $request->user()->isManagement(),
        ]);
    }

    /**
     * Update an existing phase timeline.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $phase = PhaseTimeline::findOrFail($id);
        $user = $request->user();

        abort_unless($user->canManageProjects() || $user->canUpdatePhaseActuals() || $user->isManagement(), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if (! $this->stageBelongsToSite($validated)) {
            return back()->with('error', 'The selected stage does not belong to the chosen site.')->withInput();
        }

        if ($this->baselineChanged($phase, $validated) && ! $user->canEditPhaseBaseline()) {
            return back()->with('error', 'Approved baseline dates can only be changed by a Project Manager or Administrator.')->withInput();
        }

        if (! $user->canAccessSite((int) $validated['site_id']) || ! $user->canAccessSite((int) $phase->site_id)) {
            return back()->with('error', 'You are not authorized to update timelines for this site.')->withInput();
        }

        try {
            $phase->update($validated);

            return redirect()
                ->route('timelines.index')
                ->with('success', "Phase timeline '{$phase->phase_name}' updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a phase timeline.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);

        try {
            $phase = PhaseTimeline::findOrFail($id);

            abort_unless($request->user()->canAccessSite((int) $phase->site_id), 403);
            $name = $phase->phase_name;
            $phase->delete();

            return redirect()
                ->route('timelines.index')
                ->with('success', "Phase timeline '{$name}' deleted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * @return Collection<int, Site>
     */
    private function siteOptions(?User $user = null)
    {
        if ($user) {
            return $user->visibleSites(['project', 'stages']);
        }

        return Site::with(['project', 'stages'])->orderBy('name')->get();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function stageBelongsToSite(array $validated): bool
    {
        if (empty($validated['site_stage_id'])) {
            return true;
        }

        return SiteStage::whereKey($validated['site_stage_id'])
            ->where('site_id', $validated['site_id'])
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function baselineChanged(PhaseTimeline $phase, array $validated): bool
    {
        foreach (['approved_start_date', 'approved_end_date'] as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }

            $new = $validated[$field];
            $old = $phase->getRawOriginal($field);

            if ((string) ($new ?? '') !== (string) ($old ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'site_stage_id' => ['nullable', 'integer', 'exists:site_stages,id'],
            'phase_name' => ['required', 'string', 'max:190'],
            'approved_start_date' => ['nullable', 'date'],
            'approved_end_date' => ['nullable', 'date', 'after_or_equal:approved_start_date'],
            'actual_start_date' => ['nullable', 'date'],
            'actual_end_date' => ['nullable', 'date'],
            'forecast_end_date' => ['nullable', 'date'],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'variance_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
