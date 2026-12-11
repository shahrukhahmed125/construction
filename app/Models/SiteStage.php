<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SiteStage extends Model
{
    use HasFactory;

    public const STAGES = [
        '2d_design' => ['label' => '2D Design', 'order' => 1],
        '3d_design' => ['label' => '3D Design', 'order' => 2],
        'boq' => ['label' => 'Bill of Quantities (BOQ)', 'order' => 3],
        'construction' => ['label' => 'Construction', 'order' => 4],
    ];

    /**
     * Lifecycle stages configured in System Settings (falls back to STAGES).
     *
     * @return array<string, array{label: string, order: int}>
     */
    public static function configuredStages(): array
    {
        $items = Setting::get('stages.items', []);

        if (! is_array($items) || $items === []) {
            return static::STAGES;
        }

        $stages = [];
        $order = 1;

        foreach ($items as $item) {
            if (is_array($item)) {
                $label = trim((string) ($item['label'] ?? ''));
                $key = trim((string) ($item['key'] ?? '')) ?: Str::slug($label, '_');
            } else {
                $label = trim((string) $item);
                $key = Str::slug($label, '_');
            }

            if ($label === '' || $key === '') {
                continue;
            }

            $stages[$key] = ['label' => $label, 'order' => $order++];
        }

        return $stages !== [] ? $stages : static::STAGES;
    }

    protected $fillable = [
        'site_id',
        'stage',
        'label',
        'stage_order',
        'status',
        'progress',
        'completed_at',
        'planned_duration_days',
        'started_at',
        'planned_end_date',
        'delay_reason',
        'delay_acknowledged_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'completed_at' => 'date:Y-m-d',
            'planned_duration_days' => 'integer',
            'started_at' => 'date:Y-m-d',
            'planned_end_date' => 'date:Y-m-d',
            'delay_acknowledged_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    protected function dateLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->completed_at !== null) {
                return Carbon::parse($this->completed_at)->format('M d');
            }

            return match ($this->status) {
                'approved' => 'Approved',
                'under_review' => 'In Review',
                'in_progress' => 'Ongoing',
                'on_hold' => 'On Hold',
                'completed' => 'Done',
                default => 'Pending',
            };
        });
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(StageHistory::class);
    }

    protected function elapsedDays(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->started_at === null) {
                return 0;
            }

            return (int) Carbon::parse($this->started_at)->diffInDays(now());
        });
    }

    protected function isOverdue(): Attribute
    {
        return Attribute::get(function (): bool {
            if ($this->planned_duration_days === null || $this->started_at === null) {
                return false;
            }

            if ($this->status === 'completed' || $this->delay_acknowledged_at !== null) {
                return false;
            }

            return $this->elapsed_days > $this->planned_duration_days;
        });
    }

    protected function delayDays(): Attribute
    {
        return Attribute::get(function (): int {
            if (! $this->is_overdue) {
                return 0;
            }

            return $this->elapsed_days - $this->planned_duration_days;
        });
    }
}
