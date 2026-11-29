import * as faceapi from '@vladmandic/face-api';

const MODEL_BASE_URL = '/models';
const REQUIRED_MODEL_FILES = [
    'tiny_face_detector_model-weights_manifest.json',
    'tiny_face_detector_model.bin',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model.bin',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model.bin',
];

let modelsLoaded = false;
let modelsLoadingPromise = null;
let activeStream = null;
let activeBackend = 'unknown';

export async function initializeFaceModels(onProgress = () => {}) {
    if (modelsLoaded) {
        onProgress(100, `Model siap (backend: ${activeBackend}).`);
        return { backend: activeBackend };
    }

    if (modelsLoadingPromise) {
        return modelsLoadingPromise;
    }

    modelsLoadingPromise = (async () => {
        try {
            onProgress(5, 'Memeriksa ketersediaan aset model lokal...');
            for (let i = 0; i < REQUIRED_MODEL_FILES.length; i++) {
                const file = REQUIRED_MODEL_FILES[i];
                const resp = await fetch(`${MODEL_BASE_URL}/${file}`, { method: 'HEAD', cache: 'no-cache' });
                if (!resp.ok) {
                    throw new Error(`File model lokal tidak ditemukan (${file}, HTTP ${resp.status}). Hubungi System Administrator untuk memulihkan folder public/models/.`);
                }
            }

            onProgress(20, 'Menyiapkan mesin inferensi browser...');
            try {
                await faceapi.tf.setBackend('webgl');
                await faceapi.tf.ready();
                activeBackend = faceapi.tf.getBackend() || 'webgl';
            } catch {
                await faceapi.tf.setBackend('cpu');
                await faceapi.tf.ready();
                activeBackend = faceapi.tf.getBackend() || 'cpu';
            }

            onProgress(40, 'Memuat TinyFaceDetector...');
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_BASE_URL);

            onProgress(65, 'Memuat FaceLandmark68Net...');
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_BASE_URL);

            onProgress(88, 'Memuat FaceRecognitionNet...');
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_BASE_URL);

            modelsLoaded = true;
            onProgress(100, `Model pengenalan wajah siap (backend: ${activeBackend}).`);
            return { backend: activeBackend };
        } catch (err) {
            modelsLoadingPromise = null;
            modelsLoaded = false;
            throw err;
        }
    })();

    return modelsLoadingPromise;
}

export async function startCamera(videoElement) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        throw new Error('Browser tidak mendukung MediaDevices API atau halaman tidak diakses melalui localhost/HTTPS.');
    }

    stopCamera(videoElement);

    try {
        const streamPromise = navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: 640 },
                height: { ideal: 480 },
                facingMode: 'user',
            },
            audio: false,
        });

        const timeoutPromise = new Promise((_, reject) => {
            setTimeout(() => reject(new Error('Waktu inisialisasi kamera habis (timeout). Pastikan kamera tidak digunakan aplikasi lain.')), 15000);
        });

        activeStream = await Promise.race([streamPromise, timeoutPromise]);
        videoElement.srcObject = activeStream;

        await new Promise((resolve, reject) => {
            const onLoaded = () => {
                videoElement.removeEventListener('loadedmetadata', onLoaded);
                resolve();
            };
            videoElement.addEventListener('loadedmetadata', onLoaded);
            setTimeout(() => reject(new Error('Gagal memuat stream video kamera.')), 8000);
        });

        await videoElement.play();
        return activeStream;
    } catch (err) {
        stopCamera(videoElement);
        if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
            throw new Error('Izin kamera ditolak. Mohon izinkan akses kamera pada pengaturan browser Anda.');
        }
        if (err && (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError')) {
            throw new Error('Kamera tidak ditemukan pada perangkat ini.');
        }
        if (err && err.name === 'NotReadableError') {
            throw new Error('Kamera sedang digunakan oleh aplikasi lain atau tidak dapat diakses.');
        }
        throw new Error(err?.message || 'Kamera tidak dapat diakses.');
    }
}

export function stopCamera(videoElement = null) {
    if (activeStream) {
        activeStream.getTracks().forEach((track) => {
            try {
                track.stop();
            } catch {
                // ignore
            }
        });
        activeStream = null;
    }

    if (videoElement) {
        try {
            videoElement.pause();
            videoElement.srcObject = null;
        } catch {
            // ignore
        }
    }
}

function measureAverageBrightness(ctx, width, height) {
    const sampleData = ctx.getImageData(0, 0, width, height).data;
    let totalLuminance = 0;
    const step = 16; // sample every 4th pixel (RGBA * 4)
    let count = 0;
    for (let i = 0; i < sampleData.length; i += step) {
        const r = sampleData[i];
        const g = sampleData[i + 1];
        const b = sampleData[i + 2];
        totalLuminance += 0.2126 * r + 0.7152 * g + 0.0722 * b;
        count++;
    }
    return count > 0 ? totalLuminance / count : 0;
}

export async function captureSingleDescriptor(videoElement) {
    if (!modelsLoaded) {
        throw new Error('Model pengenalan wajah belum siap.');
    }

    if (!videoElement || videoElement.readyState < 2 || videoElement.videoWidth === 0) {
        throw new Error('Kamera belum siap. Tunggu gambar tampil sebelum mengambil sampel.');
    }

    const width = videoElement.videoWidth || 640;
    const height = videoElement.videoHeight || 480;

    let canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    try {
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(videoElement, 0, 0, width, height);

        const brightness = measureAverageBrightness(ctx, width, height);
        if (brightness < 32) {
            throw new Error('Pencahayaan terlalu rendah. Pastikan wajah mendapat cahaya yang cukup.');
        }

        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: 320,
            scoreThreshold: 0.5,
        });

        const detections = await faceapi
            .detectAllFaces(canvas, options)
            .withFaceLandmarks()
            .withFaceDescriptors();

        if (!detections || detections.length === 0) {
            throw new Error('Wajah tidak terdeteksi. Pastikan wajah berada di tengah kamera.');
        }

        if (detections.length > 1) {
            throw new Error('Terdeteksi lebih dari satu wajah. Pastikan hanya ada satu orang di depan kamera.');
        }

        const result = detections[0];
        const box = result.detection.box;
        const score = result.detection.score;

        if (score < 0.5) {
            throw new Error('Kualitas deteksi wajah kurang baik. Hadapkan wajah lurus ke kamera.');
        }

        if (box.width < 85 || box.height < 85) {
            throw new Error('Wajah terlalu jauh dari kamera. Dekatkan posisi wajah ke tengah bingkai.');
        }

        const descriptorArray = Array.from(result.descriptor);
        if (descriptorArray.length !== 128 || descriptorArray.some((v) => !Number.isFinite(v))) {
            throw new Error('Gagal mengekstrak fitur wajah 128 dimensi yang valid.');
        }

        return {
            descriptor: descriptorArray,
            score: Number(score.toFixed(4)),
            box: {
                width: Math.round(box.width),
                height: Math.round(box.height),
            },
        };
    } finally {
        canvas.width = 0;
        canvas.height = 0;
        canvas = null;
    }
}
