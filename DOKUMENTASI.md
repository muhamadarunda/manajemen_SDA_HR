# Panduan Lengkap dan Dokumentasi Teknis Sistem HRIS Manufaktur

**Manufacturing Human Resource Information System (HRIS)**  
*Aplikasi Web Monolitik Mandiri untuk Industri Manufaktur (Skala 51–500 Karyawan)*  
Versi: 2.0 — Spesifikasi Implementasi Penuh  

---

## Daftar Isi
1. [Ringkasan Eksekutif & Tujuan Sistem](#1-ringkasan-eksekutif--tujuan-sistem)
2. [Arsitektur & Tumpukan Teknologi (Tech Stack)](#2-arsitektur--tumpukan-teknologi-tech-stack)
3. [Panduan Instalasi & Menjalankan di Lingkungan Lokal](#3-panduan-instalasi--menjalankan-di-lingkungan-lokal)
4. [Akun Demo & Hak Akses Pengguna (Role Matrix)](#4-akun-demo--hak-akses-pengguna-role-matrix)
5. [Bedah Modul & Alur Bisnis (Core Workflows)](#5-bedah-modul--alur-bisnis-core-workflows)
   - [5.1 Manajemen Organisasi & Karyawan](#51-manajemen-organisasi--karyawan)
   - [5.2 Manajemen Shift & Penjadwalan Kerja](#52-manajemen-shift--penjadwalan-kerja)
   - [5.3 Mesin Biometrik Pengenalan Wajah (Face Recognition)](#53-mesin-biometrik-pengenalan-wajah-face-recognition)
   - [5.4 Validasi Lokasi Geofencing (GPS & Haversine Formula)](#54-validasi-lokasi-geofencing-gps--haversine-formula)
   - [5.5 Alur Absensi Harian (Check-In & Check-Out Terverifikasi)](#55-alur-absensi-harian-check-in--check-out-terverifikasi)
   - [5.6 Alur Manajemen & Persetujuan Cuti (Leave Approval)](#56-alur-manajemen--persetujuan-cuti-leave-approval)
   - [5.7 Alur Manajemen Lembur Bertingkat (Overtime 2-Tier Approval)](#57-alur-manajemen-lembur-bertingkat-overtime-2-tier-approval)
   - [5.8 Simulasi Payroll & Penggajian Terkunci (Locked Payslips)](#58-simulasi-payroll--penggajian-terkunci-locked-payslips)
   - [5.9 Dashboard Peran, Pelaporan Operasional & Audit Trail](#59-dashboard-peran-pelaporan-operasional--audit-trail)
6. [Struktur Direktori Proyek](#6-struktur-direktori-proyek)
7. [Hasil Pengujian Otomatis (Automated Tests)](#7-hasil-pengujian-otomatis-automated-tests)
8. [Batasan Teknis & Pertimbangan Keamanan](#8-batasan-teknis--pertimbangan-keamanan)

---

## 1. Ringkasan Eksekutif & Tujuan Sistem

Sistem Informasi Sumber Daya Manusia (HRIS) Manufaktur ini dirancang khusus untuk memecahkan kompleksitas operasional pabrik dan kantor manufaktur berskala menengah (51 hingga 500 karyawan). Karakteristik utama manufaktur yang ditangani oleh sistem ini mencakup:
- **Dua Profil Karyawan Berbeda**: Operator pabrik dengan jadwal shift rotasi (Pagi, Siang, Malam lintas hari) dan staf kantor dengan jam kerja reguler.
- **Pencegahan Kecurangan Absensi (Buddy Punching)**: Validasi ganda wajib menggunakan pengenalan biometrik wajah 1:1 langsung di browser klien dan verifikasi radius koordinat GPS kantor/pabrik secara *server-side*.
- **Persetujuan Bertingkat**: Pengajuan lembur dan cuti membutuhkan persetujuan berjenjang (Supervisor operasional lalu HR Manager).
- **Simulasi Penggajian Terpadu**: Kalkulasi otomatis gaji pokok, tunjangan, potongan absensi/alpa, dan lembur berbasis jam kerja riil yang tervalidasi.

Aplikasi dibangun sebagai **monolit modular** yang 100% mandiri (*self-contained*), berjalan di lingkungan lokal Windows tanpa ketergantungan pada API pihak ketiga berbayar (Google Maps API, layanan AI cloud berbayar) maupun server inferensi eksternal (Python/Flask/FastAPI).

---

## 2. Arsitektur & Tumpukan Teknologi (Tech Stack)

### Backend
- **Framework**: Laravel 12.x
- **Bahasa Pemrograman**: PHP 8.2+
- **Arsitektur**: Modular Monolith (Controller, Service Layer, Form Request, Middleware, Policy, Eloquent ORM).
- **Basis Data**: SQLite (`database/database.sqlite`), mendukung foreign key cascades, transaksi database ACID, dan pengindeksan terstruktur.
- **Autentikasi & Otorisasi**: Laravel Session Guard dengan hashing Bcrypt, proteksi CSRF, session fixation prevention, throttling (pembatasan percobaan login), dan role-based authorization via Policy & Middleware.

### Frontend
- **Templating Engine**: Laravel Blade dengan tata letak modular (`layouts/app.blade.php`, `layouts/guest.blade.php`).
- **Desain UI/UX**: Custom Enterprise CSS murni (`resources/css/app.css`) dengan pendekatan sistem desain token (palet warna Slate, Indigo, Emerald, Amber, Rose; komponen responsif, tabel modern, status badge, modal interaktif). *Tanpa Tailwind CDN atau framework berat*.
- **Client Scripting**: Vanilla JavaScript murni (`resources/js/`) yang dikompilasi melalui **Vite 6.x**.

### Mesin Biometrik & Geolokasi
- **Pengenalan Wajah**: `@vladmandic/face-api` (v1.7.15) berjalan 100% di browser via WebGL / HTML5 Canvas.
  - Model inferensi: `TinyFaceDetector`, `FaceLandmark68Net`, `FaceRecognitionNet`.
  - Bobot model tersimpan lokal di `public/models/`.
  - Mengonversi wajah menjadi **128-dimensional floating-point vector**.
  - Pendaftaran template: Mengambil 3 tangkapan wajah (*multi-sample averaging*) dan mengenkripsinya di database.
  - Verifikasi: Pengujian jarak Euclidean (*Euclidean distance metric*) terhadap threshold toleransi $\le 0.45$.
  - Proteksi anti-replay: Menggunakan *time-bounded server challenge token* (berlaku 5 menit).
- **Geolokasi & Geofencing**:
  - Pengambilan koordinat lintang & bujur melalui W3C HTML5 Browser Geolocation API.
  - Perhitungan jarak dilakukan di sisi server menggunakan rumus **Haversine Formula**:
    $$d = 2r \arcsin\left(\sqrt{\sin^2\left(\frac{\Delta \phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta \lambda}{2}\right)}\right)$$
  - Validasi radius batas kerja (default 100 meter dari titik koordinat pabrik).

---

## 3. Panduan Instalasi & Menjalankan di Lingkungan Lokal

### Prasyarat Sistem
- Windows 10/11
- PHP 8.2 atau lebih tinggi (pastikan ekstensi `pdo_sqlite`, `curl`, `mbstring`, `fileinfo`, `openssl`, `zip` aktif di `php.ini`)
- Composer 2.x
- Node.js (v18.x atau v20.x+) dan npm

### Langkah-langkah Menjalankan Aplikasi

1. **Buka Terminal / PowerShell di direktori proyek**:
   ```powershell
   cd "d:\PROJEK\sistem hrirs"
   ```

2. **Instal Dependensi PHP (Composer)**:
   ```powershell
   composer install
   ```

3. **Instal Dependensi JavaScript (npm)**:
   ```powershell
   npm install
   ```

4. **Konfigurasi Lingkungan (`.env`)**:
   Pastikan file `.env` sudah ada dan terkonfigurasi untuk SQLite:
   ```ini
   APP_NAME="Manufacturing HRIS"
   APP_ENV=local
   APP_KEY=base64:...
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   DB_CONNECTION=sqlite
   DB_DATABASE="d:\PROJEK\sistem hrirs\database\database.sqlite"
   ```

5. **Inisialisasi Database & Seeder Data**:
   Jalankan migrasi bersih beserta pengisian data demo (organisasi, shift, karyawan, riwayat absensi, cuti, lembur, dan payroll):
   ```powershell
   php artisan migrate:fresh --seed
   ```

6. **Tautkan Direktori Penyimpanan Publik (Storage Link)**:
   ```powershell
   php artisan storage:link
   ```

7. **Kompilasi Aset Frontend (Vite)**:
   ```powershell
   npm run build
   ```
   *(Atau jalankan `npm run dev` jika ingin melakukan pengembangan interaktif).*

8. **Jalankan Server Lokal Laravel**:
   ```powershell
   php artisan serve --port=8000
   ```
   Buka browser di: **`http://localhost:8000`**

> [!IMPORTANT]
> **Akses Kamera & GPS**: W3C Web API untuk Kamera (`getUserMedia`) dan Lokasi (`navigator.geolocation`) memerlukan **Konteks Aman (Secure Context)**. Menjalankan di `http://localhost:8000` atau `http://127.0.0.1:8000` diakui oleh browser sebagai secure context. Jangan mengakses via IP LAN tanpa HTTPS jika ingin menguji fitur kamera dan GPS.

---

## 4. Akun Demo & Hak Akses Pengguna (Role Matrix)

Sistem dilengkapi dengan 6 akun peran utama. Demi keamanan repositori publik dan deployment live, kata sandi **tidak ditulis di dalam kode sumber**:
- **Instalasi Lokal**: Atur variabel `SEED_ADMIN_PASSWORD` dan `SEED_DEMO_PASSWORD` di file `.env` sebelum menjalankan `php artisan migrate:fresh --seed` (jika dikosongkan, sistem akan membuat kata sandi acak yang ditampilkan satu kali di terminal).
- **Demo Live Portofolio**: Silakan ajukan permohonan akses (*Request Access*) melalui halaman portofolio pengembang untuk mendapatkan kata sandi peninjauan.

| Peran (Role) | Email Login | Kata Sandi | Wewenang & Lingkup Kerja |
| :--- | :--- | :--- | :--- |
| **System Administrator** | `admin@hris.local` | *(Diatur via `.env` / Privat)* | Kelola akun pengguna, konfigurasi parameter sistem, monitor audit log teknis. *(Tidak memiliki akses ke gaji/biometrik rahasia)*. |
| **HR Manager** | `hr.manager@hris.local` | *(Ajukan Akses / `.env`)* | Akses menyeluruh data karyawan, struktur organisasi, persetujuan akhir lembur & cuti, master data shift, lokasi pabrik, dan laporan HR. |
| **HR Staff** | `hr.staff@hris.local` | *(Ajukan Akses / `.env`)* | Input & pembaruan data operasional karyawan, pemantauan log kehadiran harian, dan pencetakan rekapitulasi administratif. |
| **Supervisor** | `supervisor@hris.local` | *(Ajukan Akses / `.env`)* | Pemantauan kehadiran tim, penugasan shift kerja, peninjauan & persetujuan tahap pertama untuk cuti dan lembur karyawan di bawah supervisinya. |
| **Payroll Officer** | `payroll@hris.local` | *(Ajukan Akses / `.env`)* | Pengelolaan komponen gaji, pemrosesan simulasi penggajian, perhitungan lembur/potongan alpa, publikasi slip gaji, dan pelaporan keuangan. |
| **Employee (Karyawan)** | `employee@hris.local` | *(Ajukan Akses / `.env`)* | Pendaftaran biometrik wajah, check-in/check-out absensi dengan kamera & GPS, pengajuan cuti, pengajuan lembur, dan pengunduhan slip gaji pribadi. |

---

## 5. Bedah Modul & Alur Bisnis (Core Workflows)

```mermaid
flowchart TD
    subgraph Organisasi & Karyawan
        A[HR Manager] -->|Input Data| B(Master Karyawan)
        B -->|Hubungkan Akun| C(User Login)
        A -->|Atur Jadwal| D(Shift Kerja Karyawan)
    end

    subgraph Absensi Mandiri Karyawan
        E[Karyawan] -->|Step 1| F[Registrasi Wajah 3 Sampel]
        F -->|Simpan 128-dim Enkripsi| G[(Database Face Profile)]
        E -->|Step 2: Check-In/Out| H[Ambil Challenge Token]
        H --> I[Deteksi Wajah Kamera WebGL]
        H --> J[Ambil Koordinat GPS Browser]
        I & J -->|POST Verifikasi| K{AttendanceService}
        G -->|Periksa Euclidean Distance <= 0.45| K
        K -->|Hitung Haversine <= 100m| K
        K -->|Lolos Validasi| L[(Catatan Absensi: Hadir/Terlambat)]
    end

    subgraph Persetujuan Lembur & Cuti
        E -->|Pengajuan Cuti / Lembur| M[Draft Request]
        M -->|Review Tahap 1| N[Supervisor: Setujui / Tolak]
        N -->|Review Tahap 2| O[HR Manager: Validasi Akhir]
        O -->|Disetujui| P[(Status Approved / Terpotong Saldo)]
    end

    subgraph Penggajian & Laporan
        L & P --> Q[PayrollService]
        R[Payroll Officer] -->|Generate Draft| Q
        Q -->|Hitung Gaji + Lembur - Alpa| S[Payroll Period Draft]
        R -->|Finalisasi & Kunci| T[Published Payslips]
        E -->|Lihat & Unduh| U[Slip Gaji PDF/View]
    end
```

### 5.1 Manajemen Organisasi & Karyawan
- **Struktur Multi-Departemen**: Human Resources, Production, Warehouse, Quality Control, Maintenance, dan Finance.
- **Relasi Hirarkis**: Setiap karyawan terhubung ke Departemen, Jabatan (*Position*), Lokasi Kerja (*Work Location*), dan Supervisor langsung.
- **Profil Lengkap**: Meliputi NIK (Employee ID unik), informasi pribadi, kontak darurat, informasi perbankan (nomor rekening & nama bank), riwayat kontrak kerja, dan dokumen/foto profil.
- **Pemisahan Hak Akses**: Data sensitif (gaji pokok dan rekaman biometrik) disaring ketat di tingkat Controller/Policy agar tidak bocor ke role yang tidak berwenang.

### 5.2 Manajemen Shift & Penjadwalan Kerja
- **Dukungan Shift Manufaktur**:
  - Shift 1 (Pagi: 07:00 – 15:00)
  - Shift 2 (Siang: 15:00 – 23:00)
  - Shift 3 (Malam: 23:00 – 07:00, mendukung perhitungan lintas hari/tengah malam)
  - Non-Shift Office (Reguler: 08:00 – 17:00)
- **Toleransi Keterlambatan**: Parameter ambang batas keterlambatan yang dapat dikonfigurasi (*grace period* misal 15 menit).
- **Penjadwalan Fleksibel**: Penjadwalan shift dapat diatur secara spesifik per tanggal atau per pola mingguan oleh Supervisor atau HR.

### 5.3 Mesin Biometrik Pengenalan Wajah (Face Recognition)
1. **Pendaftaran Wajah (Face Enrollment)**:
   - Karyawan membuka menu *Pendaftaran Wajah* (`/face-enrollment`).
   - Browser menyalakan kamera via WebGL, mendeteksi satu wajah dalam frame, dan mengambil 3 sampel wajah dengan ekspresi/sudut sedikit berbeda.
   - Ketiga vektor 128-dimensi dirata-ratakan untuk mendapatkan *master template* yang stabil.
   - Template dikirim ke server melalui koneksi aman dan disimpan terenkripsi di database.
2. **Verifikasi Kehadiran (Attendance Verification)**:
   - Sebelum kamera mengambil verifikasi, browser meminta *challenge token* anti-replay dari server (`/attendance/challenge`). Token memiliki masa kedaluwarsa 5 menit dan hanya dapat digunakan sekali (*single-use*).
   - Wajah dideteksi secara *real-time* dengan `TinyFaceDetector`.
   - Vektor deskriptor wajah dikirimkan ke server bersama challenge token.
   - `FaceRecognitionService` membandingkan deskriptor dengan template terdaftar menggunakan metrik **Jarak Euclidean**:
     $$\text{dist}(u, v) = \sqrt{\sum_{i=1}^{128} (u_i - v_i)^2}$$
   - Jika jarak $\le 0.45$, wajah dinyatakan cocok (terautentikasi).

### 5.4 Validasi Lokasi Geofencing (GPS & Haversine Formula)
- Browser mengambil titik koordinat lintang (*latitude*), bujur (*longitude*), dan estimasi akurasi (*accuracy* dalam meter).
- Server memeriksa koordinat tersebut terhadap titik koordinat lokasi kerja yang ditetapkan untuk karyawan bersangkutan (misal: Pabrik Pusat Cikarang).
- `GeofencingService` menghitung jarak lingkaran besar (*great-circle distance*) menggunakan rumus Haversine.
- Jika jarak berada di dalam radius toleransi (default 100 meter), absensi dinyatakan sah. Jika berada di luar radius, transaksi ditolak dengan pesan kesalahan jarak.

### 5.5 Alur Absensi Harian (Check-In & Check-Out Terverifikasi)
- Karyawan membuka halaman **Absensi** (`/attendance/capture`).
- Sistem memeriksa status hari ini: apakah sudah Check-In atau belum.
- Tombol aksi mengaktifkan kamera dan GPS secara simultan.
- Setelah wajah terdeteksi dan GPS terkunci, karyawan menekan tombol konfirmasi.
- Server memproses transaksi dalam blok *database transaction*:
  1. Validasi token tantangan biometrik.
  2. Perhitungan jarak Euclidean biometrik wajah.
  3. Perhitungan jarak Haversine GPS.
  4. Penentuan status keterlambatan berdasarkan jadwal shift yang berlaku.
  5. Penyimpanan catatan absensi lengkap dengan koordinat, nilai kecocokan biometrik, status (*On-Time*, *Late*, atau *Early Departure*).

### 5.6 Alur Manajemen & Persetujuan Cuti (Leave Approval)
- Karyawan mengajukan cuti dengan memilih tipe cuti (Cuti Tahunan, Sakit, Melahirkan, Cuti Khusus) dan rentang tanggal.
- Sistem memvalidasi saldo cuti (*Leave Balance*) secara otomatis agar tidak melebihi kuota.
- Pengajuan masuk ke antrean Supervisor untuk ditinjau.
- Jika disetujui Supervisor, pengajuan diteruskan ke HR Manager untuk persetujuan final.
- Saldo cuti terpotong secara otomatis saat permohonan disetujui penuh.

### 5.7 Alur Manajemen Lembur Bertingkat (Overtime 2-Tier Approval)
- Karyawan atau Supervisor mengajukan lembur dengan rincian tanggal, jam mulai, jam selesai, dan alasan pekerjaan manufaktur yang mendesak.
- **Tahap 1**: Supervisor memverifikasi urgensi operasional di lapangan.
- **Tahap 2**: HR Manager melakukan validasi kepatuhan terhadap regulasi ketenagakerjaan dan anggaran lembur.
- Hanya lembur berstatus **Disetujui Penuh (Approved)** yang akan ditarik oleh modul Payroll untuk perhitungan upah lembur.

### 5.8 Simulasi Payroll & Penggajian Terkunci (Locked Payslips)
- Payroll Officer membuat periode penggajian (misal: Periode Bulanan 1 – 30).
- Tombol **Generate Payroll** memicu `PayrollService` untuk mengagregasi:
  - Gaji pokok dan tunjangan tetap karyawan.
  - Total jam lembur sah yang telah disetujui (dikalikan tarif per jam).
  - Potongan absensi (berdasarkan jumlah hari alpa / tanpa keterangan).
  - Pajak dan potongan standar.
- Status draf dapat diperiksa dan disesuaikan jika terdapat insentif tambahan.
- Setelah diverifikasi, Payroll Officer menekan tombol **Publish & Lock Period**.
- Data slip gaji terkunci permanen (*immutable*) untuk mencegah manipulasi historis, dan karyawan dapat langsung melihat slip gaji pada dashboard masing-masing.

### 5.9 Dashboard Peran, Pelaporan Operasional & Audit Trail
- **Dashboard Khusus Tiap Peran**:
  - *Employee*: Ringkasan jam kerja bulan berjalan, sisa saldo cuti, jadwal shift minggu ini, status absensi hari ini.
  - *Supervisor*: Monitoring kehadiran tim hari ini, permintaan cuti/lembur yang menunggu persetujuan.
  - *HR Manager*: Metrik kehadiran seluruh pabrik, tren keterlambatan, distribusi karyawan per departemen.
  - *Payroll Officer*: Status periode penggajian aktif dan total biaya upah.
  - *System Admin*: Statistik kesehatan sistem, log aktivitas pengguna, dan konfigurasi aplikasi.
- **Pelaporan & Ekspor**:
  - Rekapitulasi absensi harian, mingguan, dan bulanan.
  - Ekspor data dalam format file **CSV** standar untuk kebutuhan audit atau integrasi spreadsheet.
- **Audit Log**:
  - Setiap tindakan krusial (perubahan master karyawan, persetujuan cuti/lembur, penyesuaian absensi, publikasi gaji) tercatat otomatis di tabel `audit_logs` mencakup User ID, aksi, IP address, waktu kejadian, serta snapshot data sebelum dan sesudah perubahan.

---

## 6. Struktur Direktori Proyek

```
d:\PROJEK\sistem hrirs\
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Controller per modul (Attendance, Employee, Payroll, dll)
│   │   ├── Middleware/         # RoleMiddleware, CheckUserActive
│   │   └── Requests/           # Form Requests untuk validasi input yang ketat
│   ├── Models/                 # 24 Model Eloquent lengkap dengan relasi
│   ├── Policies/               # Kebijakan otorisasi data sensitif & kepemilikan
│   └── Services/               # 10 Business Service Classes (Attendance, Face, Geofence, dll)
├── database/
│   ├── migrations/             # 28 file migrasi database
│   ├── seeders/                # DatabaseSeeder komprehensif (data demo realistis)
│   └── database.sqlite         # Berkas basis data lokal SQLite
├── public/
│   ├── build/                  # Manifest dan bundle terkompilasi Vite
│   └── models/                 # Bobot model lokal Face-API (TinyFace, Landmark, Recognition)
├── resources/
│   ├── css/
│   │   └── app.css             # Enterprise CSS kustom (tanpa dependensi framework luar)
│   ├── js/
│   │   ├── app.js              # Entrypoint JavaScript
│   │   ├── attendance-capture.js # Interaksi kamera, GPS, dan verifikasi absensi
│   │   ├── face-enrollment.js    # Logika pendaftaran 3 sampel wajah
│   │   └── face-engine.js        # Wrapper pemuatan model Face-API lokal
│   └── views/
│       ├── layouts/            # Tata letak app.blade.php & guest.blade.php
│       ├── auth/               # Tampilan login, profil & ganti password
│       ├── dashboard/          # Dashboard modular sesuai peran login
│       ├── employees/          # CRUD & rincian profil karyawan
│       ├── organization/       # Departemen, jabatan, lokasi kerja
│       ├── shifts/             # Pengaturan shift dan jadwal tim
│       ├── attendance/         # Capture kamera, riwayat kehadiran, rekap
│       ├── leaves/             # Pengajuan dan persetujuan cuti
│       ├── overtimes/          # Pengajuan dan persetujuan lembur 2 tingkat
│       ├── payroll/            # Draf gaji, rincian komponen, publikasi slip
│       ├── reports/            # Laporan HR & ekspor CSV
│       └── admin/              # Manajemen pengguna, pengaturan, dan audit log
├── routes/
│   └── web.php                 # Rute terproteksi middleware auth, active, & role
└── tests/
    └── Feature/                # Automated feature tests (21 tests, 112 assertions)
```

---

## 7. Hasil Pengujian Otomatis (Automated Tests)

Semua fungsionalitas inti telah diverifikasi melalui pengujian fitur otomatis Laravel (`php artisan test`):

```
PASS  Tests\Feature\ExampleTest
✓ the application redirects unauthenticated users to the login page
✓ the login page can be rendered

PASS  Tests\Feature\AttendanceFeatureTest
✓ employee can request an attendance challenge token
✓ challenge token cannot be reused
✓ geofencing service calculates correct distances and validates boundary

PASS  Tests\Feature\EmployeeFeatureTest
✓ hr manager can view employee listing
✓ employee cannot access another employee profile edit screen
✓ hr staff can create new employee record

PASS  Tests\Feature\LeaveFeatureTest
✓ employee can submit leave request with sufficient balance
✓ supervisor can approve leave request within scope

PASS  Tests\Feature\OvertimeFeatureTest
✓ employee can submit overtime request
✓ overtime requires two tier approval supervisor then hr manager

PASS  Tests\Feature\PayrollFeatureTest
✓ payroll officer can generate payroll draft
✓ employee can view their own published payslip

Tests:    21 passed (112 assertions)
Duration: 2.12s
```

---

## 8. Batasan Teknis & Pertimbangan Keamanan

Sebagai sistem yang dirancang untuk lingkungan lokal mandiri (*standalone web application*), berikut adalah aspek teknis dan mitigasi yang diimplementasikan:

1. **Biometrik Berbasis Browser vs Terminal Keras Dedicated**:
   - Deteksi wajah dijalankan melalui WebGL di browser pengguna. Kualitas pengenalan bergantung pada pencahayaan ruangan dan kualitas sensor webcam.
   - *Mitigasi*: Sistem menggunakan *multi-sample enrollment* (rata-rata dari 3 sudut wajah) dan ambang batas toleransi Euclidean ketat ($\le 0.45$).
2. **Mitigasi Serangan Replay (Foto / Video Tiruan)**:
   - *Mitigasi*: Server menerbitkan *challenge token* bertanda waktu (*time-bounded*, kedaluwarsa 5 menit) dan bersifat sekali pakai (*single-use*). Deskriptor wajah tidak dapat dikirim ulang dengan token yang sama.
3. **Akurasi Geolokasi GPS di Dalam Ruangan (Indoor Accuracy)**:
   - Sinyal GPS pada laptop atau ponsel di dalam gedung pabrik bertulang beton dapat mengalami deviasi (*drift*).
   - *Mitigasi*: Radius geofence disetel ke 100 meter secara default dan dapat disesuaikan pada menu *Pengaturan Sistem* (`/admin/settings`) oleh System Administrator.
4. **Isolasi Data Keuangan & Biometrik**:
   - Karyawan biasa maupun System Administrator tidak dapat melihat detail komponen gaji karyawan lain atau memanipulasi draf penggajian. Semua otorisasi diproteksi melalui Laravel Policy di sisi server.
