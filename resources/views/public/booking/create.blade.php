<x-layouts.public title="Booking atau survei kamar" :description="'Ajukan booking atau jadwal survei kamar di '.kost('nama').'. Pemilik akan menghubungi lewat WhatsApp.'">
    <div class="mx-auto max-w-6xl px-4 pt-10 pb-20 sm:px-6 sm:pt-14">
        <div class="max-w-2xl">
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Booking atau survei kamar</h1>
            <p class="mt-2 text-ink-soft">Isi formulir ini. Pemilik kost akan menghubungi Anda lewat WhatsApp untuk konfirmasi. Belum ada pembayaran di tahap ini.</p>
        </div>

        @if ($rooms->isEmpty())
            <x-empty-state icon="door-closed" title="Semua kamar sedang terisi atau dipesan" class="mt-10 max-w-2xl">
                <a href="{{ app(\App\Services\WhatsAppLinkBuilder::class)->toOwner('Halo, apakah ada kamar yang akan kosong dalam waktu dekat?') }}" target="_blank" rel="noopener" class="font-semibold text-primary">Tanyakan lewat WhatsApp</a> kapan kamar berikutnya kosong.
            </x-empty-state>
        @else
            <form method="POST" action="{{ route('booking.store') }}" class="mt-10 grid gap-10 lg:grid-cols-[1fr_340px]" novalidate>
                @csrf

                {{-- Jebakan bot: disembunyikan dari pengunjung dan pembaca layar --}}
                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label for="website">Jangan diisi</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="space-y-10">
                    <fieldset>
                        <legend class="text-lg font-bold">Kamar dan rencana sewa</legend>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <x-select name="room_id" label="Kamar" :value="$selectedRoom?->id" placeholder="Pilih kamar yang tersedia" required
                                          :options="$rooms->mapWithKeys(fn ($room) => [$room->id => $room->name.' · '.$room->size.' · '.\App\Support\Rupiah::format($room->monthly_price).'/bulan'])" />
                            </div>
                            <x-input name="planned_move_in" label="Rencana tanggal masuk" type="date" required
                                     :min="today()->toDateString()" :max="today()->addMonths(6)->toDateString()" />
                            <x-select name="duration_months" label="Rencana lama sewa" :value="old('duration_months', 12)"
                                      :options="collect($durations)->mapWithKeys(fn ($months) => [$months => $months.' bulan'])" />
                            <div class="sm:col-span-2">
                                <x-input name="survey_at" label="Jadwal survei (opsional)" type="datetime-local"
                                         :min="now()->addHour()->format('Y-m-d\TH:i')"
                                         :help="kost('jam_survei') ? 'Waktu survei: '.kost('jam_survei').'. Kosongkan bila tidak perlu survei.' : 'Kosongkan bila tidak perlu survei.'" />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="border-t border-line pt-10">
                        <legend class="sr-only">Data diri</legend>
                        <h2 class="text-lg font-bold">Data diri</h2>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <x-input name="name" label="Nama lengkap" required autocomplete="name" maxlength="100" />
                            </div>
                            <x-input name="phone" label="Nomor WhatsApp" type="tel" required autocomplete="tel" placeholder="081234567890"
                                     help="Pemilik menghubungi Anda lewat nomor ini." />
                            <x-input name="email" label="Email (opsional)" type="email" autocomplete="email" />
                            <x-select name="gender" label="Jenis kelamin" placeholder="Pilih"
                                      :options="['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan']" />
                            <x-input name="occupation" label="Pekerjaan" placeholder="Mahasiswa, karyawan, dll." />
                            <div class="sm:col-span-2">
                                <x-textarea name="message" label="Pesan untuk pemilik (opsional)" rows="3" />
                            </div>
                        </div>
                    </fieldset>

                    <div class="border-t border-line pt-8">
                        <label class="flex items-start gap-3 text-sm">
                            <input type="checkbox" name="agreement" value="1" class="mt-0.5 size-4 shrink-0 accent-primary" @checked(old('agreement'))>
                            <span>Saya setuju data ini dipakai pemilik kost untuk menghubungi saya terkait booking ini.</span>
                        </label>
                        @error('agreement')<p class="error">{{ $message }}</p>@enderror

                        <button type="submit" class="btn btn-primary mt-6 w-full sm:w-auto">Kirim booking</button>
                    </div>
                </div>

                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="panel p-5 text-sm">
                        <h2 class="font-bold">Setelah booking dikirim</h2>
                        <ol class="mt-4 space-y-4">
                            @foreach ([
                                'Anda mendapat kode booking untuk mengecek status.',
                                'Pemilik menghubungi lewat WhatsApp untuk konfirmasi dan survei.',
                                'Bila diterima, kamar ditahan untuk Anda sampai batas pelunasan DP.',
                                'Kontrak sewa dibuat saat Anda masuk.',
                            ] as $step)
                                <li class="flex gap-3">
                                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-primary-soft text-xs font-bold text-primary">{{ $loop->iteration }}</span>
                                    <span class="text-ink-soft">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </aside>
            </form>
        @endif
    </div>
</x-layouts.public>
