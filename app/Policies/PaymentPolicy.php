<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Bukti transfer hanya bisa dibuka admin atau penyewa yang mengunggahnya.
     */
    public function viewProof(User $user, Payment $payment): bool
    {
        if (! $payment->hasProof()) {
            return false;
        }

        return $user->isAdmin() || $payment->submitted_by === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
