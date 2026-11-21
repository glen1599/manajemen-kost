<x-layouts.admin title="Ubah pengumuman">
    <x-page-header title="Ubah pengumuman" :back="route('admin.pengumuman.index')" back-label="Semua pengumuman" />

    <form method="POST" action="{{ route('admin.pengumuman.update', $announcement) }}" class="panel max-w-2xl p-5 sm:p-8">
        @method('PUT')
        @include('admin.announcements._form', ['submit' => 'Simpan perubahan'])
    </form>

    <div class="mt-6 max-w-2xl">
        <x-confirm-button :action="route('admin.pengumuman.destroy', $announcement)" confirm="Hapus pengumuman ini?" class="btn-ghost btn-sm text-danger hover:bg-danger-soft hover:text-danger">
            <x-lucide-trash-2 />Hapus pengumuman
        </x-confirm-button>
    </div>
</x-layouts.admin>
