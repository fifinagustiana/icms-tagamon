<?php

namespace App\Policies;

use App\Models\MaterialMasuk;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MaterialMasukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('logistics.inbound.view');
    }

    public function view(User $user, MaterialMasuk $materialMasuk): bool
    {
        if (! $user->hasPermission('logistics.inbound.view')) {
            return false;
        }

        if ($materialMasuk->proyek_id && ! $user->canAccessProyek($materialMasuk->proyek_id)) {
            return false;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('logistics.inbound.create');
    }

    public function update(User $user, MaterialMasuk $materialMasuk): Response
    {
        return Response::deny('Transaksi material masuk yang sudah ter-posting tidak dapat diubah. Gunakan transaksi penyesuaian atau pembalik.');
    }

    public function delete(User $user, MaterialMasuk $materialMasuk): Response
    {
        return Response::deny('Transaksi material masuk yang sudah ter-posting tidak dapat dihapus secara permanen.');
    }
}
