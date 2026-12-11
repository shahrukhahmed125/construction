<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\Site;
use App\Support\MediaStore;
use App\Support\UploadPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DailyLogController extends Controller
{
    /**
     * Render daily progress logs listing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : $user->visibleSites()->modelKeys();

        return view('daily-logs.index', [
            'logs' => DailyLog::with('site', 'user', 'attachments')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('report_date')->latest('id')->get(),
            'siteOptions' => Site::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Render daily progress log submission form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->canSubmitDailyLogs(), 403);

        return view('daily-logs.create', [
            'sites' => $request->user()->visibleSites(),
        ]);
    }

    /**
     * Render daily progress log edit form.
     */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $log = DailyLog::with('attachments')->findOrFail($id);

        if ($log->status === 'verified') {
            return redirect()
                ->route('daily-logs.show', $log->id)
                ->with('error', 'Verified reports are locked and cannot be edited.');
        }

        abort_unless($request->user()->id === $log->user_id || $request->user()->canVerifyDailyLogs(), 403);
        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

        $sites = $request->user()->visibleSites();

        if (! $sites->contains('id', $log->site_id)) {
            $sites->push(Site::with('project')->findOrFail($log->site_id));
        }

        return view('daily-logs.edit', [
            'log' => $log,
            'sites' => $sites,
        ]);
    }

    /**
     * Update a daily progress log.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $log = DailyLog::findOrFail($id);

        if ($log->status === 'verified') {
            return back()->with('error', 'Verified reports are locked and cannot be edited.');
        }

        abort_unless($request->user()->id === $log->user_id || $request->user()->canVerifyDailyLogs(), 403);
        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput();
        }

        try {
            $attributes = $validated;

            if (in_array($log->status, ['draft', 'returned'], true)) {
                $attributes['status'] = $request->input('submit_mode') === 'draft' ? 'draft' : 'submitted';
                $attributes['verified_by_user_id'] = null;
                $attributes['verified_at'] = null;
                $attributes['review_remarks'] = null;
            }

            $log->update($attributes);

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
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $log = DailyLog::with('attachments')->findOrFail($id);

        if ($log->status === 'verified') {
            return back()->with('error', 'Verified reports are part of the audit trail and cannot be deleted.');
        }

        abort_unless($request->user()->id === $log->user_id || $request->user()->canVerifyDailyLogs(), 403);
        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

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
        abort_unless($request->user()->canSubmitDailyLogs(), 403);

        $validator = Validator::make($request->all(), [
            ...$this->rules(),
            'media_base64' => ['nullable', 'array', 'max:'.UploadPolicy::maxFiles()],
            'media_base64.*.data' => ['required', 'string', 'max:'.UploadPolicy::maxBase64Length()],
            'media_base64.*.type' => ['required', 'string', Rule::in(UploadPolicy::types())],
            'media_base64.*.name' => ['nullable', 'string', 'max:255'],
            'media_base64.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('media_base64'));
        }

        $validated = $validator->validated();

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to submit records for this site.')->withInput($request->except('media_base64'));
        }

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
                    'status' => $request->input('submit_mode') === 'draft' ? 'draft' : 'submitted',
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
     * Verify a submitted daily progress log (Site Manager / PM / Admin).
     */
    public function verify(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canVerifyDailyLogs(), 403);

        $log = DailyLog::findOrFail($id);

        if ($log->status !== 'submitted') {
            return back()->with('error', 'Only submitted reports can be verified.');
        }

        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

        $validator = Validator::make($request->all(), [
            'review_remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $log->update([
            'status' => 'verified',
            'verified_by_user_id' => $request->user()->id,
            'verified_at' => now(),
            'review_remarks' => $validator->validated()['review_remarks'] ?? null,
        ]);

        return redirect()
            ->route('daily-logs.show', $log->id)
            ->with('success', "Daily report '{$log->title}' verified successfully.");
    }

    /**
     * Return a submitted daily progress log for correction.
     */
    public function returnForCorrection(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->canVerifyDailyLogs(), 403);

        $log = DailyLog::findOrFail($id);

        if ($log->status !== 'submitted') {
            return back()->with('error', 'Only submitted reports can be returned.');
        }

        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

        $validator = Validator::make($request->all(), [
            'review_remarks' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $log->update([
            'status' => 'returned',
            'verified_by_user_id' => null,
            'verified_at' => null,
            'review_remarks' => $validator->validated()['review_remarks'],
        ]);

        return redirect()
            ->route('daily-logs.show', $log->id)
            ->with('success', "Daily report '{$log->title}' returned for correction.");
    }

    /**
     * Render single daily progress log detail page.
     */
    public function show(Request $request, int $id): View
    {
        $log = DailyLog::with('site', 'user', 'verifier', 'attachments.user')->findOrFail($id);

        abort_unless($request->user()->canAccessSite((int) $log->site_id), 403);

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
