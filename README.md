# Jumala Living — Sistem Informasi & Reservasi Hunian Putri

![Status](https://img.shields.io/badge/Status-Active_Development-2e7d32?style=flat)
![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat&logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-38B2AC?style=flat&logo=tailwind-css&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=flat&logo=mysql&logoColor=white)

Aplikasi web resmi untuk **Jumala Living**, sebuah hunian kos khusus putri (*Premium Female Residence*) yang berlokasi di kawasan Lowokwaru, Malang, Jawa Timur. Platform ini menghubungkan calon penghuni dengan pengelola secara langsung—mulai dari eksplorasi kamar, pengecekan ketersediaan jadwal *real-time*, reservasi online, hingga pengelolaan operasional dan persetujuan booking di dashboard admin.

---

## Tentang Jumala Living Web

Website **Jumala Living** dirancang dengan arsitektur **properti tunggal (single-property)** agar seluruh pengalaman pengguna—baik di halaman publik maupun panel pengelola—terfokus penuh pada satu hunian secara terintegrasi:

- **Calon Penghuni** dapat melihat profil bangunan, video tur hunian, fasilitas bersama, daftar kamar dengan status ketersediaan aktual (`Kosong`, `Pending`, `Terisi`), memilih tanggal masuk pada kalender interaktif, melakukan pembayaran, serta menerima e-Ticket dan invoice PDF resmi.
- **Pengelola / Admin** memiliki pusat kendali untuk memperbarui profil & fasilitas gedung, mengelola unit kamar dan tarif sewa, memverifikasi pembayaran masuk, memperpanjang masa sewa penghuni, mengatur metode pembayaran serta tarif PPN, hingga memantau tingkat okupansi kamar.

---

## Fitur Utama

### 1. Portal Publik (Frontend)
- **Beranda & Profil Properti Dinamis:** Menampilkan informasi gedung, deskripsi, fasilitas bersama, galeri foto, pemutar video tur (`YouTube` / unggahan lokal), peta lokasi Google Maps, serta ulasan penghuni (*testimoni*) yang seluruhnya tersinkronisasi dari database.
- **Pencarian & Filter Kamar:** Pencarian nama/fasilitas kamar, filter rentang budget bulanan, filter status ketersediaan (`Kosong`, `Pending`, `Terisi`), dan pengurutan harga.
- **Halaman Detail Kamar:** Galeri foto interaktif (*lightbox*), video tur kamar, spesifikasi (`tipe_kamar`, `luas_kamar`, `lantai`), daftar fasilitas kamar & gedung, perbandingan tarif bulanan/tahunan beserta perhitungan hemat tahunan, serta rekomendasi unit kamar lain.
- **Dukungan Booking Periode Berikutnya:** Kamar yang sedang terisi tetap menyediakan opsi *Booking Periode Berikutnya* (memilih tanggal setelah masa sewa aktif berakhir) maupun tautan *Waiting List* via WhatsApp.

### 2. Sistem Reservasi, Pembayaran & e-Ticket
- **Formulir Booking 3 Langkah:** Pengisian data penyewa, pemilihan durasi sewa (`Bulanan` / `Tahunan`) serta tanggal *check-in* dengan kalender Flatpickr yang otomatis menandai rentang tanggal yang sudah terisi.
- **Kalkulasi Harga & PPN Otomatis (Server-Side):** Perhitungan total biaya, diskon promo, serta pajak/PPN (dapat diatur dari `0%` *all-in* hingga persentase tertentu di backend) dihitung ulang secara ketat di server untuk mencegah manipulasi nominal.
- **Multi-Metode Pembayaran:** Mendukung **Transfer Bank**, **E-Wallet**, **QRIS** (dengan proteksi agar tidak menampilkan kode QR yang belum diunggah pengelola), dan **Bayar di Tempat (COD)** beserta unggah bukti transfer ke penyimpanan privat.
- **e-Ticket & Invoice PDF:** Setiap reservasi menghasilkan tautan e-Ticket unik berbasis `access_token`, menampilkan status `Menunggu Verifikasi`, `Terkonfirmasi`, atau `Ditolak / Batal` (beserta alasan penolakan), serta unduhan bukti booking/kwitansi PDF (`barryvdh/laravel-dompdf`) dan notifikasi email otomatis.

### 3. Dashboard Admin (Backend)
- **Ringkasan Operasional:** Memantau jumlah kamar tersedia, kamar terisi, tingkat okupansi, permintaan booking tertunda, dan ringkasan transaksi.
- **Manajemen Kamar & Penghuni:** CRUD unit kamar lengkap, generator banyak unit kamar sekaligus, pengaturan tarif bulanan/tahunan & diskon, upload galeri foto/video kamar, *soft delete* kamar tanpa merusak riwayat transaksi lama, serta perpanjangan masa sewa penghuni aktif (`renew`).
- **Verifikasi & Persetujuan Booking:** Peninjauan bukti transfer dari penyimpanan privat, persetujuan (*Approve*) berbasis transaksi terkunci (`lockForUpdate`) yang otomatis menolak pengajuan pending lain yang bertabrakan jadwalnya, serta penolakan (*Reject*) beserta alasan preset/kustom.
- **Profil & Fasilitas Hunian:** Pengaturan nama hunian, alamat/wilayah Indonesia, tautan Google Maps, deskripsi, fasilitas bersama, galeri & video properti, serta pengaturan persentase PPN sewa.
- **Metode Pembayaran & Pajak (Super Admin):** Pengelolaan rekening bank, QRIS, e-wallet, COD, status aktif/nonaktif metode, serta pengaturan cepat tarif PPN (`0%` all-in atau custom `%`).
- **Testimoni, Sosial Media & Manajemen Akun:** Pengelolaan ulasan penghuni, tautan sosial media (otomatis terhubung ke navbar, footer, dan tombol WhatsApp), serta pembagian hak akses berbasis peran (`super_admin` dan `admin`).

### 4. Keamanan & Perlindungan Data
- Sanitasi konten HTML rich-text menggunakan `DOMDocument` *allowlist* (`App\Support\HtmlSanitizer`) untuk mencegah XSS.
- Penyimpanan bukti transfer penyewa pada disk privat (`storage/app/private`) yang hanya dapat diakses melalui endpoint admin terautentikasi.
- Perlindungan *rate limiting*, CSRF, header keamanan HTTP, serta dukungan verifikasi anti-bot **Cloudflare Turnstile** pada halaman login dan booking.

---

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12, MySQL 8
- **Frontend Publik:** Blade, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 7, Flatpickr
- **Dashboard Admin:** Blade, Bootstrap 5, Bootstrap Icons, Summernote
- **Dokumen & Utilitas:** `barryvdh/laravel-dompdf`, `phpunit/phpunit`

---

## Menjalankan Proyek Secara Lokal

1. **Instalasi dependensi & konfigurasi awal:**
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Konfigurasi database pada `.env`**, lalu jalankan migrasi, storage link, dan seeder:
   ```bash
   php artisan migrate
   php artisan storage:link
   php artisan db:seed
   ```
   Seeder awal (`DatabaseSeeder`) akan menyiapkan akun Super Admin default (`admin@example.com` / `password`), profil hunian `Jumala Living`, metode pembayaran awal (`PaymentMethodSeeder`), dan 5 data kamar contoh (`KamarKosanSeeder`).

3. **Build aset & jalankan server pengembangan:**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi melalui `http://127.0.0.1:8000` (panel admin di `http://127.0.0.1:8000/login`).

4. **Menjalankan pengujian otomatis:**
   ```bash
   php artisan test
   ```
