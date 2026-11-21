@use('App\Enums\ComplaintStatus')

<x-layouts.admin :title="$complaint->title">
    <x-page-header :title="$complaint->title" :description="$complaint->room->name.' · '.$complaint->tenant->full_name.' · diajukan '.$complaint->created_at->translatedFormat('j F Y, H.i')"
                   :back="route('admin.keluhan.index')" back-label="Semua keluhan">
        <x-slot:badge><x-badge :color="$complaint->status->color()">{{ $complaint->status->label() }}</x-badge></x-slot:badge>
        <x-slot:actions>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />Balas via WhatsApp</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <section class="panel p-5">
            <x-complaint-timeline :complaint="$complaint" />
            <p class="mt-6 whitespace-pre-line">{{ $complaint->description }}</p>
            @if ($complaint->hasPhoto())
                <a href="{{ route('dokumen.foto-keluhan', $complaint) }}" target="_blank" rel="noopener" class="mt-5 block overflow-hidden rounded-lg border border-line">
                    <img src="{{ route('dokumen.foto-keluhan', $complaint) }}" alt="Foto keluhan dari penyewa" class="max-h-[420px] w-full object-cover">
                </a>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.keluhan.update', $complaint) }}" class="panel space-y-4 self-start p-5">
            @csrf
            @method('PATCH')
            <h2 class="font-bold">Tindak lanjut</h2>
            <fieldset class="space-y-2 text-sm">
                <legend class="label">Status</legend>
                @foreach (ComplaintStatus::cases() as $case)
                    <label class="flex cursor-pointer items-center gap-3 rounded-[10px] border border-line px-3 py-2.5 has-checked:border-primary has-checked:bg-primary-soft">
                        <input type="radio" name="status" value="{{ $case->value }}" class="accent-primary" @checked(old('status', $complaint->status->value) === $case->value)>
                        {{ $case->label() }}
                    </label>
                @endforeach
            </fieldset>
            <x-textarea name="admin_note" label="Tanggapan untuk penyewa" rows="3" :value="$complaint->admin_note"
                        help="Tampil di portal penyewa, misalnya: tukang datang Sabtu pagi." />
            <button type="submit" class="btn btn-primary w-full">Simpan</button>
        </form>
    </div>
</x-layouts.admin>
