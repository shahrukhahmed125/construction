<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class PhaseTimeline extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'site_stage_id',
        'phase_name',
        'approved_start_date',
        'approved_end_date',
        'actual_start_date',
        'actual_end_date',
        'forecast_end_date',
        'progress',
        'variance_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_start_date' => 'date:Y-m-d',
            'approved_end_date' => 'date:Y-m-d',
            'actual_start_date' => 'date:Y-m-d',
            'actual_end_date' => 'date:Y-m-d',
            'forecast_end_date' => 'date:Y-m-d',
            'progress' => 'integer',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function siteStage(): BelongsTo
    {
        return $this->belongsTo(SiteStage::class);
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function delayDays(): Attribute
    {
        return Attribute::get(function (): int {
            $end = $this->actual_end_date ?? $this->forecast_end_date;

            if ($end === null || $this->approved_end_date === null) {
                return 0;
            }

            $approvedEnd = Carbon::parse($this->approved_end_date);
            $effectiveEnd = Carbon::parse($end);

            return (int) round($approvedEnd->diffInDays($effectiveEnd, false));
        });
    }

    protected function status(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->progress >= 100 || $this->actual_end_date !== null) {
                return 'completed';
            }

            return $this->delay_days > 0 ? 'delayed' : 'on-track';
        });
    }

    protected function approvedLeft(): Attribute
    {
        return Attribute::get(fn (): float => $this->barMetrics()['approved_left']);
    }

    protected function approvedWidth(): Attribute
    {
        return Attribute::get(fn (): float => $this->barMetrics()['approved_width']);
    }

    protected function actualLeft(): Attribute
    {
        return Attribute::get(fn (): float => $this->barMetrics()['actual_left']);
    }

    protected function actualWidth(): Attribute
    {
        return Attribute::get(fn (): float => $this->barMetrics()['actual_width']);
    }

    /**
     * @return array{approved_left: float, approved_width: float, actual_left: float, actual_width: float}
     */
    private function barMetrics(): array
    {
        [$rangeStart, $rangeEnd] = self::displayRange();
        $totalDays = max(1, $rangeStart->diffInDays($rangeEnd));

        $pct = static function (string $date) use ($rangeStart, $totalDays): float {
            $offset = $rangeStart->diffInDays(Carbon::parse($date), false);

            return max(0.0, min(100.0, round(((float) $offset / $totalDays) * 100, 2)));
        };

        $span = static function (string $start, string $end) use ($totalDays): float {
            $days = Carbon::parse($start)->diffInDays(Carbon::parse($end));

            return max(1.0, min(100.0, round(($days / $totalDays) * 100, 2)));
        };

        $approvedStart = $this->approved_start_date !== null ? Carbon::parse($this->approved_start_date) : null;
        $approvedEnd = $this->approved_end_date !== null ? Carbon::parse($this->approved_end_date) : null;
        $actualStart = Carbon::parse($this->actual_start_date ?? $this->approved_start_date ?? $this->forecast_end_date ?? now()->toDateString());
        $actualEnd = Carbon::parse($this->actual_end_date ?? $this->forecast_end_date ?? $this->approved_end_date ?? $actualStart->toDateString());

        if ($approvedStart === null || $approvedEnd === null) {
            $approvedLeft = $pct($actualStart->toDateString());
            $approvedWidth = $span($actualStart->toDateString(), $actualEnd->toDateString());
        } else {
            $approvedLeft = $pct($approvedStart->toDateString());
            $approvedWidth = $span($approvedStart->toDateString(), $approvedEnd->toDateString());
        }

        return [
            'approved_left' => $approvedLeft,
            'approved_width' => $approvedWidth,
            'actual_left' => $pct($actualStart->toDateString()),
            'actual_width' => $span($actualStart->toDateString(), $actualEnd->toDateString()),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function displayRange(): array
    {
        static $range = null;

        if ($range === null) {
            $rows = static::query()
                ->selectRaw('MIN(COALESCE(approved_start_date, actual_start_date)) as min_start, MAX(COALESCE(approved_end_date, actual_end_date, forecast_end_date)) as max_end')
                ->first();

            $range = [
                Carbon::parse($rows->min_start ?? now()->toDateString()),
                Carbon::parse($rows->max_end ?? now()->toDateString()),
            ];

            if ($range[0]->equalTo($range[1])) {
                $range[1]->addDay();
            }
        }

        return $range;
    }
}
