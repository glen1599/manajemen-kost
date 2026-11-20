<x-layouts.admin title="Pengaturan">
    <x-page-header title="Pengaturan kost" description="Data ini tampil di halaman promosi, pesan WhatsApp, dan tagihan.">
        <x-slot:badge><x-sample-tag /></x-slot:badge>
    </x-page-header>

    <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <section class="panel space-y-5 p-5 sm:p-8">
            <h2 class="text-lg font-bold">Profil kost</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="nama" label="Nama kost" :value="$settings['nama']" required maxlength="60" />
                <x-select name="tipe" label="Jenis kost" :value="$settings['tipe']"
                          :options="['putra' => 'Kost putra', 'putri' => 'Kost putri', 'campur' => 'Kost campur']" />
            </div>
            <x-input name="tagline" label="Kalimat pembuka" :value="$settings['tagline']" required maxlength="120"
                     help="Judul besar di halaman depan. Sebut keunggulan utama, misalnya lokasi." />
            <x-textarea name="deskripsi" label="Tentang kost" :value="$settings['deskripsi']" rows="3" />
        </section>

        <section class="panel space-y-5 p-5 sm:p-8">
            <h2 class="text-lg font-bold">Kontak dan lokasi</h2>
            <x-input name="whatsapp" label="Nomor WhatsApp pemilik" type="tel" :value="$settings['whatsapp']" required
                     help="Dipakai tombol Tanya via WhatsApp dan pengingat tagihan." />
            <x-textarea name="alamat" label="Alamat lengkap" :value="$settings['alamat']" rows="2" required />
            <x-textarea name="maps_embed" label="Embed peta Google Maps" :value="$settings['maps_embed']" rows="2"
                        help="Di Google Maps: Bagikan → Sematkan peta → Salin HTML, lalu tempel di sini." />
            <x-input name="maps_link" label="Tautan Google Maps" type="url" :value="$settings['maps_link']" placeholder="https://maps.app.goo.gl/..."
                     help="Untuk tombol Buka di Google Maps." />
            <x-input name="jam_survei" label="Jam survei" :value="$settings['jam_survei']" placeholder="Setiap hari, 08.00–17.00" />
        </section>

        <section class="panel space-y-5 p-5 sm:p-8">
            <h2 class="text-lg font-bold">Aturan kost</h2>
            <x-textarea name="aturan" label="Satu aturan per baris" :value="$settings['aturan']" rows="7" />
        </section>

        <section class="panel space-y-5 p-5 sm:p-8">
            <h2 class="text-lg font-bold">Rekening pembayaran</h2>
            <p class="-mt-3 text-sm text-ink-soft">Ditampilkan ke penyewa di halaman tagihan.</p>
            <div class="grid gap-5 sm:grid-cols-3">
                <x-input name="bank_nama" label="Bank" :value="$settings['bank_nama']" />
                <x-input name="bank_nomor" label="Nomor rekening" :value="$settings['bank_nomor']" inputmode="numeric" class="num" />
                <x-input name="bank_atas_nama" label="Atas nama" :value="$settings['bank_atas_nama']" />
            </div>
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
        </div>
    </form>
</x-layouts.admin>
