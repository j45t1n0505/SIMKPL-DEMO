# SIMKPL Maritime — Aplikasi Mobile

**v2.0.0 · VTS Control** — Maritime Radar & Vessel Traffic command center.

Aplikasi React Native (Expo) untuk **SIMKPL — Sistem Informasi Manajemen Kapal dan Pelabuhan**. Aplikasi ini menjadi command center mobile bagi Super Admin, Port Officer, dan pengguna portal read-only untuk memantau lalu lintas kapal, mengelola PKK/SPB, melihat master data maritim, dan mengunduh laporan Excel serta dokumen kapal.

> Proyek ini berdiri sendiri di luar repositori Laravel SIMKPL dan hanya bergantung pada REST API v1 yang disediakan backend.

- **Framework:** Expo SDK 52 + React Native 0.76 + Expo Router 4
- **Bahasa:** TypeScript strict
- **Styling:** NativeWind 4 + Tailwind CSS 3
- **State server:** TanStack Query 5
- **HTTP:** Axios dengan Bearer Token dan penanganan 401/403
- **Penyimpanan aman:** `expo-secure-store`
- **Animasi & ikon:** Reanimated 3, `lucide-react-native`
- **Berkas:** `expo-file-system` + `expo-sharing`

## Fitur

| Layar | Kemampuan |
|---|---|
| Login | Email/username + password, akun demo, uji koneksi, ganti URL API, sesi tersimpan aman, badge **v2.0.0 VTS Control**. |
| Dashboard | Radar dermaga interaktif (sweep berputar, slot tap + haptic, kartu detail pegas, occupancy LOA vs dermaga), rolling-number telemetry, tren 7 hari, armada aktif dengan kartu manifest geser, aktivitas terakhir. |
| Pergerakan | Pencarian debounce, pill filter geser (`Semua`, `Jadwal Masuk`, `Sedang Sandar`, `Siap SPB`, `Berangkat`), glass bottom sheet filter, infinite scroll, skeleton manifest, export Excel, FAB `+ Tambah PKK`, swipe kiri (salin PKK / manifest) dan swipe kanan (aksi status cepat). |
| Detail Pergerakan | Header parallaks + sticky `BlurView`, rute kapal animasi, timeline ETA→ATA→ATB→ETD→ATD yang menggambar sendiri, rute, muatan, dokumen unduhan, aksi status, aksi cepat, salin nomor. |
| Form PKK | Form multi-langkah 3 tahap untuk create/edit, validasi klien + server, pemilihan kapal/pelabuhan/dermaga. |
| Data Maritim | Tab kapal, dermaga, pelabuhan, agen; pencarian, ekspansi detail kapal, status ketersediaan dermaga. |
| Profil | Informasi akun, matriks hak akses, permission, ganti server, segarkan sesi, logout, versi `v2.0.0 VTS Control`. |

### Perilaku per Peran

| Peran | UI Mobile | API |
|---|---|---|
| Super Admin | CRUD penuh, swipe kanan untuk aksi status cepat (approve/issue SPB, ATA, ATB, ATD), approval SPB, tombol hapus PKK, export, unduh dokumen. | Semua aksi diizinkan sesuai policy. |
| Port Officer | Buat/ubah PKK, ajukan/approve/reject/complete/cancel, swipe kanan aksi status cepat, export, unduh dokumen. Tombol hapus **tidak** ditampilkan. | Delete ditolak `403`; mutasi lain sesuai policy. |
| User | Read-only: daftar, filter, visualisasi, detail, timeline, master data, export `.xlsx`, unduh dokumen. FAB, swipe kanan, dan aksi mutasi tidak tampil. | Seluruh mutasi ditolak `403`. |

> API selalu menjadi otoritas akhir. Menyembunyikan tombol bukan pengganti pemeriksaan policy di server.

## Struktur Proyek

```text
simkpl-mobile/
├── app/
│   ├── _layout.tsx              # Provider global, Stack root, splash
│   ├── (auth)/                  # Layout & layar login
│   ├── (tabs)/                  # Dashboard, movements, vessels, profile
│   ├── movement/[id].tsx        # Detail pergerakan
│   ├── movement/form.tsx        # Form create/edit multi-langkah
│   └── +not-found.tsx
├── components/
│   ├── dashboard/               # StatCard, TrafficChart, LiveTrafficCard
│   ├── motion/                  # SonarBeacon, InteractiveBerthRadar, AnimatedRouteProgress,
│   │                            # SwipeableManifestCard, RollingNumber, ManifestSkeleton,
│   │                            # GlassBottomSheet, SlidingFilterPill, VoyageTimeline
│   ├── movements/               # MovementCard, FilterSheet, TrafficChips
│   └── ui/                      # Button, TextField, BottomSheet, SelectField, dll.
├── context/                     # AuthContext, FeedbackContext
├── hooks/                       # Query hooks, debounce, clock
├── lib/                         # Format, konstanta, filter, query client, server config
├── services/                    # API, auth, dashboard, master data, movement, download
├── types/                       # Kontrak TypeScript API
├── assets/                      # icon, adaptive-icon, splash-icon, favicon
├── app.json
├── eas.json
├── tailwind.config.js
└── global.css
```

## Panduan Cepat untuk Pemula

Baru pertama kali? Pilih salah satu jalur berikut.

### A. Hanya ingin mencoba aplikasi (tanpa coding)

1. Unduh **APK** dari [GitHub Releases](https://github.com/j45t1n0505/SIMKPL-DEMO/releases).
2. Pasang APK di HP Android (izinkan "instal dari sumber tidak dikenal" bila diminta).
3. Nyalakan backend Laravel terlebih dahulu (lihat [panduan pemula](https://github.com/j45t1n0505/SIMKPL-DEMO#panduan-pemula--dari-nol-sampai-bisa-login) di README monorepo).
4. Buka aplikasi → **Login → Server API**, isi alamat backend:
   - HP yang sama dengan server: `http://127.0.0.1:8000/api/v1`
   - HP lain di Wi-Fi yang sama: `http://IP-SERVER:8000/api/v1`
   - Emulator Android: `http://10.0.2.2:8000/api/v1`
5. Tekan **Uji Koneksi** → **Simpan** → login dengan `admin@simkpl.test` / `Simkpl#2026`.

### B. Ingin menjalankan dari kode (Expo Go / emulator)

Prasyarat: Node.js 20+, HP dengan aplikasi **Expo Go**, dan backend Laravel yang sudah berjalan.

```bash
npm install
npm start
```

Setelah Metro menyala:

- pindai **QR code** dengan Expo Go (HP dan komputer harus satu Wi-Fi),
- tekan `w` untuk membuka di browser,
- tekan `a` untuk emulator Android (butuh Android Studio).

Jika aplikasi tidak menemukan API, buka **Login → Server API** dan isi manual, misalnya `http://192.168.1.10:8000/api/v1`.

> **Istilah singkat:** *Metro* adalah bundler yang menyajikan kode JavaScript ke aplikasi; *Expo Go* adalah aplikasi pemutar agar Anda bisa mencoba tanpa membuat APK; *npm* adalah pengunduh library JavaScript.

## Kebutuhan Pengembangan

- Node.js 20 atau lebih baru dan npm 10+.
- PHP 8.3+ dan Laravel API SIMKPL yang berjalan.
- Untuk Android native build: **JDK 17**, Android SDK Platform 35, Build Tools 35.0.0, dan `ANDROID_HOME`.
- Untuk iOS cloud build/TestFlight: akun **Apple Developer Program** dan App Store Connect.
- Untuk EAS: akun Expo dan `eas-cli` 12+.

## Instalasi

> Langkah ini hanya untuk menjalankan dari kode. Jika memakai APK, lewati bagian ini.

```bash
cp .env.example .env   # opsional; hanya jika ingin mengatur URL API manual
npm install
```

`EXPO_PUBLIC_API_URL` bersifat **opsional**. Tanpa `.env`, aplikasi mendeteksi URL API secara otomatis:

- **Expo Web** → `http://localhost:8000/api/v1` mengikuti host browser.
- **Expo Go di perangkat** → IP LAN komputer yang dipakai Metro.
- **Emulator Android** → `http://10.0.2.2:8000/api/v1`.

Isi `.env` hanya bila API berada di alamat lain:

```dotenv
# Perangkat fisik (contoh)
EXPO_PUBLIC_API_URL=http://192.168.1.10:8000/api/v1

# Emulator Android
# EXPO_PUBLIC_API_URL=http://10.0.2.2:8000/api/v1
```

Jalankan API Laravel agar dapat diakses perangkat:

```bash
# Dari direktori proyek Laravel SIMKPL
php artisan serve --host=0.0.0.0 --port=8000
```

Jalankan aplikasi:

```bash
npm start
# atau
npm run android
npm run ios
```

> URL API juga dapat diubah langsung dari layar **Login → Server API** atau **Profil → Koneksi Server**. Nilai yang disimpan di SecureStore akan dipakai lebih dulu daripada `.env`.

### Urutan Prioritas URL API

1. URL tersimpan di SecureStore (diatur dari aplikasi).
2. `EXPO_PUBLIC_API_URL` dari `.env`.
3. Deteksi otomatis saat development: host browser (web), IP LAN Metro (Expo Go), atau `10.0.2.2` (emulator Android).
4. `expo.extra.apiUrl` pada `app.json` — untuk build standalone default `http://127.0.0.1:8000/api/v1` (server berjalan di perangkat yang sama).
5. Fallback terakhir `http://10.0.2.2:8000/api/v1`.

### Akun Demo

| Peran | Email | Password |
|---|---|---|
| Super Admin | `admin@simkpl.test` | `Simkpl#2026` |
| Port Officer | `officer@simkpl.test` | `Simkpl#2026` |
| User | `user@simkpl.test` | `Simkpl#2026` |

## Perintah Penting

| Perintah | Fungsi |
|---|---|
| `npm start` | Metro bundler interaktif. |
| `npm run start:clear` | Bersihkan cache Metro. |
| `npm run android` | Buka di emulator/perangkat Android. |
| `npm run ios` | Buka di simulator iOS (macOS). |
| `npm run typecheck` | TypeScript `tsc --noEmit`. |
| `npm run doctor` | Pemeriksaan kesehatan dependensi Expo. |
| `npm run prebuild:android` | Generate proyek native Android. |
| `npm run prebuild:ios` | Generate proyek native iOS (macOS). |
| `npm run build:apk:eas` | EAS cloud build APK preview. |
| `npm run build:aab:eas` | EAS cloud build AAB production. |
| `npm run build:apk:local` | Gradle `assembleRelease` (setelah prebuild). |
| `npm run build:ios:eas` | EAS cloud build iOS production. |
| `npm run submit:ios` | Kirim build iOS ke App Store Connect/TestFlight. |

## Menghubungkan ke API

- **Expo Web di perangkat yang sama** memakai `http://127.0.0.1:8000/api/v1` atau `http://localhost:8000/api/v1` (terdeteksi otomatis).
- **APK standalone di perangkat yang sama dengan server** memakai `http://127.0.0.1:8000/api/v1` (default `app.json`).
- **Emulator Android** menggunakan `10.0.2.2` untuk menjangkau `localhost` komputer.
- **Simulator iOS** dapat memakai `127.0.0.1`.
- **Perangkat fisik/Expo Go** memakai IP LAN komputer, misalnya `192.168.1.10`, dan berada pada Wi-Fi yang sama. URL ini dideteksi otomatis dari host Metro.
- Bila URL yang salah pernah disimpan, ubah melalui **Login → Server API** atau **Profil → Koneksi Server**, lalu tekan **Simpan**. Nilai tersimpan selalu menang atas deteksi otomatis.
- APK preview mengizinkan HTTP lokal melalui `expo-build-properties` (`usesCleartextTraffic`). Untuk produksi, gunakan HTTPS dengan sertifikat valid.
- Endpoint health: `GET /api/v1/health`. Layar login dan profil menyediakan tombol **Uji Koneksi**.

## Build APK via EAS (Cloud)

Pendekatan paling sederhana untuk menghasilkan `.apk` yang dapat dipasang langsung.

### 1. Persiapan

```bash
npm install -g eas-cli
eas login
eas init
```

`eas init` menautkan proyek ke akun Expo dan menambahkan `extra.eas.projectId` ke `app.json`. Commit perubahan tersebut.

### 2. Build profil `preview`

Profil `preview` pada `eas.json` sudah dikonfigurasi:

```json
{
  "build": {
    "preview": {
      "distribution": "internal",
      "android": { "buildType": "apk" },
      "ios": { "simulator": false, "buildConfiguration": "Release" }
    }
  }
}
```

Jalankan:

```bash
eas build --platform android --profile preview
# atau
npm run build:apk:eas
```

EAS akan:

1. Mengunggah proyek.
2. Membuat/memakai keystore Android (pilih **Generate new keystore** saat diminta).
3. Menjalankan Gradle di server Expo.
4. Memberikan tautan unduhan `.apk` setelah selesai.

Unduh APK dari tautan yang diberikan, lalu pasang:

```bash
adb install -r ~/Downloads/simkpl-maritime-preview.apk
```

Atau buka tautan di browser perangkat Android dan izinkan pemasangan dari sumber tidak dikenal.

### 3. Build production (AAB)

```bash
eas build --platform android --profile production
# atau
npm run build:aab:eas
```

Profil `production` menghasilkan **AAB** untuk Google Play dan menaikkan versi otomatis (`autoIncrement: true`). Untuk mengirim ke Play Console:

```bash
eas submit --platform android --profile production
```

### 4. Mengelola kredensial EAS

```bash
eas credentials
```

Gunakan menu ini untuk melihat/mengunduh keystore Android, membuat ulang kredensial, atau memeriksa sertifikat dan provisioning profile iOS. Simpan salinan keystore di tempat aman; kehilangan keystore dapat menghalangi pembaruan aplikasi di Play Store.

## Build APK Offline dengan Gradle

Gunakan jalur ini bila ingin membangun tanpa layanan cloud, misalnya di lingkungan tertutup atau saat koneksi terbatas. Perintah di bawah diasumsikan dijalankan di Linux/macOS (Windows memakai `gradlew.bat`).

### 1. Prasyarat Android

- JDK 17:

```bash
java -version
# pastikan keluaran menunjukkan 17.x
```

- Android SDK dengan `ANDROID_HOME`:

```bash
export ANDROID_HOME="$HOME/Android/Sdk"
export PATH="$ANDROID_HOME/platform-tools:$ANDROID_HOME/emulator:$PATH"
```

- Paket SDK yang diperlukan:

```bash
sdkmanager "platform-tools" "platforms;android-35" "build-tools;35.0.0"
```

### 2. Generate proyek native

```bash
npx expo prebuild --platform android --clean
```

Perintah ini membuat folder `android/` berdasarkan `app.json` dan plugin Expo. Folder tersebut **generated**; perubahan manual dapat hilang bila `prebuild --clean` dijalankan lagi.

### 3. Buat keystore release

Simpan keystore **di luar folder generated** agar tidak terhapus saat prebuild ulang:

```bash
mkdir -p credentials
keytool -genkeypair -v \
  -storetype PKCS12 \
  -keystore credentials/simkpl-release.keystore \
  -alias simkpl \
  -keyalg RSA \
  -keysize 2048 \
  -validity 10000
```

Catat password store, alias, dan password key. Jangan commit keystore atau password ke repositori.

### 4. Konfigurasi signing Gradle

Buat `android/keystore.properties`:

```properties
storeFile=../../credentials/simkpl-release.keystore
storePassword=GANTI_STORE_PASSWORD
keyAlias=simkpl
keyPassword=GANTI_KEY_PASSWORD
```

> Path `storeFile` pada konfigurasi di bawah di-resolve relatif terhadap `android/app/`, sehingga `../../credentials/...` menunjuk ke folder `credentials/` pada root proyek mobile.

Edit `android/app/build.gradle`:

1. Tambahkan blok pembacaan properti **sebelum** blok `android {`:

```gradle
def keystorePropertiesFile = rootProject.file("keystore.properties")
def keystoreProperties = new Properties()
if (keystorePropertiesFile.exists()) {
    keystoreProperties.load(new FileInputStream(keystorePropertiesFile))
}
```

2. Di dalam blok `android { ... }`, tambahkan `signingConfigs`:

```gradle
signingConfigs {
    release {
        storeFile file(keystoreProperties['storeFile'])
        storePassword keystoreProperties['storePassword']
        keyAlias keystoreProperties['keyAlias']
        keyPassword keystoreProperties['keyPassword']
    }
}
```

3. Pada `buildTypes.release`, arahkan signing config ke release:

```gradle
buildTypes {
    release {
        signingConfig signingConfigs.release
        // ... konfigurasi lain dari Expo
    }
}
```

Bila `keystore.properties` tidak ada, Gradle akan gagal pada path `file(null)`. Pastikan file tersebut dibuat sebelum build release.

### 5. Build dan pasang

```bash
cd android
./gradlew clean
./gradlew assembleRelease
```

Hasil:

```text
android/app/build/outputs/apk/release/app-release.apk
```

Pasang ke perangkat:

```bash
adb install -r android/app/build/outputs/apk/release/app-release.apk
```

Verifikasi tanda tangan:

```bash
apksigner verify --print-certs android/app/build/outputs/apk/release/app-release.apk
```

### 6. Build ulang setelah mengubah `app.json`

Karena `prebuild --clean` menghapus folder `android/`, langkah signing di atas perlu diterapkan ulang. Cara yang lebih aman:

- Simpan keystore dan password di luar repositori.
- Simpan patch `android/app/build.gradle` atau skrip kecil yang menerapkan konfigurasi signing setelah prebuild.
- Atau gunakan `eas build --local` dengan kredensial EAS bila ingin build lokal yang dikelola EAS.

### 7. Build lokal dengan EAS (opsional)

Jika ingin EAS mengelola konfigurasi native tetapi build dijalankan pada mesin sendiri:

```bash
eas build --platform android --profile preview --local
```

Perintah ini tetap memerlukan Android SDK dan JDK yang sesuai.

## iOS TestFlight

Build iOS harus dilakukan di macOS/Xcode atau melalui EAS cloud. Jalur yang direkomendasikan adalah EAS cloud karena menangani sertifikat dan provisioning profile secara otomatis.

### 1. Prasyarat

- Akun **Apple Developer Program** aktif.
- App ID/bundle identifier `com.simkpl.maritime` terdaftar (EAS dapat membuatnya otomatis).
- Aplikasi sudah dibuat di **App Store Connect** dengan bundle ID yang sama.
- `eas-cli` sudah login dan proyek sudah `eas init`.

### 2. Build production iOS

```bash
eas build --platform ios --profile production
# atau
npm run build:ios:eas
```

Saat pertama kali, EAS akan meminta:

- Apple ID dan app-specific password, atau login App Store Connect.
- Pembuatan Distribution Certificate dan Provisioning Profile.
- Konfirmasi bundle identifier.

Build berjalan di server macOS Expo dan menghasilkan file `.ipa`.

### 3. Kirim ke App Store Connect

```bash
eas submit --platform ios --profile production
# atau
npm run submit:ios
```

EAS akan mengunggah build ke App Store Connect. Setelah processing selesai (biasanya 10–60 menit), build muncul di tab **TestFlight**.

### 4. Distribusi TestFlight

1. Buka **App Store Connect → Aplikasi → SIMKPL Maritime → TestFlight**.
2. Lengkapi **Test Information** yang diminta Apple.
3. Tambahkan penguji ke **Internal Testing** (hingga 100 anggota tim) atau **External Testing**.
4. External testing memerlukan **Beta App Review**; internal testing biasanya tersedia lebih cepat.
5. Bagikan tautan TestFlight kepada penguji. Penguji memasang aplikasi **TestFlight** dari App Store lalu menerima undangan.

### 5. Versi dan build number

Dengan `appVersionSource: "local"`, nilai `expo.version`, `expo.ios.buildNumber`, dan `expo.android.versionCode` pada `app.json` menjadi sumber versi. Naikkan `ios.buildNumber` untuk setiap unggahan TestFlight baru:

```json
{
  "expo": {
    "version": "2.0.0",
    "ios": { "buildNumber": "2" },
    "android": { "versionCode": 2 }
  }
}
```

Profil `production` menggunakan `autoIncrement: true`, sehingga EAS dapat menaikkan versi build secara otomatis. Tetap periksa nilai akhir di halaman build.

### 6. Catatan produksi iOS

- API produksi wajib memakai HTTPS dengan sertifikat tepercaya. Pengaturan ATS longgar pada `app.json` hanya untuk pengembangan.
- Sertakan deskripsi izin yang jelas bila menambah fitur lokasi/kamera di masa depan.
- Uji login, dashboard, unggah/unduh dokumen, dan export pada build Release sebelum mengirim ke reviewer.

## Alur Rilis yang Disarankan

1. Perbarui versi di `app.json` (`version`, `ios.buildNumber`, `android.versionCode`).
2. Jalankan `npm run typecheck`.
3. Uji pada perangkat fisik dengan API staging.
4. Build preview APK dan lakukan smoke test: login tiap peran, dashboard, daftar/filter, detail, create/edit, approval, export, unduh dokumen.
5. Build production Android (AAB) dan iOS (IPA).
6. Kirim Android ke Play Console internal testing dan iOS ke TestFlight.
7. Setelah verifikasi, promosikan ke produksi.

## Troubleshooting

| Gejala | Penyebab & solusi |
|---|---|
| `Network Error` / tidak dapat terhubung | Pastikan API berjalan dengan `--host=0.0.0.0`, URL benar, perangkat satu jaringan, dan firewall mengizinkan port 8000. Gunakan tombol **Uji Koneksi**. |
| Login berhasil lalu langsung logout | Token kedaluwarsa atau URL server berubah. Login ulang; perubahan URL memang mengakhiri sesi. |
| `403` saat mutasi | Peran tidak berizin. API menolak dengan benar; gunakan akun Port Officer/Super Admin. |
| `422` pada form | Periksa pesan per field; form menampilkan error dari server dan melompat ke langkah terkait. |
| Style NativeWind tidak muncul | Pastikan `global.css` diimpor di `app/_layout.tsx`, `metro.config.js` memakai `withNativeWind`, dan cache dibersihkan dengan `npm run start:clear`. |
| `SDK location not found` | Set `ANDROID_HOME` dan `ANDROID_SDK_ROOT`, lalu buat `android/local.properties` berisi `sdk.dir=/path/ke/Android/Sdk`. |
| Gradle gagal karena JDK | Gunakan JDK 17. Periksa dengan `./gradlew -version`. |
| EAS meminta project ID | Jalankan `eas init` dan commit perubahan `app.json`. |
| APK tidak bisa HTTP ke API lokal | Pastikan build memakai plugin `expo-build-properties` dan `usesCleartextTraffic: true`; build ulang setelah mengubah konfigurasi native. |
| Ikon/splash hilang | Pastikan `assets/icon.png`, `assets/adaptive-icon.png`, `assets/splash-icon.png`, dan `assets/favicon.png` ada, lalu prebuild ulang. |
| `expo-doctor` melaporkan versi tidak cocok | Samakan versi dengan SDK Expo 52 menggunakan `npx expo install --fix`. |
| `Unsupported host platform for Hermes compiler` saat `expo export` | Host build (misalnya Termux/Android) tidak menyediakan `hermesc`. Verifikasi bundle dengan `npx expo export --platform android --no-bytecode`; build EAS/Gradle pada Linux/macOS x64 tetap menghasilkan bytecode Hermes normal. |
| `Cannot find module 'lightningcss.android-arm64.node'` | NativeWind membutuhkan binding native `lightningcss`. Proyek mendeklarasikan `lightningcss-android-arm64` pada `optionalDependencies`; jalankan ulang `npm install`. Paket tersebut otomatis dilewati di macOS/Linux/Windows. |
| `Expected concurrency to be a number from 1 and up` saat `eas build` | Termux/Android melaporkan `os.cpus().length = 0` sehingga perhitungan fingerprint gagal. Jalankan `EAS_SKIP_AUTO_FINGERPRINT=1 eas build --platform android --profile preview`. |

## Keamanan

- Token disimpan di SecureStore, bukan AsyncStorage.
- Handler 401 global menghapus sesi dan mengarahkan ke login.
- URL API dapat diganti tanpa rebuild melalui layar profil (sesi berakhir saat server berubah).
- Aplikasi tidak menyimpan password pengguna.
- Jangan commit `.env`, keystore, `android/`, atau `ios/` hasil prebuild.
- Gunakan HTTPS dan batasi CORS API pada produksi.

## Dokumentasi API

Referensi endpoint lengkap, payload, filter, dan contoh `curl` tersedia pada `docs/API.md` di repositori Laravel SIMKPL.

### Endpoint v2 yang Dipakai Aplikasi

| Metode | Endpoint | Akses | Keterangan |
|---|---|---|---|
| `GET` | `/api/v1/dashboard/v2-overview` | Semua peran | Statistik VTS, radar dermaga, tren 7 hari, armada aktif, pergerakan terbaru. |
| `GET` | `/api/v1/vessel-movements` | Semua peran | Daftar manifest dengan `search`, `traffic`, `port_id`, `berth_id`, `vessel_type`, rentang tanggal, sort, dan paginasi. |
| `PATCH` | `/api/v1/vessel-movements/{id}/quick-status` | Admin, Port Officer | Aksi cepat `approve`/terbit SPB, `mark_arrived` (ATA), `mark_berthed` (ATB), `mark_departed` (ATD + selesai). |
| `GET` | `/api/v1/vessel-movements/export/excel` | Admin, Port Officer, User | Export `.xlsx` daftar manifest sesuai filter aktif. |
| `GET` | `/api/v1/vessel-movements/{id}/export/excel` | Admin, Port Officer, User | Export manifest tunggal (swipe kiri kartu). |

Respons `quick-status` mengembalikan pergerakan terbaru beserta `quick_action` berikutnya, sehingga UI dapat langsung memperbarui kartu tanpa refetch penuh.
