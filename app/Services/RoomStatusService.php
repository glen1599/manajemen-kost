<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Models\Room;

/**
 * Menjaga kolom rooms.status selalu sesuai data kontrak dan booking:
 * terisi bila ada kontrak aktif, dipesan bila ada booking diterima, selain itu tersedia.
 *
 * Status disimpan (bukan dihitung setiap kali) agar halaman publik cukup
 * membaca satu kolom, tetapi hanya service ini yang boleh mengubahnya.
 */
class RoomStatusService
{
    public function determine(Room $room): RoomStatus
    {
        if ($room->activeContract()->exists()) {
            return RoomStatus::Terisi;
        }

        if ($room->bookings()->where('status', BookingStatus::Diterima)->exists()) {
            return RoomStatus::Dipesan;
        }

        return RoomStatus::Tersedia;
    }

    public function sync(Room $room): Room
    {
        $status = $this->determine($room);

        if ($room->status !== $status) {
            $room->forceFill(['status' => $status])->save();
        }

        return $room;
    }

    public function syncAll(): void
    {
        Room::query()->each(fn (Room $room) => $this->sync($room));
    }
}
