<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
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
    public function index(): View
    {
        return view('timelines.index', [
            'phases' => PhaseTimeline::with('site')->latest('approved_start_date')->latest('id')->get(),
        ]);
    }

    /**
     * Show the form for creating a phase timeline.
     */
    public function create(): View
    {
        return view('timelines.form', [
            'phase' => null,
            'sites' => $this->siteOptions(),
        ]);
    }

    /**
     * Store a new phase timeline.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            PhaseTimeline::create($validator->validated());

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
    public function edit(int $id): View
    {
        return view('timelines.form', [
            'phase' => PhaseTimeline::findOrFail($id),
            'sites' => $this->siteOptions(),
        ]);
    }

    /**
     * Update an existing phase timeline.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $phase = PhaseTimeline::findOrFail($id);
            $phase->update($validator->validated());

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
    public function destroy(int $id): RedirectResponse
    {
        try {
            $phase = PhaseTimeline::findOrFail($id);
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
    private function siteOptions()
    {
        return Site::with('project')->orderBy('name')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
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
