<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['path', 'sort_order'])]
class RoomPhoto extends Model
{
    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Foto kamar disimpan di disk publik karena memang untuk promosi.
     */
    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
