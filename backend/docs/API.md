# SIMKPL REST API v1

Dokumentasi lengkap API yang dikonsumsi oleh aplikasi mobile **SIMKPL Maritime**. Seluruh endpoint berada di bawah prefix `/api/v1`, menggunakan autentikasi **Laravel Sanctum Bearer Token**, dan merespons dengan envelope JSON yang konsisten.

## Base URL

| Lingkungan | Base URL |
|---|---|
| Emulator Android | `http://10.0.2.2:8000/api/v1` |
| Simulator iOS | `http://127.0.0.1:8000/api/v1` |
| Perangkat fisik (LAN) | `http://<IP-KOMPUTER>:8000/api/v1` |
| Produksi | `https://<domain-anda>/api/v1` |

Jalankan server pengembangan dengan host yang dapat diakses perangkat:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Pastikan firewall mengizinkan port `8000` dan perangkat berada pada jaringan yang sama.

## Header

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

`Authorization` hanya diperlukan untuk endpoint terproteksi. Endpoint publik: `GET /health` dan `POST /login`.

## Format Respons

Semua respons sukses memakai envelope berikut:

```json
{
  "success": true,
  "message": "Pesan yang dapat ditampilkan ke pengguna.",
  "data": {},
  "meta": {}
}
```

- `data` dapat berupa objek, array, atau `null`.
- `meta` hanya muncul pada endpoint berpaginasi dan berisi informasi halaman.
- Respons gagal memakai `success: false`, `message`, dan `errors` (bila ada). Field `data` dapat tidak disertakan.

Contoh validasi gagal (`422 Unprocessable Entity`):

```json
{
  "success": false,
  "message": "Data yang dikirim belum valid.",
  "errors": {
    "vessel_id": ["Kapal wajib dipilih."],
    "port_id": ["Pelabuhan singgah wajib dipilih."]
  }
}
```

## Kode Status

| Kode | Arti |
|---|---|
| `200` | Permintaan berhasil. |
| `201` | Data baru berhasil dibuat. |
| `401` | Token tidak ada, tidak valid, atau kedaluwarsa. |
| `403` | Pengguna tidak memiliki izin untuk aksi tersebut. |
| `404` | Data tidak ditemukan. |
| `422` | Validasi payload gagal. |
| `429` | Rate limit login terlampaui. |
| `500` | Kesalahan server. |

## Autentikasi

### `POST /login`

Menerima email **atau** username pada field `login`. Token Sanctum berlaku 30 hari (dapat diubah lewat `API_TOKEN_EXPIRATION_DAYS`). Endpoint dibatasi 5 percobaan per menit per kombinasi IP/login.

**Body**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `login` | string | Ya | Email atau username. |
| `password` | string | Ya | Kata sandi akun. |
| `device_name` | string | Tidak | Label perangkat, maksimal 100 karakter. |

```bash
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "login": "officer@simkpl.test",
    "password": "Simkpl#2026",
    "device_name": "Android · SIMKPL Maritime"
  }'
```

**Respons**

```json
{
  "success": true,
  "message": "Login berhasil. Selamat bertugas di SIMKPL Maritime.",
  "data": {
    "token": "1|plain-text-sanctum-token",
    "token_type": "Bearer",
    "expires_at": "2026-01-13T08:00:00+07:00",
    "user": {
      "id": 2,
      "name": "Port Officer",
      "email": "officer@simkpl.test",
      "username": "officer",
      "initials": "PO",
      "roles": [{ "name": "officer", "label": "Port Officer" }],
      "capabilities": {
        "is_admin": false,
        "is_officer": true,
        "is_read_only": false,
        "can_create_movements": true,
        "can_update_movements": true,
        "can_delete_movements": false,
        "can_approve_movements": true,
        "can_reject_movements": true,
        "can_export": true,
        "can_download_documents": true
      }
    },
    "roles": [{ "name": "officer", "label": "Port Officer" }],
    "permissions": ["view_any_vessel_movement", "..."],
    "capabilities": {}
  }
}
```

> Simpan `token` dan `expires_at`. Aplikasi mobile menyimpannya di `expo-secure-store` dan mengirimkannya sebagai Bearer Token.

### `POST /logout`

Mencabut token yang sedang dipakai. Memerlukan Bearer Token.

```json
{
  "success": true,
  "message": "Logout berhasil. Token aktif telah dicabut.",
  "data": null
}
```

### `GET /me`

Mengembalikan profil terbaru, role, permission, dan capabilities. Berguna untuk menyegarkan hak akses setelah perubahan role.

```json
{
  "success": true,
  "message": "Sesi aktif.",
  "data": {
    "user": {},
    "roles": [],
    "permissions": [],
    "capabilities": {}
  }
}
```

### `GET /health`

Endpoint publik untuk uji koneksi dan informasi server.

```json
{
  "success": true,
  "message": "SIMKPL API siap melayani.",
  "data": {
    "app_name": "SIMKPL",
    "api_version": "v1",
    "server_time": "2026-12-14T08:00:00+07:00",
    "timezone": "Asia/Jakarta",
    "status": "operational"
  }
}
```

## Matriks Hak Akses

| Operasi | Super Admin | Port Officer | User |
|---|---|---|---|
| Lihat dashboard, master data, pergerakan | Ya | Ya | Ya |
| Buat PKK | Ya | Ya | **403** |
| Ubah PKK | Ya | Ya | **403** |
| Hapus PKK | Ya | **403** | **403** |
| Ajukan / selesaikan / batalkan PKK | Ya | Ya | **403** |
| Setujui / tolak SPB | Ya | Ya | **403** |
| Export Excel | Ya | Ya | Ya |
| Unduh dokumen kapal | Ya | Ya | Ya |

Pembatasan di aplikasi mobile bersifat kosmetik. API tetap menjadi otoritas akhir: seluruh mutasi diperiksa oleh `VesselMovementPolicy` dan permission Spatie. Tombol hapus sengaja hanya ditampilkan untuk Super Admin, meskipun policy officer dapat diubah di masa depan.

## Dashboard

### `GET /dashboard/stats`

Mengembalikan statistik ringkas, grafik 7 hari, dan daftar kapal yang sedang sandar (`live_traffic`, maksimal 30 data).

```json
{
  "success": true,
  "message": "Statistik dashboard SIMKPL berhasil dimuat.",
  "data": {
    "stats": {
      "total_ships_berthed": 4,
      "eta_today": 3,
      "etd_today": 2,
      "total_tonnage_month": 128450.75,
      "tonnage_unit": "ton",
      "pending_spb": 6,
      "total_vessels": 15,
      "active_berths": 12,
      "documents_expiring_30_days": 7,
      "generated_at": "2026-12-14T08:00:00+07:00",
      "timezone": "Asia/Jakarta"
    },
    "traffic_chart": [
      {
        "date": "2026-12-08",
        "day": "Sen",
        "label": "08 Des",
        "arrivals": 2,
        "departures": 1,
        "total": 3
      }
    ],
    "live_traffic": []
  }
}
```

`live_traffic` memakai struktur item yang sama dengan daftar pergerakan.

### `GET /dashboard/v2-overview`

Command center VTS untuk aplikasi mobile v2. Mendukung parameter opsional `port_id` untuk membatasi radar ke satu pelabuhan.

```json
{
  "success": true,
  "message": "Overview VTS berhasil dimuat.",
  "data": {
    "stats": {
      "total_ships_berthed": 4,
      "occupancy_rate": 33.3,
      "occupied_berths": 4,
      "available_berths": 7,
      "maintenance_berths": 1,
      "total_berths": 12,
      "active_berths": 11,
      "eta_today": 3,
      "etd_today": 2,
      "pending_spb": 6,
      "ready_departure": 2,
      "total_tonnage_month": 128450.75,
      "tonnage_unit": "ton",
      "total_vessels": 15,
      "documents_expiring_30_days": 7,
      "generated_at": "2026-12-14T08:00:00+07:00",
      "timezone": "Asia/Jakarta"
    },
    "port": null,
    "berths": [],
    "traffic_chart": [],
    "active_vessels": [],
    "recent_movements": [],
    "capabilities": {
      "is_admin": false,
      "is_officer": true,
      "is_read_only": false,
      "can_create_movements": true,
      "can_update_movements": true,
      "can_delete_movements": false,
      "can_approve": true,
      "can_export": true,
      "can_download_documents": true
    }
  }
}
```

Setiap item `berths` memakai `BerthRadarResource` dan memuat `availability_status` (`available`, `occupied`, `maintenance`), `occupancy_percent`, `is_over_capacity`, `vessel`, serta `movement` ringkas (termasuk `voyage_phase`, `voyage_progress`, `route_label`, dan `berth_minutes`) bila dermaga terisi.

## Master Data

### `GET /master-data`

Mengambil seluruh referensi aktif yang dibutuhkan formulir mobile dalam satu permintaan.

```json
{
  "success": true,
  "message": "Master data maritim berhasil dimuat.",
  "data": {
    "ports": [],
    "berths": [],
    "shipping_agencies": [],
    "vessels": [],
    "options": {
      "vessel_types": [{ "value": "container", "label": "Container" }],
      "berth_types": [],
      "port_types": [],
      "document_types": [],
      "movement_types": [
        { "value": "arrival", "label": "Kedatangan" },
        { "value": "departure", "label": "Keberangkatan" }
      ],
      "movement_statuses": []
    },
    "counts": {
      "ports": 6,
      "berths": 12,
      "active_berths": 12,
      "occupied_berths": 3,
      "maintenance_berths": 1,
      "shipping_agencies": 5,
      "vessels": 15
    },
    "generated_at": "2026-12-14T08:00:00+07:00"
  }
}
```

Objek `berths` menyertakan `availability_status`, `availability_label`, dan `current_movement` bila dermaga sedang ditempati.

## Pergerakan Kapal

### `GET /vessel-movements`

Daftar pergerakan dengan pencarian, filter, pengurutan, dan paginasi.

**Query Parameter**

| Parameter | Tipe | Keterangan |
|---|---|---|
| `search` | string | Mencari nomor PKK/SPB, nama kapal, IMO, call sign, nakhoda, voyage. |
| `status` | string | Satu status atau beberapa status dipisahkan koma: `draft,pending,approved,rejected,completed,cancelled`. Gunakan `all` untuk semua. |
| `movement_type` | string | `arrival` atau `departure`. |
| `port_id` | integer | Filter pelabuhan singgah. |
| `berth_id` | integer | Filter dermaga. |
| `shipping_agency_id` | integer | Filter agen pelayaran. |
| `vessel_type` | string | Nilai enum tipe kapal, misalnya `container`, `tanker`, `ferry`. |
| `traffic` | string | `scheduled`, `berthed`, `live`, `ready_departure`, atau `departed`. |
| `eta_from`, `eta_to` | date | Rentang ETA. |
| `etd_from`, `etd_to` | date | Rentang ETD. |
| `atd_from`, `atd_to` | date | Rentang ATD. |
| `date_from`, `date_to` | date | Rentang tanggal pergerakan. |
| `sort_by` | string | Kolom yang diizinkan: `created_at`, `updated_at`, `arrival_at`, `departure_at`, `actual_arrival_at`, `actual_departure_at`, `reference_number`, `spb_number`, `status`. |
| `sort_dir` | string | `asc` atau `desc`. |
| `per_page` | integer | 1–100, default 15. |
| `page` | integer | Halaman, mulai dari 1. |

```bash
curl "http://127.0.0.1:8000/api/v1/vessel-movements?status=pending,approved&traffic=berthed&per_page=15&page=1" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

**Respons**

```json
{
  "success": true,
  "message": "Daftar pergerakan kapal berhasil dimuat.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 0,
    "from": null,
    "to": null,
    "has_more_pages": false,
    "sort_by": "created_at",
    "sort_dir": "desc"
  }
}
```

Setiap item memiliki field utama:

- Identitas: `id`, `reference_number`, `spb_number`, `spb_date`.
- Pergerakan: `movement_type`, `movement_type_label`, `status`, `status_label`, `status_color`.
- Jadwal: `eta`, `ata`, `atb`, `etd`, `atd`, `arrival_at`, `departure_at`, `actual_arrival_at`, `berthed_at`, `actual_departure_at`, `duration_at_berth`, `duration_at_berth_label`.
- Operasional: `route_label`, `crew_count`, `passenger_count`, `cargo_description`, `cargo_tonnage`, `tonnage`, `purpose`, `notes`, `rejection_reason`.
- Relasi: `vessel`, `shipping_agency`, `port`, `origin_port`, `destination_port`, `berth`, `approved_by`.
- Turunan: `is_berthed`, `is_pending`, `is_approved`, `timeline`, `can` (`update`, `delete`, `approve`, `reject`), `documents_count`.

### `GET /vessel-movements/{id}`

Detail satu pergerakan, termasuk relasi lengkap, daftar dokumen, timeline, dan abilities pengguna saat ini.

```json
{
  "success": true,
  "message": "Detail pergerakan kapal berhasil dimuat.",
  "data": {
    "movement": {
      "id": 12,
      "reference_number": "PKK/TPK/2026/0012",
      "timeline": [
        { "key": "eta", "label": "ETA", "caption": "Rencana Tiba", "time": "...", "kind": "planned", "is_recorded": true },
        { "key": "ata", "label": "ATA", "caption": "Tiba Aktual", "time": null, "kind": "actual", "is_recorded": false }
      ],
      "documents": [],
      "can": { "update": true, "delete": false, "approve": true, "reject": false }
    }
  }
}
```

Dokumen pada detail memakai struktur:

```json
{
  "id": 9,
  "title": "Surat Persetujuan Berlayar",
  "type": "spb",
  "type_label": "SPB",
  "document_number": "SPB/TPK/2026/0012",
  "file_name": "spb-0012.pdf",
  "mime_type": "application/pdf",
  "file_size": 182000,
  "file_size_label": "177,73 KB",
  "issued_at": "2026-12-01",
  "expires_at": "2027-03-01",
  "status": "valid",
  "status_label": "Berlaku",
  "download_url": "/api/v1/vessel-documents/9/download",
  "uploaded_at": "2026-12-01T08:00:00+07:00"
}
```

`download_url` bersifat relatif. Klien harus menambahkan origin API (bukan path `/api/v1`) sebelum mengunduh, sebagaimana diterapkan pada lapisan layanan unduhan aplikasi klien.

### `POST /vessel-movements`

Membuat PKK baru. Nomor PKK dan SPB dibuat otomatis oleh server. Status awal selalu `draft`.

**Body**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `vessel_id` | integer | Ya | Kapal aktif yang terdaftar. |
| `port_id` | integer | Ya | Pelabuhan singgah. |
| `movement_type` | string | Ya | `arrival` atau `departure`. |
| `berth_id` | integer/null | Tidak | Dermaga pada pelabuhan singgah. |
| `shipping_agency_id` | integer/null | Tidak | Bila kosong, mengikuti agen kapal. |
| `origin_port_id` | integer/null | Tidak | Pelabuhan asal. |
| `destination_port_id` | integer/null | Tidak | Pelabuhan tujuan. |
| `spb_date` | date | Tidak | Format `YYYY-MM-DD`. |
| `voyage_number` | string/null | Tidak | Maksimal 40 karakter, otomatis uppercase. |
| `captain_name` | string/null | Tidak | Maksimal 120 karakter. |
| `arrival_at` | datetime | Tidak | ETA, format ISO 8601. |
| `departure_at` | datetime | Tidak | ETD, format ISO 8601. |
| `actual_arrival_at` | datetime/null | Tidak | ATA. |
| `berthed_at` | datetime/null | Tidak | ATB. |
| `actual_departure_at` | datetime/null | Tidak | ATD. |
| `crew_count` | integer/null | Tidak | 0–9999. |
| `passenger_count` | integer/null | Tidak | 0–9999. |
| `cargo_description` | string/null | Tidak | Maksimal 2000 karakter. |
| `cargo_tonnage` | number/null | Tidak | ≥ 0, maksimal 2 desimal. |
| `purpose` | string/null | Tidak | Maksimal 150 karakter. |
| `notes` | string/null | Tidak | Maksimal 3000 karakter. |

```bash
curl -X POST http://127.0.0.1:8000/api/v1/vessel-movements \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "vessel_id": 3,
    "port_id": 1,
    "movement_type": "arrival",
    "berth_id": 2,
    "voyage_number": "VOY-2026-014",
    "captain_name": "Capt. Ahmad Fauzi",
    "arrival_at": "2026-12-15T02:00:00+07:00",
    "departure_at": "2026-12-16T18:00:00+07:00",
    "crew_count": 24,
    "cargo_description": "Peti kemas 40 feet",
    "cargo_tonnage": 1800.5
  }'
```

Respons `201 Created` berisi `data.movement` lengkap dengan nomor PKK/SPB.

### `PUT /vessel-movements/{id}` atau `PATCH /vessel-movements/{id}`

Memperbarui PKK. Semua field bersifat `sometimes`; hanya field yang dikirim yang diubah. Mengirim `null` akan mengosongkan nilai opsional. Diperlukan izin `update_vessel_movement`.

### `DELETE /vessel-movements/{id}`

Soft delete PKK. Hanya role dengan `delete_vessel_movement` (Super Admin pada konfigurasi saat ini).

```json
{
  "success": true,
  "message": "Pergerakan kapal berhasil dihapus.",
  "data": null
}
```

### `PATCH /vessel-movements/{id}/status`

Menjalankan transisi status.

**Body**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `action` | string | Ya | `submit`, `approve`, `reject`, `complete`, `cancel`. |
| `reason` | string | Kondisional | Wajib untuk `reject` (maks. 1000 karakter), opsional untuk `cancel`. |

| Aksi | Status awal | Status akhir | Izin |
|---|---|---|---|
| `submit` | `draft`, `rejected` | `pending` | update |
| `approve` | `pending`, `draft` | `approved` | approve |
| `reject` | `pending` | `rejected` | reject |
| `complete` | `approved` | `completed` | update |
| `cancel` | selain `completed`/`cancelled` | `cancelled` | update |

```bash
curl -X PATCH http://127.0.0.1:8000/api/v1/vessel-movements/12/status \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"action":"reject","reason":"Manifes muatan belum lengkap."}'
```

Respons berisi `data.movement` terbaru beserta pesan yang sesuai.

### `PATCH /vessel-movements/{id}/quick-status`

Aksi status cepat untuk kartu manifest (swipe kanan) dan tombol aksi pada layar detail. Hanya **Super Admin** dan **Port Officer**; pengguna portal menerima `403`.

**Body**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `action` | string | Tidak | `approve`, `mark_arrived`, `mark_berthed`, `mark_departed`. Bila kosong, server memilih aksi berikutnya sesuai fase voyage. |

| Aksi | Prasyarat | Efek |
|---|---|---|
| `approve` | `draft`/`pending` | Status `approved`, `spb_number` dan `spb_date` dibuat otomatis (bila belum ada). |
| `mark_arrived` | `approved`, ATA kosong | Mengisi `actual_arrival_at` (ATA). |
| `mark_berthed` | ATA terisi, ATB kosong | Mengisi `berthed_at` (ATB). |
| `mark_departed` | ATB terisi, ATD kosong | Mengisi `actual_departure_at` (ATD) dan status `completed`. |

Aksi yang melompati fase saat ini ditolak `422` pada field `action`.

```bash
curl -X PATCH http://127.0.0.1:8000/api/v1/vessel-movements/12/quick-status \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"action":"mark_berthed"}'
```

Respons memuat `data.applied_action` dan `data.movement` terbaru (relasi segar, `quick_action` berikutnya, `can.quick_status`, serta `documents`), sehingga klien dapat memperbarui kartu tanpa refetch tambahan.

## Export Excel

### `GET /vessel-movements/export/excel`

Menghasilkan laporan `.xlsx` melalui `App\Exports\VesselMovementExport`. Parameter filter sama dengan `GET /vessel-movements`, tanpa `page`/`per_page`.

- **Content-Type:** `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`
- **Content-Disposition:** `attachment; filename="laporan-pergerakan-kapal-YYYYmmdd-His.xlsx"`
- Laporan memuat kop, ringkasan filter, 18 kolom, autofilter, freeze pane, dan format tanggal/angka.

```bash
curl -L "http://127.0.0.1:8000/api/v1/vessel-movements/export/excel?status=approved" \
  -H "Authorization: Bearer $TOKEN" \
  -o laporan.xlsx
```

Aplikasi mobile mengunduh berkas ke cache lalu membuka lembar berbagi sistem (`expo-sharing`) agar pengguna dapat menyimpan atau mengirim laporan.

### `GET /vessel-movements/{id}/export/excel`

Export manifest tunggal dalam format `.xlsx`, dipakai oleh aksi swipe kiri kartu ("Manifest"). Tersedia untuk seluruh peran terautentikasi (termasuk pengguna portal read-only) dan memakai struktur laporan yang sama dengan export daftar.

```bash
curl -L "http://127.0.0.1:8000/api/v1/vessel-movements/12/export/excel" \
  -H "Authorization: Bearer $TOKEN" \
  -o manifest-12.xlsx
```

## Dokumen Kapal

### `GET /vessel-documents/{id}/download`

Mengunduh berkas dokumen (umumnya PDF) dari penyimpanan privat. Memerlukan permission `download_vessel_document`.

- Respons sukses berupa binary dengan header `Content-Type` dan `Content-Disposition`.
- Berkas hilang di server menghasilkan `404` dengan envelope JSON.
- Klien mengirim Bearer Token pada header; tautan tidak dapat dibuka tanpa autentikasi.

```bash
curl -L "http://127.0.0.1:8000/api/v1/vessel-documents/9/download" \
  -H "Authorization: Bearer $TOKEN" \
  -o dokumen.pdf
```

## Catatan Integrasi Mobile

1. **Token kedaluwarsa:** `401` harus memicu pembersihan sesi lokal dan kembali ke layar login. Aplikasi klien menangani ini melalui handler `401` global.
2. **`403`:** jangan logout. Tampilkan pesan bahwa aksi tidak diizinkan dan segarkan detail agar `can` terbaru dimuat.
3. **Validasi `422`:** tampilkan `errors` per field; `message` dapat dipakai sebagai ringkasan.
4. **Koneksi:** emulator Android memakai `10.0.2.2`; perangkat fisik memakai IP LAN. Aplikasi menyediakan pengaturan URL API dan uji koneksi di layar login/profil.
5. **Cleartext HTTP:** hanya untuk pengembangan. Build produksi sebaiknya memakai HTTPS. `expo-build-properties` mengaktifkan `usesCleartextTraffic` agar API lokal dapat diakses pada APK preview.
6. **Paginasi:** gunakan `meta.has_more_pages` dan `meta.current_page` untuk infinite scroll. Jangan mengandalkan panjang `data` saja.
7. **Zona waktu:** seluruh waktu ditampilkan dalam WIB (`Asia/Jakarta`) oleh lapisan format mobile.

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Super Admin | `admin@simkpl.test` | `Simkpl#2026` |
| Port Officer | `officer@simkpl.test` | `Simkpl#2026` |
| User | `user@simkpl.test` | `Simkpl#2026` |
| Portal User | `agency@simkpl.test` | `Simkpl#2026` |

Akun officer dan user juga dapat login memakai username: `officer` dan `user`.
