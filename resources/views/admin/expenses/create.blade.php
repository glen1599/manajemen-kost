<x-layouts.admin title="Catat pengeluaran">
    <x-page-header title="Catat pengeluaran" :back="route('admin.pengeluaran.index')" back-label="Semua pengeluaran" />

    <form method="POST" action="{{ route('admin.pengeluaran.store') }}" enctype="multipart/form-data" class="panel max-w-2xl p-5 sm:p-8">
        @include('admin.expenses._form', ['submit' => 'Simpan pengeluaran'])
    </form>
</x-layouts.admin>
