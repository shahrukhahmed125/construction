<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /**
     * Render construction projects listing.
     */
    public function index(): View
    {
        return view('projects.index', [
            'projects' => Project::withCount('sites')->withAvg('sites', 'progress')->latest()->get(),
        ]);
    }

    /**
     * Render construction project creation form.
     */
    public function create(): View
    {
        return view('projects.create');
    }

    /**
     * Render construction project edit form.
     */
    public function edit(int $id): View
    {
        return view('projects.edit', [
            'project' => Project::findOrFail($id),
        ]);
    }

    /**
     * Update a construction project's details.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $project = Project::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $project->update($validator->validated());

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Project {$project->name} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a construction project and its dependent records.
     */
    public function destroy(int $id): RedirectResponse
    {
        $project = Project::withCount('sites')->findOrFail($id);

        try {
            $name = $project->name;
            $project->delete();

            return redirect()
                ->route('projects.index')
                ->with('success', "Project {$name} has been deleted along with its sites and records.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new construction project with its operational sites.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            ...$this->rules(),
            'sites' => ['required', 'array', 'min:1'],
            'sites.*.name' => ['required', 'string', 'max:190'],
            'sites.*.location' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $project = DB::transaction(function () use ($validated, $request): Project {
                $project = Project::create([
                    ...collect($validated)->except('sites')->all(),
                    'code' => 'TMP-'.Str::random(8),
                    'user_id' => $request->user()->id,
                ]);

                $project->assignGeneratedCode();

                $siteBudget = count($validated['sites']) > 0
                    ? round(((float) $validated['budget']) / count($validated['sites']), 2)
                    : 0;

                foreach ($validated['sites'] as $siteData) {
                    $this->createSite($project, $siteData, $siteBudget);
                }

                return $project;
            });

            return redirect()
                ->route('projects.index')
                ->with('success', "Project {$project->name} ({$project->code}) created with ".count($validated['sites']).' site(s).');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single construction project overview and its sites.
     */
    public function show(int $id): View
    {
        $project = Project::with(['sites.manager', 'sites.stages'])->findOrFail($id);

        return view('projects.show', [
            'project' => $project,
            'projectSites' => $project->sites,
        ]);
    }

    /**
     * Store an additional site under an existing project.
     */
    public function storeSite(Request $request, int $id): RedirectResponse
    {
        $project = Project::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:190'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $site = $this->createSite($project, $validator->validated(), (float) $project->budget);

            return redirect()
                ->route('projects.show', $project->id)
                ->with('success', "Site {$site->name} ({$site->code}) added to {$project->name}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * @param  array<string, mixed>  $siteData
     */
    private function createSite(Project $project, array $siteData, float $budget): Site
    {
        $site = Site::create([
            'project_id' => $project->id,
            'code' => 'TMP-'.Str::random(8),
            'name' => $siteData['name'],
            'location' => $siteData['location'] ?? null,
            'city' => $project->city,
            'budget' => $budget,
            'progress' => 0,
            'status' => 'active',
        ]);

        $site->assignGeneratedCode();
        $site->ensureStages();

        return $site;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'client' => ['required', 'string', 'max:190'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'url', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'department' => ['required', 'string', 'in:government,semi-government,private'],
            'status' => ['required', 'string', 'in:planned,active,on-hold,completed,cancelled'],
            'description' => ['nullable', 'string', 'max:5000'],
            'budget' => ['required', 'numeric', 'min:0'],
            'bid_security' => ['nullable', 'numeric', 'min:0'],
            'performance_guarantee' => ['nullable', 'numeric', 'min:0'],
            'insurance_guarantee' => ['nullable', 'numeric', 'min:0'],
            'advance_mobilization' => ['nullable', 'numeric', 'min:0'],
            'security' => ['nullable', 'numeric', 'min:0'],
            'stamp_duty' => ['nullable', 'numeric', 'min:0'],
            'deposit_type' => ['required', 'string', 'in:bank guarantee,pay order,call deposit'],
        ];
    }
}
