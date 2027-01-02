# GoodEvent

Aplikasi tiket acara berbasis website dengan tiket bertanda tangan kriptografi, QR yang berganti setiap 30 detik, dan pemindahan hak tiket secara resmi. Proyek UAS Kriptografi, Jalur 2: Implementasi Kriptografi pada Aplikasi.

**Tim "Bentar, Belum Kepikiran"**

| Nama | NIM | Peran |
|---|---|---|
| Bevann Stivens | A11.2025.16562 | Project manager, dokumen kebutuhan, dan laporan |
| Kynan Hakim Radyalih | A11.2025.16254 | Backend dan kriptografi |
| Yanuar Rizqi Kuncorojati | A11.2025.16402 | Frontend, pemindai QR, dan tes antarmuka |

## Fitur

- **Penyelenggara** (`organizer`): membuat event, menerbitkan tiket, melihat rekap tiket, dan memindai tiket event miliknya.
- **Pembeli** (`holder`): mendaftar, mengklaim tiket, menampilkan QR, serta memindahkan tiket ke pembeli lain.
- **Petugas** (`staff`): memindai QR lewat kamera atau memasukkan token secara manual.

## Kebutuhan perangkat

| Kebutuhan | Versi |
|---|---|
| PHP | 8.4.1 atau lebih baru (disyaratkan oleh `composer.lock`) |
| Ekstensi PHP | `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip` |
| Composer | 2.x |
| Node.js | 20.19 ke atas pada seri 20, atau 22.12 ke atas |
| Git | versi apa pun yang masih didukung |
| Browser | Chrome, Edge, atau Firefox terbaru. Kamera diperlukan untuk pemindaian |

Basis data memakai SQLite, sehingga tidak perlu memasang server basis data.

## Langkah menjalankan

1. Ambil kode dan pasang dependensi.

   ```bash
   git clone https://github.com/vanndebush/good-event.git
   cd good-event
   composer install
   npm ci
   ```

2. Buat berkas konfigurasi dan basis data.

   ```bash
   php -r "copy('.env.example', '.env');"
   php artisan key:generate
   php -r "touch('database/database.sqlite');"
   ```

3. Buat kunci HMAC sendiri.

   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Buka `.env`, isi `TICKET_HMAC_KEY` dengan hasil perintah di atas, lalu isi `DEMO_PASSWORD` dengan kata sandi bebas untuk akun demo.

4. Siapkan tabel dan data uji. **Perintah ini menghapus seluruh isi basis data lokal.**

   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

5. Bangun aset dan jalankan aplikasi.

   ```bash
   npm run build
   php artisan serve
   ```

6. Buka <http://localhost:8000>. Kamera hanya aktif di `localhost` atau HTTPS.

## Akun demo

Semua akun memakai kata sandi yang Anda isi pada `DEMO_PASSWORD`.

| Peran | Email |
|---|---|
| Penyelenggara | `org@goodevent.demo` |
| Pembeli A | `holder1@goodevent.demo` |
| Pembeli B | `holder2@goodevent.demo` |
| Petugas | `staff@goodevent.demo` |

## Kriptografi

| Data | Teknik | Lokasi kode |
|---|---|---|
| Tanda tangan tiket | SHA-256, lalu HMAC-SHA256 | `app/Services/TicketSignatureService.php` |
| Token QR 30 detik | HMAC-SHA256 dan nonce 16 byte dari CSPRNG | `app/Services/QrTokenService.php` |
| Validasi saat scan | Hitung ulang HMAC, bandingkan dengan `hash_equals()` | `app/Services/TicketScanService.php` |
| Kode transfer 6 digit | CSPRNG, disimpan sebagai HMAC-SHA256 | `app/Services/TicketTransferService.php` |

Kunci hanya dibaca server dari `.env`, yang tidak ikut masuk Git. Jika kunci diganti, semua tanda tangan lama menjadi tidak valid, sehingga data uji perlu dibuat ulang dengan `php artisan migrate:fresh --seed`.

Rincian format data ada di [REQUIREMENTS.md](REQUIREMENTS.md#8-spesifikasi-kriptografi).

## Pengujian

```bash
php artisan test
npm test
```

## Penanganan masalah

| Pesan atau gejala | Penyebab dan solusi |
|---|---|
| `DEMO_PASSWORD is not configured` | Isi `DEMO_PASSWORD` di `.env`, lalu ulangi langkah 4 |
| `TICKET_HMAC_KEY is not configured` | Isi `TICKET_HMAC_KEY` di `.env` sesuai langkah 3 |
| Login ditolak walaupun kata sandi benar | Lima kali salah mengunci login selama 60 detik |
| Semua tiket menjadi `DATA_TAMPERED` | Kunci HMAC berubah. Jalankan `php artisan migrate:fresh --seed` |

## Pustaka pihak lain

| Pustaka | Kegunaan | Lisensi |
|---|---|---|
| [Laravel 13](https://laravel.com) | Kerangka kerja backend | MIT |
| [Tailwind CSS 4](https://tailwindcss.com) | Gaya tampilan | MIT |
| [Vite 8](https://vite.dev) | Pembangun aset frontend | MIT |
| [qrcode](https://github.com/soldair/node-qrcode) | Membuat gambar QR | MIT |
| [jsQR](https://github.com/cozmo/jsQR) | Membaca QR dari kamera | Apache-2.0 |
| [Pest 5](https://pestphp.com) | Pengujian PHP | MIT |

Daftar lengkap ada di `composer.json` dan `package.json`.
