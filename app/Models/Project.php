<?php

namespace App\Models;

use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use GeneratesCode, HasFactory;

    protected $fillable = [
        'code',
        'name',
        'client',
        'department',
        'city',
        'district',
        'area',
        'address',
        'location',
        'start_date',
        'end_date',
        'budget',
        'expenses',
        'payments',
        'bid_security',
        'performance_guarantee',
        'insurance_guarantee',
        'advance_mobilization',
        'security',
        'stamp_duty',
        'deposit_type',
        'status',
        'description',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'budget' => 'decimal:2',
            'expenses' => 'decimal:2',
            'payments' => 'decimal:2',
            'bid_security' => 'decimal:2',
            'performance_guarantee' => 'decimal:2',
            'insurance_guarantee' => 'decimal:2',
            'advance_mobilization' => 'decimal:2',
            'security' => 'decimal:2',
            'stamp_duty' => 'decimal:2',
        ];
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignees()
    {
        return $this->belongsToMany(User::class, 'user_projects');
    }

    public function generateCode(): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $this->city), 0, 3)) ?: 'PRJ';

        return 'PRO-'.$prefix.'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    protected function progress(): Attribute
    {
        return Attribute::get(fn (): int => (int) round((float) ($this->sites_avg_progress ?? $this->sites()->avg('progress') ?? 0)));
    }

    protected function sitesCount(): Attribute
    {
        return Attribute::get(fn (): int => (int) ($this->attributes['sites_count'] ?? $this->sites()->count()));
    }

    protected function department(): Attribute
    {
        return Attribute::get(fn ($value): ?string => $value === null ? null : collect(explode('-', (string) $value))->map(fn (string $word): string => ucfirst($word))->implode('-'));
    }

    protected function depositType(): Attribute
    {
        return Attribute::get(fn ($value): ?string => $value === null ? null : ucwords($value));
    }

    protected function budgetFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->budget));
    }

    protected function expensesFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->expenses));
    }

    protected function paymentsFormatted(): Attribute
    {
        return Attribute::get(fn (): string => 'PKR '.number_format((float) $this->payments));
    }
}
