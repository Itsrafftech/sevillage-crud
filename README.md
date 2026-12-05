# Sevillage Puncak - Aplikasi Reservasi & Penjualan Tiket (Fase 4)

Prototype/MVP untuk tugas kuliah KOM220F Basis Data - Proyek Fase 4 (aplikasi
CRUD). Dibangun dengan **Laravel 12 (PHP 8.2+) + PostgreSQL**, memakai database
`sevillage` dari Fase 3 apa adanya (tidak ada migration/ALTER, hanya `DB::table`
Query Builder karena ada FK komposit dan primary key berupa teks seperti `R-001`).

## Proses Bisnis

1. **Reservasi Penginapan** - pemesanan unit penginapan (glamping/tenda), mulai
   dari pemesanan publik, penugasan unit otomatis, hingga pembayaran dan
   check-in. Status reservasi mengalir satu arah: Dipesan -> Dibayar ->
   Check-in -> Selesai (atau Dibatalkan dari Dipesan/Dibayar). Status Dibayar
   hanya dicapai lewat tombol Finance "Tandai Dibayar" (bukan dari form ubah
   reservasi), yang sekaligus membuat transaksi pelunasan dan menghitung total
   per malam sesuai tarif Weekday/Weekend yang berlaku. Saat reservasi
   berpindah ke Check-in/Selesai/Dibatalkan, status unit penginapan terkait
   ikut disesuaikan (Terisi/Tersedia) sehingga okupansi di dashboard Manajer
   selalu mencerminkan data terbaru.
2. **Penjualan Tiket & Paket Wisata** - pembelian tiket masuk dan paket wisata
   (pelajar/gathering/fun games/edukasi anak), mulai dari transaksi hingga
   penerbitan tiket per pengunjung. Transaksi yang merupakan pelunasan
   reservasi penginapan (dibuat lewat "Tandai Dibayar") hanya dapat diubah
   lewat menu Reservasi, bukan lewat menu Transaksi Ticketing. Kanal
   pemesanan "Tiket.com" hanya berlaku untuk transaksi yang berisi layanan
   penginapan.

## Fitur CRUD per Peran

| Peran | Reservasi Penginapan | Transaksi Tiket & Paket |
|---|---|---|
| Tamu (publik, tanpa login) | Tambah (pesan penginapan), batalkan reservasi sendiri | Tambah (beli tiket/paket) |
| Front Office (`fo`) | Lihat, tambah, ubah, hapus, check-in & selesaikan reservasi | - |
| Finance (`fin`) | Lihat, tandai Dibayar | Lihat |
| Ticketing Admin (`tix`) | - | Lihat, tambah, ubah, hapus |
| Manajer (`mgr`) | Lihat saja (read-only) | Lihat saja (read-only) |

Ditambah alur publik tanpa login: beranda (katalog + tarif), pesan penginapan
(unit dipilih otomatis oleh sistem), beli tiket/paket, serta cek & batalkan
reservasi dengan kode + nomor telepon.

Dashboard tersedia untuk setiap peran (fo, tix, fin, mgr) dengan statistik yang
dihitung langsung dari database, bukan angka tetap.

## Akun Demo

Semua password demo: **`demo1234`**. Bisa juga diisi otomatis lewat tombol di
halaman login.

| ID Karyawan | Nama | Departemen | Peran |
|---|---|---|---|
| K-008 | Hadi Nurdin | Front Office | `fo` |
| K-007 | Ezha Vitriyani | Ticketing Admin | `tix` |
| K-009 | Riffan Arriandi | Finance | `fin` |
| K-002 | Eli Hernawati | Direksi | `mgr` (read-only) |

## Cara Menjalankan

Prasyarat: PHP 8.2+ dengan ekstensi `pdo_pgsql` aktif, Composer, dan PostgreSQL
(ekstensi `pgsql`/`pdo_pgsql` di `php.ini` harus di-uncomment bila belum aktif).

```powershell
# 1. Buat database dan impor skema Fase 3 (sekali saja / bila database belum ada)
createdb -U postgres sevillage
psql -U postgres -d sevillage -f db/01_struktur_dan_data.sql
psql -U postgres -d sevillage -f db/03_hak_akses.sql

# 2. Siapkan environment
copy .env.example .env
# lalu sesuaikan DB_DATABASE=sevillage, DB_USERNAME, DB_PASSWORD di .env bila berbeda

# 3. Install dependency PHP (tanpa npm/Vite - aplikasi ini memakai CSS biasa)
composer install

# 4. Key aplikasi
php artisan key:generate

# 5. Jalankan
php artisan serve
```

Lalu buka `http://127.0.0.1:8000`.

**Jangan jalankan `php artisan migrate`** - skema database sepenuhnya berasal
dari `db/01_struktur_dan_data.sql` (struktur, trigger, index, view, data contoh)
dan `db/03_hak_akses.sql` (role `role_ticketing`, `role_finance`), dan tidak
boleh diubah oleh aplikasi.

### Konfigurasi Koneksi Database

Koneksi ke PostgreSQL diatur lewat file `.env` (disalin dari `.env.example`):
`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
`DB_PASSWORD`. Nilai-nilai ini dibaca oleh `config/database.php` (koneksi
`pgsql` bawaan Laravel) - file konfigurasi itu sendiri tidak perlu diubah,
cukup `.env` yang disesuaikan dengan kredensial PostgreSQL masing-masing.

## Deploy ke Vercel (Docker + FrankenPHP)

Aplikasi ini bisa di-deploy ke Vercel sebagai Container Function memakai
[FrankenPHP](https://frankenphp.dev/), mengikuti panduan resmi Vercel:
[Deploy Laravel on Vercel with Docker](https://vercel.com/kb/guide/laravel-php-with-docker)
dan [Deploy PHP on Vercel with Docker](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker).

File yang dipakai untuk deploy ini (sudah ada di root repo):

| File | Fungsi |
|---|---|
| `Dockerfile.vercel` | Image produksi (FrankenPHP + PHP 8.4 + ekstensi `pdo_pgsql`). |
| `Caddyfile` | Konfigurasi web server Caddy/FrankenPHP (document root `public/`). |
| `vercel.json` | Mendaftarkan `Dockerfile.vercel` sebagai service container + rewrite semua path ke service tersebut. |
| `.dockerignore` | Mencegah `.env`, `vendor/`, `node_modules/`, dll ikut masuk ke image. |

**Catatan penting**: Dockerfile ini **tidak** menjalankan `php artisan migrate`
dan **tidak** meng-cache config (`php artisan config:cache`) saat build - sesuai
instruksi, skema database tidak boleh diubah oleh aplikasi, dan variabel
lingkungan Vercel baru tersedia saat container jalan (runtime), bukan saat
image dibangun. Yang di-cache saat build hanya `event`, `view`, dan `route`
(tidak bergantung pada env runtime).

### 1. Siapkan database (Neon)

Buat project & database PostgreSQL di [Neon](https://neon.tech), lalu impor
skema Fase 3 **satu kali** sebelum deploy pertama (bukan lewat aplikasi):

```powershell
psql "postgresql://<user>:<password>@<host>/<database>?sslmode=require" -f db/01_struktur_dan_data.sql
psql "postgresql://<user>:<password>@<host>/<database>?sslmode=require" -f db/03_hak_akses.sql
```

### 2. Generate APP_KEY

```powershell
php artisan key:generate --show
```

Simpan nilainya (`base64:...`) - ini dipakai untuk environment variable
`APP_KEY` di langkah berikutnya. Jangan commit nilai ini ke repo.

### 3. Isi Environment Variables di Vercel

Lewat **Project Settings -> Environment Variables** di dashboard Vercel, atau
`vercel env add <NAMA>`:

| Variabel | Contoh nilai | Keterangan |
|---|---|---|
| `APP_KEY` | `base64:...` | Hasil langkah 2. Wajib, pakai nilai yang sama tiap redeploy di environment yang sama. |
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | Wajib `false` di production. |
| `APP_URL` | `https://nama-project.vercel.app` | URL deployment (dipakai untuk generate link absolut). |
| `DB_CONNECTION` | `pgsql` | |
| `DB_URL` | `postgresql://user:pass@host/db?sslmode=require` | Connection string Neon (bisa dipakai sebagai pengganti `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` terpisah). |
| `DB_SSLMODE` | `require` | Wajib untuk Neon bila memakai variabel terpisah, bukan `DB_URL`. |
| `SESSION_DRIVER` | `cookie` | Sudah di-set default di `Dockerfile.vercel`; tidak perlu menulis session ke disk. |
| `SESSION_SECURE_COOKIE` | `true` | Supaya cookie session hanya dikirim lewat HTTPS. |
| `CACHE_STORE` | `array` | Sudah default di image. Cache tidak persisten antar instance/request (aplikasi ini tidak bergantung pada cache untuk logika bisnis). |
| `LOG_CHANNEL` | `stderr` | Sudah default di image; log masuk ke Vercel Runtime Logs, tidak menulis file. |
| `QUEUE_CONNECTION` | `sync` | Sudah default di image; tidak ada queue worker terpisah. |

Variabel `APP_ENV`, `APP_DEBUG`, `SESSION_DRIVER`, `CACHE_STORE`,
`LOG_CHANNEL`, dan `QUEUE_CONNECTION` sudah punya nilai default yang sesuai di
`Dockerfile.vercel`; menambahkannya di Vercel hanya diperlukan bila ingin
menimpanya. `APP_KEY`, `APP_URL`, dan kredensial database **wajib** diisi
sendiri karena tidak ada nilai aman yang bisa di-default di dalam image.

### 4. Deploy

```powershell
vercel deploy --prod
```

(jalankan tanpa `--prod` untuk preview deployment, atau hubungkan repo Git ke
project Vercel untuk deploy otomatis setiap push - pastikan `Dockerfile.vercel`,
`Caddyfile`, dan `vercel.json` tetap berada di root repo).

Setelah deploy, cek health endpoint bawaan Laravel:

```powershell
curl --fail https://nama-project.vercel.app/up
```

### Batasan arsitektur ini (bawaan Vercel Container + FrankenPHP)

- Filesystem container tidak persisten dan tidak dibagi antar instance -
  karena itu session dipindah ke cookie (`SESSION_DRIVER=cookie`) dan cache ke
  memori per-request (`CACHE_STORE=array`), bukan ke file di `storage/`.
- Tidak ada proses queue worker/scheduler yang berjalan terus-menerus;
  `QUEUE_CONNECTION=sync` menjalankan job langsung saat request (sesuai
  kebutuhan aplikasi ini yang memang tidak memakai queue).
- Jalankan `php artisan migrate --force` (bila suatu saat dipakai) sebagai
  langkah rilis terpisah di CI, **bukan** di dalam container saat start,
  supaya tidak dijalankan berulang oleh banyak instance sekaligus.

## Keterbatasan & Asumsi

- **Autentikasi disederhanakan.** Skema Fase 3 tidak memuat tabel/kolom
  kredensial untuk karyawan, sehingga akun login (ID + password hash) disimpan
  di `config/akun.php`, sementara nama dan departemen tetap diambil dari tabel
  `karyawan`. Pada sistem produksi sesungguhnya, ini akan ditambah tabel akun
  tersendiri dengan relasi ke `karyawan`.
- **Pembeli tiket masuk baru via web** (yang belum pernah tercatat dengan
  nomor telepon tersebut) dibuat sebagai pelanggan `is_ots = true`, karena
  skema tidak memiliki peran pelanggan khusus untuk pembelian online.
  **Pembeli paket** baru dibuat sebagai pelanggan grup (`is_grup = true`,
  dengan nama rombongan/instansi); bila nomor telepon sudah pernah tercatat
  sebagai pelanggan lain, baris yang sama ditandai `is_grup = true` juga.
- Petugas untuk transaksi/reservasi yang dibuat lewat halaman publik
  menggunakan ID karyawan tetap (`K-008` untuk reservasi, `K-007` untuk
  tiket/paket) sesuai ketentuan tugas.
- Form internal "Transaksi Baru" hanya mendukung satu item tiket/paket per
  transaksi (sesuai alur yang diminta); untuk mengubah item, transaksi perlu
  dihapus dan dibuat ulang.
- Tarif tiket masuk berlaku berdasarkan periode (`tarif.berlaku_mulai` /
  `berlaku_sampai`) dan jenis hari kunjungan, bukan tanggal pembelian. Belum
  ada fitur untuk membatasi suatu tiket hanya berlaku/bisa dibeli pada
  tanggal kunjungan tertentu di luar aturan periode tarif tersebut.
