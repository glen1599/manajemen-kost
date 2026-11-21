<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bukti transfer tidak pernah dikirim sebagai URL publik; hanya ada tidaknya.
 *
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tagihan' => $this->whenLoaded('invoice', fn () => $this->invoice->number),
            'jumlah' => $this->amount,
            'metode' => $this->method->value,
            'metode_label' => $this->method->label(),
            'tanggal_bayar' => $this->paid_on->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'nomor_kuitansi' => $this->receipt_number,
            'alasan_ditolak' => $this->reject_reason,
            'ada_bukti' => $this->hasProof(),
            'dibuat_pada' => $this->created_at->toIso8601String(),
        ];
    }
}
