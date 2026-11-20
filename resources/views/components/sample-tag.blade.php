{{-- Penanda bahwa data di sekitarnya masih data contoh, bukan data asli kost. --}}
@if (app(\App\Services\SettingService::class)->bool('data_contoh'))
    <span {{ $attributes->class('inline-flex items-center rounded-full bg-warn-soft px-2 py-0.5 text-xs font-semibold text-warn') }}>data contoh</span>
@endif
