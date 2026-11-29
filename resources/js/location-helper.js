document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btn-fetch-current-location');
    if (!btn) return;

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const statusEl = document.getElementById('gps-helper-status');

    btn.addEventListener('click', () => {
        if (!navigator.geolocation) {
            if (statusEl) {
                statusEl.textContent = 'Browser tidak mendukung Geolocation API.';
                statusEl.className = 'form-error mt-2';
            }
            return;
        }

        btn.disabled = true;
        if (statusEl) {
            statusEl.textContent = 'Mengambil koordinat GPS perangkat saat ini...';
            statusEl.className = 'form-help mt-2';
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
                if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
                if (statusEl) {
                    statusEl.textContent = `Koordinat berhasil diambil (akurasi sekitar ${Math.round(pos.coords.accuracy)} meter).`;
                    statusEl.className = 'form-help mt-2';
                }
                btn.disabled = false;
            },
            (err) => {
                let msg = 'Perangkat tidak dapat membaca lokasi.';
                if (err.code === 1) msg = 'GPS tidak diizinkan oleh browser.';
                if (err.code === 3) msg = 'Permintaan lokasi GPS habis waktu (timeout).';
                if (statusEl) {
                    statusEl.textContent = msg;
                    statusEl.className = 'form-error mt-2';
                }
                btn.disabled = false;
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
        );
    });
});
