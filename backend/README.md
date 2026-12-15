# SIMKPL — Sistem Informasi Manajemen Kapal dan Pelabuhan

SIMKPL adalah aplikasi manajemen lalu lintas kapal dan pelabuhan berbasis **Laravel 13**, **Filament 5**, **Spatie Laravel Permission**, dan **Maatwebsite Excel**. Aplikasi ini menyatukan administrasi master data maritim, pengajuan dan persetujuan **Surat Persetujuan Berlayar (SPB)**, pengelolaan dokumen kapal, portal publik read-only, REST API, serta laporan Excel bergaya laporan pelabuhan.

## Fitur Utama

- **Dua panel Filament yang terpisah**:
  - `/admin` — Command Center untuk Super Admin dan Port Officer.
  - `/portal` — portal read-only untuk agen pelayaran, pemilik kargo, dan instansi terkait.
- **RBAC berlapis**: Spatie roles/permissions, explicit Laravel Policies, dan trait `ReadOnlyResource` pada seluruh resource portal.
- **REST API v1 lengkap**: Sanctum Bearer Token, envelope JSON konsisten, dashboard, master data, pergerakan, dokumen, export Excel, rate limit login, dan penanganan 401/403/422 yang seragam.
- **Portal strictly read-only**: tidak ada route maupun tombol create/edit/delete; percobaan mutasi langsung ditolak dengan HTTP 403 oleh policy.
- **Workflow SPB lengkap**: draft → pending → approved/rejected → completed/cancelled, lengkap dengan nomor PKK & SPB otomatis, rute asal/tujuan, jadwal ETA/ATA/ATB/ETD/ATD, alasan penolakan, jejak persetujuan, dan transaksi database.
- **Master data maritim**: pelabuhan, dermaga, agen pelayaran, kapal, pergerakan kapal, dan dokumen/sertifikat kapal.
- **Relation manager**: dermaga per pelabuhan serta dokumen per kapal/pergerakan, tersedia di admin dan portal read-only.
- **Dashboard VTS**: statistik kapal sandar, kedatangan/keberangkatan hari ini, tonase kargo bulan ini, grafik tren pergerakan, distribusi status SPB, dan live traffic board dengan polling.
- **Infolist kaya visual**: badge status, IMO/SPB copyable, ringkasan rute dan jadwal, repeatable entry dokumen dan riwayat pergerakan.
- **Excel profesional**: header laporan, metadata filter aktif, header tabel Navy, 18 kolom sesuai spesifikasi, auto-size, freeze pane, autofilter, dan format tanggal/angka.
- **PDF dokumen contoh**: seeder menghasilkan dokumen PDF realistis melalui dompdf untuk kebutuhan preview/download.
- **SoftDeletes + restore/force delete**, foreign key constraints, index pencarian, observer otomatis, dan service layer.

## Stack

| Komponen | Versi |
|---|---|
| PHP | 8.5 |
| Laravel | 13.x |
| Filament | 5.x |
| Spatie Laravel Permission | 8.x |
| Laravel Sanctum | 4.x |
| Maatwebsite Excel | 4.x |
| Livewire | 4.x |
| Tailwind CSS | 4.x (panel) |
| Database | MariaDB / MySQL (SQLite untuk test) |
| PDF | barryvdh/laravel-dompdf 3.x |

## Kebutuhan Sistem

- PHP 8.3+ beserta ekstensi `pdo_mysql`, `mbstring`, `xml`, `zip`, `gd` (disarankan).
- Composer 2.x.
- Node.js 20+ dan npm.
- MariaDB/MySQL yang sedang berjalan.

## Instalasi

> Baru pertama kali? Ikuti urutan ini dari atas ke bawah. Semua perintah dijalankan dari folder `backend`.

### 1. Pasang dependency

```bash
composer install
npm install
```

`composer install` mengunduh library PHP, `npm install` mengunduh alat build tampilan. Proses pertama bisa beberapa menit. Tanda berhasil: prompt terminal kembali tanpa pesan error.

### 2. Siapkan file environment

```bash
cp .env.example .env
php artisan key:generate
```

Di PowerShell Windows gunakan `Copy-Item .env.example .env`. File `.env` berisi pengaturan rahasia dan tidak boleh di-commit.

### 3. Nyalakan database

| Sistem | Perintah |
|---|---|
| Windows (XAMPP) | Start **MySQL** dari XAMPP Control Panel |
| macOS (Homebrew) | `brew services start mariadb` |
| Linux (systemd) | `sudo systemctl start mariadb` |
| Termux | `./scripts/start-mariadb.sh` |

Cek database merespons:

```bash
mariadb-admin --protocol=tcp -h 127.0.0.1 -P 3306 ping
```

### 4. Buat database dan user (sekali saja)

```bash
mysql -u root -e "CREATE DATABASE simkpl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'simkpl'@'localhost' IDENTIFIED BY 'Simkpl#2026';"
mysql -u root -e "GRANT ALL PRIVILEGES ON simkpl.* TO 'simkpl'@'localhost'; FLUSH PRIVILEGES;"
```

Jika `root` memakai password, tambahkan `-p` setelah `-u root`.

### 5. Migrasi dan seed data demo

```bash
php artisan migrate:fresh --seed
```

`migrate` membuat tabel, `fresh` mengosongkan database lebih dulu (**hapus data lama**), dan `seed` mengisi 5 user, 15 kapal, 12 dermaga, serta 30 pergerakan. Tanda berhasil: `INFO Seeding database` lalu `DONE`.

### 6. Build asset panel

```bash
npm run build
```

Tanda berhasil: `✓ built in ...`. Tanpa langkah ini panel admin bisa tampil tanpa CSS.

> Jika `npm run build` gagal karena binary Vite tidak tersedia di lingkungan tertentu, jalankan langsung:
> `node node_modules/vite/bin/vite.js build`.

### 7. Jalankan server

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Tanda berhasil: `INFO Server running on [http://0.0.0.0:8000].` Biarkan terminal tetap terbuka; hentikan dengan `Ctrl+C`.

Buka:

- Panel admin — http://127.0.0.1:8000/admin
- Portal read-only — http://127.0.0.1:8000/portal
- Health check API — http://127.0.0.1:8000/api/v1/health

Login dengan `admin@simkpl.test` / `Simkpl#2026`.

### Menjalankan lagi setelah restart

Setup hanya dilakukan sekali. Setelah komputer/HP menyala ulang:

```bash
./scripts/start-mariadb.sh        # Termux/Linux tanpa systemd
php artisan serve --host=0.0.0.0 --port=8000
```

Di Windows/macOS, nyalakan MySQL/MariaDB lewat XAMPP atau layanan sistem terlebih dahulu.

### Checklist berhasil

- `http://127.0.0.1:8000/api/v1/health` → `"status":"operational"`.
- `http://127.0.0.1:8000/admin` menampilkan halaman login.
- Login admin berhasil dan dashboard menampilkan data demo.
- `storage/logs/laravel.log` tidak berisi error baru.

Untuk panduan yang lebih naratif (penjelasan istilah, cara menemukan IP LAN, menghubungkan APK), lihat **Panduan Pemula** pada [`README.md`](../README.md) monorepo.

## Troubleshooting

### `SQLSTATE[HY000] [2002] Connection refused`

Server MariaDB belum berjalan. Di Termux/Linux tanpa systemd, jalankan:

```bash
./scripts/start-mariadb.sh
mariadb-admin --protocol=tcp -h 127.0.0.1 -P 3306 ping
```

Agar berjalan otomatis saat perangkat dinyalakan, pasang aplikasi **Termux:Boot**, lalu buat `~/.termux/boot/start-mariadb`:

```sh
#!/data/data/com.termux/files/usr/bin/sh
termux-wake-lock
mariadbd-safe --datadir="$PREFIX/var/lib/mysql" --socket="$PREFIX/var/run/mysqld.sock" --port=3306 &
```

### `Base table or view not found` atau HTTP 500 setelah pembaruan

Migration belum dijalankan:

```bash
php artisan migrate --force
```

Jika konfigurasi environment berubah:

```bash
php artisan optimize:clear
```

## Akun Demo

Semua akun menggunakan password **`Simkpl#2026`**.

| Role | Email | Akses |
|---|---|---|
| Super Admin | `admin@simkpl.test` | `/admin` — seluruh CRUD, restore, force delete, approval SPB, export; REST API full access. |
| Port Officer | `officer@simkpl.test` | `/admin` — operasional, approval SPB, export; REST API operasional (tanpa hapus). |
| Portal User | `user@simkpl.test` | `/portal` — read-only, pencarian, filter, preview/download, export; REST API read-only. |
| Portal User | `agency@simkpl.test` | `/portal` — read-only. |

## Data Seed

`php artisan migrate:fresh --seed` menghasilkan:

- 6 pelabuhan Indonesia (termasuk Tanjung Priok dan Pontianak).
- 12 dermaga.
- 5 agen pelayaran.
- 15 kapal.
- 30 pergerakan kapal dengan nomor SPB format `SPB/{PORT}/{YEAR}/{SEQUENCE}` dan nomor PKK format `PKK/{PORT}/{YEAR}/{SEQUENCE}`.
- Rute asal/tujuan, jadwal ETA/ETD, realisasi ATA/ATB/ATD, serta durasi sandar untuk pergerakan yang selesai.
- 69 dokumen kapal beserta file PDF di `storage/app/private/vessel-documents`.
- 5 akun pengguna, 3 role, dan 53 permission.

## Arsitektur

```text
app/
├── Enums/                     # Status, tipe pergerakan, tipe kapal, dsb.
├── Exports/                   # VesselMovementExport (18 kolom + styling)
├── Filament/
│   ├── Resources/             # Admin CRUD resources
│   ├── Portal/Resources/      # Portal read-only resources
│   ├── Widgets/               # Widget dashboard admin
│   └── Portal/Widgets/        # Widget dashboard portal
├── Http/
│   ├── Controllers/Api/V1/    # Auth, dashboard, master data, movement, document
│   ├── Requests/Api/V1/       # Validasi payload & filter API
│   └── Resources/Api/V1/      # Transformasi JSON API
├── Models/                    # Eloquent models + relasi + scope
├── Observers/                 # Normalisasi & aturan bisnis otomatis
├── Policies/                  # Otorisasi per model
├── Providers/Filament/        # AdminPanelProvider & PortalPanelProvider
├── Services/                  # VesselMovementService, SpbNumberService, PkkNumberService, dll.
└── Support/                   # VesselMovementQuery, AccessControl

docs/API.md                    # Referensi REST API v1
```

### Alur SPB

1. Petugas membuat pergerakan kapal; nomor PKK dan SPB dibuat otomatis oleh `PkkNumberService` dan `SpbNumberService`.
2. Pengajuan berstatus `pending` melalui `VesselMovementService::submit()`.
3. Admin/officer menyetujui atau menolak melalui action Filament; service memvalidasi transisi status dan menulis audit trail.
4. Pergerakan yang disetujui dapat diselesaikan atau dibatalkan sesuai aturan.
5. Semua mutasi kritis dibungkus `DB::transaction()`.

### Keamanan Portal

- Setiap resource portal hanya mendaftarkan halaman `index` dan `view`.
- Trait `App\Filament\Portal\Resources\Concerns\ReadOnlyResource` memaksa `canCreate`, `canEdit`, `canDelete`, `canRestore`, dan `canForceDelete` bernilai `false`.
- Policy tetap menjadi lapisan otorisasi utama dan menolak mutasi untuk role `user`.
- Route preview/download memerlukan autentikasi dan permission `preview_vessel_document` / `download_vessel_document`.

## Export Excel

`App\Exports\VesselMovementExport` mendukung:

- 18 kolom: `No. PKK`, `Nama Kapal`, `IMO`, `Bendera`, `Agen Pelayaran`, `Dermaga`, `Pelabuhan Asal`, `Pelabuhan Tujuan`, `ETA`, `ATA`, `ATB`, `ETD`, `ATD`, `Durasi Sandar (Jam)`, `Jenis Kargo`, `Tonase`, `Status`, `No. SPB`.
- Export data sesuai filter/tab aktif melalui header action.
- Bulk export untuk baris terpilih.
- Kop laporan: nama sistem, judul, filter aktif, waktu cetak, dan nama pengguna.
- Header Navy dengan teks putih, border, autofilter, freeze pane, dan landscape print setup.
- Format tanggal `d/m/Y H:i`, angka tonase, durasi sandar, dan auto-size kolom.

## REST API v1

REST API tersedia di prefix `/api/v1` dan menggunakan **Laravel Sanctum**. Seluruh respons sukses memakai envelope `success`, `message`, `data`, dan `meta` (untuk paginasi). Token berlaku 30 hari dan dapat dicabut melalui logout.

### Menjalankan API

```bash
# Terminal 1 — API Laravel
php artisan serve --host=0.0.0.0 --port=8000

# Uji kesehatan API
curl http://127.0.0.1:8000/api/v1/health
```

Login dan gunakan token pada header `Authorization: Bearer <token>`:

```bash
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"login":"admin@simkpl.test","password":"Simkpl#2026","device_name":"curl"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN), true)["data"]["token"];')

curl http://127.0.0.1:8000/api/v1/dashboard/stats \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

### Endpoint Utama

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/api/v1/health` | Publik | Status API dan waktu server. |
| `POST` | `/api/v1/login` | Publik | Login email/username, rate limit 5/menit. |
| `POST` | `/api/v1/logout` | Bearer | Cabut token aktif. |
| `GET` | `/api/v1/me` | Bearer | Profil, role, permission, capabilities. |
| `GET` | `/api/v1/dashboard/stats` | Bearer | Statistik, grafik 7 hari, live traffic. |
| `GET` | `/api/v1/master-data` | Bearer | Pelabuhan, dermaga, agen, kapal, opsi enum. |
| `GET` | `/api/v1/vessel-movements` | Bearer | Daftar dengan search/filter/sort/paginasi. |
| `POST` | `/api/v1/vessel-movements` | Admin/Officer | Buat PKK (draft). |
| `GET` | `/api/v1/vessel-movements/{id}` | Bearer | Detail, timeline, dokumen, abilities. |
| `PUT/PATCH` | `/api/v1/vessel-movements/{id}` | Admin/Officer | Perbarui PKK. |
| `DELETE` | `/api/v1/vessel-movements/{id}` | Admin | Soft delete PKK. |
| `PATCH` | `/api/v1/vessel-movements/{id}/status` | Admin/Officer | Submit/approve/reject/complete/cancel. |
| `GET` | `/api/v1/vessel-movements/export/excel` | Bearer | Unduh laporan `.xlsx` sesuai filter. |
| `GET` | `/api/v1/vessel-documents/{id}/download` | Bearer | Unduh dokumen privat. |

### Keamanan API

- Seluruh route terproteksi memakai middleware `auth:sanctum`.
- Mutasi PKK diperiksa `VesselMovementPolicy` dan permission Spatie.
- Role `user` menerima `403` untuk create/update/delete/status, tetapi tetap dapat membaca, export, dan mengunduh dokumen.
- Aplikasi klien sebaiknya hanya menampilkan tombol hapus untuk Super Admin; API tetap menjadi otoritas akhir.
- Token disimpan pada penyimpanan aman di sisi klien; handler `401` global menghapus sesi lokal.
- Login dibatasi `throttle:api-login` (default 5 percobaan/menit) dan token memiliki masa berlaku.

Dokumentasi payload, query parameter, contoh respons, transisi status, dan contoh `curl` lengkap tersedia di **[`docs/API.md`](docs/API.md)**.

## Aplikasi Mobile

Aplikasi mobile **SIMKPL Maritime** dikelola sebagai proyek terpisah di luar repositori ini. Aplikasi tersebut mengonsumsi REST API v1 yang didokumentasikan pada [`docs/API.md`](docs/API.md).

## Testing

```bash
# Seluruh test (SQLite in-memory)
php artisan test --compact

# Format check
php vendor/bin/pint --test

# Opsional: jalankan test terhadap MariaDB
mysql -u root -e "CREATE DATABASE simkpl_test; GRANT ALL PRIVILEGES ON simkpl_test.* TO 'simkpl'@'localhost';"
DB_CONNECTION=mysql DB_DATABASE=simkpl_test DB_USERNAME=simkpl DB_PASSWORD='Simkpl#2026' \
  php artisan test --compact
```

Test backend mencakup read-only portal, otorisasi backend, workflow SPB, nomor PKK/SPB, akses/preview/download dokumen, relation manager, isi dan styling export, render halaman admin/portal, serta seluruh endpoint REST API (auth, dashboard, master data, CRUD, status, export, dokumen, validasi, dan pembatasan peran). Status verifikasi terakhir: **56 test, 769 assertion** lulus pada SQLite in-memory.

## Lisensi

Proyek ini menggunakan lisensi MIT.
