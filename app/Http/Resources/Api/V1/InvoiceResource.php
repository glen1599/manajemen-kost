<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'nomor' => $this->number,
            'periode' => $this->periodLabel(),
            'periode_mulai' => $this->period_start->toDateString(),
            'periode_selesai' => $this->period_end->toDateString(),
            'jatuh_tempo' => $this->due_date->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'subtotal' => $this->subtotal,
            'denda' => $this->late_fee,
            'total' => $this->total,
            'dibayar_pada' => $this->paid_at?->toDateString(),
            'bisa_dibayar' => $this->acceptsPayment(),
            'kamar' => $this->whenLoaded('contract', fn () => $this->contract->relationLoaded('room') ? $this->contract->room->name : null),
            'rincian' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'pembayaran' => PaymentResource::collection($this->whenLoaded('payments')),
            'kuitansi_url' => $this->isPaid() ? route('api.v1.tagihan.kuitansi', $this->resource) : null,
        ];
    }
}
