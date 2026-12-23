document.addEventListener('DOMContentLoaded', async () => {
    const mapEl = document.getElementById('dashboardMap');
    if (!mapEl || typeof L === 'undefined') return;

    const baseUrl = window.APP_CONFIG?.baseUrl || '';
    const map = L.map('dashboardMap').setView([-6.9050, 107.6050], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors | TRANSUM BANDUNG'
    }).addTo(map);

    const batasLayer = L.layerGroup().addTo(map);
    const kecLayer = L.layerGroup();
    const baseRoutesLayer = L.layerGroup().addTo(map);
    const activeRouteLayer = L.layerGroup().addTo(map);
    const markersLayer = L.layerGroup().addTo(map);

    let geoCache = { angkot: null, bus: null };
    let userGpsCoord = null;
    let userGpsMarker = null;
    let userAccuracyCircle = null;
    let watchId = null;
    let pickMapMode = false;
    let customDestCoord = null;
    let destMarker = null;
    let lastRecommendations = [];
    let drawToken = 0; // agar hasil snap lama tidak menimpa klik yang baru
    const snapFeature = window.RoadSnap ? f => window.RoadSnap.snapFeature(f) : async f => f;
    const snapLayers = []; // [{ feature, layer }] untuk garis dasar

    // Muat batas wilayah & jaringan dasar
    try {
        const [geoRes, halteRes] = await Promise.all([
            fetch(`${baseUrl}/api/geojson.php?layer=all`).then(r => r.json()),
            fetch(`${baseUrl}/api/halte.php`).then(r => r.json())
        ]);
        if (geoRes.status === 'success') {
            geoCache.angkot = geoRes.data.angkot;
            geoCache.bus = geoRes.data.bus;
            L.geoJSON(geoRes.data.batas, {
                style: f => ({ color: f.properties.warna || '#0B2447', weight: 2, dashArray: '5,5', fillOpacity: 0.04 }),
                onEachFeature: (f, l) => l.bindTooltip(f.properties.nama, { permanent: false, direction: 'center' })
            }).addTo(batasLayer);

            L.geoJSON(geoRes.data.kecamatan, {
                style: { color: '#475569', weight: 1.2, dashArray: '3,3', fillOpacity: 0.02 },
                onEachFeature: (f, l) => l.bindPopup(`<strong>Kec. ${f.properties.kecamatan}</strong><br>${f.properties.wilayah}`)
            }).addTo(kecLayer);

            L.geoJSON(geoCache.angkot, { style: { color: '#1D4ED8', weight: 3, opacity: 0.35 }, onEachFeature: (f, l) => snapLayers.push({ feature: f, layer: l }) }).addTo(baseRoutesLayer);
            L.geoJSON(geoCache.bus, { style: { color: '#DC2626', weight: 3.5, opacity: 0.35 }, onEachFeature: (f, l) => snapLayers.push({ feature: f, layer: l }) }).addTo(baseRoutesLayer);
        }
        if (halteRes.status === 'success') {
            halteRes.data.forEach(h => {
                const isTransit = parseInt(h.is_titik_transit, 10) === 1;
                L.circleMarker([+h.latitude, +h.longitude], {
                    radius: isTransit ? 7 : 5,
                    color: isTransit ? '#059669' : '#0B2447',
                    weight: 2,
                    fillColor: '#FFFFFF',
                    fillOpacity: 1
                }).bindPopup(`<strong>${h.nama_halte}</strong><br>${h.wilayah} (${isTransit ? 'Simpul Transit' : 'Halte'})`).addTo(markersLayer);
            });
        }
    } catch (e) { console.error('Gagal memuat peta:', e); }

    // Garis dasar diubah mengikuti jalan di latar belakang (tampilan tetap sama)
    (async () => {
        for (const { feature, layer } of snapLayers) {
            const snapped = await snapFeature(feature);
            const lvl = snapped.geometry.type === 'MultiLineString' ? 1 : 0;
            layer.setLatLngs(L.GeoJSON.coordsToLatLngs(snapped.geometry.coordinates, lvl));
        }
    })();

    // Toggle batas administratif & kecamatan
    const chkBatas = document.getElementById('chkBatasWilayah');
    const chkKec = document.getElementById('chkKecamatan');
    if (chkBatas) chkBatas.addEventListener('change', () => chkBatas.checked ? map.addLayer(batasLayer) : map.removeLayer(batasLayer));
    if (chkKec) chkKec.addEventListener('change', () => chkKec.checked ? map.addLayer(kecLayer) : map.removeLayer(kecLayer));

    // ================= LIVE LOCATION GPS (GEOLOCATION API) =================
    const btnUseGps = document.getElementById('btnUseGps');
    const toggleWatchGps = document.getElementById('toggleWatchGps');
    const gpsStatusBadge = document.getElementById('gpsStatusBadge');
    const gpsAccuracyText = document.getElementById('gpsAccuracyText');
    const selectAsal = document.getElementById('selectAsal');
    const optGpsPos = document.getElementById('optGpsPos');

    function updateUserGpsPosition(pos) {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        const acc = Math.round(pos.coords.accuracy || 0);
        userGpsCoord = { lat, lng, acc };

        gpsStatusBadge.className = 'gps-status-pill active';
        gpsStatusBadge.innerHTML = '<i class="ph-fill ph-check-circle"></i> GPS Aktif';
        gpsAccuracyText.textContent = `Akurasi: ±${acc} m`;

        optGpsPos.hidden = false;
        optGpsPos.textContent = `Posisi GPS Saya (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
        selectAsal.value = 'GPS_ACTIVE';

        if (userGpsMarker) map.removeLayer(userGpsMarker);
        if (userAccuracyCircle) map.removeLayer(userAccuracyCircle);

        userGpsMarker = L.marker([lat, lng]).addTo(map)
            .bindPopup(`<strong>Lokasi Anda (GPS)</strong><br>Lat: ${lat.toFixed(5)}, Lng: ${lng.toFixed(5)}<br>Akurasi: ±${acc} m`).openPopup();
        if (acc > 0 && acc < 1000) {
            userAccuracyCircle = L.circle([lat, lng], { radius: acc, color: '#1D4ED8', fillOpacity: 0.12 }).addTo(map);
        }
        map.setView([lat, lng], 14);
        jalankanPencarian();
    }

    function handleGpsError(err) {
        gpsStatusBadge.className = 'gps-status-pill error';
        gpsStatusBadge.innerHTML = '<i class="ph-fill ph-warning-circle"></i> Izin GPS Ditolak';
        alert('Akses lokasi GPS ditolak atau tidak tersedia pada perangkat Anda. Silakan pilih lokasi awal secara manual pada daftar.');
    }

    if (btnUseGps) {
        btnUseGps.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung Geolocation API.');
                return;
            }
            gpsStatusBadge.innerHTML = 'Mencari sinyal GPS...';
            navigator.geolocation.getCurrentPosition(updateUserGpsPosition, handleGpsError, { enableHighAccuracy: true, timeout: 10000 });
        });
    }

    if (toggleWatchGps) {
        toggleWatchGps.addEventListener('change', () => {
            if (toggleWatchGps.checked) {
                if (!navigator.geolocation) return;
                watchId = navigator.geolocation.watchPosition(updateUserGpsPosition, handleGpsError, { enableHighAccuracy: true });
            } else if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
        });
    }

    // ================= PILIH TUJUAN PADA PETA =================
    const btnPickOnMap = document.getElementById('btnPickOnMap');
    const selectTujuan = document.getElementById('selectTujuan');
    const optMapDest = document.getElementById('optMapDest');
    const mapModeHint = document.getElementById('mapModeHint');

    if (btnPickOnMap) {
        btnPickOnMap.addEventListener('click', () => {
            pickMapMode = !pickMapMode;
            btnPickOnMap.classList.toggle('btn-navy', pickMapMode);
            btnPickOnMap.classList.toggle('btn-outline', !pickMapMode);
            mapModeHint.innerHTML = pickMapMode
                ? '<strong style="color:#DC2626;">Mode Pilih Tujuan Aktif:</strong> Silakan klik titik tujuan langsung di dalam peta!'
                : 'Klik tombol <strong>Pilih di Peta</strong> untuk menandai tujuan langsung di peta.';
        });
    }

    map.on('click', (e) => {
        if (!pickMapMode) return;
        const { lat, lng } = e.latlng;
        customDestCoord = { lat, lng };
        optMapDest.hidden = false;
        optMapDest.textContent = `Titik Peta (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
        selectTujuan.value = 'MAP_POINT';

        if (destMarker) map.removeLayer(destMarker);
        destMarker = L.marker([lat, lng]).addTo(map).bindPopup(`<strong>Tujuan Dipilih di Peta</strong><br>${lat.toFixed(5)}, ${lng.toFixed(5)}`).openPopup();

        pickMapMode = false;
        btnPickOnMap.classList.remove('btn-navy');
        btnPickOnMap.classList.add('btn-outline');
        mapModeHint.textContent = 'Titik tujuan peta berhasil dipilih.';
        jalankanPencarian();
    });

    // ================= PENCARIAN & RENDER REKOMENDASI =================
    const form = document.getElementById('smartRouteForm');
    const sortSelect = document.getElementById('sortRekomendasi');
    const recContainer = document.getElementById('rekomendasiContainer');

    async function jalankanPencarian() {
        const params = new URLSearchParams();
        if (selectAsal.value === 'GPS_ACTIVE' && userGpsCoord) {
            params.set('asal_mode', 'gps');
            params.set('asal_lat', userGpsCoord.lat);
            params.set('asal_lng', userGpsCoord.lng);
        } else {
            params.set('asal_mode', 'halte');
            params.set('asal_halte', selectAsal.value);
        }

        if (selectTujuan.value === 'MAP_POINT' && customDestCoord) {
            params.set('tujuan_mode', 'map');
            params.set('tujuan_lat', customDestCoord.lat);
            params.set('tujuan_lng', customDestCoord.lng);
            params.set('tujuan_nama', 'Titik Peta Bandung Raya');
        } else {
            params.set('tujuan_mode', 'halte');
            params.set('tujuan_halte', selectTujuan.value);
        }

        params.set('sort', sortSelect ? sortSelect.value : 'tercepat');
        recContainer.innerHTML = '<p style="text-align:center;padding:20px;color:#64748B;">Menghitung graph-based routing & validasi jaringan...</p>';

        try {
            const res = await fetch(`${baseUrl}/api/rekomendasi-rute.php?${params.toString()}`);
            const json = await res.json();
            if (json.status !== 'success') {
                recContainer.innerHTML = `<div style="padding:18px;background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;color:#92400E;font-size:0.86rem;"><strong>Validasi Rute:</strong> ${json.message}</div>`;
                return;
            }
            lastRecommendations = json.data;
            renderKartuRekomendasi(json);
        } catch (err) {
            recContainer.innerHTML = '<p style="color:#DC2626;text-align:center;">Gagal terhubung ke layanan rekomendasi rute.</p>';
        }
    }

    function renderKartuRekomendasi(json) {
        let html = '<div class="rec-grid-3">';
        json.data.forEach((rec, index) => {
            const katKey = (rec.kategori_key || '').toLowerCase();
            const thumb = katKey === 'angkot'
                ? `${baseUrl}/assets/images/angkot/dokumentasi-angkot.jpg?v=16`
                : (katKey === 'bus'
                    ? `${baseUrl}/assets/images/bus/dokumentasi-bus.jpg?v=16`
                    : `${baseUrl}/assets/images/kombinasi/angkot-bus-kombinasi.png?v=16`);
            const iconClass = rec.kategori_key === 'angkot' ? 'ph-van' : 'ph-bus';
            const transitInfo = rec.jumlah_transit > 0
                ? `<div style="color:#059669;font-weight:700;">Transit: ${rec.titik_transit.map(t => t.nama).join(', ')}</div>`
                : '';

            html += `
            <div class="rec-card">
                <div class="rec-card-thumb">
                    <img src="${thumb}" alt="${rec.kategori_label}" style="cursor:zoom-in;" title="Klik untuk memperbesar gambar" onclick="event.stopPropagation(); bukaLightbox(this.src, this.alt)">
                    <span class="rec-mode-tag ${rec.kategori_key}"><i class="ph-bold ${iconClass}"></i> ${rec.kategori_label}</span>
                    <span class="rec-verified-pill"><i class="ph-fill ph-seal-check"></i> Terverifikasi</span>
                </div>
                <div class="rec-card-body">
                    <h4>${rec.ringkasan_kode}</h4>
                    <div class="rec-stops-mini">
                        <div>Naik di: <strong>${rec.naik_pertama}</strong></div>
                        ${transitInfo}
                        <div>Turun di: <strong>${rec.turun_terakhir}</strong></div>
                    </div>
                    <div class="rec-metrics">
                        <span><i class="ph ph-clock"></i> ± ${rec.estimasi_durasi_menit} mnt</span>
                        <span><i class="ph ph-person-simple-walk"></i> ± ${rec.jarak_jalan_kaki_m} m</span>
                        <span><i class="ph ph-money"></i> ${rec.estimasi_biaya_label}</span>
                    </div>
                    <div class="rec-actions">
                        <button type="button" class="btn btn-outline btn-sm" onclick="window.tampilkanDetailRekomendasi(${index})"><i class="ph ph-list-bullets"></i> Lihat Detail</button>
                        <button type="button" class="btn btn-blue btn-sm" onclick="window.gambarRekomendasiDiPeta(${index})"><i class="ph ph-map-pin"></i> Lihat di Peta</button>
                    </div>
                </div>
            </div>`;
        });
        html += '</div>';
        recContainer.innerHTML = html;

        // Otomatis tampilkan alternatif pertama pada peta
        if (json.data.length > 0) window.gambarRekomendasiDiPeta(0, json.asal, json.tujuan);
    }

    window.tampilkanDetailRekomendasi = function(idx) {
        const rec = lastRecommendations[idx];
        if (!rec) return;
        const modal = document.getElementById('routeDetailModal');
        document.getElementById('routeModalTitle').textContent = `${rec.kategori_label} — ${rec.ringkasan_kode}`;

        const segHtml = rec.segmen_perjalanan.map((s, i) => `
            <div style="padding:12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;margin-bottom:10px;">
                <span class="badge ${s.moda === 'Angkot' ? 'badge-angkot' : 'badge-bus'}">Tahap ${i + 1}: ${s.moda} (${s.kode})</span>
                <strong style="display:block;margin-top:5px;color:#0B2447;">${s.nama_layanan}</strong>
                <div style="font-size:0.83rem;color:#475569;margin-top:4px;">
                    Naik di: <strong>${s.naik_di}</strong> → Turun di: <strong>${s.turun_di}</strong><br>
                    Tarif: ${s.tarif_ket} | Operasional: ${s.jam_op}
                </div>
            </div>
        `).join('');

        document.getElementById('routeModalBody').innerHTML = `
            <p style="margin-bottom:10px;"><span class="badge badge-verified"><i class="ph-fill ph-seal-check"></i> Status Data: ${rec.status_verifikasi}</span></p>
            <p style="font-size:0.86rem;margin-bottom:10px;"><strong>Urutan Titik Perjalanan:</strong> ${rec.urutan_titik.join(' → ')}</p>
            <p style="font-size:0.86rem;margin-bottom:12px;"><strong>Jalan Kaki Awal:</strong> ${rec.jalan_awal_m} m | <strong>Jalan Kaki Akhir:</strong> ${rec.jalan_akhir_m} m | <strong>Total Durasi:</strong> ±${rec.estimasi_durasi_menit} menit</p>
            ${segHtml}
        `;
        modal.classList.add('show');
    };

    window.gambarRekomendasiDiPeta = async function(idx, asalInfo = null, tujuanInfo = null) {
        const rec = lastRecommendations[idx];
        if (!rec) return;
        const token = ++drawToken;
        activeRouteLayer.clearLayers();
        const boundsGroup = L.featureGroup();

        // Gambar polyline koridor terpilih (mengikuti jalan)
        const gambarKoridor = async (fc, warna) => {
            if (!fc || !fc.features) return;
            const fitur = fc.features.filter(f => rec.geojson_codes.includes(f.properties.geojson_kode));
            for (const f of fitur) {
                const snapped = await snapFeature(f);
                if (token !== drawToken) return;
                L.geoJSON(snapped, { style: { color: warna, weight: 6, opacity: 0.95 } })
                    .addTo(activeRouteLayer).eachLayer(l => boundsGroup.addLayer(l));
            }
        };
        await gambarKoridor(geoCache.angkot, '#1D4ED8');
        await gambarKoridor(geoCache.bus, '#DC2626');
        if (token !== drawToken) return;

        // Tandai titik naik, transit, dan turun
        rec.segmen_perjalanan.forEach(seg => {
            const mNaik = L.circleMarker(seg.naik_coord, { radius: 8, color: '#1D4ED8', fillColor: '#FFFFFF', fillOpacity: 1, weight: 3 })
                .bindPopup(`<strong>Titik Naik (${seg.kode})</strong><br>${seg.naik_di}`).addTo(activeRouteLayer);
            const mTurun = L.circleMarker(seg.turun_coord, { radius: 8, color: '#DC2626', fillColor: '#FFFFFF', fillOpacity: 1, weight: 3 })
                .bindPopup(`<strong>Titik Turun (${seg.kode})</strong><br>${seg.turun_di}`).addTo(activeRouteLayer);
            boundsGroup.addLayer(mNaik);
            boundsGroup.addLayer(mTurun);
        });

        rec.titik_transit.forEach(tr => {
            const mTr = L.circleMarker([tr.lat, tr.lng], { radius: 10, color: '#FFFFFF', fillColor: '#059669', fillOpacity: 1, weight: 3 })
                .bindPopup(`<strong>Simpul Transit</strong><br>${tr.nama}`).addTo(activeRouteLayer);
            boundsGroup.addLayer(mTr);
        });

        if (userGpsMarker) boundsGroup.addLayer(userGpsMarker);
        if (destMarker) boundsGroup.addLayer(destMarker);

        if (boundsGroup.getLayers().length > 0) {
            map.fitBounds(boundsGroup.getBounds(), { padding: [35, 35] });
        }
    };

    if (form) {
        form.addEventListener('submit', e => { e.preventDefault(); jalankanPencarian(); });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', jalankanPencarian);
    }

    // Jalankan pencarian awal otomatis saat halaman dibuka
    jalankanPencarian();
});
