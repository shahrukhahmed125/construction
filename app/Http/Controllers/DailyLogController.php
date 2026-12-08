<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\Site;
use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DailyLogController extends Controller
{
    /**
     * Render daily progress logs listing.
     */
    public function index(): View
    {
        return view('daily-logs.index', [
            'logs' => DailyLog::with('site', 'user', 'attachments')->latest('report_date')->latest('id')->get(),
            'siteOptions' => Site::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Render daily progress log submission form.
     */
    public function create(): View
    {
        return view('daily-logs.create', [
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Render daily progress log edit form.
     */
    public function edit(int $id): View
    {
        return view('daily-logs.edit', [
            'log' => DailyLog::with('attachments')->findOrFail($id),
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update a daily progress log.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $log = DailyLog::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $log->update($validator->validated());

            return redirect()
                ->route('daily-logs.show', $log->id)
                ->with('success', "Daily report '{$log->title}' updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a daily progress log and its attachments.
     */
    public function destroy(int $id): RedirectResponse
    {
        $log = DailyLog::with('attachments')->findOrFail($id);

        try {
            DB::transaction(function () use ($log): void {
                $log->attachments()->delete();
                $log->delete();
            });

            return redirect()
                ->route('daily-logs.index')
                ->with('success', "Daily report '{$log->title}' has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new daily progress log with base64 media attachments.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            ...$this->rules(),
            'media_base64' => ['nullable', 'array', 'max:10'],
            'media_base64.*.data' => ['required', 'string', 'max:35000000'],
            'media_base64.*.type' => ['required', 'string', 'in:photo,video,pdf'],
            'media_base64.*.name' => ['nullable', 'string', 'max:255'],
            'media_base64.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('media_base64'));
        }

        $validated = $validator->validated();

        try {
            $log = DB::transaction(function () use ($validated, $request): DailyLog {
                $log = DailyLog::create([
                    'site_id' => $validated['site_id'],
                    'user_id' => $request->user()->id,
                    'title' => $validated['title'],
                    'work_summary' => $validated['work_summary'],
                    'report_date' => $validated['report_date'],
                    'submitted_at' => now()->format('H:i:s'),
                    'worker_count' => $validated['worker_count'],
                    'supervisor_name' => $validated['supervisor_name'],
                ]);

                MediaStore::persistUploads($request, [
                    'site_id' => $log->site_id,
                    'daily_log_id' => $log->id,
                    'user_id' => $request->user()->id,
                ]);

                return $log;
            });

            return redirect()
                ->route('daily-logs.show', $log->id)
                ->with('success', "Daily report '{$log->title}' submitted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($request->except('media_base64'));
        }
    }

    /**
     * Render single daily progress log detail page.
     */
    public function show(int $id): View
    {
        $log = DailyLog::with('site', 'user', 'attachments.user')->findOrFail($id);

        return view('daily-logs.show', [
            'log' => $log,
            'attachments' => $log->attachments,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'report_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:190'],
            'supervisor_name' => ['required', 'string', 'max:190'],
            'worker_count' => ['required', 'integer', 'min:0', 'max:100000'],
            'work_summary' => ['required', 'string', 'max:10000'],
        ];
    }
}
