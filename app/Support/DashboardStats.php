<?php

namespace App\Support;

use App\Models\Demand;
use App\Models\PhaseTimeline;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\Utilization;

/**
 * KPI summary metrics for the executive dashboard.
 */
class DashboardStats
{
    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $approvedDemandTotal = (float) Demand::whereIn('status', ['approved', 'closed'])->sum('approved_amount');
        $fallbackDemandTotal = (float) Demand::whereIn('status', ['approved', 'closed'])->whereNull('approved_amount')->sum('amount');
        $demandBase = $approvedDemandTotal + $fallbackDemandTotal;

        $utilizedTotal = (float) Utilization::where('status', 'approved')->sum('total_amount');

        return [
            'total_projects' => Project::count(),
            'total_sites' => Site::count(),
            'active_sites' => Site::where('status', 'active')->count(),
            'avg_completion' => (int) round((float) Site::avg('progress')),
            'delayed_phases' => PhaseTimeline::where(function ($q): void {
                $q->whereColumn('forecast_end_date', '>', 'approved_end_date')
                    ->orWhereColumn('actual_end_date', '>', 'approved_end_date');
            })->count(),
            'pending_requests' => SiteRequest::where('status', 'pending')->count(),
            'budget_formatted' => 'PKR '.number_format((float) Project::sum('budget')),
            'expense_formatted' => 'PKR '.number_format((float) Project::sum('expenses')),
            'demands_total_formatted' => 'PKR '.number_format($demandBase),
            'demands_count' => Demand::count(),
            'pending_demands' => Demand::where('status', 'pending')->count(),
            'utilizations_total_formatted' => 'PKR '.number_format($utilizedTotal),
            'utilization_rate' => $demandBase > 0 ? round(($utilizedTotal / $demandBase) * 100, 1) : 0,
        ];
    }
}
