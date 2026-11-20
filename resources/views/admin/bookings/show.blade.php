@use('App\Enums\BookingStatus')
@php
    $whatsAppUrl = app(\App\Services\WhatsAppLinkBuilder::class)->link($booking->phone, app(\App\Services\BookingService::class)->applicantMessage($booking));
@endphp

<x-layouts.admin :title="'Booking '.$booking->code">
    <x-page-header :title="$booking->name" :description="'Booking '.$booking->code.' · masuk '.$booking->created_at->translatedFormat('j F Y, H.i')" :back="route('admin.booking.index')" back-label="Semua booking">
        <x-slot:badge><x-badge :color="$booking->status->color()">{{ $booking->status->label() }}</x-badge></x-slot:badge>
        <x-slot:actions>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />Hubungi via WhatsApp</a>
        </x-slot:actions>
    </x-page-header>

    @error('booking')
        <div class="mb-6 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($booking->isDownPaymentOverdue())
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">
            <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0" />
            <p>Batas pelunasan DP ({{ $booking->dp_deadline->translatedFormat('j F Y') }}) sudah lewat. Hubungi calon penyewa atau batalkan booking agar kamar bisa ditawarkan lagi.</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Permintaan sewa</h2>
                <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-soft">Kamar</dt><dd class="mt-0.5"><a href="{{ route('admin.kamar.show', $booking->room) }}" class="font-semibold hover:text-primary">{{ $booking->room->name }}</a> <x-badge :color="$booking->room->status->color()" class="ml-1">{{ $booking->room->status->label() }}</x-badge></dd></div>
                    <div><dt class="text-ink-soft">Harga kamar</dt><dd class="num mt-0.5 font-semibold">@rupiah($booking->room->monthly_price) / bulan</dd></div>
                    <div><dt class="text-ink-soft">Rencana masuk</dt><dd class="mt-0.5 font-semibold">{{ $booking->planned_move_in->translatedFormat('l, j F Y') }}</dd></div>
                    <div><dt class="text-ink-soft">Durasi sewa</dt><dd class="mt-0.5 font-semibold">{{ $booking->duration_months }} bulan</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-ink-soft">Jadwal survei</dt>
                        <dd class="mt-0.5 font-semibold">{{ $booking->survey_at ? $booking->survey_at->translatedFormat('l, j F Y').' pukul '.$booking->survey_at->format('H.i') : 'Tidak minta survei' }}</dd>
                    </div>
                    @if ($booking->message)
                        <div class="sm:col-span-2"><dt class="text-ink-soft">Pesan</dt><dd class="mt-1 rounded-lg bg-mist px-3 py-2 whitespace-pre-line">{{ $booking->message }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Calon penyewa</h2>
                <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-soft">Nama</dt><dd class="mt-0.5 font-semibold">{{ $booking->name }}</dd></div>
                    <div><dt class="text-ink-soft">WhatsApp</dt><dd class="mt-0.5 font-semibold">{{ $booking->phone }}</dd></div>
                    <div><dt class="text-ink-soft">Email</dt><dd class="mt-0.5">{{ $booking->email ?: '–' }}</dd></div>
                    <div><dt class="text-ink-soft">Jenis kelamin</dt><dd class="mt-0.5">{{ $booking->gender ? ucfirst($booking->gender) : '–' }}</dd></div>
                    <div><dt class="text-ink-soft">Pekerjaan</dt><dd class="mt-0.5">{{ $booking->occupation ?: '–' }}</dd></div>
                </dl>
            </section>

            @if ($booking->status !== BookingStatus::Baru)
                <section class="panel p-5 text-sm">
                    <h2 class="font-bold">Tindak lanjut</h2>
                    <dl class="mt-3 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        @if ($booking->handled_at)
                            <div><dt class="text-ink-soft">Diproses</dt><dd class="mt-0.5">{{ $booking->handled_at->translatedFormat('j F Y, H.i') }} oleh {{ $booking->handler?->name ?? 'admin' }}</dd></div>
                        @endif
                        @if ($booking->dp_amount)
                            <div>
                                <dt class="text-ink-soft">Uang muka (DP)</dt>
                                <dd class="num mt-0.5 font-semibold">@rupiah($booking->dp_amount)
                                    @if ($booking->isDownPaymentPaid())
                                        <x-badge color="green" class="ml-1">dibayar {{ $booking->dp_paid_at->translatedFormat('j M') }}</x-badge>
                                    @elseif ($booking->dp_deadline)
                                        <span class="font-normal text-ink-soft">batas {{ $booking->dp_deadline->translatedFormat('j M Y') }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        @if ($booking->admin_note)
                            <div class="sm:col-span-2"><dt class="text-ink-soft">Catatan</dt><dd class="mt-0.5 whitespace-pre-line">{{ $booking->admin_note }}</dd></div>
                        @endif
                        @if ($booking->contract)
                            <div class="sm:col-span-2"><dt class="text-ink-soft">Kontrak</dt><dd class="mt-0.5"><a href="{{ route('admin.kontrak.show', $booking->contract) }}" class="font-semibold text-primary">{{ $booking->contract->number }}</a></dd></div>
                        @endif
                    </dl>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            @if ($booking->status === BookingStatus::Baru)
                <div x-data="{ panel: @js($errors->has('reason') ? 'tolak' : 'terima') }" class="space-y-4">
                    <div class="flex gap-1 rounded-[10px] bg-mist p-1 text-sm" role="tablist">
                        <button type="button" role="tab" @click="panel = 'terima'" :aria-selected="panel === 'terima'" class="flex-1 rounded-lg px-3 py-1.5 font-semibold" :class="panel === 'terima' ? 'bg-white shadow-soft' : 'text-ink-soft'">Terima</button>
                        <button type="button" role="tab" @click="panel = 'tolak'" :aria-selected="panel === 'tolak'" class="flex-1 rounded-lg px-3 py-1.5 font-semibold" :class="panel === 'tolak' ? 'bg-white shadow-soft' : 'text-ink-soft'">Tolak</button>
                    </div>

                    <form x-show="panel === 'terima'" method="POST" action="{{ route('admin.booking.terima', $booking) }}" class="panel space-y-4 p-5">
                        @csrf
                        <p class="text-sm text-ink-soft">Kamar akan ditahan (dipesan) untuk {{ $booking->name }}.</p>
                        <x-input name="dp_amount" label="Uang muka (DP)" prefix="Rp" inputmode="numeric" class="num" placeholder="opsional" help="Kosongkan bila tidak meminta DP." />
                        <x-input name="dp_deadline" label="Batas pelunasan DP" type="date" :value="today()->addDays(3)->toDateString()" />
                        <x-textarea name="admin_note" label="Catatan" rows="2" />
                        <button type="submit" class="btn btn-primary w-full">Terima booking</button>
                    </form>

                    <form x-show="panel === 'tolak'" x-cloak method="POST" action="{{ route('admin.booking.tolak', $booking) }}" class="panel space-y-4 p-5">
                        @csrf
                        <x-textarea name="reason" label="Alasan penolakan" rows="3" required help="Disimpan sebagai catatan. Sampaikan juga lewat WhatsApp." />
                        <button type="submit" class="btn w-full border-danger-line bg-white text-danger hover:bg-danger-soft">Tolak booking</button>
                    </form>
                </div>
            @elseif ($booking->status === BookingStatus::Diterima)
                <section class="panel space-y-4 p-5">
                    <h2 class="font-bold">Jadikan penyewa</h2>
                    <p class="text-sm text-ink-soft">Setelah calon penyewa siap masuk, buat data penyewa dan kontrak sewanya dari booking ini.</p>
                    <a href="{{ route('admin.booking.konversi', $booking) }}" class="btn btn-primary w-full"><x-lucide-file-plus />Buat penyewa & kontrak</a>
                </section>

                @unless ($booking->isDownPaymentPaid())
                    <form method="POST" action="{{ route('admin.booking.dp', $booking) }}" class="panel space-y-4 p-5">
                        @csrf
                        <h2 class="font-bold">Catat pembayaran DP</h2>
                        <x-input name="dp_amount" label="Jumlah" prefix="Rp" inputmode="numeric" class="num" required :value="\App\Support\Rupiah::input($booking->dp_amount)" />
                        <x-input name="dp_paid_at" label="Tanggal bayar" type="date" required :value="today()->toDateString()" />
                        <button type="submit" class="btn btn-outline w-full">Simpan pembayaran DP</button>
                    </form>
                @endunless

                <form method="POST" action="{{ route('admin.booking.batal', $booking) }}" class="panel space-y-4 p-5" x-data
                      @submit="if (! confirm('Batalkan booking ini? Kamar akan kembali tersedia.')) $event.preventDefault()">
                    @csrf
                    <h2 class="font-bold">Batalkan booking</h2>
                    <x-textarea name="reason" label="Alasan" rows="2" required />
                    <button type="submit" class="btn w-full border-danger-line bg-white text-danger hover:bg-danger-soft">Batalkan</button>
                </form>
            @elseif ($booking->contract)
                <section class="panel p-5">
                    <h2 class="font-bold">Sudah jadi kontrak</h2>
                    <p class="mt-1 text-sm text-ink-soft">{{ $booking->contract->tenant->full_name }} tercatat sebagai penyewa.</p>
                    <div class="mt-4 grid gap-2">
                        <a href="{{ route('admin.kontrak.show', $booking->contract) }}" class="btn btn-outline">Lihat kontrak</a>
                        <a href="{{ route('admin.penyewa.edit', $booking->contract->tenant) }}" class="btn btn-ghost">Lengkapi data penyewa</a>
                    </div>
                </section>
            @endif
        </aside>
    </div>
</x-layouts.admin>
