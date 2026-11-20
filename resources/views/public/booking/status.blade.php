@use('App\Enums\BookingStatus')

<x-layouts.public :title="'Status booking '.$booking->code">
    @push('head')<meta name="robots" content="noindex">@endpush
    <div class="mx-auto max-w-2xl px-4 pt-10 pb-20 sm:px-6 sm:pt-14">
        <div class="panel overflow-hidden">
            <div @class([
                'px-6 py-8 sm:px-8',
                'bg-primary-soft' => in_array($booking->status, [BookingStatus::Diterima, BookingStatus::Dikonversi], true),
                'bg-warn-soft' => $booking->status === BookingStatus::Baru,
                'bg-mist' => in_array($booking->status, [BookingStatus::Ditolak, BookingStatus::Batal], true),
            ])>
                <x-badge :color="$booking->status->color()" class="bg-white!">{{ $booking->status->label() }}</x-badge>
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    @if ($booking->status === BookingStatus::Baru && $booking->created_at->gt(now()->subMinutes(10)))
                        Booking terkirim, terima kasih {{ $booking->name }}
                    @else
                        Booking {{ $booking->name }}
                    @endif
                </h1>
                <p class="mt-2 text-ink-soft">{{ $booking->status->publicMessage() }}</p>
            </div>

            <div class="px-6 py-6 sm:px-8">
                <p class="text-sm text-ink-soft">Kode booking</p>
                <p class="num mt-1 text-3xl font-extrabold tracking-wide">{{ $booking->code }}</p>
                <p class="mt-1 text-sm text-ink-soft">Simpan kode ini. Bersama nomor WhatsApp Anda, kode ini dipakai untuk <a href="{{ route('booking.cek') }}" class="font-semibold text-primary">mengecek status</a>.</p>

                <dl class="mt-6 grid gap-4 border-t border-line pt-6 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-soft">Kamar</dt><dd class="mt-0.5 font-semibold">{{ $booking->room->name }} · @rupiah($booking->room->monthly_price)/bulan</dd></div>
                    <div><dt class="text-ink-soft">Rencana masuk</dt><dd class="mt-0.5 font-semibold">{{ $booking->planned_move_in->translatedFormat('j F Y') }}, {{ $booking->duration_months }} bulan</dd></div>
                    @if ($booking->survey_at)
                        <div><dt class="text-ink-soft">Jadwal survei yang diminta</dt><dd class="mt-0.5 font-semibold">{{ $booking->survey_at->translatedFormat('l, j F Y') }} pukul {{ $booking->survey_at->format('H.i') }}</dd></div>
                    @endif
                    @if ($booking->status === BookingStatus::Diterima && $booking->dp_amount && ! $booking->isDownPaymentPaid())
                        <div>
                            <dt class="text-ink-soft">Uang muka (DP)</dt>
                            <dd class="num mt-0.5 font-semibold">@rupiah($booking->dp_amount)@if ($booking->dp_deadline), paling lambat {{ $booking->dp_deadline->translatedFormat('j F Y') }}@endif</dd>
                        </div>
                    @endif
                </dl>

                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn btn-primary mt-8 w-full sm:w-auto"><x-lucide-message-circle />Hubungi pemilik via WhatsApp</a>
            </div>
        </div>
    </div>
</x-layouts.public>
