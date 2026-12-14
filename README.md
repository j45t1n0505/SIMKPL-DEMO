# SIMKPL — Sistem Informasi Manajemen Kapal dan Pelabuhan

Monorepo demo **SIMKPL**: backend Laravel + panel Filament + REST API, dan aplikasi mobile Expo/React Native untuk operasional pelabuhan.

[![Versi](https://img.shields.io/badge/mobile-v2.0.0%20VTS%20Control-00E5FF)](https://github.com/j45t1n0505/SIMKPL-DEMO/releases)
[![Unduh APK](https://img.shields.io/badge/Unduh-APK%20Android-3DDC84?logo=android&logoColor=white)](https://github.com/j45t1n0505/SIMKPL-DEMO/releases/latest/download/simkpl-maritime-v2.0.0.apk)
[![Rilis](https://img.shields.io/github/v/release/j45t1n0505/SIMKPL-DEMO?label=rilis)](https://github.com/j45t1n0505/SIMKPL-DEMO/releases)

## Unduh Aplikasi Android (APK)

APK siap pasang tersedia di halaman **Releases**:

- **Unduh langsung:** https://github.com/j45t1n0505/SIMKPL-DEMO/releases/latest/download/simkpl-maritime-v2.0.0.apk
- **Semua rilis:** https://github.com/j45t1n0505/SIMKPL-DEMO/releases

Setelah terpasang, buka **Login → Server API** dan isi alamat backend SIMKPL yang sedang berjalan, misalnya `http://192.168.1.10:8000/api/v1`, lalu simpan.

> APK demo memakai HTTP lokal (cleartext) agar mudah diuji di jaringan kantor. Untuk produksi gunakan HTTPS.

## Apa yang Baru di v2.0.0 — VTS Control

- **Radar dermaga interaktif** dengan sapuan berputar, cincin jangkauan, slot dermaga yang dapat diketuk, haptic feedback, dan kartu detail pegas berisi okupansi LOA vs panjang dermaga.
- **Kartu manifest bergaya boarding pass** dengan sobekan tiket, rute kapal yang bergerak (Jadwal 10% → Sandar 55% → SPB 85% → Berangkat 100%), dan indikator fase voyage.
- **Swipe aksi**: geser kiri untuk menyalin nomor PKK atau mengunduh manifest Excel; geser kanan (Admin/Port Officer) untuk aksi status cepat — setujui/terbitkan SPB, catat ATA, ATB, hingga ATD — dengan konfirmasi haptic.
- **Detail voyage sinematik**: header parallaks, sticky bar `BlurView` glassmorphic, dan timeline ETA → ATA → ATB → ETD → ATD yang menggambar sendiri.
- **Filter gelatin**: pill filter geser dengan animasi spring, glass bottom sheet yang dapat digeser untuk pelabuhan/dermaga/jenis kapal/rentang tanggal.
- **Telemetry hidup**: angka rolling untuk statistik dashboard, skeleton manifest ber-shimmer, dan endpoint VTS v2 (`dashboard/v2-overview`, `quick-status`, export manifest tunggal).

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
- **Dashboard VTS**: radar dermaga interaktif, statistik sandar, kedatangan/keberangkatan, tonase kargo, tren pergerakan, live traffic board.
- **Laporan Excel** bergaya laporan pelabuhan dan **PDF** dokumen contoh.
- **Aplikasi mobile v2.0.0**: login multi-peran, radar VTS, kartu manifest swipe + animasi rute, filter gelatin, timeline voyage animasi, form PKK, master data, unduh dokumen & Excel.

## Menjalankan Secara Lokal

### Prasyarat

| Kebutuhan | Versi minimal | Catatan |
|---|---|---|
| PHP | 8.3+ | Ekstensi `pdo_mysql`, `mbstring`, `xml`, `zip`, `gd`, `intl` |
| Composer | 2.x | Dependency backend |
| Node.js + npm | 20+ | Asset Filament dan Metro/Expo |
| MariaDB / MySQL | 10.6 / 8.0 | Bisa diganti SQLite untuk sekadar mencoba |
| Android Studio / Expo Go | — | Hanya untuk menjalankan aplikasi mobile |

Di **Termux**: `pkg install php composer nodejs-lts mariadb`.

### 1. Menjalankan Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` sudah memakai database `simkpl` dengan user `simkpl` / password `Simkpl#2026`. Buat database dan user tersebut:

```bash
mysql -u root -e "CREATE DATABASE simkpl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'simkpl'@'localhost' IDENTIFIED BY 'Simkpl#2026';"
mysql -u root -e "GRANT ALL PRIVILEGES ON simkpl.* TO 'simkpl'@'localhost'; FLUSH PRIVILEGES;"
```

Tanpa systemd (Termux/Linux minimal), nyalakan MariaDB lebih dulu:

```bash
./scripts/start-mariadb.sh
```

Lalu migrasi, seed data demo, build asset, dan jalankan server:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Buka:

- Panel admin — http://127.0.0.1:8000/admin
- Portal read-only — http://127.0.0.1:8000/portal
- Health check API — http://127.0.0.1:8000/api/v1/health

Agar bisa diakses dari HP di jaringan yang sama, bind ke semua antarmuka:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. Menjalankan Aplikasi Mobile

```bash
cd mobile
npm install
npm start
```

Setelah Metro berjalan, pilih target:

- tekan `w` — Expo Web di browser,
- tekan `a` — emulator Android (butuh Android Studio),
- pindai QR — **Expo Go** di HP (satu Wi-Fi dengan komputer).

Aplikasi menentukan alamat API secara otomatis bila `.env` tidak diisi: host browser untuk web, IP LAN Metro untuk Expo Go, dan `10.0.2.2` untuk emulator. Untuk mengarahkan manual, salin contoh berikut:

```bash
cd mobile
printf 'EXPO_PUBLIC_API_URL=http://192.168.1.10:8000/api/v1\n' > .env
npm start
```

Mengubah URL juga bisa langsung dari aplikasi: **Login → Server API** atau **Profil → Koneksi Server**, lalu **Uji Koneksi** dan **Simpan**. URL tersimpan menang atas deteksi otomatis.

### 3. Menghubungkan APK ke Backend Lokal

1. Jalankan backend dengan `php artisan serve --host=0.0.0.0 --port=8000`.
2. Cari IP komputer/server, misalnya `ifconfig` atau `ip addr` → `192.168.1.10`.
3. Pasang APK, buka **Login → Server API**, isi `http://192.168.1.10:8000/api/v1`.
4. Tekan **Uji Koneksi**, lalu **Simpan**, dan login dengan akun demo.

Emulator Android memakai `http://10.0.2.2:8000/api/v1`. Build ini mengizinkan HTTP lokal (cleartext), jadi tidak perlu HTTPS saat pengujian.

### 4. Perintah Penting

| Perintah | Fungsi |
|---|---|
| `php artisan serve --host=0.0.0.0` | Jalankan backend dan aksesibel dari LAN |
| `php artisan migrate:fresh --seed` | Reset database + data demo |
| `php artisan test` | Test backend (SQLite in-memory) |
| `php artisan optimize:clear` | Bersihkan cache config/route/view |
| `npm run build` (backend) | Build asset Filament/Vite |
| `npm start` (mobile) | Metro bundler Expo |
| `npm run typecheck` (mobile) | Cek TypeScript |
| `npm run doctor` (mobile) | Diagnosa dependensi Expo |
| `npm run build:apk:eas` (mobile) | Build APK via EAS |

### 5. Troubleshooting Lokal

| Gejala | Penyebab & solusi |
|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MariaDB belum berjalan — jalankan `./scripts/start-mariadb.sh`. |
| `Base table or view not found` / HTTP 500 | Migration belum dijalankan — `php artisan migrate --force`. |
| Halaman 419/CSRF saat login | Session/cache kedaluwarsa — `php artisan optimize:clear` lalu refresh. |
| APK tidak bisa konek ke API | Pastikan server memakai `--host=0.0.0.0`, HP dan server satu jaringan, serta URL memakai `/api/v1`. |
| Expo Go tidak menemukan Metro | HP dan komputer beda Wi-Fi, atau firewall memblokir port 8081. |
| Metro error setelah ganti `.env` | `npm run start:clear` untuk membersihkan cache. |
| Port 8000/8081 sudah dipakai | Hentikan proses lain atau ganti port (`--port=8001`, `npx expo start --port 8082`). |

Panduan lebih rinci per komponen ada di [`backend/README.md`](backend/README.md) dan [`mobile/README.md`](mobile/README.md).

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
