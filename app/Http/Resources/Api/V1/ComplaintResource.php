<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Complaint
 */
class ComplaintResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->title,
            'penjelasan' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'tanggapan' => $this->admin_note,
            'kamar' => $this->whenLoaded('room', fn () => $this->room->name),
            'ada_foto' => $this->hasPhoto(),
            'diajukan_pada' => $this->created_at->toIso8601String(),
            'diproses_pada' => $this->processed_at?->toIso8601String(),
            'selesai_pada' => $this->resolved_at?->toIso8601String(),
        ];
    }
}
