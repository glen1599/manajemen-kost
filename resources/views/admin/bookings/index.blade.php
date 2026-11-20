<x-layouts.admin title="Booking">
    <x-page-header title="Booking" description="Permintaan sewa dan survei dari halaman promosi." />

    <nav class="mb-5 inline-flex max-w-full flex-wrap gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring booking">
        @foreach ($filters as $value => $item)
            <a href="{{ route('admin.booking.index', ['status' => $value]) }}"
               @class(['inline-flex items-center gap-2 rounded-lg px-3 py-1.5 font-semibold', 'bg-white text-ink shadow-soft' => $filter === $value, 'text-ink-soft hover:text-ink' => $filter !== $value])
               @if ($filter === $value) aria-current="page" @endif>
                {{ $item['label'] }}
                @if ($item['count'])
                    <span @class(['num rounded-full px-1.5 text-xs', 'bg-warn-soft text-warn' => $value === 'baru', 'bg-mist text-ink-soft' => $value !== 'baru'])>{{ $item['count'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($bookings->isEmpty())
        <x-empty-state icon="calendar" title="Tidak ada booking di daftar ini">
            @if ($filter === 'baru')
                Booking baru dari calon penyewa akan muncul di sini.
            @endif
        </x-empty-state>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($bookings as $booking)
                <li>
                    <a href="{{ route('admin.booking.show', $booking) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 hover:bg-mist/60 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $booking->name }} <span class="font-normal text-ink-soft">· {{ $booking->room->name }}</span></p>
                            <p class="text-sm text-ink-soft">
                                Masuk {{ $booking->planned_move_in->translatedFormat('j M Y') }} · {{ $booking->duration_months }} bulan
                                @if ($booking->survey_at)
                                    · Survei {{ $booking->survey_at->translatedFormat('j M, H.i') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($booking->isDownPaymentOverdue())
                                <x-badge color="red">DP lewat batas</x-badge>
                            @endif
                            <x-badge :color="$booking->status->color()">{{ $booking->status->label() }}</x-badge>
                            <span class="hidden w-32 text-right text-xs whitespace-nowrap text-ink-soft sm:block">{{ $booking->created_at->diffForHumans() }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $bookings->links() }}</div>
    @endif
</x-layouts.admin>
