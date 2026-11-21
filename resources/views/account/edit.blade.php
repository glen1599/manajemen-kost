{{-- Satu halaman akun untuk admin dan penyewa; layout mengikuti peran. --}}
<x-dynamic-component :component="$user->isAdmin() ? 'layouts.admin' : 'layouts.tenant'" title="Akun saya">
    <h1 class="text-2xl font-extrabold tracking-tight">Akun saya</h1>
    <p class="mt-1 text-sm text-ink-soft">Masuk sebagai {{ strtolower($user->role->label()) }}.</p>

    <div class="mt-6 max-w-xl space-y-6">
        <form method="POST" action="{{ route('akun.update') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf
            @method('PUT')
            <h2 class="font-bold">Profil</h2>
            <x-input name="name" label="Nama" required :value="$user->name" autocomplete="name" />
            <x-input name="email" label="Email login" type="email" required :value="$user->email" autocomplete="email" />
            <x-input name="phone" label="Nomor HP / WhatsApp" type="tel" :value="$user->phone" autocomplete="tel" />
            <button type="submit" class="btn btn-primary">Simpan profil</button>
        </form>

        <form method="POST" action="{{ route('akun.kata-sandi') }}" class="panel space-y-5 p-5 sm:p-6">
            @csrf
            @method('PUT')
            <h2 class="font-bold">Ganti kata sandi</h2>
            <x-input name="current_password" label="Kata sandi saat ini" type="password" required autocomplete="current-password" />
            <x-input name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" help="Minimal 8 karakter, berisi huruf dan angka." />
            <x-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn btn-outline">Ganti kata sandi</button>
        </form>

        @if ($user->isPenyewa())
            <div class="grid grid-cols-2 gap-3 text-sm">
                <a href="{{ route('penyewa.kontrak') }}" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-file-text class="size-5 text-primary" />Kontrak saya</a>
                <a href="{{ route('penyewa.pengumuman') }}" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-megaphone class="size-5 text-primary" />Pengumuman</a>
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost text-danger hover:bg-danger-soft hover:text-danger"><x-lucide-log-out />Keluar</button>
        </form>
    </div>
</x-dynamic-component>
