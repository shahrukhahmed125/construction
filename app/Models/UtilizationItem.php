<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilizationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'utilization_id',
        'demand_item_id',
        'head',
        'vendor',
        'date',
        'rate',
        'quantity',
        'amount',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'rate' => 'decimal:2',
            'quantity' => 'decimal:4',
            'amount' => 'decimal:2',
        ];
    }

    public function utilization(): BelongsTo
    {
        return $this->belongsTo(Utilization::class);
    }

    public function demandItem(): BelongsTo
    {
        return $this->belongsTo(DemandItem::class);
    }

    protected function rate(): Attribute
    {
        return Attribute::get(fn ($value): string => number_format((float) $value));
    }

    protected function quantity(): Attribute
    {
        return Attribute::get(fn ($value): string => number_format((float) $value, 4));
    }

    protected function amount(): Attribute
    {
        return Attribute::get(fn ($value): string => 'PKR '.number_format((float) $value));
    }
}
