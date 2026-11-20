<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Room;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $rooms = Room::query()->ordered()->with('activeContract.tenant')->get();
        $occupied = $rooms->where('status', RoomStatus::Terisi)->count();

        return view('admin.dashboard', [
            'rooms' => $rooms,
            'occupied' => $occupied,
            'occupancy' => $rooms->isEmpty() ? 0 : (int) round($occupied / $rooms->count() * 100),
            'endingSoon' => Contract::query()
                ->active()
                ->where('end_date', '<=', today()->addDays(30))
                ->with(['tenant', 'room'])
                ->orderBy('end_date')
                ->get(),
        ]);
    }
}
