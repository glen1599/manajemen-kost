<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Data penyewa, scan KTP (disk privat), dan akun portal penyewa.
 */
class TenantService
{
    /** Disk privat: berkas tidak bisa dibuka lewat URL publik. */
    public const KTP_DISK = 'local';

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $ktp = null): Tenant
    {
        $tenant = Tenant::create($data);

        if ($ktp) {
            $this->replaceKtp($tenant, $ktp);
        }

        return $tenant;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Tenant $tenant, array $data, ?UploadedFile $ktp = null): Tenant
    {
        $tenant->update($data);

        if ($ktp) {
            $this->replaceKtp($tenant, $ktp);
        }

        return $tenant;
    }

    public function replaceKtp(Tenant $tenant, UploadedFile $file): void
    {
        $oldPath = $tenant->ktp_path;

        $tenant->forceFill([
            'ktp_path' => $file->store('ktp', self::KTP_DISK),
        ])->save();

        if ($oldPath) {
            Storage::disk(self::KTP_DISK)->delete($oldPath);
        }
    }

    public function delete(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            $path = $tenant->ktp_path;
            $user = $tenant->user;

            $tenant->delete();
            $user?->delete();

            if ($path) {
                Storage::disk(self::KTP_DISK)->delete($path);
            }
        });
    }

    /**
     * Membuat akun login portal untuk penyewa.
     *
     * @return array{user: User, password: string} Kata sandi polos dikembalikan sekali untuk diberikan ke penyewa.
     *
     * @throws ValidationException
     */
    public function createPortalAccount(Tenant $tenant, string $email, ?string $password = null): array
    {
        if ($tenant->user_id) {
            throw ValidationException::withMessages([
                'email' => 'Penyewa ini sudah punya akun portal.',
            ]);
        }

        $password ??= Str::password(10, symbols: false);

        $user = DB::transaction(function () use ($tenant, $email, $password) {
            $user = User::create([
                'name' => $tenant->full_name,
                'email' => $email,
                'phone' => $tenant->phone,
                'password' => $password,
                'role' => UserRole::Penyewa,
            ]);

            $tenant->user()->associate($user)->save();

            return $user;
        });

        return ['user' => $user, 'password' => $password];
    }
}
