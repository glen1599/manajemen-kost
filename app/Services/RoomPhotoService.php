<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Foto kamar disimpan di disk publik karena dipakai di halaman promosi.
 * Foto dengan urutan terkecil menjadi foto utama.
 */
class RoomPhotoService
{
    public const DISK = 'public';

    /**
     * @param  list<UploadedFile>  $files
     */
    public function add(Room $room, array $files): void
    {
        $nextOrder = (int) $room->photos()->max('sort_order') + 1;

        foreach ($files as $file) {
            $room->photos()->create([
                'path' => $file->store("kamar/{$room->code}", self::DISK),
                'sort_order' => $nextOrder++,
            ]);
        }
    }

    public function makeCover(RoomPhoto $photo): void
    {
        DB::transaction(function () use ($photo) {
            $photo->room->photos()->whereKeyNot($photo->id)->increment('sort_order');
            $photo->update(['sort_order' => 0]);
        });
    }

    public function delete(RoomPhoto $photo): void
    {
        Storage::disk(self::DISK)->delete($photo->path);
        $photo->delete();
    }

    public function deleteAllFor(Room $room): void
    {
        Storage::disk(self::DISK)->deleteDirectory("kamar/{$room->code}");
    }
}
