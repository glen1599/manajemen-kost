<?php

namespace App\Http\Controllers\Public;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Services\SettingService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(SettingService $settings, WhatsAppLinkBuilder $whatsApp): View
    {
        $rooms = Room::query()->ordered()->with(['coverPhoto', 'facilities'])->get();

        // Kolase hero: foto utama dari kamar yang tersedia lebih dulu.
        $heroPhotos = RoomPhoto::query()
            ->whereIn('id', $rooms->pluck('coverPhoto.id')->filter())
            ->with('room')
            ->get()
            ->sortBy(fn (RoomPhoto $photo) => [$photo->room->isAvailable() ? 0 : 1, $photo->room->code])
            ->take(3)
            ->values();

        return view('public.home', [
            'rooms' => $rooms,
            'availableCount' => $rooms->where('status', RoomStatus::Tersedia)->count(),
            'lowestPrice' => $rooms->min('monthly_price'),
            'heroPhotos' => $heroPhotos,
            'sharedFacilities' => Facility::query()->shared()->get(),
            'rules' => $settings->lines('aturan'),
            'whatsAppUrl' => $whatsApp->toOwner('Halo, saya melihat info '.kost('nama').' dan ingin bertanya tentang kamar yang tersedia.'),
        ]);
    }
}
