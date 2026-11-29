import {
    initializeFaceModels,
    startCamera,
    stopCamera,
    captureSingleDescriptor,
} from './face-engine.js';

document.addEventListener('DOMContentLoaded', async () => {
    const root = document.getElementById('face-enrollment-app');
    if (!root) return;

    const submitUrl = root.dataset.submitUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const progressFill = document.getElementById('model-progress-fill');
    const progressText = document.getElementById('model-progress-text');
    const consentCheckbox = document.getElementById('biometric-consent');
    const btnOpenCamera = document.getElementById('btn-open-camera');
    const btnCapture = document.getElementById('btn-capture-sample');
    const btnReset = document.getElementById('btn-reset-samples');
    const btnSubmit = document.getElementById('btn-submit-enrollment');
    const videoEl = document.getElementById('enrollment-video');
    const feedbackEl = document.getElementById('enrollment-feedback');
    const sampleBadges = [
        document.getElementById('sample-badge-1'),
        document.getElementById('sample-badge-2'),
        document.getElementById('sample-badge-3'),
    ];

    let modelsReady = false;
    let cameraOpen = false;
    const capturedDescriptors = [];

    function setFeedback(message, type = 'info') {
        feedbackEl.style.display = 'block';
        feedbackEl.className = `alert alert-${type} mt-2`;
        feedbackEl.textContent = message;
    }

    function updateUiState() {
        sampleBadges.forEach((el, idx) => {
            if (!el) return;
            if (idx < capturedDescriptors.length) {
                el.className = 'badge badge-success';
                el.textContent = `Sampel ${idx + 1}: Siap`;
            } else {
                el.className = 'badge badge-neutral';
                el.textContent = `Sampel ${idx + 1}: Belum`;
            }
        });

        btnOpenCamera.disabled = !modelsReady || !consentCheckbox.checked;
        btnCapture.disabled = !modelsReady || !cameraOpen || capturedDescriptors.length >= 3;
        btnReset.disabled = capturedDescriptors.length === 0;
        btnSubmit.disabled = !modelsReady || !consentCheckbox.checked || capturedDescriptors.length !== 3;
    }

    try {
        await initializeFaceModels((pct, label) => {
            if (progressFill) progressFill.style.width = `${pct}%`;
            if (progressText) progressText.textContent = label;
        });
        modelsReady = true;
        updateUiState();
    } catch (err) {
        if (progressText) progressText.textContent = err.message;
        setFeedback(err.message, 'danger');
        updateUiState();
        return;
    }

    consentCheckbox.addEventListener('change', updateUiState);

    btnOpenCamera.addEventListener('click', async () => {
        if (!consentCheckbox.checked) {
            setFeedback('Centang persetujuan biometrik terlebih dahulu sebelum membuka kamera.', 'warning');
            return;
        }
        try {
            btnOpenCamera.disabled = true;
            setFeedback('Membuka kamera...', 'info');
            await startCamera(videoEl);
            cameraOpen = true;
            setFeedback('Kamera aktif. Posisikan wajah di tengah bingkai, lalu ambil 3 sampel satu per satu.', 'info');
            updateUiState();
        } catch (err) {
            cameraOpen = false;
            setFeedback(err.message, 'danger');
            updateUiState();
        }
    });

    btnCapture.addEventListener('click', async () => {
        try {
            btnCapture.disabled = true;
            const result = await captureSingleDescriptor(videoEl);
            capturedDescriptors.push(result.descriptor);
            const count = capturedDescriptors.length;
            if (count < 3) {
                setFeedback(`Sampel ${count}/3 berhasil diambil (skor deteksi ${result.score}). Sedikit ubah sudut wajah lalu ambil sampel berikutnya.`, 'success');
            } else {
                stopCamera(videoEl);
                cameraOpen = false;
                setFeedback('Ketiga sampel wajah berhasil diambil dan kamera ditutup. Klik "Simpan Profil Wajah" untuk mengirim.', 'success');
            }
            updateUiState();
        } catch (err) {
            setFeedback(err.message, 'warning');
            updateUiState();
        }
    });

    btnReset.addEventListener('click', () => {
        capturedDescriptors.length = 0;
        setFeedback('Sampel direset. Silakan buka kamera dan ambil ulang 3 sampel.', 'info');
        updateUiState();
    });

    btnSubmit.addEventListener('click', async () => {
        if (capturedDescriptors.length !== 3) return;
        try {
            btnSubmit.disabled = true;
            setFeedback('Mengenkripsi dan menyimpan profil wajah ke server...', 'info');
            const resp = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    consent_accepted: consentCheckbox.checked,
                    descriptors: capturedDescriptors,
                }),
            });

            const data = await resp.json().catch(() => ({}));
            if (!resp.ok) {
                const msg = data.message || 'Gagal menyimpan profil wajah.';
                throw new Error(msg);
            }

            stopCamera(videoEl);
            cameraOpen = false;
            setFeedback(data.message || 'Registrasi wajah berhasil.', 'success');
            setTimeout(() => window.location.reload(), 1200);
        } catch (err) {
            setFeedback(err.message, 'danger');
            updateUiState();
        }
    });

    window.addEventListener('beforeunload', () => stopCamera(videoEl));
});
