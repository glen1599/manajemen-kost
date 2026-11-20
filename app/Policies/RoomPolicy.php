<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    /**
     * Kamar yang punya riwayat kontrak tidak boleh dihapus agar riwayat penghuni tidak hilang.
     */
    public function delete(User $user, Room $room): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny();
        }

        return $room->contracts()->exists()
            ? Response::deny('Kamar ini punya riwayat kontrak sehingga tidak bisa dihapus.')
            : Response::allow();
    }
}
