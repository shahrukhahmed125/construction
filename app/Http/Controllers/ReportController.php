<?php

namespace App\Http\Controllers;

use App\Models\PhaseTimeline;
use App\Models\Site;
use App\Support\OperationalCharts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * Render operational reports & charts.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $filters = $validator->validated();
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : ($user->visibleSites()->modelKeys() ?: [0]);

        try {
            $delayed = PhaseTimeline::with('site')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->when($filters['site_id'] ?? null, fn ($q, $siteId) => $q->where('site_id', $siteId))
                ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('approved_end_date', '>=', $from))
                ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('approved_start_date', '<=', $to))
                ->where(function ($q): void {
                    $q->whereColumn('forecast_end_date', '>', 'approved_end_date')
                        ->orWhereColumn('actual_end_date', '>', 'approved_end_date');
                })
                ->latest('approved_start_date')
                ->get();

            return view('reports.index', [
                'sites' => $user->seesAllSites()
                    ? Site::orderBy('name')->get()
                    : $user->visibleSites(),
                'charts' => OperationalCharts::all($siteIds),
                'delayedPhases' => $delayed,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
