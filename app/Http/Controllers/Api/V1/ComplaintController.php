<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ComplaintRequest;
use App\Http\Resources\Api\V1\ComplaintResource;
use App\Models\Complaint;
use App\Services\ComplaintService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Keluhan milik penyewa yang sedang login.
 */
class ComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $complaints = Complaint::query()
            ->where('tenant_id', $request->user()->tenant?->id)
            ->with('room')
            ->latest()
            ->paginate(20);

        return ApiResponse::success(ComplaintResource::collection($complaints), 'Daftar keluhan berhasil diambil.');
    }

    public function store(ComplaintRequest $request, ComplaintService $complaints): JsonResponse
    {
        $complaint = $complaints->submit(
            $request->user()->tenant,
            $request->validated('judul'),
            $request->validated('penjelasan'),
            $request->file('foto'),
        );

        return ApiResponse::success(new ComplaintResource($complaint->load('room')), 'Keluhan terkirim.', 201);
    }

    public function show(Complaint $complaint): JsonResponse
    {
        Gate::authorize('view', $complaint);

        return ApiResponse::success(new ComplaintResource($complaint->load('room')), 'Detail keluhan berhasil diambil.');
    }
}
