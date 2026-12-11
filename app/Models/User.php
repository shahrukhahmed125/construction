<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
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

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole('Administrator');
    }

    public function isHod(): bool
    {
        return $this->hasRole('HOD');
    }

    public function isProjectManager(): bool
    {
        return $this->hasRole('Project Manager');
    }

    public function isSiteManager(): bool
    {
        return $this->hasRole('Site Manager');
    }

    /**
     * Projects, sites, stage plans and phase baselines: PM primary, Admin override.
     */
    public function canManageProjects(): bool
    {
        return $this->hasRole('Administrator', 'Project Manager');
    }

    /**
     * Operational approvals (requests, demands, utilizations): HOD, Admin override.
     */
    public function canApproveOperationally(): bool
    {
        return $this->hasRole('Administrator', 'HOD');
    }

    /**
     * Daily log verification: PM primary, Admin override.
     */
    public function canVerifyDailyLogs(): bool
    {
        return $this->hasRole('Administrator', 'Project Manager');
    }

    /**
     * Daily log submission: Administrator only (field roles operate
     * demands & utilizations instead).
     */
    public function canSubmitDailyLogs(): bool
    {
        return $this->hasRole('Administrator');
    }

    /**
     * Phase actuals and forecasts: Administrator only.
     */
    public function canUpdatePhaseActuals(): bool
    {
        return $this->hasRole('Administrator');
    }

    /**
     * Approved schedule baselines may only be changed by PM/Admin.
     */
    public function canEditPhaseBaseline(): bool
    {
        return $this->canManageProjects();
    }

    /**
     * Operational submissions (requests, demands, utilizations, daily logs):
     * Administrator and Site Manager. HOD approves; PM monitors.
     */
    public function canSubmitOperational(): bool
    {
        return $this->hasRole('Administrator', 'Site Manager');
    }

    /**
     * Stage approval transitions (under_review -> approved/completed): PM, HOD, Admin.
     */
    public function canApproveStages(): bool
    {
        return $this->hasRole('Administrator', 'HOD', 'Project Manager');
    }

    public function isManagement(): bool
    {
        return $this->hasRole('Administrator', 'HOD', 'Project Manager');
    }

    /**
     * Roles that may view every site and project org-wide (HOD oversight).
     */
    public function seesAllSites(): bool
    {
        return $this->hasRole('Administrator', 'HOD');
    }

    /**
     * IDs of projects this user may access. Admin/HOD see all; PM sees
     * assigned projects plus projects they created; SM sees the parent
     * projects of their assigned sites (read-only context).
     *
     * @return array<int, int>
     */
    public function visibleProjectIds(): array
    {
        if ($this->seesAllSites()) {
            return Project::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if ($this->isProjectManager()) {
            return $this->projects()->pluck('projects.id')
                ->merge(Project::where('user_id', $this->id)->pluck('id'))
                ->map(fn ($id): int => (int) $id)
                ->unique()->values()->all();
        }

        return Site::whereIn('id', $this->authorizedSites()->pluck('sites.id')
            ->merge($this->managedSites()->pluck('sites.id'))->unique())
            ->pluck('project_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()->values()->all();
    }

    /**
     * Projects this user may access, ordered by name.
     *
     * @param  array<int, string>  $with
     * @return Collection<int, Project>
     */
    public function visibleProjects(array $with = []): Collection
    {
        $query = Project::with($with)->orderBy('name');

        if ($this->seesAllSites()) {
            return $query->get();
        }

        return $query->whereIn('projects.id', $this->visibleProjectIds() ?: [0])->get();
    }

    /**
     * Whether the user may view a project (and its read-only context).
     */
    public function canAccessProject(int $projectId): bool
    {
        if ($this->seesAllSites()) {
            return true;
        }

        return in_array($projectId, $this->visibleProjectIds(), true);
    }

    /**
     * Sites this user may access. Admin/HOD see every site; PM sees sites
     * inside their projects; SM sees authorized + directly managed sites.
     *
     * @param  array<int, string>  $with
     * @return Collection<int, Site>
     */
    public function visibleSites(array $with = ['project'])
    {
        $query = Site::with($with)->orderBy('name');

        if ($this->seesAllSites()) {
            return $query->get();
        }

        if ($this->isProjectManager()) {
            return $query->whereIn('sites.project_id', $this->visibleProjectIds() ?: [0])->get();
        }

        $ids = $this->authorizedSites()->pluck('sites.id')
            ->merge($this->managedSites()->pluck('sites.id'))
            ->unique()->values();

        return $query->whereIn('sites.id', $ids)->get();
    }

    /**
     * Whether the user may view or submit operational records for a site.
     */
    public function canAccessSite(int $siteId): bool
    {
        if ($this->seesAllSites()) {
            return true;
        }

        if ($this->isProjectManager()) {
            return Site::whereKey($siteId)
                ->whereIn('project_id', $this->visibleProjectIds() ?: [0])
                ->exists();
        }

        return $this->authorizedSites()->where('sites.id', $siteId)->exists()
            || $this->managedSites()->where('sites.id', $siteId)->exists();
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
