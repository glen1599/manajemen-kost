<?php

/*
|--------------------------------------------------------------------------
| Profil kost
|--------------------------------------------------------------------------
|
| Nilai bawaan di bawah ini adalah DATA CONTOH. Di tahap berikutnya profil
| kost dipindahkan ke tabel `settings` agar bisa diubah pemilik dari halaman
| Pengaturan tanpa menyentuh kode.
|
*/

return [
    'nama' => env('KOST_NAMA', 'Kost Contoh'),
    'tagline' => env('KOST_TAGLINE', 'Kamar bersih dan tenang, dekat pusat kota'),
    'alamat' => env('KOST_ALAMAT', 'Jl. Contoh No. 1, Kasongan, Katingan'),
    'whatsapp' => env('KOST_WHATSAPP', '080000000000'),
    'data_contoh' => env('KOST_DATA_CONTOH', true),
];
