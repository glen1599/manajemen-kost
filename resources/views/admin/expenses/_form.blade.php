@csrf

<div class="space-y-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-select name="category" label="Kategori" :value="$expense->category?->value" placeholder="Pilih kategori" required
                  :options="\App\Enums\ExpenseCategory::options()" />
        <x-input name="spent_on" label="Tanggal" type="date" required :value="$expense->spent_on?->toDateString()" :max="today()->toDateString()" />
    </div>
    <x-input name="description" label="Keterangan" required maxlength="255" :value="$expense->description" placeholder="Token listrik area bersama, servis pompa air, dll." />
    <x-input name="amount" label="Jumlah" prefix="Rp" inputmode="numeric" class="num" required :value="\App\Support\Rupiah::input($expense->amount)" />
    <div>
        <x-input type="file" name="receipt" label="Foto nota (opsional)" accept="image/jpeg,image/png,image/webp,application/pdf"
                 help="JPG, PNG, WebP, atau PDF, maksimal 4 MB. Disimpan privat." />
        @if ($expense->exists && $expense->hasReceipt())
            <p class="help"><a href="{{ route('admin.pengeluaran.nota', $expense) }}" target="_blank" rel="noopener" class="font-semibold text-primary">Lihat nota saat ini</a>. Unggah berkas baru hanya jika ingin mengganti.</p>
        @endif
    </div>
</div>

<div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
    <button type="submit" class="btn btn-primary">{{ $submit }}</button>
    <a href="{{ route('admin.pengeluaran.index') }}" class="btn btn-outline">Batal</a>
</div>
