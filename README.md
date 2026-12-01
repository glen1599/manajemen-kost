# Manajemen Kost

[![Tests](https://github.com/glen1599/manajemen-kost/actions/workflows/tests.yml/badge.svg)](https://github.com/glen1599/manajemen-kost/actions/workflows/tests.yml)

Aplikasi web untuk mengelola kost 8 kamar: promosi kamar dan booking online, data penyewa dan kontrak, tagihan bulanan otomatis, verifikasi pembayaran, catatan keuangan, keluhan penghuni, serta REST API untuk aplikasi mobile.

Dibangun dengan **Laravel 13, MySQL, Blade + Tailwind CSS + Alpine.js**, dan **Laravel Sanctum**. Seluruh antarmuka berbahasa Indonesia dan nyaman dipakai di HP.

> Data di aplikasi demo (nama penyewa, harga, rekening) adalah **data contoh** dan ditandai demikian di tampilan. Foto kamar sementara berupa ilustrasi sampai foto asli diunggah.

| Halaman promosi | Dashboard pemilik |
|---|---|
| ![Beranda](docs/screenshots/beranda-desktop.png) | ![Dashboard](docs/screenshots/dashboard-desktop.png) |
| **Verifikasi pembayaran** | **Laporan keuangan** |
| ![Verifikasi pembayaran](docs/screenshots/verifikasi-pembayaran-desktop.png) | ![Laporan keuangan](docs/screenshots/laporan-keuangan-desktop.png) |

| Beranda (HP) | Portal penyewa | Tagihan penyewa | Keluhan | Dashboard (HP) |
|---|---|---|---|---|
| ![](docs/screenshots/beranda-hp.png) | ![](docs/screenshots/portal-penyewa-hp.png) | ![](docs/screenshots/tagihan-penyewa-hp.png) | ![](docs/screenshots/keluhan-penyewa-hp.png) | ![](docs/screenshots/dashboard-hp.png) |

---

## Daftar isi

1. [Latar belakang](#latar-belakang)
2. [Fitur](#fitur)
3. [Teknologi dan kesesuaian kebutuhan](#teknologi-dan-kesesuaian-kebutuhan)
4. [Arsitektur MVC](#arsitektur-mvc)
5. [Struktur database (ERD)](#struktur-database-erd)
6. [Instalasi](#instalasi)
7. [Akun demo](#akun-demo)
8. [Dokumentasi REST API](#dokumentasi-rest-api)
9. [Keamanan](#keamanan)
10. [Pengujian](#pengujian)
11. [Deploy ke server](#deploy-ke-server)

---

## Latar belakang

Pengelolaan kost kecil sering masih memakai buku catatan dan chat WhatsApp: siapa yang belum bayar, kamar mana yang kosong, berapa pengeluaran bulan ini, dan kapan kontrak penyewa berakhir. Akibatnya tagihan terlewat, bukti transfer tercecer di chat, dan pemilik sulit melihat laba bersih.

Aplikasi ini memindahkan semua itu ke satu tempat:

- **Calon penyewa** melihat kamar yang benar-benar kosong (status diperbarui otomatis) lalu booking atau minta survei tanpa perlu akun.
- **Pemilik** menerima booking, mencatat penyewa dan kontrak, menagih otomatis setiap bulan, memverifikasi bukti transfer, dan melihat laporan keuangan.
- **Penyewa** punya portal pribadi untuk melihat tagihan, mengunggah bukti bayar, mengunduh kuitansi, dan melaporkan kerusakan.

Komunikasi tetap lewat WhatsApp, karena itu yang dipakai pemilik dan penyewa sehari-hari. Aplikasi menyiapkan pesannya (pengingat tagihan, konfirmasi booking) lewat tautan `wa.me`, tanpa API berbayar.

## Fitur

### Halaman promosi (tanpa login)
- Beranda dengan **papan 8 pintu**: status setiap kamar (tersedia, dipesan, terisi) tampil sebagai deretan pintu bernomor
- Daftar dan detail kamar: foto, ukuran, fasilitas, harga per bulan, tombol **Booking / survei** dan **Tanya via WhatsApp**
- Fasilitas bersama, aturan kost, peta lokasi Google Maps, kontak WhatsApp
- SEO dasar: judul dan deskripsi per halaman, Open Graph, `sitemap.xml`, `robots.txt`

### Booking
- Form booking: data calon penyewa, kamar, rencana masuk, durasi sewa, jadwal survei
- Kode booking dan halaman cek status (kode + nomor WhatsApp), dilindungi URL bertanda tangan
- Pemilik **menerima / menolak / membatalkan** booking. Booking yang diterima membuat kamar berstatus *dipesan*
- Pencatatan **uang muka (DP)** dan batas pelunasan, lalu **konversi** booking menjadi data penyewa + kontrak

### Kamar, penyewa, kontrak
- CRUD kamar dengan foto (bisa beberapa sekaligus), fasilitas, dan **riwayat penghuni**
- Data penyewa: identitas, kontak darurat, **scan KTP di penyimpanan privat**, NIK terenkripsi
- Akun portal untuk penyewa (kata sandi bisa dikirim lewat WhatsApp)
- Kontrak sewa: buat, **perpanjang** (riwayat tetap utuh), dan **akhiri**. Status kamar ikut berubah otomatis

### Tagihan dan pembayaran
- **Tagihan bulanan otomatis** lewat scheduler Laravel, dibuat beberapa hari sebelum jatuh tempo
- Komponen tambahan: listrik, air, biaya lain, potongan. DP booking otomatis memotong tagihan pertama
- **Denda keterlambatan** tetap atau per hari, dengan masa toleransi dan batas maksimal (diatur di Pengaturan)
- Penyewa **unggah bukti transfer**, pemilik **verifikasi atau tolak**. Pembayaran **tunai** dicatat langsung
- Status: belum bayar, menunggu verifikasi, lunas, terlambat
- **Kuitansi PDF** otomatis setelah lunas
- Tombol **Kirim pengingat WhatsApp** dengan rincian tagihan, total, jatuh tempo, dan rekening

### Keuangan
- Pemasukan otomatis dari pembayaran yang sudah diverifikasi + DP booking (tidak dicatat dua kali)
- Pengeluaran per kategori (listrik, air, internet, perbaikan, kebersihan, lainnya) dengan **foto nota**
- **Laporan bulanan & tahunan**: pemasukan, pengeluaran, laba bersih, okupansi, daftar tunggakan
- Grafik pendapatan vs pengeluaran dan tingkat hunian (Chart.js)
- **Ekspor PDF dan Excel** (5 sheet: ringkasan, per bulan, pemasukan, pengeluaran, tunggakan)

### Dashboard pemilik
- Kamar terisi/kosong dan okupansi, pemasukan bulan ini, total tunggakan, booking baru, bukti bayar yang perlu diverifikasi, keluhan terbuka
- Daftar tagihan yang lewat atau mendekati jatuh tempo, lengkap dengan tombol pengingat
- Kontrak yang berakhir dalam 30 hari

### Portal penyewa
- Tagihan berjalan, riwayat pembayaran, unduh kuitansi
- Unggah bukti transfer (nomor rekening bisa disalin sekali ketuk)
- Ajukan **keluhan dengan foto** dan pantau statusnya (diajukan → diproses → selesai)
- Kontrak saya, aturan kost, pengumuman dari pemilik, ubah profil dan kata sandi

### REST API
- Token **Laravel Sanctum**, format JSON seragam, pesan error berbahasa Indonesia. Lihat [Dokumentasi REST API](#dokumentasi-rest-api)

## Teknologi dan kesesuaian kebutuhan

| Kebutuhan | Penerapan di proyek ini |
|---|---|
| **Pemrograman berorientasi objek** | Service class untuk logika bisnis (`InvoiceGenerator`, `LateFeeCalculator`, `PaymentService`, `BookingService`, `ContractService`, `FinancialReportService`, dll.), PHP **Enum** dengan method (`InvoiceStatus::label()`, `->color()`), value object `ReportPeriod`, dependency injection lewat constructor |
| **Konsep MVC** | Model Eloquent di `app/Models`, View Blade di `resources/views`, Controller tipis di `app/Http/Controllers` yang hanya memanggil Service |
| **Web framework** | Laravel 13: routing, middleware, Form Request, Policy, scheduler, Eloquent, Blade components, queue-ready |
| **REST API + JSON** | `/api/v1` dengan Sanctum, API Resource per model, format `{ success, message, data, meta }`, rate limiting |
| **JavaScript** | Alpine.js (menu, tab, form interaktif), Chart.js (grafik, dimuat hanya di halaman yang butuh), Vite |
| **Database MySQL** | Migration dengan foreign key dan index, relasi Eloquent, seeder data demo, factory untuk test |

Paket utama: `laravel/sanctum`, `barryvdh/laravel-dompdf` (PDF), `maatwebsite/excel` (Excel), `mallardduck/blade-lucide-icons` (ikon), Tailwind CSS 4, Alpine.js, Chart.js, font Plus Jakarta Sans.

## Arsitektur MVC

Controller menerima request, Form Request memvalidasi, Policy memeriksa hak akses, Service menjalankan aturan bisnis, Model menyimpan data, lalu View (atau API Resource) menampilkan hasil. Aturan bisnis yang sama dipakai halaman web, REST API, dan scheduler.

```
app/
├── Console/Commands/      tagihan:buat, tagihan:tandai-terlambat
├── Enums/                 RoomStatus, BookingStatus, ContractStatus, InvoiceStatus,
│                          PaymentStatus, PaymentMethod, ComplaintStatus, ExpenseCategory, UserRole, …
├── Exports/               FinancialReportExport + Sheets/ReportSheet (Excel)
├── Http/
│   ├── Controllers/
│   │   ├── Public/        beranda, kamar, booking, sitemap
│   │   ├── Admin/         dashboard, kamar, penyewa, kontrak, booking, tagihan,
│   │   │                  pembayaran, pengeluaran, laporan, keluhan, pengumuman, pengaturan
│   │   ├── Tenant/        portal penyewa
│   │   └── Api/V1/        REST API
│   ├── Middleware/        EnsureUserHasRole (role:admin / role:penyewa)
│   ├── Requests/          Form Request untuk setiap form (web dan API)
│   └── Resources/Api/V1/  bentuk JSON setiap model
├── Models/                User, Room, RoomPhoto, Facility, Tenant, Booking, Contract, Invoice,
│                          InvoiceItem, Payment, Expense, Complaint, Announcement, Setting
├── Policies/              Room, Tenant, Invoice, Payment, Complaint
├── Services/              logika bisnis (lihat tabel di atas)
└── Support/               ApiResponse, Rupiah, ReportPeriod, Navigation
database/  migrations · factories · seeders (data demo lengkap)
resources/views/  components (layout, papan pintu, input, badge, …) · public · admin · tenant · pdf
tests/Feature/  Auth · Admin · Billing · Finance · Tenant · Api · Booking · Halaman publik
```

## Struktur database (ERD)

```mermaid
erDiagram
  users ||--o| tenants : "akun portal"
  tenants ||--o{ contracts : memiliki
  rooms ||--o{ contracts : disewa
  rooms ||--o{ room_photos : punya
  rooms }o--o{ facilities : facility_room
  rooms ||--o{ bookings : dipesan
  bookings |o--o| contracts : "dikonversi jadi"
  contracts ||--o{ contracts : "diperpanjang (parent_id)"
  contracts ||--o{ invoices : menghasilkan
  invoices ||--|{ invoice_items : berisi
  invoices ||--o{ payments : dibayar
  tenants ||--o{ complaints : mengajukan
  rooms ||--o{ complaints : lokasi
  users ||--o{ expenses : mencatat
  users ||--o{ announcements : menulis

  users { bigint id PK
    string name
    string email UK
    string phone
    string password "bcrypt"
    string role "admin | penyewa" }
  rooms { bigint id PK
    string code UK "K01"
    string name
    tinyint floor
    string size
    int monthly_price
    string status "tersedia | dipesan | terisi" }
  room_photos { bigint id PK
    bigint room_id FK
    string path
    smallint sort_order }
  facilities { bigint id PK
    string name
    string icon
    string scope "kamar | umum" }
  tenants { bigint id PK
    bigint user_id FK "nullable, unique"
    string full_name
    text nik "terenkripsi"
    string phone
    string emergency_name
    string emergency_phone
    string ktp_path "disk privat" }
  bookings { bigint id PK
    string code UK
    bigint room_id FK
    string name
    string phone
    date planned_move_in
    tinyint duration_months
    datetime survey_at
    string status "baru | diterima | ditolak | dikonversi | batal"
    int dp_amount
    date dp_deadline
    datetime dp_paid_at
    bigint contract_id FK }
  contracts { bigint id PK
    string number UK
    bigint tenant_id FK
    bigint room_id FK
    bigint parent_id FK
    date start_date
    date end_date
    int monthly_rent
    int deposit
    tinyint due_day
    string status "aktif | diperpanjang | selesai" }
  invoices { bigint id PK
    string number UK
    bigint contract_id FK
    date period_start "unik per kontrak"
    date due_date
    int late_fee
    int total
    string status "belum_bayar | menunggu_verifikasi | lunas | terlambat" }
  invoice_items { bigint id PK
    bigint invoice_id FK
    string type "sewa | listrik | air | lainnya | potongan"
    int amount }
  payments { bigint id PK
    bigint invoice_id FK
    int amount
    string method "transfer | tunai"
    string proof_path "disk privat"
    string status "menunggu | diterima | ditolak"
    string receipt_number UK }
  expenses { bigint id PK
    string category
    int amount
    date spent_on
    string receipt_path "disk privat" }
  complaints { bigint id PK
    bigint tenant_id FK
    bigint room_id FK
    string title
    string photo_path "disk privat"
    string status "diajukan | diproses | selesai" }
  announcements { bigint id PK
    string title
    boolean is_pinned
    datetime published_at }
  settings { string key PK
    text value }
```

Catatan desain:
- Uang disimpan sebagai **bilangan bulat rupiah** untuk menghindari pembulatan desimal.
- `rooms.status` disimpan (cepat dibaca halaman publik), tetapi hanya `RoomStatusService` yang mengubahnya dari data kontrak dan booking.
- `invoices` punya index unik `(contract_id, period_start)`, jadi generator tagihan aman dijalankan berkali-kali.
- Profil kost (nama, alamat, WhatsApp, aturan, rekening, aturan denda) ada di tabel `settings` dan diubah pemilik dari halaman Pengaturan.

## Instalasi

Kebutuhan: PHP 8.4 atau lebih baru (dengan ekstensi `pdo_mysql`, `gd`, `zip`, `intl`, `mbstring`, `bcmath`), Composer, Node.js 20+, MySQL 8 (misalnya lewat DBngin, XAMPP, atau Laragon).

```bash
git clone <url-repo> manajemen-kost
cd manajemen-kost
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Buat database lalu sesuaikan `DB_*` di `.env` (bawaan: `kost_db`, user `root`, tanpa kata sandi, `127.0.0.1:3306`):

```bash
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE kost_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`.

**Tagihan otomatis** berjalan lewat scheduler. Saat pengembangan, jalankan `php artisan schedule:work`. Bisa juga memanggil perintahnya langsung:

```bash
php artisan tagihan:tandai-terlambat
php artisan tagihan:buat
php artisan tagihan:buat --tanggal=2026-12-01   # uji coba seolah-olah tanggal tertentu
```

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik / admin | `admin@kost.test` | `password` |
| Penyewa (Budi Santoso, Kamar 4) | `penyewa@kost.test` | `password` |

Data demo berisi 8 kamar, 7 penyewa (1 sudah keluar), 4 booking, sekitar 45 tagihan (lunas, terlambat dengan denda, menunggu verifikasi, belum bayar), pengeluaran rutin sejak September 2025, 3 keluhan, dan 3 pengumuman. **Ganti kata sandi akun demo sebelum dipakai sungguhan.**

## Dokumentasi REST API

- Base URL: `http://127.0.0.1:8000/api/v1`
- Kirim header `Accept: application/json`
- Endpoint yang butuh login memakai header `Authorization: Bearer <token>`
- Batas: 60 permintaan/menit, login 5 kali/menit, booking 5 kali/jam per IP

### Format respons

```json
{ "success": true, "message": "Daftar kamar berhasil diambil.", "data": [], "meta": {} }
```

```json
{ "success": false, "message": "Data yang dikirim tidak valid.", "errors": { "nomor_hp": ["Nomor WhatsApp harus nomor Indonesia, misalnya 081234567890."] } }
```

| Kode | Arti |
|---|---|
| 200 / 201 | Berhasil / data baru dibuat |
| 401 | Token tidak ada atau kedaluwarsa |
| 403 | Tidak punya akses (misalnya membuka tagihan penyewa lain) |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal, rincian di `errors` |
| 429 | Terlalu banyak permintaan |

### Daftar endpoint

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| POST | `/auth/login` | publik | Tukar email + kata sandi dengan token |
| POST | `/auth/logout` | token | Cabut token yang dipakai |
| GET | `/auth/me` | token | Profil + kontrak aktif (penyewa) |
| GET | `/kamar` | publik | Daftar kamar, filter `?status=tersedia` |
| GET | `/kamar/{kode}` | publik | Detail kamar, foto, fasilitas |
| POST | `/booking` | publik | Ajukan booking |
| GET | `/booking/{kode}?nomor_hp=` | publik | Cek status booking |
| GET | `/tagihan` | penyewa | Tagihan sendiri, paginasi, filter `?status=` |
| GET | `/tagihan/{nomor}` | penyewa | Detail, rincian, riwayat pembayaran |
| POST | `/tagihan/{nomor}/pembayaran` | penyewa | Unggah bukti transfer (multipart) |
| GET | `/tagihan/{nomor}/kuitansi` | penyewa | Kuitansi PDF (setelah lunas) |
| GET | `/pembayaran` | penyewa | Riwayat pembayaran |
| GET | `/keluhan` | penyewa | Keluhan sendiri |
| POST | `/keluhan` | penyewa | Ajukan keluhan (multipart bila ada foto) |
| GET | `/keluhan/{id}` | penyewa | Detail keluhan |
| GET | `/pengumuman` | penyewa | Pengumuman yang sudah terbit |

### Contoh

Contoh respons di bawah diambil dari data demo dan **disingkat**; sebagian kolom (misalnya `deskripsi`, `periode_mulai`, `kamar`) tidak ditampilkan.

**Login**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"penyewa@kost.test","password":"password","nama_perangkat":"Android Budi"}'
```

```json
{
  "success": true,
  "message": "Berhasil masuk.",
  "data": {
    "token": "1|Ht3N…",
    "tipe_token": "Bearer",
    "kedaluwarsa_pada": "2026-12-21T09:50:12+07:00",
    "pengguna": {
      "id": 2, "nama": "Budi Santoso", "email": "penyewa@kost.test", "nomor_hp": "080000000001", "peran": "penyewa",
      "kontrak_aktif": { "nomor": "KTR-202611-0001", "mulai": "2026-06-05", "berakhir": "2027-06-04", "sewa_per_bulan": 1500000, "tanggal_jatuh_tempo": 5, "status": "aktif" }
    }
  }
}
```

**Daftar kamar tersedia**

```bash
curl "http://127.0.0.1:8000/api/v1/kamar?status=tersedia" -H "Accept: application/json"
```

```json
{
  "success": true,
  "message": "Daftar kamar berhasil diambil.",
  "data": [
    {
      "kode": "K03", "nama": "Kamar 3", "lantai": 1, "ukuran": "3 × 4 m",
      "harga_per_bulan": 1500000, "status": "tersedia", "status_label": "Tersedia",
      "foto_utama": null,
      "fasilitas": ["Kasur & bantal", "Lemari pakaian", "Meja & kursi belajar", "Kamar mandi dalam", "AC"],
      "url": "http://127.0.0.1:8000/kamar/K03"
    }
  ],
  "meta": { "total": 1, "tersedia": 1 }
}
```

**Booking**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/booking \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"kode_kamar":"K03","nama":"Rina Marlina","nomor_hp":"081234567890","rencana_masuk":"2026-12-01","durasi_bulan":6,"jadwal_survei":"2026-11-25 10:00"}'
```

Respons `201` berisi `kode` booking, `status: "baru"`, dan data kamar. Status dicek lewat `GET /booking/{kode}?nomor_hp=081234567890`.

**Tagihan penyewa**

```bash
curl "http://127.0.0.1:8000/api/v1/tagihan?status=terlambat" \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

```json
{
  "success": true,
  "message": "Daftar tagihan berhasil diambil.",
  "data": [
    {
      "nomor": "INV-202611-0001", "periode": "November 2026", "jatuh_tempo": "2026-11-05",
      "status": "terlambat", "status_label": "Terlambat",
      "subtotal": 1500000, "denda": 100000, "total": 1600000, "bisa_dibayar": true,
      "rincian": [ { "jenis": "sewa", "jenis_label": "Sewa kamar", "keterangan": "Sewa Kamar 4 November 2026", "jumlah": 1500000 } ],
      "kuitansi_url": null
    }
  ],
  "meta": { "total_belum_lunas": 1600000, "halaman": 1, "per_halaman": 12, "total": 1, "halaman_terakhir": 1 }
}
```

**Unggah bukti transfer**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/tagihan/INV-202611-0001/pembayaran \
  -H "Accept: application/json" -H "Authorization: Bearer <token>" \
  -F "bukti=@bukti-transfer.jpg" -F "jumlah=1600000" -F "tanggal_bayar=2026-11-21" -F "catatan=Transfer dari BRI"
```

Respons `201`: pembayaran berstatus `menunggu` dan tagihan menjadi `menunggu_verifikasi`. Bukti transfer tidak pernah dikirim sebagai URL; API hanya memberi `"ada_bukti": true`.

**Ajukan keluhan**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/keluhan \
  -H "Accept: application/json" -H "Authorization: Bearer <token>" \
  -F "judul=Kran kamar mandi bocor" -F "penjelasan=Menetes sejak kemarin" -F "foto=@kran.jpg"
```

## Keamanan

- Kata sandi di-hash (bcrypt); login dibatasi 5 percobaan
- Proteksi CSRF pada semua form web; token Sanctum untuk API dengan masa berlaku 30 hari
- Hak akses per peran lewat middleware `role` dan **Policy** per data (penyewa hanya bisa melihat tagihan, bukti bayar, dan keluhannya sendiri)
- Scan KTP, bukti transfer, foto nota, dan foto keluhan disimpan di **disk privat** dan hanya dikirim lewat route yang dicek Policy
- NIK dienkripsi di database dan ditampilkan tersamar
- Validasi unggahan: tipe (MIME) dan ukuran maksimal 4 MB
- Form publik: rate limit, kolom jebakan bot, URL status booking bertanda tangan
- Saat pengembangan: `preventLazyLoading` (deteksi query N+1) dan `preventSilentlyDiscardingAttributes`

## Pengujian

131 Feature dan Unit test (PHPUnit) untuk alur utama: login dan hak akses, kamar/penyewa/kontrak, booking, pembuatan tagihan, denda, verifikasi pembayaran, laporan keuangan, keluhan, dan REST API.

```bash
php artisan test
```

Test memakai SQLite di memori. `phpunit.xml` memaksa database `:memory:`, jadi data MySQL tidak tersentuh. GitHub Actions menjalankan seluruh test, cek gaya kode (Pint), dan build aset di PHP 8.4 dan 8.5 setiap ada push ke `main` dan setiap pull request.

Screenshot di README dibuat ulang dengan perintah di bawah. Butuh Node.js 22+ dan Chrome, Brave, atau Edge; tanpa paket tambahan.

```bash
node docs/screenshots/ambil-screenshot.mjs http://127.0.0.1:8000
```

## Deploy ke server

Pilihan sesuai anggaran. Harga dan paket penyedia sering berubah, jadi cek ketentuan terbaru sebelum memilih.

| Pilihan | Cocok untuk | Catatan |
|---|---|---|
| **Shared hosting dengan cPanel** (penyedia lokal) | Dipakai sungguhan oleh pemilik kost dengan biaya rendah | Pastikan PHP 8.4+, MySQL, akses SSH, Composer, dan **cron job** tersedia. Arahkan *document root* ke folder `public/` |
| **VPS kecil** (1 GB RAM cukup) | Kontrol penuh dan performa lebih stabil | Nginx + PHP-FPM + MySQL. Bisa diatur manual atau dengan panel/alat deploy Laravel |
| **Laravel Cloud** | Deploy cepat dari GitHub tanpa mengurus server | Layanan resmi Laravel; cek paket dan kuota terbaru |
| **Platform PaaS** (misalnya Railway atau Render) | Demo portofolio | Biasanya butuh MySQL terpisah dan penyimpanan file permanen; cek ketentuan paket gratisnya |

Langkah umum di server:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Atur di `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, kredensial database, lalu `php artisan key:generate` sekali saja.

Aktifkan scheduler dengan satu cron:

```
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

Sebelum dipakai sungguhan:
- Ganti kata sandi akun admin demo dan hapus akun penyewa demo
- Isi **Admin → Pengaturan** (nama kost, WhatsApp, rekening, titik peta, aturan, denda)
- Unggah foto asli setiap kamar
- Pasang HTTPS (umumnya gratis lewat Let's Encrypt dari panel hosting)
- Jadwalkan backup database dan folder `storage/app` secara berkala

---

Dibuat oleh **Glen Devit Renaldi** sebagai aplikasi nyata untuk kost di Jl. Badak XVII, Palangka Raya, sekaligus portofolio Web Developer.
