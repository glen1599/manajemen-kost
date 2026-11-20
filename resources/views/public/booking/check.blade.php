<x-layouts.public title="Cek status booking" description="Cek status booking kamar dengan kode booking dan nomor WhatsApp.">
    <div class="mx-auto max-w-md px-4 pt-10 pb-20 sm:pt-14">
        <h1 class="text-3xl font-extrabold tracking-tight">Cek status booking</h1>
        <p class="mt-2 text-ink-soft">Masukkan kode booking dan nomor WhatsApp yang Anda pakai saat booking.</p>

        <form method="POST" action="{{ route('booking.cek.store') }}" class="panel mt-8 space-y-5 p-6">
            @csrf
            <x-input name="code" label="Kode booking" required placeholder="BK-2611-0001" class="num uppercase" autocomplete="off" />
            <x-input name="phone" label="Nomor WhatsApp" type="tel" required placeholder="081234567890" autocomplete="tel" />
            <button type="submit" class="btn btn-primary w-full">Cek status</button>
        </form>
    </div>
</x-layouts.public>
