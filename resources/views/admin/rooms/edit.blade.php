<x-layouts.admin :title="'Ubah '.$room->name">
    <x-page-header :title="'Ubah '.$room->name" :back="route('admin.kamar.show', $room)" :back-label="$room->name" />

    <form method="POST" action="{{ route('admin.kamar.update', $room) }}" class="panel max-w-3xl p-5 sm:p-8">
        @method('PUT')
        @include('admin.rooms._form', ['submit' => 'Simpan perubahan', 'cancel' => route('admin.kamar.show', $room)])
    </form>
</x-layouts.admin>
