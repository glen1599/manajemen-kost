@props(['title' => 'Beranda'])

@php($menu = \App\Support\Navigation::penyewa())

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" :noindex="true" />
</head>
<body class="min-h-screen bg-white">
    <header class="sticky top-0 z-30 border-b border-line bg-white">
        <div class="mx-auto flex h-14 max-w-3xl items-center justify-between gap-4 px-4 sm:h-16">
            <a href="{{ route('penyewa.beranda') }}" class="font-extrabold tracking-tight">{{ config('kost.nama') }}</a>

            {{-- Menu atas untuk layar lebar --}}
            <nav class="hidden items-center gap-1 text-sm sm:flex" aria-label="Menu penyewa">
                @foreach ($menu as $item)
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" @class([
                            'rounded-lg px-3 py-2 font-medium',
                            'bg-primary-soft text-primary' => $item['current'],
                            'text-ink-soft hover:text-ink' => ! $item['current'],
                        ]) @if ($item['current']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @else
                        <span class="cursor-not-allowed px-3 py-2 text-ink-soft/50" title="Segera tersedia">{{ $item['label'] }}</span>
                    @endif
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm -mr-2"><x-lucide-log-out /><span class="hidden sm:inline">Keluar</span><span class="sr-only sm:hidden">Keluar</span></button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 pt-6 pb-28 sm:pb-12">
        <x-flash />
        {{ $slot }}
    </main>

    {{-- Bar bawah untuk HP: mudah dijangkau jempol --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] sm:hidden" aria-label="Menu penyewa">
        @foreach ($menu as $item)
            @php($classes = 'flex flex-col items-center gap-1 pt-2 pb-2.5 text-[11px] '.($item['current'] ? 'font-bold text-primary' : 'text-ink-soft'))
            @if ($item['url'])
                <a href="{{ $item['url'] }}" class="{{ $classes }}" @if ($item['current']) aria-current="page" @endif>
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[22px]" />{{ $item['label'] }}
                </a>
            @else
                <span class="{{ $classes }} opacity-50" title="Segera tersedia">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[22px]" />{{ $item['label'] }}
                </span>
            @endif
        @endforeach
    </nav>
</body>
</html>
