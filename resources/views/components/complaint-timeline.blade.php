{{-- Tahapan keluhan: diajukan → diproses → selesai. Ini memang urutan, jadi ditampilkan sebagai langkah bernomor. --}}
@props(['complaint'])

@php
    $steps = [
        ['label' => 'Diajukan', 'at' => $complaint->created_at],
        ['label' => 'Diproses', 'at' => $complaint->processed_at],
        ['label' => 'Selesai', 'at' => $complaint->resolved_at],
    ];
@endphp

<ol {{ $attributes->class('grid grid-cols-3 gap-2 text-xs') }}>
    @foreach ($steps as $step)
        @php($done = $step['at'] !== null)
        <li @class(['border-t-2 pt-2', 'border-primary' => $done, 'border-line' => ! $done])>
            <p @class(['font-bold', 'text-primary' => $done, 'text-ink-soft' => ! $done])>{{ $loop->iteration }}. {{ $step['label'] }}</p>
            <p class="text-ink-soft">{{ $step['at']?->translatedFormat('j M, H.i') ?? '–' }}</p>
        </li>
    @endforeach
</ol>
