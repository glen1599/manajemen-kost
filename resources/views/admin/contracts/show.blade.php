<x-layouts.admin :title="'Kontrak '.$contract->number">
    <x-page-header :title="$contract->tenant->full_name.' · '.$contract->room->name" :description="'Kontrak '.$contract->number" :back="route('admin.kontrak.index')" back-label="Semua kontrak">
        <x-slot:badge><x-badge :color="$contract->status->color()">{{ $contract->status->label() }}</x-badge></x-slot:badge>
    </x-page-header>

    @if ($contract->isOverdueForRenewal())
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">
            <x-lucide-circle-alert class="mt-0.5 size-5 shrink-0" />
            <p>Masa sewa sudah lewat sejak {{ $contract->end_date->translatedFormat('j F Y') }}. Perpanjang kontrak atau catat bahwa penyewa sudah keluar.</p>
        </div>
    @endif

    @error('contract')
        <div class="mb-6 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <section class="panel">
            <dl class="grid gap-x-6 gap-y-5 p-5 text-sm sm:grid-cols-2 sm:p-6">
                <div>
                    <dt class="text-ink-soft">Penyewa</dt>
                    <dd class="mt-0.5"><a href="{{ route('admin.penyewa.show', $contract->tenant) }}" class="font-semibold hover:text-primary">{{ $contract->tenant->full_name }}</a></dd>
                </div>
                <div>
                    <dt class="text-ink-soft">Kamar</dt>
                    <dd class="mt-0.5"><a href="{{ route('admin.kamar.show', $contract->room) }}" class="font-semibold hover:text-primary">{{ $contract->room->name }}</a></dd>
                </div>
                <div>
                    <dt class="text-ink-soft">Masa sewa</dt>
                    <dd class="mt-0.5 font-medium">{{ $contract->start_date->translatedFormat('j F Y') }} – {{ $contract->end_date->translatedFormat('j F Y') }}</dd>
                    <dd class="text-ink-soft">{{ $contract->duration_months }} bulan</dd>
                </div>
                <div>
                    <dt class="text-ink-soft">Jatuh tempo</dt>
                    <dd class="mt-0.5 font-medium">Setiap tanggal {{ $contract->due_day }}</dd>
                </div>
                <div>
                    <dt class="text-ink-soft">Sewa per bulan</dt>
                    <dd class="num mt-0.5 text-lg font-bold">@rupiah($contract->monthly_rent)</dd>
                </div>
                <div>
                    <dt class="text-ink-soft">Deposit</dt>
                    <dd class="num mt-0.5 text-lg font-bold">@rupiah($contract->deposit)</dd>
                </div>
                @if ($contract->ended_at)
                    <div>
                        <dt class="text-ink-soft">Tanggal keluar</dt>
                        <dd class="mt-0.5 font-medium">{{ $contract->ended_at->translatedFormat('j F Y') }}</dd>
                    </div>
                @endif
            </dl>

            @if ($contract->parent || $contract->renewal)
                <div class="space-y-1 border-t border-line px-5 py-4 text-sm sm:px-6">
                    @if ($contract->parent)
                        <p>Perpanjangan dari <a href="{{ route('admin.kontrak.show', $contract->parent) }}" class="font-semibold text-primary">{{ $contract->parent->number }}</a></p>
                    @endif
                    @if ($contract->renewal)
                        <p>Diperpanjang menjadi <a href="{{ route('admin.kontrak.show', $contract->renewal) }}" class="font-semibold text-primary">{{ $contract->renewal->number }}</a></p>
                    @endif
                </div>
            @endif

            @if ($contract->notes)
                <div class="border-t border-line px-5 py-4 text-sm sm:px-6">
                    <p class="text-ink-soft">Catatan</p>
                    <p class="mt-1 whitespace-pre-line">{{ $contract->notes }}</p>
                </div>
            @endif
        </section>

        @if ($contract->isActive())
            <aside class="space-y-6" x-data="{ panel: @js($errors->has('ended_at') ? 'akhiri' : 'perpanjang') }">
                <div class="flex gap-1 rounded-[10px] bg-mist p-1 text-sm" role="tablist">
                    <button type="button" role="tab" @click="panel = 'perpanjang'" :aria-selected="panel === 'perpanjang'"
                            class="flex-1 rounded-lg px-3 py-1.5 font-semibold" :class="panel === 'perpanjang' ? 'bg-white shadow-soft' : 'text-ink-soft'">Perpanjang</button>
                    <button type="button" role="tab" @click="panel = 'akhiri'" :aria-selected="panel === 'akhiri'"
                            class="flex-1 rounded-lg px-3 py-1.5 font-semibold" :class="panel === 'akhiri' ? 'bg-white shadow-soft' : 'text-ink-soft'">Penyewa keluar</button>
                </div>

                <form x-show="panel === 'perpanjang'" method="POST" action="{{ route('admin.kontrak.perpanjang', $contract) }}" class="panel space-y-4 p-5">
                    @csrf
                    <p class="text-sm text-ink-soft">Kontrak baru dimulai {{ $contract->end_date->copy()->addDay()->translatedFormat('j F Y') }}.</p>
                    <x-select name="duration_months" label="Durasi perpanjangan" :value="old('duration_months', $contract->duration_months)"
                              :options="[1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan', 24 => '24 bulan']" />
                    <x-input name="monthly_rent" label="Sewa per bulan" prefix="Rp" inputmode="numeric" class="num"
                             :value="old('monthly_rent', \App\Support\Rupiah::input($contract->monthly_rent))" />
                    <x-textarea name="notes" label="Catatan" rows="2" />
                    <button type="submit" class="btn btn-primary w-full">Perpanjang kontrak</button>
                </form>

                <form x-show="panel === 'akhiri'" x-cloak method="POST" action="{{ route('admin.kontrak.akhiri', $contract) }}" class="panel space-y-4 p-5"
                      @submit="if (! confirm('Akhiri kontrak ini? Kamar akan kembali tersedia.')) $event.preventDefault()">
                    @csrf
                    <x-input name="ended_at" label="Tanggal keluar" type="date" :value="old('ended_at', today()->toDateString())" required />
                    <x-textarea name="notes" id="end-notes" label="Alasan atau catatan" rows="2" help="Misalnya: pindah kerja, deposit sudah dikembalikan." />
                    <button type="submit" class="btn w-full border-danger-line bg-white text-danger hover:bg-danger-soft">Akhiri kontrak</button>
                </form>
            </aside>
        @endif
    </div>
</x-layouts.admin>
