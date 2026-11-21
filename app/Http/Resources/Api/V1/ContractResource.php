<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Contract;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Contract
 */
class ContractResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'nomor' => $this->number,
            'kamar' => new RoomResource($this->whenLoaded('room')),
            'mulai' => $this->start_date->toDateString(),
            'berakhir' => $this->end_date->toDateString(),
            'durasi_bulan' => $this->duration_months,
            'sewa_per_bulan' => $this->monthly_rent,
            'deposit' => $this->deposit,
            'tanggal_jatuh_tempo' => $this->due_day,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
