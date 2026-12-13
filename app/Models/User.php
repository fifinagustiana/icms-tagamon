<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Domain\Core\Models\ProjectUser;
use App\Domain\Core\Models\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected ?array $cachedPermissionCodes = null;
    protected ?array $cachedRoleCodes = null;

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'jabatan',
        'telepon',
        'is_active',
        'last_login_at',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectUser::class, 'user_id');
    }

    public function assignedProyeks(): BelongsToMany
    {
        return $this->belongsToMany(Proyek::class, 'project_users')
            ->withPivot(['project_role', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    public function clearAccessCache(): void
    {
        $this->cachedPermissionCodes = null;
        $this->cachedRoleCodes = null;
    }

    public function roleCodes(): array
    {
        if ($this->cachedRoleCodes === null) {
            $this->cachedRoleCodes = $this->roles()->pluck('code')->all();
        }

        return $this->cachedRoleCodes;
    }

    public function hasRole(string|array $roles): bool
    {
        $targets = (array) $roles;

        return count(array_intersect($this->roleCodes(), $targets)) > 0;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function permissionCodes(): array
    {
        if ($this->cachedPermissionCodes === null) {
            $this->cachedPermissionCodes = $this->roles()
                ->with('permissions:id,code')
                ->get()
                ->flatMap(fn (Role $role) => $role->permissions->pluck('code'))
                ->unique()
                ->values()
                ->all();
        }

        return $this->cachedPermissionCodes;
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permissionCode, $this->permissionCodes(), true);
    }

    public function hasGlobalProjectAccess(): bool
    {
        return $this->isSuperAdmin()
            || $this->hasRole(Role::PROJECT_DIRECTOR)
            || $this->hasPermission('projects.view_all');
    }

    public function canAccessProyek(int|Proyek $proyek): bool
    {
        if ($this->hasGlobalProjectAccess()) {
            return true;
        }

        $proyekId = $proyek instanceof Proyek ? $proyek->id : $proyek;

        return $this->projectMemberships()
            ->where('proyek_id', $proyekId)
            ->where('is_active', true)
            ->exists();
    }

    public function accessibleProyekIds(): ?array
    {
        if ($this->hasGlobalProjectAccess()) {
            return null;
        }

        return $this->projectMemberships()
            ->where('is_active', true)
            ->pluck('proyek_id')
            ->all();
    }
}
