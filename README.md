# SIMKPL — Sistem Informasi Manajemen Kapal dan Pelabuhan

Monorepo demo **SIMKPL**: backend Laravel + panel Filament + REST API, dan aplikasi mobile Expo/React Native untuk operasional pelabuhan.

> **Baru pertama kali menjalankan proyek ini?** Lompat ke [Panduan Pemula](#panduan-pemula--dari-nol-sampai-bisa-login). Panduan tersebut menjelaskan pemasangan alat, penyiapan database, menjalankan server, sampai berhasil login — tanpa asumsi pengalaman sebelumnya.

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

## Panduan Pemula — dari Nol sampai Bisa Login

Bagian ini ditulis untuk Anda yang **belum pernah** menjalankan Laravel. Ikuti berurutan; setiap blok perintah bisa disalin langsung ke terminal.

### Gambaran sederhana

```text
┌────────────────┐      ┌──────────────────────────┐      ┌──────────────────┐
│ MariaDB        │ ←──→ │ Laravel + Filament       │ ←──→ │ Browser / APK    │
│ (tempat data)  │      │ http://IP-server:8000    │      │ http://IP:8000   │
└────────────────┘      └──────────────────────────┘      └──────────────────┘
```

- **Database (MariaDB)** menyimpan data kapal, PKK, SPB, dan dokumen.
- **Laravel** menyajikan panel admin, portal, dan REST API.
- **Browser atau APK** adalah tampilan yang Anda gunakan sehari-hari.

### 0. Siapkan alat

| Alat | Fungsi | Cara memasang |
|---|---|---|
| PHP 8.3+ | Menjalankan Laravel | [php.new](https://php.new) (Windows/macOS/Linux) atau Laravel Herd |
| Composer | Memasang library PHP | Ikut terpasang bersama PHP dari php.new/Herd |
| Node.js 20+ | Build tampilan panel & Metro Expo | [nodejs.org](https://nodejs.org) — pilih LTS |
| MariaDB/MySQL | Database | [mariadb.org](https://mariadb.org/download) atau XAMPP |
| Git (opsional) | Mengunduh kode | [git-scm.com](https://git-scm.com) |

Di **Termux (Android)**, cukup jalankan:

```bash
pkg update && pkg install php composer nodejs-lts mariadb git
```

Cek semuanya sudah terpasang:

```bash
php -v
composer -V
node -v
mysql --version
```

> Jika salah satu perintah di atas berbunyi "command not found", alat tersebut belum terpasang. Pasang dulu sebelum lanjut.

### 1. Unduh kode proyek

```bash
git clone https://github.com/j45t1n0505/SIMKPL-DEMO.git
cd SIMKPL-DEMO/backend
```

Belum punya Git? Unduh ZIP dari halaman GitHub, ekstrak, lalu buka terminal di folder `SIMKPL-DEMO/backend`.

### 2. Pasang dependency

```bash
composer install
npm install
```

Penjelasan singkat:

- `composer install` mengunduh library PHP (Laravel, Filament, Sanctum).
- `npm install` mengunduh library tampilan (Vite, Tailwind).

Proses pertama kali bisa 2–10 menit tergantung internet. Tanda berhasil: perintah selesai dan muncul prompt terminal kembali.

### 3. Siapkan file pengaturan

```bash
cp .env.example .env
php artisan key:generate
```

Di **PowerShell Windows**, gunakan:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Penjelasan:

- `.env` adalah file pengaturan rahasia (koneksi database, password). File ini **tidak boleh** diunggah ke GitHub.
- `key:generate` membuat kunci enkripsi aplikasi. Cukup sekali.

### 4. Nyalakan database

Pilih sesuai sistem operasi:

| Sistem | Perintah |
|---|---|
| Windows (XAMPP) | Buka XAMPP Control Panel → **Start** pada MySQL |
| Windows (MariaDB service) | `net start mariadb` (PowerShell sebagai Administrator) |
| macOS (Homebrew) | `brew services start mariadb` |
| Linux (systemd) | `sudo systemctl start mariadb` |
| Termux | `./scripts/start-mariadb.sh` |

Lalu buat database dan user **sekali saja**:

```bash
mysql -u root -e "CREATE DATABASE simkpl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'simkpl'@'localhost' IDENTIFIED BY 'Simkpl#2026';"
mysql -u root -e "GRANT ALL PRIVILEGES ON simkpl.* TO 'simkpl'@'localhost'; FLUSH PRIVILEGES;"
```

Jika user `root` database Anda memakai password, tambahkan `-p` setelah `-u root`, misalnya `mysql -u root -p -e "..."`.

> Di Termux, user `root` MariaDB biasanya bisa masuk tanpa password. Jika muncul error "Access denied", jalankan `mariadb -u root` lalu buat user dari dalam prompt SQL.

### 5. Isi tabel dan data contoh

```bash
php artisan migrate:fresh --seed
```

Penjelasan:

- `migrate` membuat semua tabel (users, vessels, movements, documents, dll.).
- `fresh` mengosongkan database terlebih dahulu — **jangan** jalankan jika sudah ada data penting.
- `seed` mengisi data demo: 5 user, 15 kapal, 12 dermaga, dan 30 pergerakan.

Tanda berhasil: muncul daftar `INFO Running migrations` lalu `INFO Seeding database` dan `DONE`.

### 6. Build tampilan panel

```bash
npm run build
```

Tanda berhasil: muncul `✓ built in ...`. Tanpa langkah ini, panel admin bisa tampil tanpa CSS.

### 7. Jalankan server

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Tanda berhasil:

```text
INFO  Server running on [http://0.0.0.0:8000].
```

Biarkan terminal ini **tetap terbuka**. Server berhenti jika terminal ditutup atau Anda menekan `Ctrl+C`.

### 8. Buka di browser

| Halaman | Alamat |
|---|---|
| Panel admin | http://127.0.0.1:8000/admin |
| Portal read-only | http://127.0.0.1:8000/portal |
| Health check API | http://127.0.0.1:8000/api/v1/health |

Login pertama:

1. Buka `http://127.0.0.1:8000/admin`.
2. Masukkan `admin@simkpl.test` dan password `Simkpl#2026`.
3. Anda akan masuk ke dashboard command center.

Akun lain:

| Role | Email | Password |
|---|---|---|
| Super Admin | `admin@simkpl.test` | `Simkpl#2026` |
| Port Officer | `officer@simkpl.test` | `Simkpl#2026` |
| Portal User | `user@simkpl.test` | `Simkpl#2026` |
| Agen Pelayaran | `agency@simkpl.test` | `Simkpl#2026` |

### 9. Sambungkan aplikasi mobile (opsional)

**Cara A — pakai APK (paling mudah):**

1. Unduh APK dari halaman [Releases](https://github.com/j45t1n0505/SIMKPL-DEMO/releases).
2. Pasang di HP.
3. Buka **Login → Server API**, isi alamat backend:
   - HP yang sama dengan server (Termux): `http://127.0.0.1:8000/api/v1`
   - HP lain di Wi-Fi yang sama: `http://IP-SERVER:8000/api/v1`
   - Emulator Android: `http://10.0.2.2:8000/api/v1`
4. Tekan **Uji Koneksi**, lalu **Simpan**, dan login.

**Cara B — jalankan lewat Expo Go:**

```bash
cd ../mobile
npm install
npm start
```

Lalu pindai QR dengan aplikasi **Expo Go**, atau tekan `w` untuk browser dan `a` untuk emulator Android.

Cara mengetahui **IP server**:

| Sistem | Perintah |
|---|---|
| Windows | `ipconfig` → lihat `IPv4 Address` |
| macOS / Linux | `ifconfig` atau `ip addr` |
| Termux | `ifconfig` → lihat `wlan0` |

Contoh hasil: `192.168.1.10`. Maka URL untuk HP lain adalah `http://192.168.1.10:8000/api/v1`.

> Uji dulu dari browser HP: buka `http://IP-SERVER:8000/api/v1/health`. Jika muncul JSON `"status":"operational"`, berarti jaringan sudah benar.

### 10. Menjalankan lagi besok (tanpa setup ulang)

Setup di atas hanya sekali. Setelah komputer/HP restart, cukup:

**Termux:**
```bash
cd ~/SIMKPL-DEMO/backend
./scripts/start-mariadb.sh
php artisan serve --host=0.0.0.0 --port=8000
```

**Linux:**
```bash
sudo systemctl start mariadb
cd SIMKPL-DEMO/backend
php artisan serve --host=0.0.0.0 --port=8000
```

**Windows/macOS:** nyalakan MySQL/MariaDB dari XAMPP atau layanan sistem, lalu jalankan `php artisan serve` dari folder `backend`.

### Checklist “apakah sudah berhasil?”

- [ ] `http://127.0.0.1:8000/api/v1/health` menampilkan `"status":"operational"`.
- [ ] `http://127.0.0.1:8000/admin` menampilkan halaman login.
- [ ] Login `admin@simkpl.test` berhasil dan dashboard menampilkan data kapal.
- [ ] `http://127.0.0.1:8000/api/v1/vessel-movements` mengembalikan JSON (perlu token; bisa diuji lewat aplikasi).
- [ ] Aplikasi mobile berhasil **Uji Koneksi** ke alamat API.

### Kalau macet

| Pesan/gejala | Artinya | Solusi |
|---|---|---|
| `php: command not found` | PHP belum terpasang | Pasang PHP, buka ulang terminal, cek `php -v` |
| `composer: command not found` | Composer belum terpasang | Pasang Composer atau gunakan php.new/Herd |
| `SQLSTATE[HY000] [2002] Connection refused` | Database belum menyala | Nyalakan MariaDB (langkah 4) |
| `Access denied for user 'simkpl'` | User/password database belum dibuat | Jalankan tiga perintah SQL pada langkah 4 |
| `Unknown database 'simkpl'` | Database belum dibuat | Jalankan perintah `CREATE DATABASE ...` |
| `Base table or view not found` | Tabel belum dibuat | `php artisan migrate --force` |
| `Vite manifest not found` | Asset panel belum dibuild | `npm install && npm run build` |
| `Port 8000 is already in use` | Port dipakai proses lain | Hentikan proses lain atau pakai `--port=8001` |
| Halaman 500 | Ada error di server | Buka `storage/logs/laravel.log` |
| Panel admin tanpa warna | Asset belum dimuat | `npm run build`, lalu refresh browser |
| HP tidak bisa konek | Beda jaringan atau server lokal saja | Pakai `--host=0.0.0.0`, samakan Wi-Fi, cek firewall |
| `The stream or file ... could not be opened` | Izin folder storage | `chmod -R ug+rwx storage bootstrap/cache` (Linux/macOS) |

### Kamus istilah singkat

| Istilah | Arti sederhana |
|---|---|
| **Terminal** | Jendela untuk mengetik perintah (PowerShell, Terminal macOS, Termux). |
| **Dependency** | Library pihak ketiga yang dibutuhkan aplikasi. |
| **Composer / npm** | Alat pengunduh dependency PHP / JavaScript. |
| **Artisan** | Perintah bawaan Laravel (`php artisan ...`). |
| **Migrate** | Membuat struktur tabel di database. |
| **Seed** | Mengisi database dengan data contoh. |
| **Serve** | Menjalankan server web lokal. |
| **Port** | "Pintu" nomor komunikasi, misalnya `8000`. |
| **localhost / 127.0.0.1** | Alamat komputer itu sendiri. |
| **IP LAN** | Alamat komputer di jaringan Wi-Fi, misalnya `192.168.1.10`. |
| **`.env`** | File pengaturan rahasia (password database, kunci aplikasi). |

## Referensi Lanjutan

Bagian berikut adalah versi ringkas untuk yang sudah familiar. Ikuti panduan pemula di atas jika baru pertama kali.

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
