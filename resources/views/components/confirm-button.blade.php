{{-- Tombol aksi berisiko (hapus) yang meminta konfirmasi sebelum form dikirim. --}}
@props(['action', 'method' => 'DELETE', 'confirm' => 'Yakin?'])

<form method="POST" action="{{ $action }}" x-data @submit="if (! confirm(@js($confirm))) $event.preventDefault()">
    @csrf
    @method($method)
    <button type="submit" {{ $attributes->class('btn') }}>{{ $slot }}</button>
</form>
