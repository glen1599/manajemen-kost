<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /**
     * Admin melihat semua keluhan; penyewa hanya keluhannya sendiri.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin() || ($user->isPenyewa() && $user->tenant?->id === $complaint->tenant_id);
    }

    /**
     * Hanya penyewa dengan kontrak aktif yang bisa mengajukan keluhan.
     */
    public function create(User $user): bool
    {
        return $user->isPenyewa() && $user->tenant?->activeContract()->exists();
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin();
    }

    public function viewPhoto(User $user, Complaint $complaint): bool
    {
        return $complaint->hasPhoto() && $this->view($user, $complaint);
    }
}
