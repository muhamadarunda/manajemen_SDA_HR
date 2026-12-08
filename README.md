# Manufacturing HRIS

Standalone enterprise **Human Resource Information System (HRIS)** for medium-sized manufacturing operations (51–500 employees), built with **Laravel 12**, **Blade**, **Vanilla JavaScript**, **SQLite**, **@vladmandic/face-api (1:1 browser-assisted face verification)**, and **Server-Side GPS Geofencing (Haversine)**.

---

## Technology Stack

- **Backend**: Laravel 12 (`laravel/framework v12.74.0`), PHP 8.2+, Eloquent ORM, Session Authentication, Role Middleware & Policies, Laravel Crypt (AES-256-CBC).
- **Frontend**: Laravel Blade, Custom Enterprise CSS, Vanilla JavaScript (ES Modules), Vite 7.
- **Database**: SQLite (`database/database.sqlite`), timezone `Asia/Jakarta`.
- **Facial Recognition**: `@vladmandic/face-api@1.7.15` (`TinyFaceDetector` inputSize 320, `FaceLandmark68Net`, `FaceRecognitionNet`, 128-dimensional descriptor, server-side median Euclidean distance). Local model weights served from `public/models/`.
- **Location Verification**: Browser Geolocation API (`enableHighAccuracy: true`) + server-side PHP Haversine distance calculation.

---

## Windows PowerShell Installation Guide

### Prerequisites
- PHP `^8.2` with extensions: `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `bcmath`, `curl`, `dom`, `xml`, `zlib`, `session`, `hash`
- Composer `2.x`
- Node.js `20+` / `22+` and npm `10+`

### Setup Commands (PowerShell)

```powershell
# 1. Install PHP dependencies
# (If php_zip is not enabled in php.ini on Windows XAMPP, enable it or pass -d extension=zip)
composer install

# 2. Install frontend dependencies
npm install

# 3. Prepare environment file and SQLite database
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite | Out-Null }

# 4. Generate application key (skip if an existing encrypted DB already uses current APP_KEY)
php artisan key:generate

# 5. Run migrations and seed demonstration data
php artisan migrate --seed

# 6. Link public storage for employee profile photos
php artisan storage:link

# 7. Build production frontend assets
npm run build

# 8. Start the local application server
php artisan serve --host=127.0.0.1 --port=8000
```

Open **`http://localhost:8000`** (use `localhost` rather than a LAN IP for browser Camera and GPS permissions).

---

## Local Face Model Assets

Model weight files are stored locally under `public/models/` and loaded on demand only on `/face-enrollment` and `/attendance`:
- `tiny_face_detector_model-weights_manifest.json` + `.bin`
- `face_landmark_68_model-weights_manifest.json` + `.bin`
- `face_recognition_model-weights_manifest.json` + `.bin`

No runtime CDN calls are made for facial recognition models. If you upgrade `@vladmandic/face-api`, copy matching weights into `public/models/` and update `face_model_version` in **Pengaturan Sistem** so existing profiles are flagged for re-registration (`needs_reregistration`).

---

## Demonstration Accounts

> **Important:** Public registration is disabled, and account passwords are never hardcoded in the repository. For local development, set `SEED_ADMIN_PASSWORD` and `SEED_DEMO_PASSWORD` in `.env` before seeding (or let the seeder generate a random password printed once in the terminal). For live portfolio evaluation, request reviewer credentials via the portfolio site.

| Role | Email | Password |
| :--- | :--- | :--- |
| System Administrator | `admin@hris.local` | *(Configured via `.env` / Private)* |
| HR Manager | `hr.manager@hris.local` | *(Request Access / `.env`)* |
| HR Staff | `hr.staff@hris.local` | *(Request Access / `.env`)* |
| Supervisor (Production) | `supervisor@hris.local` | *(Request Access / `.env`)* |
| Payroll Officer | `payroll@hris.local` | *(Request Access / `.env`)* |
| Employee (Operator) | `employee@hris.local` | *(Request Access / `.env`)* |

---

## Manual Browser Verification Checklist (Camera & GPS)

Because automated PHPUnit tests cover server-side logic and cannot access physical webcam or GPS hardware, run this manual check in Chrome or Microsoft Edge:

1. **Access via Secure Context**: Open `http://localhost:8000` (browser Camera and Geolocation APIs require `localhost` or HTTPS; plain HTTP over a LAN IP such as `http://192.168.x.x` is blocked by modern browsers. For mobile phone testing over LAN, terminate TLS with a local reverse proxy such as Caddy/mkcert/ngrok).
2. **Configure Work Location GPS**:
   - Log in as `hr.manager@hris.local`.
   - Go to **Lokasi Kerja & GPS** -> **Konfigurasi** on `PLANT-01`.
   - Click **Ambil Koordinat Browser Saat Ini**, allow location permission, and save (`radius: 150m`, `max accuracy: 100m`).
3. **Enroll Face Biometrics**:
   - Log in as `employee@hris.local`.
   - Go to **Registrasi Wajah**. Verify the local model loading bar reaches 100%.
   - Check the biometric consent box, click **Buka Kamera**, allow webcam access, and capture 3 face samples.
   - Verify camera LED/indicator turns off automatically after the 3rd sample, then click **Simpan Profil Wajah**.
4. **Verify Attendance Check-In & Check-Out**:
   - Go to **Absensi Wajah & GPS**.
   - Click **Mulai Check-In** -> **Verifikasi Wajah & GPS — Check-In**.
   - Confirm server accepts check-in (face distance `<= 0.60` and GPS distance `<= 150 m`) and camera stream stops immediately.
   - Test negative cases: cover camera / look away (rejected), stand outside configured radius or test with another person's face (rejected).
   - Click **Mulai Check-Out** -> verify check-out records `work_duration_minutes`.

---

## Automated Testing

Automated tests run against an isolated in-memory SQLite database configured in `phpunit.xml`:

```powershell
php artisan test
```

---

## Documented Limitations & Security Notes

1. **Browser-Assisted Facial Verification**: `@vladmandic/face-api` extracts the 128-dimensional descriptor in the browser. Although Laravel enforces one-time SHA-256 hashed challenges, server-side median Euclidean distance computation, encrypted template storage (`Laravel Crypt`), and per-employee rate limiting, the server cannot cryptographically prove a submitted descriptor originated from an unmodified live camera stream.
2. **No Production Liveness Detection**: Photo/video replay spoofing remains a risk in unmonitored browser environments. Production deployment should evaluate controlled kiosk hardware or server-side inference with certified liveness detection.
3. **Browser Geolocation Limitations**: Indoor GPS accuracy on laptops/desktops (Wi-Fi/IP triangulation) can exceed 100 m and fail accuracy thresholds, and browser/device coordinates can be spoofed by advanced users. HR manual attendance correction with mandatory reason and audit trail is provided for legitimate exceptions.
4. **Payroll Simulation Scope**: The payroll module demonstrates salary component calculation, HR-validated overtime integration, absence deductions, publication locking, and historical snapshots. Statutory Indonesian PPh21 tax and BPJS calculations are explicitly excluded.
5. **`APP_KEY` Protection**: Biometric templates are encrypted with `APP_KEY`. Losing or rotating `APP_KEY` without `APP_PREVIOUS_KEYS` renders stored templates undecryptable.
