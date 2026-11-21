<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto keluhan dari disk privat: hanya admin dan penyewa pengaju yang boleh melihat.
 */
class ComplaintPhotoController extends Controller
{
    public function __invoke(Complaint $complaint): StreamedResponse
    {
        Gate::authorize('viewPhoto', $complaint);

        $disk = Storage::disk(ComplaintService::PHOTO_DISK);
        abort_unless($disk->exists($complaint->photo_path), 404);

        return $disk->response($complaint->photo_path, null, ['Cache-Control' => 'private, no-store']);
    }
}
