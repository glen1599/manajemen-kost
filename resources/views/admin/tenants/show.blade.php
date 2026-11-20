@php
    $whatsApp = app(\App\Services\WhatsAppLinkBuilder::class);
    $newAccount = session('new_account');
@endphp

<x-layouts.admin :title="$tenant->full_name">
    <x-page-header :title="$tenant->full_name" :back="route('admin.penyewa.index')" back-label="Semua penyewa">
        <x-slot:badge>
            @if ($activeContract)
                <x-badge color="green">Menyewa {{ $activeContract->room->name }}</x-badge>
            @else
                <x-badge>Tidak menyewa</x-badge>
            @endif
        </x-slot:badge>
        <x-slot:actions>
            <a href="{{ $whatsApp->link($tenant->phone) }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />WhatsApp</a>
            <a href="{{ route('admin.penyewa.edit', $tenant) }}" class="btn btn-outline"><x-lucide-pencil />Ubah</a>
        </x-slot:actions>
    </x-page-header>

    @if ($newAccount)
        <section class="mb-6 rounded-xl border border-primary-line bg-primary-soft p-5" role="status">
            <h2 class="font-bold text-primary">Akun portal sudah dibuat</h2>
            <p class="mt-1 text-sm">Catat atau kirim sekarang. Kata sandi ini tidak akan ditampilkan lagi.</p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div class="rounded-lg bg-white px-4 py-3"><dt class="text-ink-soft">Email</dt><dd class="font-semibold">{{ $newAccount['email'] }}</dd></div>
                <div class="rounded-lg bg-white px-4 py-3"><dt class="text-ink-soft">Kata sandi</dt><dd class="font-mono font-semibold">{{ $newAccount['password'] }}</dd></div>
            </dl>
            <a href="{{ $newAccount['whatsapp_url'] }}" target="_blank" rel="noopener" class="btn btn-primary mt-4"><x-lucide-send />Kirim lewat WhatsApp</a>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Identitas</h2>
                <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'NIK' => $tenant->maskedNik(),
                        'Jenis kelamin' => $tenant->gender ? ucfirst($tenant->gender) : null,
                        'Nomor HP' => $tenant->phone,
                        'Email' => $tenant->email,
                        'Pekerjaan' => $tenant->occupation,
                        'Alamat asal' => $tenant->origin_address,
                    ] as $label => $value)
                        <div>
                            <dt class="text-ink-soft">{{ $label }}</dt>
                            <dd @class(['mt-0.5 font-medium', 'num' => $label === 'NIK'])>{{ $value ?: '–' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="border-t border-line px-5 py-4">
                    @can('viewKtp', $tenant)
                        <a href="{{ route('admin.penyewa.ktp', $tenant) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><x-lucide-id-card />Lihat KTP</a>
                        <span class="ml-2 text-xs text-ink-soft">Berkas privat, hanya bisa dibuka pemilik.</span>
                    @else
                        <p class="text-sm text-ink-soft">Scan KTP belum diunggah.</p>
                    @endcan
                </div>
            </section>

            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Kontak darurat</h2>
                @if ($tenant->emergency_name || $tenant->emergency_phone)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-5 text-sm">
                        <div>
                            <p class="font-semibold">{{ $tenant->emergency_name ?: 'Tanpa nama' }}</p>
                            <p class="text-ink-soft">{{ $tenant->emergency_relation ?: 'Hubungan tidak diisi' }} · {{ $tenant->emergency_phone ?: 'nomor tidak diisi' }}</p>
                        </div>
                        @if ($tenant->emergency_phone)
                            <a href="tel:{{ $tenant->emergency_phone }}" class="btn btn-outline btn-sm"><x-lucide-phone />Telepon</a>
                        @endif
                    </div>
                @else
                    <p class="p-5 text-sm text-ink-soft">Belum diisi.</p>
                @endif
            </section>

            <section class="panel">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <h2 class="font-bold">Riwayat kontrak</h2>
                    @unless ($activeContract)
                        <a href="{{ route('admin.kontrak.create', ['penyewa' => $tenant->id]) }}" class="btn btn-primary btn-sm"><x-lucide-file-plus />Buat kontrak</a>
                    @endunless
                </div>
                @if ($tenant->contracts->isEmpty())
                    <p class="p-5 text-sm text-ink-soft">Belum ada kontrak.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($tenant->contracts as $contract)
                            <li>
                                <a href="{{ route('admin.kontrak.show', $contract) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-mist/60">
                                    <div>
                                        <p class="font-semibold">{{ $contract->room->name }} <span class="font-normal text-ink-soft">· {{ $contract->number }}</span></p>
                                        <p class="text-sm text-ink-soft">{{ $contract->start_date->translatedFormat('j M Y') }} – {{ ($contract->ended_at ?? $contract->end_date)->translatedFormat('j M Y') }}</p>
                                    </div>
                                    <x-badge :color="$contract->status->color()">{{ $contract->status->label() }}</x-badge>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="panel p-5">
                <h2 class="font-bold">Akun portal penyewa</h2>
                @if ($tenant->user)
                    <p class="mt-2 flex items-center gap-2 text-sm"><x-lucide-key-round class="size-4 text-primary" />{{ $tenant->user->email }}</p>
                    <p class="help">Penyewa bisa melihat tagihan, mengunggah bukti bayar, dan mengajukan keluhan.</p>
                @else
                    <p class="mt-1 text-sm text-ink-soft">Dengan akun, penyewa bisa melihat tagihan dan mengunggah bukti transfer sendiri.</p>
                    <form method="POST" action="{{ route('admin.penyewa.akun.store', $tenant) }}" class="mt-4 space-y-4">
                        @csrf
                        <x-input name="email" label="Email login" type="email" :value="$tenant->email" required autocomplete="off" />
                        <x-input name="password" label="Kata sandi awal" type="text" autocomplete="off" minlength="8"
                                 help="Kosongkan agar dibuat otomatis." />
                        <button type="submit" class="btn btn-primary w-full">Buat akun</button>
                    </form>
                @endif
            </section>

            @if ($tenant->notes)
                <section class="panel p-5">
                    <h2 class="font-bold">Catatan</h2>
                    <p class="mt-2 text-sm whitespace-pre-line text-ink-soft">{{ $tenant->notes }}</p>
                </section>
            @endif

            @if ($tenant->contracts->isEmpty())
                <x-confirm-button :action="route('admin.penyewa.destroy', $tenant)" :confirm="'Hapus data '.$tenant->full_name.' beserta scan KTP dan akun portalnya?'" class="btn-ghost btn-sm text-danger hover:bg-danger-soft hover:text-danger">
                    <x-lucide-trash-2 />Hapus penyewa
                </x-confirm-button>
            @endif
        </aside>
    </div>
</x-layouts.admin>
