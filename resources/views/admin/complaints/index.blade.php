@use('App\Enums\ComplaintStatus')

<x-layouts.admin title="Keluhan">
    <x-page-header title="Keluhan & perbaikan" description="Laporan kerusakan dari penyewa." />

    <nav class="mb-5 inline-flex flex-wrap gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring keluhan">
        @php($openCount = collect(ComplaintStatus::open())->sum(fn ($case) => (int) ($counts[$case->value] ?? 0)))
        <a href="{{ route('admin.keluhan.index') }}" @class(['inline-flex items-center gap-2 rounded-lg px-3 py-1.5 font-semibold', 'bg-white shadow-soft' => ! $status, 'text-ink-soft hover:text-ink' => $status])>
            Belum selesai
            @if ($openCount)<span class="num rounded-full bg-danger-soft px-1.5 text-xs text-danger">{{ $openCount }}</span>@endif
        </a>
        @foreach (ComplaintStatus::cases() as $case)
            <a href="{{ route('admin.keluhan.index', ['status' => $case->value]) }}" @class(['rounded-lg px-3 py-1.5 font-semibold', 'bg-white shadow-soft' => $status === $case, 'text-ink-soft hover:text-ink' => $status !== $case])>{{ $case->label() }}</a>
        @endforeach
    </nav>

    @if ($complaints->isEmpty())
        <x-empty-state icon="wrench" title="Tidak ada keluhan di daftar ini">
            @unless ($status)
                Semua keluhan sudah selesai ditangani.
            @endunless
        </x-empty-state>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($complaints as $complaint)
                <li>
                    <a href="{{ route('admin.keluhan.show', $complaint) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 hover:bg-mist/60 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-semibold">
                                {{ $complaint->title }}
                                @if ($complaint->hasPhoto())
                                    <x-lucide-image class="size-4 shrink-0 text-ink-soft" aria-label="Ada foto" />
                                @endif
                            </p>
                            <p class="text-sm text-ink-soft">{{ $complaint->room->name }} · {{ $complaint->tenant->full_name }} · {{ $complaint->created_at->diffForHumans() }}</p>
                        </div>
                        <x-badge :color="$complaint->status->color()">{{ $complaint->status->label() }}</x-badge>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $complaints->links() }}</div>
    @endif
</x-layouts.admin>
