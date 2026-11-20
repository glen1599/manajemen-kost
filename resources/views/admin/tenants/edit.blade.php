<x-layouts.admin :title="'Ubah '.$tenant->full_name">
    <x-page-header :title="'Ubah data penyewa'" :back="route('admin.penyewa.show', $tenant)" :back-label="$tenant->full_name" />

    <form method="POST" action="{{ route('admin.penyewa.update', $tenant) }}" enctype="multipart/form-data" class="panel max-w-3xl p-5 sm:p-8">
        @method('PUT')
        @include('admin.tenants._form', ['submit' => 'Simpan perubahan', 'cancel' => route('admin.penyewa.show', $tenant)])
    </form>
</x-layouts.admin>
