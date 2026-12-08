<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteRequest;
use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SiteRequestController extends Controller
{
    /**
     * Render site requests listing.
     */
    public function index(): View
    {
        return view('requests.index', [
            'requests' => SiteRequest::with('site', 'requester', 'reviewer', 'mediaAttachments')->latest('submitted_at')->get(),
        ]);
    }

    /**
     * Render new site request form.
     */
    public function create(): View
    {
        return view('requests.create', [
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Render site request edit form.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $siteRequest = SiteRequest::findOrFail($id);

        if ($siteRequest->status !== 'pending') {
            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('error', 'Only pending requests can be edited.');
        }

        return view('requests.edit', [
            'requestItem' => $siteRequest,
            'sites' => Site::with('project')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update a pending site request.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $siteRequest = SiteRequest::findOrFail($id);

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be edited.');
        }

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $siteRequest->update($validator->validated());

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a pending site request and its attachments.
     */
    public function destroy(int $id): RedirectResponse
    {
        $siteRequest = SiteRequest::with('mediaAttachments')->findOrFail($id);

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be deleted. Reviewed requests are kept for audit.');
        }

        try {
            DB::transaction(function () use ($siteRequest): void {
                $siteRequest->mediaAttachments()->delete();
                $siteRequest->delete();
            });

            return redirect()
                ->route('requests.index')
                ->with('success', "Request {$siteRequest->code} has been deleted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Store a new site request with supporting attachments.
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
            $siteRequest = DB::transaction(function () use ($validated, $request): SiteRequest {
                $siteRequest = SiteRequest::create([
                    'code' => 'TMP-'.uniqid(),
                    'site_id' => $validated['site_id'],
                    'category' => $validated['category'],
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'priority' => $validated['priority'],
                    'status' => 'pending',
                    'requested_by_user_id' => $request->user()->id,
                    'submitted_at' => now(),
                ]);

                $siteRequest->assignGeneratedCode();

                MediaStore::persistUploads($request, [
                    'site_id' => $siteRequest->site_id,
                    'site_request_id' => $siteRequest->id,
                    'user_id' => $request->user()->id,
                ]);

                return $siteRequest;
            });

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} submitted for HOD review.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($request->except('media_base64'));
        }
    }

    /**
     * Render site request detail and HOD review panel.
     */
    public function show(int $id): View
    {
        $requestItem = SiteRequest::with('site', 'requester', 'reviewer', 'mediaAttachments')->findOrFail($id);

        $history = collect([
            [
                'action' => 'Request Submitted',
                'remarks' => 'Submitted by '.$requestItem->requested_by.' for HOD review.',
                'timestamp' => $requestItem->submitted_at ?? $requestItem->created_at?->format('Y-m-d H:i'),
                'actor' => $requestItem->requested_by,
            ],
        ]);

        if ($requestItem->status !== 'pending' && $requestItem->reviewed_at !== null) {
            $history->push([
                'action' => ucfirst($requestItem->status).' by HOD',
                'remarks' => $requestItem->review_remarks,
                'timestamp' => $requestItem->reviewed_at->format('Y-m-d H:i'),
                'actor' => $requestItem->hod_name ?? 'HOD',
            ]);
        }

        return view('requests.show', [
            'requestItem' => $requestItem,
            'requestHistory' => $history->all(),
        ]);
    }

    /**
     * Approve or reject a site request with HOD remarks.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'hod_remarks' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $siteRequest = SiteRequest::findOrFail($id);

        if ($siteRequest->status !== 'pending') {
            return back()->with('error', 'This request has already been reviewed.');
        }

        try {
            $siteRequest->update([
                'status' => $validated['decision'],
                'reviewed_by_user_id' => $request->user()->id,
                'review_remarks' => $validated['hod_remarks'],
                'reviewed_at' => now(),
            ]);

            return redirect()
                ->route('requests.show', $siteRequest->id)
                ->with('success', "Request {$siteRequest->code} {$validated['decision']} successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'category' => ['required', 'string', 'in:Equipment,Technical RFI,Safety,Manpower'],
            'title' => ['required', 'string', 'max:190'],
            'priority' => ['required', 'string', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }
}
