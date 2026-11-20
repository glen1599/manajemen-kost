<x-layouts.admin title="Tambah kamar">
    <x-page-header title="Tambah kamar" :back="route('admin.kamar.index')" back-label="Semua kamar" />

    <form method="POST" action="{{ route('admin.kamar.store') }}" class="panel max-w-3xl p-5 sm:p-8">
        @include('admin.rooms._form', ['submit' => 'Simpan kamar', 'cancel' => route('admin.kamar.index')])
    </form>
</x-layouts.admin>
