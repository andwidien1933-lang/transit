document.addEventListener('DOMContentLoaded', async () => {
    const mapEl = document.getElementById('interactiveMap');
    if (!mapEl || typeof L === 'undefined') return;

    const baseUrl = window.APP_CONFIG?.baseUrl || '';
    const map = L.map('interactiveMap').setView([-6.9147, 107.6098], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors | TRANSUM BANDUNG'
    }).addTo(map);

    const gBatas = L.layerGroup().addTo(map);
    const gKec = L.layerGroup();
    const gAngkot = L.layerGroup().addTo(map);
    const gBus = L.layerGroup().addTo(map);
    const gHalte = L.layerGroup().addTo(map);
    const gTerm = L.layerGroup().addTo(map);

    const highlightKode = new URLSearchParams(window.location.search).get('kode');
    const snapLayers = []; // [{ feature, layer }] untuk di-snap ke jalan di latar belakang

    try {
        const [geoRes, halteRes, termRes] = await Promise.all([
            fetch(`${baseUrl}/api/geojson.php?layer=all`).then(r => r.json()),
            fetch(`${baseUrl}/api/halte.php`).then(r => r.json()),
            fetch(`${baseUrl}/api/terminal.php`).then(r => r.json())
        ]);

        if (geoRes.status === 'success') {
            L.geoJSON(geoRes.data.batas, {
                style: f => ({ color: f.properties.warna || '#0B2447', weight: 2, dashArray: '5,5', fillOpacity: 0.04 }),
                onEachFeature: (f, l) => l.bindPopup(`<strong>${f.properties.nama}</strong> (${f.properties.tipe})`)
            }).addTo(gBatas);

            L.geoJSON(geoRes.data.kecamatan, {
                style: { color: '#475569', weight: 1.2, dashArray: '3,3', fillOpacity: 0.02 },
                onEachFeature: (f, l) => l.bindPopup(`<strong>Kecamatan ${f.properties.kecamatan}</strong><br>${f.properties.wilayah}`)
            }).addTo(gKec);

            L.geoJSON(geoRes.data.angkot, {
                style: f => ({ color: '#1D4ED8', weight: highlightKode === f.properties.geojson_kode ? 7 : 4, opacity: (!highlightKode || highlightKode === f.properties.geojson_kode) ? 0.9 : 0.25 }),
                onEachFeature: (f, l) => {
                    snapLayers.push({ feature: f, layer: l });
                    l.bindPopup(`<strong>ANGKOT ${f.properties.kode_trayek || f.properties.kode}</strong><br>${f.properties.nama_trayek || f.properties.nama}<br><small>${f.properties.lintas_wilayah || 'Bandung Raya'}</small>`);
                    if (highlightKode === f.properties.geojson_kode) { map.fitBounds(l.getBounds(), { padding: [40, 40] }); l.openPopup(); }
                }
            }).addTo(gAngkot);

            L.geoJSON(geoRes.data.bus, {
                style: f => ({ color: '#DC2626', weight: highlightKode === f.properties.geojson_kode ? 7 : 4, opacity: (!highlightKode || highlightKode === f.properties.geojson_kode) ? 0.9 : 0.25 }),
                onEachFeature: (f, l) => {
                    snapLayers.push({ feature: f, layer: l });
                    l.bindPopup(`<strong>BUS ${f.properties.kode_koridor || f.properties.kode}</strong><br>${f.properties.nama_koridor || f.properties.nama}<br><small>${f.properties.lintas_wilayah || 'Bandung Raya'}</small>`);
                    if (highlightKode === f.properties.geojson_kode) { map.fitBounds(l.getBounds(), { padding: [40, 40] }); l.openPopup(); }
                }
            }).addTo(gBus);
        }

        if (halteRes.status === 'success') {
            halteRes.data.forEach(h => {
                const isTr = parseInt(h.is_titik_transit, 10) === 1;
                L.circleMarker([+h.latitude, +h.longitude], { radius: isTr ? 7 : 5, color: isTr ? '#059669' : '#1D4ED8', fillColor: '#FFFFFF', fillOpacity: 1, weight: 2 })
                 .bindPopup(`<strong>${h.nama_halte}</strong><br>${h.wilayah} — Kec. ${h.kecamatan}`).addTo(gHalte);
            });
        }

        if (termRes.status === 'success') {
            termRes.data.forEach(t => {
                L.circleMarker([+t.latitude, +t.longitude], { radius: 8, color: '#FFFFFF', fillColor: '#0B2447', fillOpacity: 1, weight: 2 })
                 .bindPopup(`<strong>${t.nama_terminal}</strong><br>${t.wilayah} — Kec. ${t.kecamatan}`).addTo(gTerm);
            });
        }
    } catch (e) { console.error(e); }

    // Ubah garis rute mengikuti jalan di latar belakang (tampilan & popup tetap sama)
    if (window.RoadSnap) {
        (async () => {
            for (const { feature, layer } of snapLayers) {
                const snapped = await window.RoadSnap.snapFeature(feature);
                const lvl = snapped.geometry.type === 'MultiLineString' ? 1 : 0;
                layer.setLatLngs(L.GeoJSON.coordsToLatLngs(snapped.geometry.coordinates, lvl));
            }
        })();
    }

    const bind = (id, layer) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', () => el.checked ? map.addLayer(layer) : map.removeLayer(layer));
    };
    bind('layerAngkot', gAngkot);
    bind('layerBus', gBus);
    bind('layerHalte', gHalte);
    bind('layerTerminal', gTerm);
    bind('layerBatas', gBatas);
    bind('layerKecamatan', gKec);

    const btnPetaGps = document.getElementById('btnPetaGps');
    if (btnPetaGps) {
        btnPetaGps.addEventListener('click', () => {
            if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
            navigator.geolocation.getCurrentPosition(pos => {
                const { latitude, longitude, accuracy } = pos.coords;
                L.marker([latitude, longitude]).addTo(map).bindPopup(`<strong>Lokasi GPS Anda</strong><br>Akurasi: ±${Math.round(accuracy)} m`).openPopup();
                map.setView([latitude, longitude], 14);
            }, () => alert('Izin lokasi GPS ditolak pengguna.'));
        });
    }
});
