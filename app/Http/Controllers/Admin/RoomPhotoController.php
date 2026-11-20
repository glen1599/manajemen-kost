<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomPhotoRequest;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Services\RoomPhotoService;
use Illuminate\Http\RedirectResponse;

class RoomPhotoController extends Controller
{
    public function __construct(private RoomPhotoService $photos) {}

    public function store(RoomPhotoRequest $request, Room $room): RedirectResponse
    {
        $files = $request->file('photos', []);
        $this->photos->add($room, $files);

        return back()->with('status', count($files).' foto sudah diunggah.');
    }

    public function cover(Room $room, RoomPhoto $photo): RedirectResponse
    {
        $this->photos->makeCover($photo);

        return back()->with('status', 'Foto utama sudah diganti.');
    }

    public function destroy(Room $room, RoomPhoto $photo): RedirectResponse
    {
        $this->photos->delete($photo);

        return back()->with('status', 'Foto sudah dihapus.');
    }
}
