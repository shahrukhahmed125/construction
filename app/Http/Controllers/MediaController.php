<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\MediaAttachment;
use App\Models\Site;
use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class MediaController extends Controller
{
    /**
     * Render site media gallery.
     */
    public function index(): View
    {
        return view('media.index', [
            'mediaItems' => MediaAttachment::with('site', 'dailyLog', 'siteRequest', 'user')->latest()->get(),
            'sites' => Site::with('project')->orderBy('name')->get(),
            'logs' => DailyLog::with('site')->latest('report_date')->limit(50)->get(),
        ]);
    }

    /**
     * Store uploaded base64 media attachments.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'daily_log_id' => ['nullable', 'integer', 'exists:daily_logs,id'],
            'media_base64' => ['required', 'array', 'min:1', 'max:10'],
            'media_base64.*.data' => ['required', 'string', 'max:35000000'],
            'media_base64.*.type' => ['required', 'string', 'in:photo,video,pdf'],
            'media_base64.*.name' => ['nullable', 'string', 'max:255'],
            'media_base64.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('media_base64'));
        }

        $validated = $validator->validated();

        if (! empty($validated['daily_log_id'])) {
            $logSiteId = DailyLog::whereKey($validated['daily_log_id'])->value('site_id');
            if ((int) $logSiteId !== (int) $validated['site_id']) {
                return back()->withInput($request->except('media_base64'))->with('error', 'The selected progress log does not belong to the chosen site.');
            }
        }

        try {
            $count = MediaStore::persistUploads($request, [
                'site_id' => $validated['site_id'],
                'daily_log_id' => $validated['daily_log_id'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            return redirect()
                ->route('media.index')
                ->with('success', "{$count} media file(s) uploaded successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($request->except('media_base64'));
        }
    }

    /**
     * Stream a media attachment inline for in-browser playback/preview.
     */
    public function file(int $id): Response
    {
        $attachment = MediaAttachment::findOrFail($id);
        $binary = $this->decodedBinary($attachment);

        $filename = trim((string) ($attachment->filename ?: 'media'));
        $filename = str_replace(['"', "\r", "\n"], '', $filename);

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Download a media attachment's decoded binary payload.
     */
    public function download(int $id): Response
    {
        $attachment = MediaAttachment::findOrFail($id);
        $binary = $this->decodedBinary($attachment);

        $filename = trim((string) ($attachment->filename ?: 'media-attachment'));
        $filename = str_replace(['"', "\r", "\n"], '', $filename);

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Decode the stored base64 payload (data-URI or raw) to binary.
     */
    private function decodedBinary(MediaAttachment $attachment): string
    {
        $raw = (string) $attachment->data;
        $payload = str_contains($raw, ',') && str_starts_with($raw, 'data:')
            ? substr($raw, strpos($raw, ',') + 1)
            : $raw;
        $binary = base64_decode($payload, true);

        abort_if($binary === false, 500, 'Stored media payload is corrupted.');

        return $binary;
    }

    /**
     * Delete a media attachment.
     */
    public function destroy(int $id): RedirectResponse
    {
        $attachment = MediaAttachment::findOrFail($id);

        try {
            $filename = $attachment->filename;
            $attachment->delete();

            return redirect()
                ->route('media.index')
                ->with('success', "Media '{$filename}' deleted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
