<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Facility;
use App\Models\Room;
use App\Services\RoomPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = Room::query()
            ->ordered()
            ->with(['coverPhoto', 'activeContract.tenant'])
            ->get();

        return view('admin.rooms.index', [
            'rooms' => $rooms,
            'counts' => collect(RoomStatus::cases())
                ->mapWithKeys(fn (RoomStatus $status) => [$status->value => $rooms->where('status', $status)->count()]),
        ]);
    }

    public function create(): View
    {
        return view('admin.rooms.create', [
            'room' => new Room(['floor' => 1]),
            'facilities' => Facility::query()->forRooms()->get(),
            'selectedFacilities' => [],
        ]);
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        $room = DB::transaction(function () use ($request) {
            $room = Room::create($request->safe()->except('facilities'));
            $room->facilities()->sync($request->validated('facilities', []));

            return $room;
        });

        return redirect()->route('admin.kamar.show', $room)
            ->with('status', "{$room->name} sudah ditambahkan. Tambahkan foto agar menarik di halaman promosi.");
    }

    public function show(Room $room): View
    {
        $room->load(['photos', 'facilities', 'contracts.tenant']);

        return view('admin.rooms.show', ['room' => $room]);
    }

    public function edit(Room $room): View
    {
        return view('admin.rooms.edit', [
            'room' => $room,
            'facilities' => Facility::query()->forRooms()->get(),
            'selectedFacilities' => $room->facilities()->pluck('facilities.id')->all(),
        ]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($request, $room) {
            $room->update($request->safe()->except('facilities'));
            $room->facilities()->sync($request->validated('facilities', []));
        });

        return redirect()->route('admin.kamar.show', $room)->with('status', 'Perubahan kamar sudah disimpan.');
    }

    public function destroy(Room $room, RoomPhotoService $photos): RedirectResponse
    {
        $decision = Gate::inspect('delete', $room);

        if ($decision->denied()) {
            return back()->with('error', $decision->message());
        }

        DB::transaction(function () use ($room, $photos) {
            $photos->deleteAllFor($room);
            $room->delete();
        });

        return redirect()->route('admin.kamar.index')->with('status', "{$room->name} sudah dihapus.");
    }
}
