<x-layouts.admin title="Tambah penyewa">
    <x-page-header title="Tambah penyewa" :back="route('admin.penyewa.index')" back-label="Semua penyewa" />

    <form method="POST" action="{{ route('admin.penyewa.store') }}" enctype="multipart/form-data" class="panel max-w-3xl p-5 sm:p-8">
        @include('admin.tenants._form', ['submit' => 'Simpan penyewa', 'cancel' => route('admin.penyewa.index')])
    </form>
</x-layouts.admin>
