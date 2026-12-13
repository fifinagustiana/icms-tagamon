<?php

namespace App\Policies;

use App\Models\MaterialKeluar;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MaterialKeluarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('logistics.outbound.view');
    }

    public function view(User $user, MaterialKeluar $materialKeluar): bool
    {
        if (! $user->hasPermission('logistics.outbound.view')) {
            return false;
        }

        return $user->canAccessProyek($materialKeluar->proyek_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('logistics.outbound.create');
    }

    public function update(User $user, MaterialKeluar $materialKeluar): Response
    {
        return Response::deny('Transaksi material keluar yang sudah ter-posting tidak dapat diubah. Gunakan transaksi pengembalian atau penyesuaian.');
    }

    public function delete(User $user, MaterialKeluar $materialKeluar): Response
    {
        return Response::deny('Transaksi material keluar yang sudah ter-posting tidak dapat dihapus secara permanen.');
    }
}
