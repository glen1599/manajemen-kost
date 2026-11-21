<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RoomResource;
use App\Models\Room;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Daftar dan detail kamar (publik, tanpa token).
 */
class RoomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(RoomStatus::class)]]);

        $rooms = Room::query()
            ->when($request->enum('status', RoomStatus::class), fn ($query, $status) => $query->where('status', $status))
            ->ordered()
            ->with(['coverPhoto', 'facilities'])
            ->get();

        return ApiResponse::success(
            RoomResource::collection($rooms),
            'Daftar kamar berhasil diambil.',
            meta: [
                'total' => $rooms->count(),
                'tersedia' => Room::query()->available()->count(),
            ],
        );
    }

    public function show(Room $room): JsonResponse
    {
        return ApiResponse::success(new RoomResource($room->load(['photos', 'facilities', 'coverPhoto'])), 'Detail kamar berhasil diambil.');
    }
}
