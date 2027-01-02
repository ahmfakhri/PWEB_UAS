# Mulungin — Aplikasi Pengelolaan & Penjemputan Sampah Daur Ulang

**Mulungin** adalah sistem manajemen penjemputan sampah daur ulang yang terdiri dari:
1. **Panel Web Admin** (`pages/*.php`) — berbasis PHP Native + MySQL untuk administrator mengelola akun pengguna, katalog harga, pemesanan, serta batch & rute peta.
2. **REST API PHP Native** (`api/*.php`) — jembatan data JSON antara aplikasi mobile dan database MySQL `db_mulungin` (dilengkapi token HMAC-SHA256 dan algoritma Auto-Batching geospasial).
3. **Aplikasi Mobile Flutter** (`mobile/`) — khusus untuk peran **Masyarakat (`customer`)** dan **Pengepul (`collector`)**. Akun **Admin** secara khusus diblokir dari aplikasi mobile dan hanya login lewat Web Panel.

---

## Fitur Utama

### 1. Administrator (Web Panel)
- **Dashboard** ringkasan total pemesanan, batch penjemputan, pesanan aktif, dan 6 aktivitas terbaru.
- **Akun Pengguna**: memantau aktivitas pelanggan/pengepul dan mengaktifkan/menangguhkan akses akun.
- **Katalog Harga**: tambah, ubah, dan hapus kategori sampah beserta tarif per kilogram.
- **Pemesanan**: melihat detail, mengubah status, mengelompokkan ke batch, serta koreksi berat/harga akhir.
- **Batch & Rute**: membuat batch baru dan memvisualisasikan jalur titik penjemputan di peta OpenStreetMap (Leaflet).

### 2. Masyarakat (Aplikasi Mobile)
- Registrasi & Login akun Masyarakat.
- **Beranda**: total pendapatan daur ulang (`Rp`), total berat (`kg`), ringkasan status pesanan, harga hari ini, dan pesanan terbaru.
- **Katalog Harga + Kalkulator**: cari kategori sampah dan hitung estimasi nilai jual sebelum memesan.
- **Pesan Jemput Sampah**: pilih kategori, berat estimasi (estimasi pendapatan dihitung langsung), alamat, catatan, dan tentukan titik koordinat pada peta interaktif OpenStreetMap.
- **Riwayat & Detail Pesanan**: filter berdasarkan status (`Menunggu`, `Ditugaskan`, `Selesai`, `Dibatalkan`), lihat info batch & tombol telepon pengepul, serta batalkan pesanan selama masih berstatus `Menunggu`.
- **Profil**: lihat statistik pribadi, edit profil, ubah password, dan ganti URL Server REST API.

### 3. Pengepul (Aplikasi Mobile)
- Registrasi & Login akun Pengepul.
- **Auto-Batching Otomatis**: pengepul dapat menekan **Buat Batch Otomatis** (pilih maksimal titik `3/5/8/10`, radius area `2/3/5/10 km / Semua Area`, dan nama rute opsional). Sistem akan:
  1. Mengunci pesanan `pending` dengan transaksi database (`FOR UPDATE`) agar tidak bentrok antar pengepul.
  2. Mengelompokkan titik terdekat menggunakan rumus **Haversine**.
  3. Mengurutkan kunjungan rute secara **Greedy Nearest-Neighbor**.
- **Mulai Rute & Peta**: mengubah status batch dari `Terbuka` (`open`) menjadi `Berjalan` (`on_progress`), menampilkan pin bernomor `#1..#N` + garis polyline di OpenStreetMap, tombol telepon pelanggan, dan navigasi peta eksternal.
- **Input Berat Aktual & Selesaikan Jemputan**: timbang sampah di setiap titik; sistem otomatis menghitung `harga akhir = berat aktual × tarif per kg` (bisa disesuaikan jika perlu).
- **Selesaikan Batch**: menutup batch menjadi `Selesai` (`completed`) setelah seluruh titik di dalamnya selesai dijemput.

---

## Cara Ikut Mencoba Aplikasi

Tidak perlu melakukan *clone* repository atau menginstal tools developer.

### 1. Aplikasi Mobile (Role Masyarakat & Pengepul)
1. **Unduh file APK Android Mulungin** dari halaman **[GitHub Releases](https://github.com/ahmfakhri/PWEB_UAS/releases)** sesuai jenis perangkatmu:

| File APK | Ukuran | Perangkat yang Cocok |
| --- | --- | --- |
| **`app-arm64-v8a-release.apk`** | ~18.7 MB | **(Direkomendasikan)** Untuk hampir semua HP Android modern (64-bit). Pilih file ini terlebih dahulu. |
| **`app-armeabi-v7a-release.apk`** | ~16.3 MB | Untuk HP Android lama (32-bit), gunakan jika file `arm64-v8a` tidak kompatibel saat diinstal. |
| **`app-x86_64-release.apk`** | ~20.1 MB | Khusus untuk dipasang di Android Emulator pada PC/Laptop (`x86_64`). |

2. Pastikan menggunakan perangkat **Android 6.0+** dengan koneksi internet aktif.
3. Buka file `.apk` yang sudah diunduh untuk menginstal *(jika diminta, izinkan instalasi aplikasi dari sumber tidak dikenal)*.
4. Buka aplikasi **Mulungin** — aplikasi sudah otomatis terhubung ke server REST API online (`https://mulungin.serveousercontent.com/api`) tanpa konfigurasi tambahan.
5. Login menggunakan akun demo di bawah *(atau tombol isi cepat di halaman Login)*, atau daftar akun baru langsung dari aplikasi.

### 2. Panel Web Admin (Role Administrator)
- Tidak perlu mengunduh aplikasi apa pun.
- Cukup buka **`https://mulungin.serveousercontent.com`** lewat browser (Chrome / Edge / Safari), lalu login sebagai Administrator.

---

## Akun Demo Siap Coba

| Peran | Email | Password | Platform |
| --- | --- | --- | --- |
| **Administrator** | `admin@mulungin.com` | `admin123` | Web Panel saja *(ditolak di mobile)* |
| **Masyarakat** | `fulan.user@gmail.com` / `ahmad.user@gmail.com` | `user123` | Mobile App |
| **Pengepul 1** | `budi.collector@gmail.com` | `collector123` | Mobile App |
| **Pengepul 2** | `collector@mulungin.com` | `collector123` | Mobile App |

> **Catatan:** Tombol isi cepat di halaman Login mobile (`Masyarakat (Fulan)`) menggunakan `fulan.user@gmail.com`. Jika database masih memakai data dummy asli dari `database/db_mulungin.sql`, gunakan `ahmad.user@gmail.com` / `user123`.

---

## Arsitektur & Struktur Folder

```text
Web Admin (PHP)   ────────────────┐
                                  ├──▶ MySQL (db_mulungin)
Mobile (Flutter) ──▶ REST API ────┘
                     (api/*.php)
```

```text
mulungin/
├── index.php                 # Titik masuk Web Admin (redirect ke login/dashboard)
├── start_api.bat             # Launcher REST API lokal (php -S 0.0.0.0:8000)
├── assets/                   # CSS & JS panel Web Admin
├── components/               # Sidebar & topbar Web Admin
├── config/                   # Koneksi MySQL, autentikasi sesi admin, & uji koneksi
├── database/
│   └── db_mulungin.sql       # Skema database & data dummy awal (Cilacap Tengah)
├── pages/                    # Halaman-halaman panel Web Admin
├── api/                      # REST API PHP Native untuk aplikasi mobile
│   ├── bootstrap.php         # CORS, koneksi DB, token HMAC-SHA256, Haversine & Nearest-Neighbor
│   ├── index.php             # Health check server API
│   ├── auth.php              # Login, register, dan validasi sesi (/me)
│   ├── categories.php        # Daftar kategori & tarif sampah
│   ├── dashboard.php         # Ringkasan beranda sesuai role
│   ├── bookings.php          # CRUD pesanan, antrean pending, & selesai jemput titik
│   ├── batches.php           # Daftar/detail batch, auto_batch, start_route, complete_batch
│   └── profile.php           # Statistik, edit profil, & ganti password
└── mobile/                   # Kode sumber aplikasi Flutter (Masyarakat & Pengepul)
    ├── android/              # Konfigurasi Android (izin INTERNET & usesCleartextTraffic)
    ├── test/widget_test.dart # Unit test formatter/model & widget test halaman login
    └── lib/
        ├── main.dart         # Entry point, MultiProvider, & AuthGate
        ├── core/             # Tema, formatter Rupiah/berat/jarak, & ApiClient HTTP
        ├── models/           # Model data (User, WasteCategory, Booking, Batch)
        ├── providers/        # State management (Auth, Customer, Collector)
        ├── widgets/          # StatusBadge, ApiSettingsSheet, & komponen peta OSM
        └── screens/          # Layar auth, customer, collector, dan profil bersama
```

---

## Ringkasan Endpoint REST API (`api/`)

Semua endpoint yang terproteksi menerima header `Authorization: Bearer <token>` (atau `X-Auth-Token: <token>`).

| Method | Endpoint | Role | Fungsi |
| --- | --- | --- | --- |
| `GET` | `/api/index.php` | Publik | Cek status server & koneksi database |
| `POST` | `/api/auth.php?action=login` | Publik | Login Masyarakat / Pengepul (Admin ditolak 403) |
| `POST` | `/api/auth.php?action=register` | Publik | Daftar akun baru Masyarakat / Pengepul |
| `GET` | `/api/auth.php?action=me` | Auth | Validasi token & ambil data pengguna |
| `GET` | `/api/categories.php` | Publik | Katalog kategori & tarif sampah |
| `GET` | `/api/dashboard.php` | Auth | Ringkasan dashboard sesuai role |
| `GET` | `/api/profile.php` | Auth | Data profil & statistik pengguna |
| `POST/PUT` | `/api/profile.php` | Auth | Perbarui profil dan/atau password |
| `GET` | `/api/bookings.php` | Customer | Riwayat pesanan (filter `?status=...` atau `?id=...`) |
| `GET` | `/api/bookings.php?pool=pending` | Collector | Antrean pesanan `pending` yang belum masuk batch |
| `POST` | `/api/bookings.php?action=create` | Customer | Buat pesanan penjemputan baru |
| `POST` | `/api/bookings.php?action=cancel` | Customer | Batalkan pesanan berstatus `pending` |
| `POST` | `/api/bookings.php?action=complete_pickup` | Collector | Input berat aktual & selesaikan 1 titik jemputan |
| `GET` | `/api/batches.php` | Collector | Daftar batch (`?status=active|completed`) atau detail (`?id=...`) |
| `POST` | `/api/batches.php?action=auto_batch` | Collector | Kelompokkan pesanan `pending` terdekat jadi batch baru |
| `POST` | `/api/batches.php?action=start_route` | Collector | Mulai rute batch (`open` → `on_progress`) |
| `POST` | `/api/batches.php?action=complete_batch` | Collector | Selesaikan batch (`on_progress` → `completed`) |
