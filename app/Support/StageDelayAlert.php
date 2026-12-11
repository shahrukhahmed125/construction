<?php

namespace App\Support;

use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class StageDelayAlert
{
    /**
     * Get all overdue unacknowledged stages for a user.
     *
     * @return Collection<int, SiteStage>
     */
    public static function forUser(User $user): Collection
    {
        $siteIds = $user->seesAllSites()
            ? null
            : $user->visibleSites()->modelKeys();

        if ($siteIds !== null && empty($siteIds)) {
            return new Collection;
        }

        return SiteStage::with('site')
            ->whereNotNull('started_at')
            ->whereNotNull('planned_duration_days')
            ->whereNull('delay_acknowledged_at')
            ->where('status', '!=', 'completed')
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->get()
            ->filter(fn (SiteStage $stage): bool => $stage->is_overdue)
            ->values();
    }

    /**
     * Count of overdue unacknowledged stages for a user.
     */
    public static function count(User $user): int
    {
        return self::forUser($user)->count();
    }

    /**
     * Acknowledge a stage delay with a reason.
     */
    public static function acknowledge(SiteStage $stage, string $reason, User $user): void
    {
        $stage->update([
            'delay_reason' => $reason,
            'delay_acknowledged_at' => now(),
        ]);

        StageHistory::create([
            'site_id' => $stage->site_id,
            'site_stage_id' => $stage->id,
            'stage_label' => $stage->label,
            'from_status' => $stage->status,
            'to_status' => $stage->status,
            'from_progress' => $stage->progress,
            'to_progress' => $stage->progress,
            'user_id' => $user->id,
            'actor' => $user->name.' ('.$user->role.')',
            'remarks' => 'Delay acknowledged: '.$reason,
            'delay_days' => $stage->delay_days,
            'is_delay_alert' => true,
        ]);
    }
}
