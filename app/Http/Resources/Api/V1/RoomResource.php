<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Room
 */
class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'kode' => $this->code,
            'nama' => $this->name,
            'lantai' => $this->floor,
            'ukuran' => $this->size,
            'harga_per_bulan' => $this->monthly_price,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'deskripsi' => $this->description,
            'foto_utama' => $this->whenLoaded('coverPhoto', fn () => $this->coverPhoto?->url()),
            'foto' => $this->whenLoaded('photos', fn () => $this->photos->map->url()->values()),
            'fasilitas' => $this->whenLoaded('facilities', fn () => $this->facilities->pluck('name')->values()),
            'url' => route('kamar.show', $this->resource),
        ];
    }
}
