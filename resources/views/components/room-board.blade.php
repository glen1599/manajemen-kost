{{--
    Papan pintu: setiap kamar tampil sebagai pintu bernomor dengan warna status.
    - showOccupant: tampilkan nama penghuni (khusus admin)
    - linkTo: nama route untuk tautan tiap pintu (opsional)
--}}
@props(['rooms', 'showOccupant' => false, 'linkTo' => null, 'size' => 'md'])

@php
    $tone = [
        'tersedia' => 'border-primary-line bg-primary-soft [--dot:var(--color-primary)] text-primary',
        'dipesan' => 'border-warn-line bg-warn-soft [--dot:var(--color-warn)] text-warn',
        'terisi' => 'border-danger-line bg-danger-soft [--dot:var(--color-danger)] text-danger',
    ];
    $columns = $rooms->count() <= 8 ? 'grid-cols-4 sm:grid-cols-8' : 'grid-cols-4 sm:grid-cols-6 lg:grid-cols-10';
@endphp

<ul {{ $attributes->class(['grid gap-2', $columns]) }} aria-label="Status kamar">
    @foreach ($rooms as $room)
        @php
            $label = match (true) {
                $showOccupant && $room->relationLoaded('activeContract') && $room->activeContract !== null
                    => \Illuminate\Support\Str::of($room->activeContract->tenant->full_name)->before(' '),
                $showOccupant && $room->isAvailable() => 'Kosong',
                default => $room->status->label(),
            };
            $tag = $linkTo ? 'a' : 'div';
        @endphp
        <li>
            <{{ $tag }} @if ($linkTo) href="{{ route($linkTo, $room) }}" @endif
                @class([
                    'relative flex flex-col justify-between rounded-t-[10px] rounded-b-[4px] border',
                    'min-h-[84px] px-2.5 pt-2.5 pb-2' => $size === 'md',
                    'min-h-[60px] px-2 pt-2 pb-1.5' => $size === 'sm',
                    'transition-colors hover:border-ink-soft/40' => $linkTo,
                    $tone[$room->status->value],
                ])
                title="{{ $room->name }}: {{ $room->status->label() }}">
                <span @class([
                    'leading-none font-extrabold tracking-tight text-ink',
                    'text-[22px]' => $size === 'md',
                    'text-base' => $size === 'sm',
                ])>{{ $room->doorNumber() }}</span>
                @if ($size === 'md')
                    <span class="truncate text-[11px] font-semibold">{{ $label }}</span>
                @endif
                <span class="absolute top-1/2 right-2 size-[5px] rounded-full bg-[var(--dot)]" aria-hidden="true"></span>
                <span class="sr-only">{{ $room->name }}, {{ $room->status->label() }}</span>
            </{{ $tag }}>
        </li>
    @endforeach
</ul>
