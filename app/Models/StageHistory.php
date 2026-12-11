<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'site_stage_id',
        'stage_label',
        'from_status',
        'to_status',
        'from_progress',
        'to_progress',
        'user_id',
        'actor',
        'remarks',
        'delay_days',
        'is_delay_alert',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_progress' => 'integer',
            'to_progress' => 'integer',
            'created_at' => 'datetime:Y-m-d H:i',
            'delay_days' => 'integer',
            'is_delay_alert' => 'boolean',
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

    protected function siteName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->site?->name);
    }
}
