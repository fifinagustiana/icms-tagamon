<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\ProjectUser;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccessControlService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function syncUserRoles(User $user, array $roleIds, ?User $actor = null): void
    {
        $oldRoles = $user->roles()->pluck('roles.id')->all();

        DB::transaction(function () use ($user, $roleIds, $oldRoles, $actor) {
            $user->roles()->sync($roleIds);
            $user->clearAccessCache();

            $this->auditService->log(
                'user.roles_synced',
                $user,
                ['role_ids' => $oldRoles],
                ['role_ids' => array_values($roleIds)],
                null,
                $actor
            );
        });
    }

    public function assignUserToProject(
        User $user,
        Proyek $proyek,
        string $projectRole,
        bool $isActive = true,
        ?User $actor = null
    ): ProjectUser {
        return DB::transaction(function () use ($user, $proyek, $projectRole, $isActive, $actor) {
            $membership = ProjectUser::updateOrCreate(
                ['proyek_id' => $proyek->id, 'user_id' => $user->id],
                [
                    'project_role' => $projectRole,
                    'is_active'    => $isActive,
                    'assigned_by'  => $actor?->id,
                ]
            );

            $this->auditService->log(
                'project_user.assigned',
                $membership,
                null,
                [
                    'proyek_id'    => $proyek->id,
                    'user_id'      => $user->id,
                    'project_role' => $projectRole,
                    'is_active'    => $isActive,
                ],
                $proyek->id,
                $actor
            );

            return $membership;
        });
    }

    public function removeUserFromProject(User $user, Proyek $proyek, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $proyek, $actor) {
            $membership = ProjectUser::where('proyek_id', $proyek->id)
                ->where('user_id', $user->id)
                ->first();

            if (! $membership) {
                return;
            }

            $old = $membership->only(['proyek_id', 'user_id', 'project_role', 'is_active']);
            $membership->delete();

            $this->auditService->log(
                'project_user.removed',
                $proyek,
                $old,
                null,
                $proyek->id,
                $actor
            );
        });
    }

    public function scopeProyeksQuery(Builder $query, User $user, string $column = 'id'): Builder
    {
        $ids = $user->accessibleProyekIds();
        if ($ids === null) {
            return $query;
        }

        return $query->whereIn($column, $ids);
    }
}
