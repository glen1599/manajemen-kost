<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'kode' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'keterangan' => $this->status->publicMessage(),
            'kamar' => new RoomResource($this->whenLoaded('room')),
            'nama' => $this->name,
            'rencana_masuk' => $this->planned_move_in->toDateString(),
            'durasi_bulan' => $this->duration_months,
            'jadwal_survei' => $this->survey_at?->toIso8601String(),
            'uang_muka' => $this->dp_amount,
            'batas_pelunasan' => $this->dp_deadline?->toDateString(),
            'uang_muka_dibayar' => $this->isDownPaymentPaid(),
            'dibuat_pada' => $this->created_at->toIso8601String(),
        ];
    }
}
