<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Site;
use App\Models\SiteStage;
use App\Models\StageHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class SiteController extends Controller
{
    /**
     * Render construction sites listing.
     */
    public function index(): View
    {
        return view('sites.index', [
            'sites' => Site::with('project', 'manager', 'stages')->latest()->get(),
            'projects' => Project::orderBy('name')->get(),
        ]);
    }

    /**
     * Render single site monitoring hub.
     */
    public function show(int $id): View
    {
        $site = Site::with([
            'project',
            'manager',
            'stages',
            'assignees',
            'timelines',
            'dailyLogs.user',
            'dailyLogs.attachments',
            'requests.requester',
            'requests.reviewer',
        ])->findOrFail($id);

        $site->ensureStages();
        $site->load('stages');

        $history = $site->stageHistories()
            ->with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(static fn (StageHistory $entry): array => [
                'action' => 'Stage Progress Updated',
                'description' => "{$entry->stage_label}: {$entry->from_progress}% → {$entry->to_progress}% ({$entry->from_status} → {$entry->to_status})",
                'timestamp' => Carbon::parse($entry->created_at)->format('M d, H:i'),
                'actor' => $entry->actor ?? $entry->user?->name ?? 'System',
            ]);

        return view('sites.show', [
            'site' => $site,
            'siteStages' => $site->stages->map(static fn (SiteStage $stage): array => [
                'key' => $stage->stage,
                'label' => $stage->label,
                'status' => $stage->status,
                'progress' => $stage->progress,
                'date_label' => $stage->date_label,
            ])->all(),
            'siteLogs' => $site->dailyLogs->take(5),
            'siteTimelines' => $site->timelines,
            'siteRequests' => $site->requests->take(5),
            'siteHistory' => $history,
        ]);
    }
}
