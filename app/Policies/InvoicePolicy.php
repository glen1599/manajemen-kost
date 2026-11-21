<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Admin melihat semua tagihan; penyewa hanya tagihan dari kontraknya sendiri.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() || $this->owns($user, $invoice);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && ! $invoice->isPaid();
    }

    /**
     * Penyewa mengunggah bukti bayar untuk tagihannya sendiri yang belum lunas.
     */
    public function pay(User $user, Invoice $invoice): bool
    {
        return $this->owns($user, $invoice) && $invoice->acceptsPayment();
    }

    public function downloadReceipt(User $user, Invoice $invoice): bool
    {
        return $invoice->isPaid() && ($user->isAdmin() || $this->owns($user, $invoice));
    }

    private function owns(User $user, Invoice $invoice): bool
    {
        if (! $user->isPenyewa()) {
            return false;
        }

        $tenantId = $user->tenant?->id;

        return $tenantId !== null && $invoice->contract()->where('tenant_id', $tenantId)->exists();
    }
}
