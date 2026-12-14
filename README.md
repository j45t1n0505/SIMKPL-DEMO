# SIMKPL — Sistem Informasi Manajemen Kapal dan Pelabuhan

Monorepo demo **SIMKPL**: backend Laravel + panel Filament + REST API, dan aplikasi mobile Expo/React Native untuk operasional pelabuhan.

[![Unduh APK](https://img.shields.io/badge/Unduh-APK%20Android-3DDC84?logo=android&logoColor=white)](https://github.com/j45t1n0505/SIMKPL-DEMO/releases/latest/download/simkpl-maritime.apk)
[![Rilis](https://img.shields.io/github/v/release/j45t1n0505/SIMKPL-DEMO?label=rilis)](https://github.com/j45t1n0505/SIMKPL-DEMO/releases)

## Unduh Aplikasi Android (APK)

APK siap pasang tersedia di halaman **Releases**:

- **Unduh langsung:** https://github.com/j45t1n0505/SIMKPL-DEMO/releases/latest/download/simkpl-maritime.apk
- **Semua rilis:** https://github.com/j45t1n0505/SIMKPL-DEMO/releases

Setelah terpasang, buka **Login → Server API** dan isi alamat backend SIMKPL yang sedang berjalan, misalnya `http://192.168.1.10:8000/api/v1`, lalu simpan.

> APK demo memakai HTTP lokal (cleartext) agar mudah diuji di jaringan kantor. Untuk produksi gunakan HTTPS.

## Akun Demo

Semua akun memakai password **`Simkpl#2026`**.

| Role | Email | Akses |
|---|---|---|
| Super Admin | `admin@simkpl.test` | `/admin` penuh, approval SPB, hapus/restore, export, API penuh |
| Port Officer | `officer@simkpl.test` | `/admin` operasional, approval SPB, export, API operasional |
| Portal User | `user@simkpl.test` | `/portal` read-only, API read-only |
| Agen Pelayaran | `agency@simkpl.test` | `/portal` read-only |

## Struktur Repositori

```
SIMKPL-DEMO/
├── backend/   Laravel 13 + Filament 5 + Sanctum REST API + laporan Excel/PDF
└── mobile/    Expo SDK 52 + React Native 0.76 (Expo Router, NativeWind, TanStack Query)
```

Setiap folder memiliki README sendiri yang berisi dokumentasi lengkap:

- [`backend/README.md`](backend/README.md) — instalasi, RBAC, workflow SPB, API, export, troubleshooting.
- [`mobile/README.md`](mobile/README.md) — fitur layar, konfigurasi API, build APK (EAS/Gradle), pemecahan masalah.
- [`backend/docs/API.md`](backend/docs/API.md) — referensi REST API v1.

## Fitur Utama

- **Dua panel Filament terpisah**: `/admin` (Command Center) dan `/portal` (read-only).
- **RBAC berlapis**: Spatie Permission, policy eksplisit, dan trait `ReadOnlyResource` pada portal.
- **REST API v1 lengkap**: Sanctum Bearer Token, envelope JSON konsisten, rate limit login, export Excel.
- **Workflow SPB**: draft → pending → approved/rejected → completed/cancelled dengan nomor PKK & SPB otomatis serta jejak persetujuan.
- **Master data maritim**: pelabuhan, dermaga, agen, kapal, pergerakan, dan dokumen/sertifikat.
- **Dashboard VTS**: statistik sandar, kedatangan/keberangkatan, tonase kargo, tren pergerakan, live traffic board.
- **Laporan Excel** bergaya laporan pelabuhan dan **PDF** dokumen contoh.
- **Aplikasi mobile**: login multi-peran, dashboard live, pergerakan (filter/sort/infinite scroll), detail dengan timeline ETA/ATA/ATB/ETD/ATD, form PKK, master data, unduh dokumen & Excel.

## Menjalankan Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate

# Siapkan MariaDB/MySQL sesuai .env, lalu:
php artisan migrate:fresh --seed

npm install && npm run build
php artisan serve
```

Backend tersedia di `http://127.0.0.1:8000`, panel admin di `/admin`, portal di `/portal`, API di `/api/v1`.

## Menjalankan Aplikasi Mobile

```bash
cd mobile
npm install
npm start          # Expo Go / emulator / web
```

Arahkan aplikasi ke backend melalui `.env` (`EXPO_PUBLIC_API_URL`) atau langsung dari layar **Login → Server API**. Detail deteksi otomatis URL, build APK via EAS, dan build Gradle ada di [`mobile/README.md`](mobile/README.md).

## Stack

| Komponen | Versi |
|---|---|
| PHP / Laravel | 8.5 / 13.x |
| Filament | 5.x |
| Spatie Permission / Sanctum | 8.x / 4.x |
| Database | MariaDB / MySQL (SQLite untuk test) |
| Mobile | Expo SDK 52, React Native 0.76, TypeScript |
| Styling mobile | NativeWind 4 + Tailwind CSS 3 |

## Lisensi

Repositori ini disediakan untuk keperluan demonstrasi. Hubungi pemilik repositori untuk penggunaan lebih lanjut.
