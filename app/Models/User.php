<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'Administrator',
        'HOD',
        'Project Manager',
        'Site Manager',
        'Site Supervisor',
        'Site Staff',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'erp_user_id',
        'phone',
        'title',
        'department',
        'gender',
        'city',
        'postal_code',
        'address',
        'about',
        'avatar',
        'role',
        'status',
        'edit_permission',
        'delete_permission',
        'is_protected',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'avatar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'edit_permission' => 'boolean',
            'delete_permission' => 'boolean',
            'is_protected' => 'boolean',
        ];
    }

    /**
     * Persist the auto-generated Central ERP user identifier.
     */
    public function assignErpUserId(): void
    {
        $this->erp_user_id = 'ERP-USR-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
        $this->save();
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'user_projects');
    }

    public function authorizedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'user_sites');
    }

    public function managedSites(): HasMany
    {
        return $this->hasMany(Site::class, 'manager_id');
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    protected function projectIds(): Attribute
    {
        return Attribute::get(function (): array {
            $projects = $this->relationLoaded('projects') ? $this->projects : $this->projects()->get(['projects.id']);

            return $projects->pluck('id')->map(fn ($id): int => (int) $id)->all();
        });
    }

    protected function siteIds(): Attribute
    {
        return Attribute::get(function (): array {
            $sites = $this->relationLoaded('authorizedSites') ? $this->authorizedSites : $this->authorizedSites()->get(['sites.id']);

            return $sites->pluck('id')->map(fn ($id): int => (int) $id)->all();
        });
    }

    protected function sites(): Attribute
    {
        return Attribute::get(function (): array {
            $sites = $this->relationLoaded('authorizedSites') ? $this->authorizedSites : $this->authorizedSites()->get(['sites.code']);

            if ($sites->isEmpty()) {
                return [];
            }

            static $totalSites = null;
            $totalSites ??= Site::count();

            if ($totalSites > 0 && $sites->count() >= $totalSites) {
                return ['All Assigned Projects'];
            }

            return $sites->pluck('code')->all();
        });
    }

    protected function isCurrent(): Attribute
    {
        return Attribute::get(fn (): bool => $this->exists && auth()->id() === $this->id);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar);
    }
}
