<x-layouts.admin title="Ubah pengeluaran">
    <x-page-header title="Ubah pengeluaran" :back="route('admin.pengeluaran.index', ['bulan' => $expense->spent_on->format('Y-m')])" back-label="Pengeluaran {{ $expense->spent_on->translatedFormat('F Y') }}" />

    <form method="POST" action="{{ route('admin.pengeluaran.update', $expense) }}" enctype="multipart/form-data" class="panel max-w-2xl p-5 sm:p-8">
        @method('PUT')
        @include('admin.expenses._form', ['submit' => 'Simpan perubahan'])
    </form>

    <div class="mt-6 max-w-2xl">
        <x-confirm-button :action="route('admin.pengeluaran.destroy', $expense)" confirm="Hapus pengeluaran ini beserta foto notanya?" class="btn-ghost btn-sm text-danger hover:bg-danger-soft hover:text-danger">
            <x-lucide-trash-2 />Hapus pengeluaran
        </x-confirm-button>
    </div>
</x-layouts.admin>
