# Mulungin Mobile (Flutter)

Modul aplikasi mobile **Mulungin** yang dibangun dengan Flutter untuk peran **Masyarakat (`customer`)** dan **Pengepul (`collector`)**. Aplikasi ini berkomunikasi dengan backend REST API PHP Native (`../api/`) yang berbagi database `db_mulungin` dengan Panel Web Admin.

> Untuk mencoba aplikasi secara langsung, cukup **unduh APK Android** dari halaman **[GitHub Releases](https://github.com/ahmfakhri/PWEB_UAS/releases)** (`app-arm64-v8a-release.apk` untuk HP Android modern 64-bit, `app-armeabi-v7a-release.apk` untuk HP 32-bit, atau `app-x86_64-release.apk` untuk Emulator PC) dan instal di perangkat Android 6.0+ dengan koneksi internet. Aplikasi sudah otomatis terhubung ke server REST API online (`https://mulungin.serveousercontent.com/api`). Lihat juga [README utama proyek](../README.md) untuk daftar fitur, akun demo, dan endpoint REST API.

## Struktur Folder `lib/`

```text
lib/
├── main.dart              # Entry point, MultiProvider, & AuthGate (routing sesuai role)
├── core/
│   ├── api_client.dart    # HTTP client REST API + simpan baseUrl & token di SharedPreferences
│   ├── formatters.dart    # Format Rupiah, berat (kg), jarak (m/km), tanggal, & inisial
│   └── theme.dart         # Palet warna & tema Material 3 selaras Web Admin
├── models/                # Parsing JSON aman untuk User, WasteCategory, Booking, & Batch
├── providers/             # State management (AuthProvider, CustomerProvider, CollectorProvider)
├── widgets/
│   ├── api_settings_sheet.dart # Ganti URL server API (Online/Lokal) & tes koneksi langsung
│   ├── osm_map_widget.dart     # Peta OpenStreetMap (picker titik, rute batch, preview)
│   └── status_badge.dart       # Badge status seragam dengan Web Admin
└── screens/
    ├── auth/              # Login (khusus non-admin) & Register
    ├── customer/          # Beranda, Katalog + Kalkulator, Buat Pesanan, & Riwayat Pesanan
    ├── collector/         # Beranda, Auto-Batching Sheet, Daftar Batch, & Detail Rute Peta
    └── shared/            # Profil bersama (edit profil, ganti password, API settings, logout)
```

## Dependensi Utama

- `http` — komunikasi ke REST API PHP Native
- `provider` — state management
- `shared_preferences` — penyimpanan token login & URL server API
- `flutter_map` & `latlong2` — peta interaktif OpenStreetMap (tanpa API key Google Maps)
- `intl` — format mata uang Rupiah (`id_ID`)
- `url_launcher` — membuka panggilan telepon pelanggan/pengepul & peta eksternal
