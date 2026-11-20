@csrf

<div class="space-y-8">
    <fieldset class="space-y-5">
        <legend class="mb-4 text-lg font-bold">Identitas</legend>
        <x-input name="full_name" label="Nama lengkap (sesuai KTP)" :value="$tenant->full_name" required maxlength="100" autocomplete="off" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="nik" label="NIK" :value="$tenant->nik" inputmode="numeric" maxlength="16" class="num" autocomplete="off"
                     help="16 digit. Disimpan terenkripsi." />
            <x-select name="gender" label="Jenis kelamin" :value="$tenant->gender" placeholder="Pilih"
                      :options="['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan']" />
            <x-input name="phone" label="Nomor HP / WhatsApp" type="tel" :value="$tenant->phone" required placeholder="081234567890" />
            <x-input name="email" label="Email" type="email" :value="$tenant->email" placeholder="opsional" />
            <x-input name="occupation" label="Pekerjaan" :value="$tenant->occupation" placeholder="Mahasiswa, karyawan, dll." />
        </div>
        <x-textarea name="origin_address" label="Alamat asal" :value="$tenant->origin_address" rows="2" />
    </fieldset>

    <fieldset class="space-y-5 border-t border-line pt-8">
        <legend class="sr-only">Kontak darurat</legend>
        <h3 class="text-lg font-bold">Kontak darurat</h3>
        <div class="grid gap-5 sm:grid-cols-3">
            <x-input name="emergency_name" label="Nama" :value="$tenant->emergency_name" />
            <x-input name="emergency_phone" label="Nomor HP" type="tel" :value="$tenant->emergency_phone" />
            <x-input name="emergency_relation" label="Hubungan" :value="$tenant->emergency_relation" placeholder="Orang tua, saudara" />
        </div>
    </fieldset>

    <fieldset class="space-y-5 border-t border-line pt-8">
        <legend class="sr-only">Dokumen dan catatan</legend>
        <h3 class="text-lg font-bold">Dokumen</h3>
        <div>
            <x-input type="file" name="ktp" label="Foto atau scan KTP" accept="image/jpeg,image/png,application/pdf"
                     help="JPG, PNG, atau PDF, maksimal 4 MB. Disimpan di penyimpanan privat dan hanya bisa dibuka pemilik kost." />
            @if ($tenant->exists && $tenant->hasKtp())
                <p class="help flex items-center gap-1.5"><x-lucide-circle-check class="size-4 text-primary" />KTP sudah ada. Unggah berkas baru hanya jika ingin mengganti.</p>
            @endif
        </div>
        <x-textarea name="notes" label="Catatan" :value="$tenant->notes" rows="2" help="Hanya terlihat oleh pemilik kost." />
    </fieldset>
</div>

<div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
    <button type="submit" class="btn btn-primary">{{ $submit }}</button>
    <a href="{{ $cancel }}" class="btn btn-outline">Batal</a>
</div>
