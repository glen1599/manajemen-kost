@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" :noindex="true" />
</head>
<body class="min-h-screen bg-mist">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('beranda') }}" class="mb-8 text-lg font-extrabold tracking-tight">{{ config('kost.nama') }}</a>
        <main class="w-full max-w-sm rounded-2xl border border-line bg-white p-6 shadow-soft sm:p-8">
            {{ $slot }}
        </main>
        <a href="{{ route('beranda') }}" class="mt-6 text-sm text-ink-soft hover:text-primary">Kembali ke halaman kost</a>
    </div>
</body>
</html>
