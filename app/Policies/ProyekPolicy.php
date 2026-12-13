<?php

namespace App\Policies;

use App\Models\Proyek;
use App\Models\User;

class ProyekPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('projects.view') || $user->hasPermission('projects.view_all');
    }

    public function view(User $user, Proyek $proyek): bool
    {
        return ($user->hasPermission('projects.view') || $user->hasPermission('projects.view_all'))
            && $user->canAccessProyek($proyek);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('projects.create');
    }

    public function update(User $user, Proyek $proyek): bool
    {
        return $user->hasPermission('projects.update') && $user->canAccessProyek($proyek);
    }

    public function delete(User $user, Proyek $proyek): bool
    {
        return $user->hasPermission('projects.delete') && $user->canAccessProyek($proyek);
    }
}
