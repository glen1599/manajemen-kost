<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AnnouncementResource;
use App\Models\Announcement;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AnnouncementController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::success(
            AnnouncementResource::collection(Announcement::query()->visible()->paginate(20)),
            'Daftar pengumuman berhasil diambil.',
        );
    }
}
