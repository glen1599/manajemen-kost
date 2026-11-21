<x-layouts.admin title="Tulis pengumuman">
    <x-page-header title="Tulis pengumuman" :back="route('admin.pengumuman.index')" back-label="Semua pengumuman" />

    <form method="POST" action="{{ route('admin.pengumuman.store') }}" class="panel max-w-2xl p-5 sm:p-8">
        @include('admin.announcements._form', ['submit' => 'Simpan'])
    </form>
</x-layouts.admin>
