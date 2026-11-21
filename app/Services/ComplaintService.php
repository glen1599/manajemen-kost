<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Keluhan atau permintaan perbaikan dari penyewa.
 * Alur status: diajukan → diproses → selesai.
 */
class ComplaintService
{
    public const PHOTO_DISK = 'local';

    /**
     * @throws ValidationException
     */
    public function submit(Tenant $tenant, string $title, string $description, ?UploadedFile $photo = null): Complaint
    {
        $contract = $tenant->activeContract;

        if (! $contract) {
            throw ValidationException::withMessages([
                'title' => 'Keluhan hanya bisa diajukan selama Anda masih menyewa kamar.',
            ]);
        }

        $complaint = new Complaint(['title' => $title, 'description' => $description]);
        $complaint->tenant()->associate($tenant);
        $complaint->room()->associate($contract->room_id);

        if ($photo) {
            $complaint->photo_path = $photo->store('keluhan', self::PHOTO_DISK);
        }

        $complaint->save();

        return $complaint;
    }

    public function updateStatus(Complaint $complaint, ComplaintStatus $status, ?string $note = null): Complaint
    {
        $complaint->status = $status;

        if ($note !== null && $note !== '') {
            $complaint->admin_note = $note;
        }

        if ($status !== ComplaintStatus::Diajukan) {
            $complaint->processed_at ??= now();
        }

        $complaint->resolved_at = $status === ComplaintStatus::Selesai ? ($complaint->resolved_at ?? now()) : null;

        $complaint->save();

        return $complaint;
    }
}
