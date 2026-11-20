<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin();
    }

    /**
     * Scan KTP hanya boleh dilihat pemilik kost, termasuk tidak oleh penyewa itu sendiri.
     */
    public function viewKtp(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin() && $tenant->hasKtp();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Tenant $tenant): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny();
        }

        return $tenant->contracts()->exists()
            ? Response::deny('Penyewa ini punya riwayat kontrak sehingga tidak bisa dihapus.')
            : Response::allow();
    }
}
