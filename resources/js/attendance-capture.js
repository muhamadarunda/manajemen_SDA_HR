import {
    initializeFaceModels,
    startCamera,
    stopCamera,
    captureSingleDescriptor,
} from './face-engine.js';

function getBrowserLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Browser tidak mendukung Geolocation API atau tidak berada pada konteks aman (localhost/HTTPS).'));
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                resolve({
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    timestamp: pos.timestamp,
                });
            },
            (err) => {
                let message = 'Perangkat tidak dapat membaca lokasi.';
                if (err.code === 1) message = 'GPS tidak diizinkan. Mohon izinkan akses lokasi di browser.';
                if (err.code === 2) message = 'Sinyal lokasi tidak tersedia.';
                if (err.code === 3) message = 'Permintaan GPS habis waktu (timeout).';
                reject(new Error(message));
            },
            {
                enableHighAccuracy: true,
                maximumAge: 0,
                timeout: 15000,
            }
        );
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    const root = document.getElementById('attendance-capture-app');
    if (!root) return;

    const challengeUrl = root.dataset.challengeUrl;
    const checkInUrl = root.dataset.checkInUrl;
    const checkOutUrl = root.dataset.checkOutUrl;
    const canPerformCapture = root.dataset.canCapture === '1';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const progressFill = document.getElementById('att-model-progress-fill');
    const progressText = document.getElementById('att-model-progress-text');
    const videoEl = document.getElementById('attendance-video');
    const feedbackEl = document.getElementById('attendance-feedback');
    const btnCheckIn = document.getElementById('btn-start-checkin');
    const btnCheckOut = document.getElementById('btn-start-checkout');
    const btnCaptureSubmit = document.getElementById('btn-capture-submit');
    const btnCancelCamera = document.getElementById('btn-cancel-camera');

    let modelsReady = false;
    let pendingAction = null;

    function setFeedback(msg, type = 'info') {
        if (!feedbackEl) return;
        feedbackEl.style.display = 'block';
        feedbackEl.className = `alert alert-${type} mt-2`;
        feedbackEl.textContent = msg;
    }

    function resetCameraStage() {
        stopCamera(videoEl);
        pendingAction = null;
        if (btnCaptureSubmit) btnCaptureSubmit.disabled = true;
        if (btnCancelCamera) btnCancelCamera.style.display = 'none';
        if (btnCheckIn) btnCheckIn.disabled = !modelsReady;
        if (btnCheckOut) btnCheckOut.disabled = !modelsReady;
    }

    if (!canPerformCapture) {
        if (progressText) progressText.textContent = 'Prasyarat absensi (profil wajah / jadwal / lokasi) belum terpenuhi.';
        return;
    }

    try {
        await initializeFaceModels((pct, label) => {
            if (progressFill) progressFill.style.width = `${pct}%`;
            if (progressText) progressText.textContent = label;
        });
        modelsReady = true;
        if (btnCheckIn) btnCheckIn.disabled = false;
        if (btnCheckOut) btnCheckOut.disabled = false;
    } catch (err) {
        if (progressText) progressText.textContent = err.message;
        setFeedback(err.message, 'danger');
        return;
    }

    async function beginFlow(action) {
        try {
            pendingAction = action;
            if (btnCheckIn) btnCheckIn.disabled = true;
            if (btnCheckOut) btnCheckOut.disabled = true;

            setFeedback('Membuka kamera untuk verifikasi wajah...', 'info');
            await startCamera(videoEl);

            if (btnCaptureSubmit) {
                btnCaptureSubmit.disabled = false;
                btnCaptureSubmit.textContent = action === 'check_in'
                    ? 'Verifikasi Wajah & GPS — Check-In'
                    : 'Verifikasi Wajah & GPS — Check-Out';
            }
            if (btnCancelCamera) btnCancelCamera.style.display = 'inline-flex';
            setFeedback('Kamera aktif. Hadapkan wajah ke tengah bingkai lalu klik tombol Verifikasi.', 'info');
        } catch (err) {
            setFeedback(err.message, 'danger');
            resetCameraStage();
        }
    }

    if (btnCheckIn) {
        btnCheckIn.addEventListener('click', () => beginFlow('check_in'));
    }

    if (btnCheckOut) {
        btnCheckOut.addEventListener('click', () => beginFlow('check_out'));
    }

    if (btnCancelCamera) {
        btnCancelCamera.addEventListener('click', () => {
            resetCameraStage();
            setFeedback('Proses kamera dibatalkan.', 'info');
        });
    }

    if (btnCaptureSubmit) {
        btnCaptureSubmit.addEventListener('click', async () => {
            if (!pendingAction) return;
            const action = pendingAction;

            try {
                btnCaptureSubmit.disabled = true;

                setFeedback('1/4 Mengambil fitur wajah 128 dimensi...', 'info');
                const faceResult = await captureSingleDescriptor(videoEl);
                stopCamera(videoEl);

                setFeedback('2/4 Mengambil koordinat GPS perangkat...', 'info');
                const gps = await getBrowserLocation();

                setFeedback('3/4 Meminta token verifikasi satu kali dari server...', 'info');
                const chResp = await fetch(challengeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ action }),
                });

                const chData = await chResp.json().catch(() => ({}));
                if (!chResp.ok || !chData.token) {
                    throw new Error(chData.message || 'Gagal memperoleh token verifikasi.');
                }

                setFeedback('4/4 Memvalidasi wajah & geofence di server...', 'info');
                const targetUrl = action === 'check_in' ? checkInUrl : checkOutUrl;
                const resp = await fetch(targetUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        challenge_token: chData.token,
                        face_descriptor: faceResult.descriptor,
                        latitude: gps.latitude,
                        longitude: gps.longitude,
                        accuracy: gps.accuracy,
                    }),
                });

                const result = await resp.json().catch(() => ({}));
                if (!resp.ok) {
                    const firstErr = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(firstErr || result.message || 'Verifikasi absensi ditolak oleh server.');
                }

                setFeedback(result.message || 'Absensi berhasil dicatat.', 'success');
                setTimeout(() => window.location.reload(), 1200);
            } catch (err) {
                setFeedback(err.message, 'danger');
                resetCameraStage();
            }
        });
    }

    window.addEventListener('beforeunload', () => stopCamera(videoEl));
});
