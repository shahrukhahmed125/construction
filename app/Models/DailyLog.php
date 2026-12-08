<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'user_id',
        'title',
        'work_summary',
        'report_date',
        'submitted_at',
        'worker_count',
        'supervisor_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_date' => 'date:Y-m-d',
            'worker_count' => 'integer',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MediaAttachment::class, 'daily_log_id');
    }

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }

    protected function siteCode(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->code);
    }

    protected function reportedBy(): Attribute
    {
        return Attribute::get(fn (): string => $this->user?->name ?? 'System');
    }

    protected function submittedAt(): Attribute
    {
        return Attribute::get(fn ($value): ?string => $value === null ? null : substr((string) $value, 0, 5));
    }

    protected function attachmentsCount(): Attribute
    {
        return Attribute::get(function (): int {
            if (array_key_exists('attachments_count', $this->attributes)) {
                return (int) $this->attributes['attachments_count'];
            }

            return $this->relationLoaded('attachments')
                ? $this->attachments->count()
                : $this->attachments()->count();
        });
    }
}
