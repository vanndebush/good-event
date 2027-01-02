# GoodEvent: Requirement Aplikasi

Versi 1.3 · 2 Januari 2027 · Acuan bersama tim "Bentar, Belum Kepikiran"

Dokumen ini adalah acuan utama. Jika prototype atau spesifikasi lama berbeda, **ikuti dokumen ini**. Perubahan pada nama tabel, kolom, route, atau format JSON harus disepakati bertiga, lalu dokumen ini diperbarui.

| Anggota | Peran | Branch | Tanggung jawab |
|---|---|---|---|
| Bevann | Project Manager | `docs` | Fondasi, review, deployment, pengujian, laporan |
| Kynan | Backend | `backend` | Migration, model, controller, service, kriptografi |
| Yanuar | Frontend | `frontend` | Blade, Tailwind, JavaScript, QR, kamera |

## Daftar isi

1. [Ruang lingkup](#1-ruang-lingkup)
2. [Teknologi](#2-teknologi)
3. [Aturan penamaan](#3-aturan-penamaan)
4. [Database](#4-database)
5. [Konfigurasi dan kunci](#5-konfigurasi-dan-kunci)
6. [Kontrak route](#6-kontrak-route)
7. [Urutan pengerjaan dan fitur](#7-urutan-pengerjaan-dan-fitur)
8. [Spesifikasi kriptografi](#8-spesifikasi-kriptografi)
9. [Aturan keamanan](#9-aturan-keamanan)
10. [Aturan kerja Git](#10-aturan-kerja-git)
11. [Perubahan dari proposal W-2](#11-perubahan-dari-proposal-w-2)
12. [Jadwal Tugas 6](#12-jadwal-tugas-6)

---

## 1. Ruang lingkup

**Dibuat:** register, login, pembuatan event, penerbitan tiket, klaim tiket, QR berotasi 30 detik, scan tiket, transfer tiket.

**Tidak dibuat:** pembayaran, checkout, harga, kategori tiket, reset password, verifikasi email, notifikasi real-time, edit dan hapus event, serta katalog publik terpisah (event tampil di beranda). Jangan mengonversi halaman prototype `checkout`, `order-summary`, dan `payment-status`.

| Peran | Nilai `role` | Bisa melakukan |
|---|---|---|
| Penyelenggara | `organizer` | Membuat event, menerbitkan tiket, melihat rekap, memindai tiket event miliknya |
| Pembeli | `holder` | Klaim tiket, menampilkan QR, transfer tiket |
| Petugas | `staff` | Memindai tiket |

## 2. Teknologi

| Bagian | Pilihan |
|---|---|
| Framework | Laravel 13, PHP 8.4.1 atau lebih baru, tanpa starter kit |
| Tampilan | Blade, Tailwind CSS, Vanilla JavaScript (ES modules lewat Vite) |
| Database lokal | SQLite |
| Database hosting | MySQL dengan InnoDB |
| Pembuat QR | paket npm `qrcode` |
| Pembaca QR | paket npm `jsqr` dengan `getUserMedia` |

Jangan menambah library tanpa memberi tahu tim. Setiap library pihak lain harus dicantumkan di `README.md`, karena diminta di Tugas 5.

## 3. Aturan penamaan

**Kode memakai bahasa Inggris. Teks antarmuka juga bahasa Inggris**, mengikuti prototype. Pesan commit memakai bahasa Inggris. Komentar boleh bahasa Indonesia.

| Hal | Format | Contoh |
|---|---|---|
| Tabel | snake_case, jamak | `ticket_transfers` |
| Kolom | snake_case | `ownership_version` |
| Foreign key | nama relasi + `_id` | `owner_id`, `event_id` |
| Kolom waktu | berakhiran `_at` | `expires_at`, `used_at` |
| Model | PascalCase, tunggal | `TicketTransfer` |
| Controller | PascalCase + `Controller` | `TicketTransferController` |
| Service | PascalCase + `Service` | `QrTokenService` |
| Form Request | kata kerja + objek + `Request` | `StoreEventRequest` |
| Method dan variabel PHP | camelCase | `$ownedTickets`, `issueTickets()` |
| Variabel JavaScript | camelCase | `expiresIn` |
| Key JSON dan `name` input | snake_case | `expires_in`, `starts_date` |
| URL | kebab-case, jamak | `/holder/transfers` |
| Nama route | dipisah titik | `holder.tickets.show` |
| File Blade | kebab-case | `ticket-status.blade.php` |
| Enum case PHP | PascalCase | `TicketStatus::TransferPending` |
| Nilai enum di database | snake_case, huruf kecil | `transfer_pending` |
| ID elemen HTML | kebab-case | `qr-canvas` |

### Kamus istilah

Pakai istilah di kolom kiri saja.

| Pakai | Jangan pakai | Arti |
|---|---|---|
| `holder` | buyer, customer, pembeli | Peran pengguna yang memegang tiket |
| `owner` | user, holder | Pemilik sah satu tiket (`owner_id`) |
| `organizer` | admin, creator | Pembuat event |
| `staff` | scanner, officer | Petugas scan |
| `claim` | buy, purchase, order | Mengambil tiket yang tersedia |
| `venue` | location, place | Lokasi event |
| `sender`, `recipient` | from, to, receiver | Pihak dalam transfer |
| `qr_token` | credential, qr_code | Teks bertanda tangan di dalam QR |
| `transfer_code` | otp, pin | Kode 6 digit |

## 4. Database

Semua waktu disimpan dalam **UTC** dan ditampilkan dalam **Asia/Jakarta (WIB)**. Tabel bawaan Laravel (`sessions`, `cache`, `jobs`) dibiarkan apa adanya.

### 4.1 `users`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint, PK | |
| `name` | string(100) | wajib |
| `email` | string | unik, disimpan huruf kecil |
| `password` | string | di-hash otomatis oleh Laravel |
| `role` | string(20) | enum `UserRole`, default `holder` |
| `created_at`, `updated_at` | timestamp | |

### 4.2 `events`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint, PK | |
| `organizer_id` | FK ke `users` | wajib |
| `title` | string(150) | wajib |
| `description` | text | wajib |
| `venue` | string(150) | wajib |
| `starts_at` | datetime | wajib |
| `banner_path` | string | boleh kosong |
| `capacity` | unsigned integer | 1 sampai 500 |
| `status` | string(20) | enum `EventStatus`, default `published` |
| `created_at`, `updated_at` | timestamp | |

### 4.3 `tickets`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | ULID, PK | huruf kecil, 26 karakter |
| `event_id` | FK ke `events` | wajib, diberi index |
| `owner_id` | FK ke `users` | kosong jika belum diklaim |
| `status` | string(20) | enum `TicketStatus`, default `available` |
| `ownership_version` | unsigned integer | default `0` |
| `signature` | string(64) | tag HMAC, lihat [8.1](#81-tanda-tangan-tiket) |
| `issued_at` | datetime | wajib |
| `claimed_at` | datetime | boleh kosong |
| `used_at` | datetime | boleh kosong |
| `scanned_by` | FK ke `users` | petugas yang memindai, boleh kosong |
| `created_at`, `updated_at` | timestamp | |

### 4.4 `ticket_transfers`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | ULID, PK | huruf kecil, 26 karakter |
| `ticket_id` | char(26), FK ke `tickets` | wajib, diberi index |
| `sender_id` | FK ke `users` | wajib |
| `recipient_id` | FK ke `users` | wajib, diberi index |
| `code_hash` | string(64) | lihat [8.3](#83-kode-transfer) |
| `status` | string(20) | enum `TransferStatus`, default `pending` |
| `failed_attempts` | unsigned tiny integer | default `0` |
| `expires_at` | datetime | waktu dibuat + 5 menit |
| `resolved_at` | datetime | boleh kosong |
| `created_at`, `updated_at` | timestamp | |

### 4.5 Enum (`app/Enums`)

| Enum | Nilai |
|---|---|
| `UserRole` | `organizer`, `holder`, `staff` |
| `EventStatus` | `published` |
| `TicketStatus` | `available`, `active`, `transfer_pending`, `used` |
| `TransferStatus` | `pending`, `accepted`, `cancelled`, `expired` |

### 4.6 Nama relasi model

| Model | Relasi |
|---|---|
| `User` | `organizedEvents`, `ownedTickets`, `sentTransfers`, `receivedTransfers` |
| `Event` | `organizer`, `tickets` |
| `Ticket` | `event`, `owner`, `scanner`, `transfers` |
| `TicketTransfer` | `ticket`, `sender`, `recipient` |

### 4.7 Perpindahan status tiket

| Dari | Ke | Pemicu | `ownership_version` |
|---|---|---|---|
| (baru) | `available` | Event dibuat | 0 |
| `available` | `active` | Diklaim | menjadi 1 |
| `active` | `transfer_pending` | Transfer dimulai | tetap |
| `transfer_pending` | `active` | Transfer batal atau kedaluwarsa | tetap |
| `transfer_pending` | `active` | Transfer diterima, `owner_id` berganti | bertambah 1 |
| `active` | `used` | Scan berhasil | tetap |

Perpindahan lain tidak diperbolehkan. **Setiap perpindahan wajib menghitung ulang `signature`.**

### 4.8 Akun seeder

| Nama | Email | Peran |
|---|---|---|
| Demo Organizer | `org@goodevent.demo` | `organizer` |
| Demo Holder A | `holder1@goodevent.demo` | `holder` |
| Demo Holder B | `holder2@goodevent.demo` | `holder` |
| Demo Staff | `staff@goodevent.demo` | `staff` |

Password semua akun demo dibaca dari `DEMO_PASSWORD` di `.env`. Seeder juga membuat 2 event contoh. Tiketnya diterbitkan lewat `EventService` pada Tahap 2, agar `signature`-nya benar.

## 5. Konfigurasi dan kunci

Isi `.env.example` dengan nama variabel saja, **tanpa nilai rahasia**:

```dotenv
TICKET_HMAC_KEY=
DEMO_PASSWORD=
```

Setiap anggota membuat kuncinya sendiri dan menyimpannya di `.env` masing-masing:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Buat `config/ticketing.php`. Kode aplikasi membaca `config('ticketing....')` dan tidak memanggil `env()` langsung.

```php
return [
    'hmac_key' => env('TICKET_HMAC_KEY'),
    'demo_password' => env('DEMO_PASSWORD'),
    'qr_ttl_seconds' => 30,
    'transfer_ttl_minutes' => 5,
    'transfer_max_attempts' => 3,
    'max_tickets_per_event' => 5,
];
```

Aplikasi harus menampilkan error jika `TICKET_HMAC_KEY` kosong. Mengganti kunci membuat semua tiket lama tidak valid, jadi jalankan `php artisan migrate:fresh --seed` setelah menggantinya. Perintah itu menghapus seluruh isi database.

## 6. Kontrak route

Bagian ini adalah kesepakatan antara backend dan frontend. Backend mengirim variabel dengan nama persis seperti di tabel, dan frontend memakai nama yang sama.

### 6.1 Halaman

| Method dan URL | Nama route | View | Variabel |
|---|---|---|---|
| GET `/` | `home` | `home` | `$events`, `$pendingIncomingTransfersCount` |
| GET `/register` | `register` | `auth.register` | |
| GET `/login` | `login` | `auth.login` | |
| GET `/organizer/events` | `organizer.events.index` | `organizer.events.index` | `$events` |
| GET `/organizer/events/create` | `organizer.events.create` | `organizer.events.create` | |
| GET `/organizer/events/{event}` | `organizer.events.show` | `organizer.events.show` | `$event`, `$ticketCounts` |
| GET `/holder/events` | `holder.events.index` | `holder.events.index` | `$events` |
| GET `/holder/events/{event}` | `holder.events.show` | `holder.events.show` | `$event`, `$availableCount`, `$ownedCount` |
| GET `/holder/tickets` | `holder.tickets.index` | `holder.tickets.index` | `$tickets` |
| GET `/holder/tickets/{ticket}` | `holder.tickets.show` | `holder.tickets.show` | `$ticket`, `$pendingTransfer` |
| GET `/holder/tickets/{ticket}/qr` | `holder.tickets.qr` | `holder.tickets.qr` | `$ticket` |
| GET `/holder/tickets/{ticket}/transfer` | `holder.transfers.create` | `holder.transfers.create` | `$ticket` |
| GET `/holder/transfers` | `holder.transfers.index` | `holder.transfers.index` | `$transfers` |
| GET `/holder/transfers/{transfer}` | `holder.transfers.show` | `holder.transfers.show` | `$transfer`, `$remainingAttempts` |
| GET `/staff/scanner` | `staff.scanner` | `staff.scanner` | |

`$ticketCounts` adalah array dengan key `issued`, `available`, `claimed`, dan `used`:

- `issued`: semua tiket event
- `available`: belum diklaim
- `claimed`: berstatus `active` atau `transfer_pending`
- `used`: sudah dipakai

### 6.2 Form biasa (redirect setelah submit)

| Method dan URL | Nama route | Input |
|---|---|---|
| POST `/register` | `register.store` | `name`, `email`, `password`, `password_confirmation`, `role` (`holder` atau `organizer`) |
| POST `/login` | `login.store` | `email`, `password` |
| POST `/logout` | `logout` | |
| POST `/organizer/events` | `organizer.events.store` | `title`, `description`, `venue`, `starts_date`, `starts_time`, `capacity`, `banner` |
| POST `/holder/events/{event}/claim` | `holder.events.claim` | `quantity` (1 sampai 5) |
| POST `/holder/transfers/{transfer}/accept` | `holder.transfers.accept` | `transfer_code` |
| POST `/holder/transfers/{transfer}/cancel` | `holder.transfers.cancel` | |

Pesan sukses dikirim lewat `session('success')`, pesan gagal umum lewat `session('error')`, dan error validasi lewat `$errors` bawaan Laravel.

### 6.3 Endpoint JSON (dipanggil dengan `fetch`)

Semua berada di `routes/web.php` agar memakai session login. Setiap POST wajib mengirim header `X-CSRF-TOKEN` dan `Accept: application/json`.

**GET `/holder/tickets/{ticket}/qr-token`** (`holder.tickets.qr-token`)

```json
{
  "qr_token": "qr.v1|01jfq3w8k2m4n6p8r0s2t4v6x8|1|2|1|1798000000|0011...eeff|135f...98d5",
  "expires_at": "2026-12-23T04:26:40Z",
  "expires_in": 30
}
```

Jika tiket tidak bisa menampilkan QR, balas status 409:

```json
{ "code": "TICKET_USED", "message": "This ticket has already been used." }
```

Nilai `code`: `TICKET_USED`, `TRANSFER_PENDING`, `DATA_TAMPERED`. Tiket milik orang lain dibalas 403.

**POST `/holder/tickets/{ticket}/transfers`** (`holder.transfers.store`), input `recipient_email`, balasan 201:

```json
{
  "transfer_id": "01jfq3x9a1b2c3d4e5f6g7h8j9",
  "transfer_code": "042917",
  "expires_at": "2026-12-23T04:30:00Z",
  "expires_in": 300
}
```

`transfer_code` **hanya muncul sekali** di balasan ini, karena database hanya menyimpan hash-nya. Input yang salah dibalas 422 dengan format error bawaan Laravel.

**GET `/holder/transfers/{transfer}/status`** (`holder.transfers.status`), hanya untuk pengirim dan penerima:

```json
{ "status": "pending" }
```

Nilai `status`: `pending`, `accepted`, `cancelled`, `expired`. Halaman transfer memeriksanya setiap 3 detik.

**POST `/staff/scan`** (`staff.scan`), input `qr_token`. Selalu membalas 200 jika scan berhasil diproses, baik tiket diterima maupun ditolak:

```json
{
  "valid": true,
  "code": "VALID",
  "message": "Ticket is valid. Admission granted.",
  "ticket": {
    "id": "01jfq3w8k2m4n6p8r0s2t4v6x8",
    "event_title": "Demo Acoustic Evening",
    "owner_name": "Demo Holder A",
    "used_at": "2026-12-23T04:26:20Z"
  }
}
```

`ticket` bernilai `null` untuk kode `MALFORMED_QR`, `INVALID_SIGNATURE`, `NOT_FOUND`, dan `WRONG_EVENT`. Frontend hanya menampilkan hijau jika `valid` bernilai `true`. Error jaringan **tidak boleh** ditampilkan sebagai valid.

## 7. Urutan pengerjaan dan fitur

Kerjakan sesuai [jadwal](#12-jadwal-tugas-6). BE dan FE boleh berada di tahap berbeda selama mengikuti kontrak di bagian 6, dan setiap tahap yang selesai langsung digabung ke `main`. **Tahap 0 sampai 4 memenuhi alur utama Tugas 5.**

### Tahap 0: Fondasi dan database

- [x] **PM:** proyek Laravel, `.env.example`, `config/ticketing.php`, `README.md`
- [x] **BE:** migration, enum, model, dan relasi sesuai bagian 4
- [x] **BE:** seeder akun dan event
- [x] **FE:** layout `layouts/app.blade.php` dan `layouts/guest.blade.php`, navbar per peran, footer
- [x] **FE:** pindahkan warna dari `css/tokens.css` prototype ke tema Tailwind di `resources/css/app.css`

**Selesai jika** `php artisan migrate:fresh --seed` berjalan tanpa error di ketiga laptop.

### Tahap 1: Register dan login

- [x] **BE:** `RegisterController`, `LoginController`, middleware `role`
- [x] **FE:** `auth/register.blade.php`, `auth/login.blade.php`

**Aturan register**

- `name` wajib, maksimal 100 karakter
- `email` wajib, format email, unik, dan diubah ke huruf kecil
- `password` wajib, minimal 8 karakter, dan sama dengan `password_confirmation`
- `role` wajib, hanya `holder` atau `organizer`. Nilai lain ditolak di server
- Akun `staff` hanya dibuat lewat seeder
- Password disimpan sebagai hash bcrypt di tabel `users`. `DEMO_PASSWORD` hanya dipakai seeder untuk membuat akun demo
- Setelah berhasil, pengguna langsung login dan masuk ke halaman sesuai perannya

**Aturan login**

- Pesan gagal selalu sama: `Invalid email or password.` Jangan memberi tahu bagian mana yang salah
- Maksimal 5 percobaan per menit
- Jalankan `session()->regenerate()` setelah login. Saat logout, jalankan `invalidate()` dan `regenerateToken()`

| Peran | Diarahkan ke |
|---|---|
| `organizer` | `organizer.events.index` |
| `holder` | `holder.tickets.index` |
| `staff` | `staff.scanner` |

**Selesai jika**

- [ ] Register sebagai `holder` dan `organizer` berhasil dan masuk ke halaman yang benar
- [ ] Email ganda dan password pendek ditolak dengan pesan di bawah input terkait
- [ ] Mengirim `role=staff` ke request register ditolak
- [ ] Keempat akun demo masuk ke halaman yang benar
- [ ] `holder` yang membuka `/organizer/events` mendapat 403
- [ ] Pengguna yang belum login diarahkan ke `/login`

### Tahap 2: Penerbitan dan klaim tiket

- [x] **BE:** `TicketSignatureService`, `EventService::issueTickets()`, `TicketClaimService`
- [x] **BE:** seeder menerbitkan tiket untuk event contoh
- [x] **FE:** daftar event, detail event, My Tickets, detail tiket

**Aturan**

- Satu klik mengklaim 1 sampai 5 tiket sekaligus
- Klaim ditutup saat event dimulai, dan event yang sudah mulai tidak tampil di daftar
- Tiket yang tanda tangannya tidak sah tidak boleh diklaim
- Maksimal 5 tiket per holder per event, termasuk yang sudah `used`
- Klaim memakai update bersyarat (lihat [9](#9-aturan-keamanan)) agar satu tiket tidak didapat dua orang
- Tombol klaim dinonaktifkan saat request berjalan

**Selesai jika**

- [ ] Klaim mengurangi jumlah tiket tersedia
- [ ] Klaim ke-6 ditolak
- [ ] Klaim tiket dengan tanda tangan palsu ditolak
- [ ] Klaim setelah event dimulai ditolak
- [ ] Event yang habis menampilkan `No tickets remaining`
- [ ] Holder B tidak bisa membuka tiket milik Holder A

### Tahap 3: QR berotasi 30 detik

- [x] **BE:** `QrTokenService::issue()` dan endpoint `qr-token`
- [x] **FE:** gambar QR asli dari `qr_token` dengan paket `qrcode`, plus hitung mundur

**Aturan frontend**

- Hitung mundur memakai `expires_in` dari server, bukan jam HP
- Ambil token baru saat sisa waktu 2 detik, lalu ganti gambar QR
- Hentikan timer saat halaman ditutup. Saat halaman dibuka kembali, langsung ambil token baru
- Jika endpoint membalas 409 atau 403, sembunyikan QR dan tampilkan pesannya
- Jika jaringan gagal dan token sudah habis, sembunyikan QR dan tampilkan tombol coba lagi
- Jangan simpan token di `localStorage`

**Selesai jika**

- [ ] QR bisa dibaca aplikasi pemindai biasa dan isinya sama dengan `qr_token`
- [ ] Isi QR berubah setiap sekitar 30 detik tanpa memuat ulang halaman

### Tahap 4: Scan tiket

- [x] **BE:** `TicketScanService` dan endpoint `staff.scan`
- [x] **FE:** kamera, pembaca QR `jsqr`, input token manual, tampilan hasil

Backend memeriksa berurutan dan berhenti di kegagalan pertama:

| No | Pemeriksaan | `code` jika gagal |
|---|---|---|
| 1 | Format token benar | `MALFORMED_QR` |
| 2 | Tag HMAC cocok | `INVALID_SIGNATURE` |
| 3 | Tiket ada di database | `NOT_FOUND` |
| 4 | Jika pemindai `organizer`, event tiket adalah miliknya | `WRONG_EVENT` |
| 5 | `signature` tiket cocok dengan datanya | `DATA_TAMPERED` |
| 6 | Status bukan `used` | `ALREADY_USED` |
| 7 | Event, pemilik, dan `ownership_version` cocok | `REVOKED` |
| 8 | Status bukan `transfer_pending` | `TRANSFER_PENDING` |
| 9 | Belum melewati `expires_at` menurut jam server | `EXPIRED` |
| 10 | Update `active` menjadi `used` berhasil | `ALREADY_USED` |
| | Semua lolos | `VALID` |

**Aturan frontend:** hentikan pembacaan setelah satu QR terbaca agar tidak terkirim berkali-kali. Tampilkan hasil dan tombol **Scan Again**. Matikan kamera saat meninggalkan halaman.

**Selesai jika**

- [ ] QR baru diterima dan status tiket menjadi `used`
- [ ] QR yang sama dipindai lagi ditolak `ALREADY_USED`
- [ ] Screenshot QR yang lebih dari 30 detik ditolak `EXPIRED`
- [ ] Token yang diubah satu karakter pada tag-nya ditolak `INVALID_SIGNATURE`
- [ ] Status tiket yang diubah manual di database ditolak `DATA_TAMPERED`

### Tahap 5: Pembuatan event

- [x] **BE:** `StoreEventRequest`, `Organizer\EventController`
- [x] **FE:** daftar event organizer, form, detail dengan rekap tiket

**Aturan**

- `capacity` bilangan bulat 1 sampai 500
- `starts_date` dan `starts_time` diisi dalam WIB, harus di masa depan, lalu dikonversi ke UTC
- `banner` opsional, format jpg, png, atau webp, maksimal 2 MB
- Event dan seluruh tiketnya dibuat dalam satu transaksi database
- Organizer hanya bisa melihat event miliknya

**Selesai jika**

- [ ] Event berkapasitas 50 menghasilkan tepat 50 tiket `available`
- [ ] Klik submit dua kali tidak membuat event ganda

### Tahap 6: Transfer tiket

- [x] **BE:** `TicketTransferService` (`start`, `accept`, `cancel`, `expireIfNeeded`)
- [x] **FE:** form transfer, tampilan kode, daftar transfer masuk, form kode, jumlah transfer masuk di navbar

**Aturan**

- Penerima harus `holder`, bukan diri sendiri, dan belum mencapai batas 5 tiket
- Tiket harus `active` dan tidak punya transfer `pending` lain
- Kode berlaku 5 menit. Salah 3 kali membuat transfer `cancelled`
- Pengirim menyampaikan kode di luar aplikasi. Jika kode hilang, pengirim membatalkan lalu mengulang
- Hanya penerima yang bisa memasukkan kode, dan hanya pengirim yang bisa membatalkan
- Batas 5 tiket milik penerima diperiksa lagi saat transfer diterima
- Transfer kedaluwarsa diselesaikan lewat `expireIfNeeded()` setiap kali tiket atau transfer dibaca, jadi tidak perlu cron
- Tambahan `failed_attempts` harus tetap tersimpan saat kode salah. Jangan melempar exception di dalam transaksi yang sama

**Selesai jika**

- [ ] Kode benar memindahkan tiket, dan pengirim tidak bisa membukanya lagi
- [ ] Halaman kode milik pengirim berubah otomatis setelah transfer diterima, batal, atau kedaluwarsa
- [ ] QR milik pengirim sebelum transfer ditolak `REVOKED`
- [ ] Salah 3 kali atau lewat 5 menit mengembalikan tiket ke pengirim sebagai `active`
- [ ] Tiket yang datanya diubah saat transfer menunggu tidak menyebabkan error 500, dan ditolak saat dipindai

### Tahap 7: Pengujian, deployment, dan laporan

- [ ] **PM:** deployment dengan HTTPS, `APP_ENV=production`, dan `APP_DEBUG=false`
- [ ] **PM:** jalankan semua daftar "Selesai jika" dan simpan tangkapan layarnya
- [ ] **PM:** bukti data sebelum dan sesudah kriptografi memakai kunci uji
- [ ] **Semua:** `README.md` berisi kebutuhan perangkat, dependensi, langkah menjalankan, dan sumber library
- [ ] **Semua:** kontribusi, kendala, dan rencana lanjutan untuk laporan

## 8. Spesifikasi kriptografi

Semua kode kriptografi berada di `app/Services` dan **hanya berjalan di server**. Hasil hash ditulis sebagai hex huruf kecil. Bandingkan tag dengan `hash_equals()`, jangan `==` atau `===`.

Awalan seperti `ticket.v1` dan `qr.v1` memisahkan kegunaan, sehingga tag untuk satu keperluan tidak bisa dipakai di keperluan lain.

### 8.1 Tanda tangan tiket

Menjaga keaslian penerbitan dan mendeteksi perubahan data langsung di database.

```text
data        = ticket.v1|{id}|{event_id}|{owner_id}|{status}|{ownership_version}
fingerprint = SHA-256(data)
signature   = HMAC-SHA256(fingerprint, TICKET_HMAC_KEY)
```

Jika `owner_id` kosong, isi dengan `0`. Fingerprint tidak disimpan, tetapi bisa ditampilkan sebagai bukti di laporan.

**Tanda tangan lama wajib diperiksa sebelum tiket ditandatangani ulang.** Tanpa pemeriksaan ini, tiket palsu bisa memperoleh tanda tangan resmi.

SHA-256 saja tidak cukup, karena siapa pun yang bisa mengubah data juga bisa menghitung hash barunya. HMAC menutup celah itu karena membutuhkan kunci.

### 8.2 Token QR

```text
payload  = qr.v1|{ticket_id}|{event_id}|{owner_id}|{ownership_version}|{expires_at}|{nonce}
tag      = HMAC-SHA256(payload, TICKET_HMAC_KEY)
qr_token = {payload}|{tag}
```

- `expires_at`: Unix timestamp dalam detik, waktu server + 30
- `nonce`: `bin2hex(random_bytes(16))`, yaitu 32 karakter hex dari CSPRNG
- Token tidak disimpan di database
- Pemakaian satu kali dijamin oleh status tiket `used`, bukan oleh nonce. Nonce membuat setiap token unik

### 8.3 Kode transfer

```text
transfer_code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
code_hash     = HMAC-SHA256(transfer.v1|{transfer_id}|{transfer_code}, TICKET_HMAC_KEY)
```

`transfer_id` harus dibuat sebelum `code_hash` dihitung. Kode 6 digit diperlakukan sebagai **string**, karena bisa diawali angka 0.

### 8.4 Contoh untuk pengujian

Pakai nilai ini di unit test agar hasil semua orang sama. Kunci ini **hanya untuk pengujian**.

Kunci: `kunci-uji-bukan-rahasia`

| Input | Hasil |
|---|---|
| Data tiket `ticket.v1\|01jfq3w8k2m4n6p8r0s2t4v6x8\|1\|2\|active\|1` | fingerprint `345e96269705ce0370b30d8df0490037975e52a4fc573758bd5ad86b44ebb5aa` |
| Fingerprint di atas | signature `6a8231ea3527c6dc63387558e211df7ea4e4205ff01f2b7482de7723df89cfa8` |
| Payload QR `qr.v1\|01jfq3w8k2m4n6p8r0s2t4v6x8\|1\|2\|1\|1798000000\|00112233445566778899aabbccddeeff` | tag `135f3c31a0864dc7daa8d2fe57093e0a8bdac2a203b9712e3b4c4687ca0498d5` |
| Kode transfer `transfer.v1\|01jfq3x9a1b2c3d4e5f6g7h8j9\|042917` | code_hash `e66f522e2b674509baff9156e7ad49af912133689845358f0116097bc30d2605` |

Tanda `\|` di tabel berarti karakter `|` biasa.

### 8.5 Batasan yang perlu diakui

- QR yang diteruskan langsung dalam waktu kurang dari 30 detik masih bisa dipakai, tetapi satu tiket tetap hanya bisa masuk sekali
- Jika `TICKET_HMAC_KEY` bocor, tiket bisa dipalsukan
- Kode transfer yang diberikan ke orang yang salah tidak bisa dicegah aplikasi, tetapi hanya akun penerima yang bisa memakainya
- Orang yang bisa menulis ke database dan menyimpan salinan baris lama dapat mengembalikan tiket `used` menjadi `active` beserta tanda tangan lamanya
- Judul, lokasi, dan jadwal event tidak termasuk dalam tanda tangan tiket
- Setiap petugas bisa memindai tiket semua event

## 9. Aturan keamanan

- Periksa peran lewat middleware **dan** kepemilikan data di setiap aksi. Menyembunyikan tombol bukan pengamanan
- Validasi semua input di server lewat Form Request
- Tampilkan data dengan `{{ }}`, bukan `{!! !!}`. Di JavaScript pakai `textContent`, bukan `innerHTML`
- Semua form memakai `@csrf`
- Jangan menulis `qr_token`, `transfer_code`, atau kunci ke log
- Endpoint yang mengirim token atau kode memakai header `Cache-Control: no-store`
- Jangan melakukan commit pada `.env` atau file database

**Update bersyarat.** Klaim, scan, dan transfer berjalan di dalam `DB::transaction()` dan menyertakan status lama sebagai syarat. Jika jumlah baris yang berubah bukan 1, aksi dianggap gagal.

```php
$updated = Ticket::whereKey($ticket->id)
    ->where('status', TicketStatus::Active)
    ->where('ownership_version', $ticket->ownership_version)
    ->update([
        'status' => TicketStatus::Used,
        'used_at' => now(),
        'scanned_by' => $staff->id,
        'signature' => $newSignature,
    ]);

if ($updated !== 1) {
    // Tiket sudah diproses request lain: balas ALREADY_USED.
}
```

## 10. Aturan kerja Git

1. `main` selalu bisa dijalankan. Tidak ada push langsung ke `main`
2. Kynan bekerja di `backend`, Yanuar di `frontend`, Bevann di `docs`
3. Setiap mulai bekerja: `git fetch origin`, lalu `git merge origin/main`
4. Buat pull request ke `main` setiap satu tahap selesai, minimal sekali sehari, lalu minta review satu anggota lain
5. Setiap anggota melakukan commit dari akun GitHub sendiri

| Folder atau file | Pemilik |
|---|---|
| `app/`, `database/`, `routes/`, `config/` | Kynan |
| `resources/views/`, `resources/css/`, `resources/js/` | Yanuar |
| `README.md`, `REQUIREMENTS.md`, `.env.example` | Bevann |

Beri tahu pemiliknya sebelum mengubah file di luar bagian Anda.

**Format commit:** `tipe: ringkasan singkat`, dengan tipe `feat`, `fix`, `style`, `refactor`, `test`, `docs`, atau `chore`. Contoh: `feat: add registration validation`.

## 11. Perubahan dari proposal W-2

Cantumkan di laporan Tugas 5, karena tugas meminta perubahan rancangan didokumentasikan.

| Rancangan W-2 | Sekarang | Alasan |
|---|---|---|
| Akun dummy tanpa registrasi | Ada register untuk `holder` dan `organizer` | Pembeli dan penyelenggara bisa membuat akun sendiri |
| Kode transfer di-hash SHA-256 | HMAC-SHA256 | Kode 6 digit hanya punya 1 juta kemungkinan, jadi SHA-256 biasa mudah ditebak |
| Integritas data dengan SHA-256 | SHA-256 lalu HMAC-SHA256 | Hash tanpa kunci bisa dihitung ulang oleh pengubah data |
| QR lama langsung batal saat diperbarui | QR lama berlaku sampai batas 30 detiknya | Token tidak perlu disimpan, dan tiket tetap sekali pakai |
| Hasil scan di halaman terpisah | Tampil di halaman scanner | Petugas lebih cepat memindai tiket berikutnya |
| Klaim satu tiket per aksi | Klaim 1 sampai 5 tiket sekaligus | Mempercepat klaim, dengan batas lima tiket tetap berlaku |

**Perubahan di Tugas 6**

| Sebelumnya | Sekarang | Alasan |
|---|---|---|
| Klaim tidak memeriksa tanda tangan lama | Hanya tiket dengan tanda tangan sah yang bisa diklaim | Mencegah tiket palsu mendapat tanda tangan resmi |
| Tiket rusak menghentikan halaman dengan error 500 | Kejadian dicatat di log dan transfer ditutup | Tiket lain milik pengguna tetap bisa dibuka |
| Klaim tanpa batas waktu | Klaim ditutup saat event dimulai | Tiket event lampau tidak berguna |
| Katalog `/events` dengan data contoh | Dihapus | Beranda sudah menampilkan event dari database |
| Hanya mendukung SQLite | SQLite dan MySQL | Kebutuhan hosting |
| Register khusus `holder` | Register sebagai `holder` atau `organizer` | Penyelenggara bisa mendaftar sendiri |
| Hanya `staff` yang memindai | `organizer` bisa memindai tiket event miliknya | Penyelenggara baru belum punya akun petugas |
| Halaman kode transfer tidak berubah | Status diperiksa setiap 3 detik | Pengirim langsung tahu hasilnya |

## 12. Jadwal Tugas 6

| Waktu | Bevann | Kynan (`backend`) | Yanuar (`frontend`) |
|---|---|---|---|
| **Rabu 30 Des, malam** | Kumpulkan bukti sebelum perbaikan | Mulai perbaikan backend | Mulai perbaikan frontend |
| **Kamis 31 Des** | Perbarui dokumen, gabungkan pull request, siapkan hosting | Selesaikan perbaikan, tes keamanan, dan dukungan MySQL | Selesaikan perbaikan navigasi, beranda, dan hasil scan |
| **Jumat 1 Jan** | Uji ulang, uji kamera, dan kumpulkan laporan | Periksa laporan dan isi kontribusi | Periksa laporan dan isi kontribusi |
