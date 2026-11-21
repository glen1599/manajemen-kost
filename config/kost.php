<?php

/*
|--------------------------------------------------------------------------
| Profil kost (nilai bawaan)
|--------------------------------------------------------------------------
|
| Semua nilai di bawah ini adalah DATA CONTOH. Nilai yang dipakai aplikasi
| disimpan di tabel `settings` dan diubah pemilik lewat halaman Pengaturan.
| File ini hanya menjadi nilai awal saat tabel masih kosong.
|
*/

return [
    'defaults' => [
        'nama' => 'Kost Contoh',
        'tagline' => 'Kamar ber-AC dengan kamar mandi dalam di Palangka Raya',
        'deskripsi' => 'Kost 8 kamar di Jl. Badak XVII dengan lingkungan yang tenang. Semua kamar ber-AC dan punya kamar mandi dalam. Cocok untuk mahasiswa dan pekerja.',
        'alamat' => 'Jl. Badak XVII, Palangka Raya, Kalimantan Tengah',
        'whatsapp' => '080000000000',
        'tipe' => 'campur',
        // Peta tanpa API key; titik pastinya bisa diganti pemilik di halaman Pengaturan.
        'maps_embed' => 'https://maps.google.com/maps?q=Jl.%20Badak%20XVII%2C%20Palangka%20Raya&z=16&output=embed',
        'maps_link' => 'https://www.google.com/maps/search/?api=1&query=Jl.%20Badak%20XVII%2C%20Palangka%20Raya',
        'aturan' => "Jam tamu sampai pukul 21.00\nTamu lawan jenis dilarang masuk kamar\nDilarang membawa hewan peliharaan\nJaga kebersihan dapur dan kamar mandi bersama\nPembayaran sewa paling lambat pada tanggal jatuh tempo",
        'jam_survei' => 'Setiap hari, 08.00–17.00',
        'bank_nama' => 'Bank Contoh',
        'bank_nomor' => '0000000000',
        'bank_atas_nama' => 'Pemilik Kost',
        'tagihan_hari_sebelum' => '7',
        'denda_aktif' => '1',
        'denda_tipe' => 'harian',
        'denda_nominal' => '10000',
        'denda_toleransi' => '3',
        'denda_maks' => '100000',
        'data_contoh' => '1',
    ],
];
