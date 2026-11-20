<x-layouts.admin title="Jadikan penyewa">
    <x-page-header :title="'Jadikan '.$booking->name.' penyewa'" :description="$booking->room->name.' · booking '.$booking->code" :back="route('admin.booking.show', $booking)" back-label="Kembali ke booking" />

    <form method="POST" action="{{ route('admin.booking.konversi.store', $booking) }}" class="panel max-w-3xl p-5 sm:p-8">
        @csrf
        @error('room_id')<div class="mb-5 rounded-lg bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div>@enderror
        @error('tenant_id')<div class="mb-5 rounded-lg bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div>@enderror

        <section>
            <h2 class="text-lg font-bold">Data penyewa</h2>
            <p class="mt-1 text-sm text-ink-soft">Nama, nomor WhatsApp, email, jenis kelamin, dan pekerjaan diambil dari booking. Kontak darurat dan scan KTP bisa dilengkapi setelahnya.</p>
            <dl class="mt-4 grid gap-3 rounded-lg bg-mist p-4 text-sm sm:grid-cols-2">
                <div><dt class="text-ink-soft">Nama</dt><dd class="font-semibold">{{ $booking->name }}</dd></div>
                <div><dt class="text-ink-soft">WhatsApp</dt><dd class="font-semibold">{{ $booking->phone }}</dd></div>
            </dl>
            <div class="mt-5 max-w-sm">
                <x-input name="nik" label="NIK" inputmode="numeric" maxlength="16" class="num" help="Opsional, 16 digit." />
            </div>
        </section>

        <section class="mt-8 border-t border-line pt-8">
            <h2 class="text-lg font-bold">Kontrak sewa</h2>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <x-input name="start_date" label="Tanggal mulai" type="date" required :value="$defaults['start_date']" />
                <x-select name="duration_months" label="Durasi sewa" :value="$defaults['duration_months']"
                          :options="[1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan', 24 => '24 bulan']" />
                <x-input name="monthly_rent" label="Sewa per bulan" prefix="Rp" inputmode="numeric" class="num" required :value="\App\Support\Rupiah::input($defaults['monthly_rent'])" />
                <x-input name="deposit" label="Deposit (jaminan)" prefix="Rp" inputmode="numeric" class="num" value="0" />
                <x-input name="due_day" label="Tanggal jatuh tempo" type="number" min="1" :max="$maxDueDay" :value="$defaults['due_day']" :help="'1–'.$maxDueDay" />
            </div>
            @if ($booking->isDownPaymentPaid())
                <p class="mt-4 rounded-lg bg-primary-soft px-4 py-3 text-sm text-primary">DP @rupiah($booking->dp_amount) sudah dibayar dan akan dicatat di kontrak.</p>
            @endif
        </section>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" class="btn btn-primary">Simpan penyewa & kontrak</button>
            <a href="{{ route('admin.booking.show', $booking) }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
</x-layouts.admin>
