<x-layouts.guest title="Masuk">
    <h1 class="text-2xl font-extrabold tracking-tight">Masuk</h1>
    <p class="mt-1 text-sm text-ink-soft">Untuk pemilik kost dan penyewa yang sudah punya akun.</p>

    @if (session('status'))
        <p role="status" class="mt-5 rounded-lg bg-primary-soft px-3 py-2 text-sm text-primary">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   @class(['input', 'input-error' => $errors->has('email')])
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div x-data="{ show: false }">
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password"
                       @class(['input pr-12', 'input-error' => $errors->has('password')])>
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 text-sm font-semibold text-ink-soft hover:text-primary" x-text="show ? 'Sembunyikan' : 'Lihat'">Lihat</button>
            </div>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line accent-primary">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-sm text-ink-soft">Akun penyewa dibuat oleh pemilik kost. Lupa kata sandi? Hubungi pemilik lewat WhatsApp.</p>
</x-layouts.guest>
