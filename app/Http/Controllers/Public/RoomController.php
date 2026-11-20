<?php

namespace App\Http\Controllers\Public;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $onlyAvailable = $request->query('status') === 'tersedia';

        return view('public.rooms.index', [
            'rooms' => Room::query()
                ->when($onlyAvailable, fn ($query) => $query->available())
                ->ordered()
                ->with(['coverPhoto', 'facilities'])
                ->get(),
            'onlyAvailable' => $onlyAvailable,
        ]);
    }

    public function show(Room $room, WhatsAppLinkBuilder $whatsApp): View
    {
        $room->load(['photos', 'facilities']);

        $question = $room->status === RoomStatus::Tersedia
            ? "Halo, saya tertarik dengan {$room->name} di ".kost('nama').'. Apakah masih tersedia?'
            : "Halo, saya tertarik dengan {$room->name} di ".kost('nama').'. Kira-kira kapan kamar ini kosong?';

        return view('public.rooms.show', [
            'room' => $room,
            'sharedFacilities' => Facility::query()->shared()->get(),
            'otherRooms' => Room::query()->available()->whereKeyNot($room->id)->ordered()->with('coverPhoto')->limit(3)->get(),
            'whatsAppUrl' => $whatsApp->toOwner($question),
        ]);
    }
}
