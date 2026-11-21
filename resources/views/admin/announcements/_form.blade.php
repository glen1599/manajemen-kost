@csrf

<div class="space-y-5">
    <x-input name="title" label="Judul" required maxlength="120" :value="$announcement->title" placeholder="Pemadaman air hari Sabtu" />
    <x-textarea name="body" label="Isi pengumuman" rows="7" required :value="$announcement->body" />

    <div class="space-y-3 border-t border-line pt-5 text-sm">
        <label class="flex items-center gap-3">
            <input type="hidden" name="publish" value="0">
            <input type="checkbox" name="publish" value="1" class="size-4 accent-primary" @checked(old('publish', $announcement->exists ? $announcement->isPublished() : true))>
            <span><strong>Terbitkan</strong> <span class="text-ink-soft">· langsung terlihat di portal penyewa. Kosongkan untuk menyimpan sebagai draf.</span></span>
        </label>
        <label class="flex items-center gap-3">
            <input type="hidden" name="is_pinned" value="0">
            <input type="checkbox" name="is_pinned" value="1" class="size-4 accent-primary" @checked(old('is_pinned', $announcement->is_pinned))>
            <span><strong>Sematkan</strong> <span class="text-ink-soft">· selalu tampil paling atas.</span></span>
        </label>
    </div>
</div>

<div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
    <button type="submit" class="btn btn-primary">{{ $submit }}</button>
    <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-outline">Batal</a>
</div>
