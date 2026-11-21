@props(['title' => 'Dashboard'])

@php($menu = \App\Support\Navigation::admin())

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" :noindex="true" />
</head>
<body class="min-h-screen" x-data="{ drawer: false }" @keydown.escape.window="drawer = false">
    {{-- Sidebar: tetap di layar lebar, laci geser di HP --}}
    <div x-show="drawer" x-cloak class="fixed inset-0 z-40 bg-ink/30 lg:hidden" @click="drawer = false" aria-hidden="true"></div>

    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0"
        :class="drawer && 'translate-x-0'"
        aria-label="Menu admin"
    >
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="font-extrabold tracking-tight">{{ kost('nama') }}</a>
            <button type="button" class="btn btn-ghost btn-sm -mr-2 lg:hidden" @click="drawer = false">
                <x-lucide-x class="size-5" /><span class="sr-only">Tutup menu</span>
            </button>
        </div>

        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-2 text-[14px]">
            @foreach ($menu as $item)
                @if ($item['url'])
                    <a href="{{ $item['url'] }}"
                       @class([
                           'flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition-colors',
                           'bg-primary-soft text-primary font-semibold' => $item['current'],
                           'text-ink-soft hover:bg-mist hover:text-ink' => ! $item['current'],
                       ])
                       @if ($item['current']) aria-current="page" @endif>
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[18px]" />
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-ink-soft/50" title="Segera tersedia">
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[18px]" />
                        {{ $item['label'] }}
                    </span>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-line p-3">
            <a href="{{ route('akun.edit') }}" @class(['flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-mist', 'bg-mist' => request()->routeIs('akun.*')]) title="Akun saya">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-soft text-sm font-bold text-primary">{{ auth()->user()->initials() }}</span>
                <div class="min-w-0 text-sm">
                    <p class="truncate font-semibold">{{ auth()->user()->name }}</p>
                    <p class="text-ink-soft">{{ auth()->user()->role->label() }} · Akun</p>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm mt-1 w-full justify-start">
                    <x-lucide-log-out />Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Bar atas khusus HP --}}
        <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-white px-4 lg:hidden">
            <button type="button" class="btn btn-ghost btn-sm -ml-2" @click="drawer = true" :aria-expanded="drawer">
                <x-lucide-menu class="size-6" /><span class="sr-only">Buka menu</span>
            </button>
            <span class="truncate font-bold">{{ $title }}</span>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
