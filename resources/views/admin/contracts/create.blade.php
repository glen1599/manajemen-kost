@php
    $roomPrices = $rooms->mapWithKeys(fn ($room) => [$room->id => $room->monthly_price]);
@endphp

<x-layouts.admin title="Buat kontrak">
    <x-page-header title="Buat kontrak sewa" :back="route('admin.kontrak.index')" back-label="Semua kontrak" />

    @if ($tenants->isEmpty() || $rooms->isEmpty())
        <x-empty-state icon="file-text" :title="$rooms->isEmpty() ? 'Tidak ada kamar yang tersedia' : 'Semua penyewa sudah punya kontrak aktif'">
            @if ($rooms->isEmpty())
                Akhiri kontrak lama atau tambah kamar terlebih dahulu.
            @else
                <a href="{{ route('admin.penyewa.create') }}" class="font-semibold text-primary">Tambah penyewa baru</a> terlebih dahulu.
            @endif
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('admin.kontrak.store') }}" class="panel max-w-3xl p-5 sm:p-8"
              x-data="contractForm(@js($roomPrices), @js(old('room_id', $selectedRoom)), @js(old('start_date', today()->toDateString())), @js((int) old('duration_months', 12)), @js($maxDueDay))">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="tenant_id" label="Penyewa" :value="$selectedTenant" placeholder="Pilih penyewa" required
                          :options="$tenants->mapWithKeys(fn ($tenant) => [$tenant->id => $tenant->full_name.' ('.$tenant->phone.')'])" />
                <x-select name="room_id" label="Kamar" :value="$selectedRoom" placeholder="Pilih kamar tersedia" required
                          x-model="roomId" x-on:change="fillRent()"
                          :options="$rooms->mapWithKeys(fn ($room) => [$room->id => $room->name.' · '.\App\Support\Rupiah::format($room->monthly_price)])" />
                <x-input name="start_date" label="Tanggal mulai" type="date" required x-model="startDate" />
                <x-select name="duration_months" label="Durasi sewa" required x-model.number="months"
                          :options="[1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan', 24 => '24 bulan']" :value="old('duration_months', 12)" />
            </div>

            <p class="mt-4 rounded-lg bg-mist px-4 py-3 text-sm" x-show="endDateLabel" x-cloak>
                Kontrak berakhir <strong x-text="endDateLabel"></strong>. Tagihan jatuh tempo setiap tanggal <strong x-text="dueDay"></strong>.
            </p>

            <div class="mt-6 grid gap-5 border-t border-line pt-6 sm:grid-cols-3">
                <x-input name="monthly_rent" label="Sewa per bulan" prefix="Rp" inputmode="numeric" class="num" required x-ref="rent"
                         :value="old('monthly_rent')" />
                <x-input name="deposit" label="Deposit (jaminan)" prefix="Rp" inputmode="numeric" class="num" :value="old('deposit', '0')"
                         help="Dikembalikan saat keluar." />
                <x-input name="due_day" label="Tanggal jatuh tempo" type="number" min="1" :max="$maxDueDay" x-model.number="dueDay"
                         :help="'1–'.$maxDueDay.'. Bawaan: tanggal mulai sewa.'" />
            </div>

            <div class="mt-5">
                <x-textarea name="notes" label="Catatan" rows="2" />
            </div>

            <div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
                <button type="submit" class="btn btn-primary">Simpan kontrak</button>
                <a href="{{ route('admin.kontrak.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>

        <script>
            function contractForm(prices, roomId, startDate, months, maxDueDay) {
                return {
                    prices, roomId: roomId ? String(roomId) : '', startDate, months, dueDay: null,
                    init() {
                        this.dueDay = @js(old('due_day')) || this.defaultDueDay();
                        if (! this.$refs.rent.value) this.fillRent();
                        this.$watch('startDate', () => this.dueDay = this.defaultDueDay());
                    },
                    fillRent() {
                        const price = this.prices[this.roomId];
                        if (price !== undefined) this.$refs.rent.value = new Intl.NumberFormat('id-ID').format(price);
                    },
                    defaultDueDay() {
                        const day = this.startDate ? Number(this.startDate.split('-')[2]) : 1;
                        return Math.min(day, maxDueDay);
                    },
                    get endDateLabel() {
                        if (! this.startDate || ! this.months) return '';
                        const [y, m, d] = this.startDate.split('-').map(Number);
                        const target = new Date(y, m - 1 + this.months, 1);
                        const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
                        target.setDate(Math.min(d, lastDay));
                        target.setDate(target.getDate() - 1);
                        return target.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
                    },
                };
            }
        </script>
    @endif
</x-layouts.admin>
