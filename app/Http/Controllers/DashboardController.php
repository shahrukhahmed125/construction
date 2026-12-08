<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Support\DashboardStats;
use App\Support\OperationalCharts;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Render the main executive dashboard.
     */
    public function index(): View
    {
        $pendingRequests = SiteRequest::with('site', 'requester')
            ->where('status', 'pending')
            ->latest('submitted_at')
            ->get();

        return view('dashboard.index', [
            'stats' => DashboardStats::all(),
            'charts' => OperationalCharts::all(),
            'siteSummaries' => Site::with('project', 'stages')->orderByDesc('progress')->limit(10)->get(),
            'milestones' => PhaseTimeline::with('site')->latest('approved_start_date')->limit(6)->get(),
            'recentLogs' => DailyLog::with('site', 'user', 'attachments')->latest('report_date')->latest('id')->limit(5)->get(),
            'pendingRequests' => $pendingRequests,
            'pendingRequestsBadge' => $pendingRequests->count(),
        ]);
    }
}
