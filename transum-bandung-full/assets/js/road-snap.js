/**
 * road-snap.js
 * Membuat garis rute GeoJSON mengikuti jalan sebenarnya (bukan garis lurus
 * antar halte) dengan layanan routing OSRM. Hasil disimpan di localStorage
 * sehingga permintaan ke OSRM hanya terjadi sekali per rute.
 *
 *   const fitur = await RoadSnap.snapFeature(feature);
 */
window.RoadSnap = (() => {
    const OSRM_URL   = 'https://router.project-osrm.org/route/v1/driving/';
    const CACHE_KEY  = 'roadsnap:v2:';
    const CHUNK_SIZE = 25;     // waypoint per permintaan
    const DELAY_MS   = 250;    // jeda antar permintaan (sopan terhadap server publik)
    const TIMEOUT_MS = 12000;

    const pending = new Map(); // permintaan yang sedang berjalan, agar tidak dobel

    const sleep = ms => new Promise(r => setTimeout(r, ms));
    const round = n => Math.round(n * 1e5) / 1e5;

    function cacheGet(key) {
        try { const v = localStorage.getItem(CACHE_KEY + key); return v ? JSON.parse(v) : null; }
        catch (e) { return null; }
    }
    function cacheSet(key, val) {
        try { localStorage.setItem(CACHE_KEY + key, JSON.stringify(val)); } catch (e) { /* abaikan */ }
    }

    async function fetchChunk(chunk) {
        const path = chunk.map(c => `${(+c[0]).toFixed(6)},${(+c[1]).toFixed(6)}`).join(';');
        const url  = `${OSRM_URL}${path}?overview=full&geometries=geojson&continue_straight=true`;
        const ctrl = new AbortController();
        const timer = setTimeout(() => ctrl.abort(), TIMEOUT_MS);
        try {
            const res  = await fetch(url, { signal: ctrl.signal });
            const data = await res.json();
            if (data.code === 'Ok' && data.routes && data.routes[0]) {
                return data.routes[0].geometry.coordinates.map(c => [round(c[0]), round(c[1])]);
            }
        } catch (e) { /* jatuh ke null */ }
        finally { clearTimeout(timer); }
        return null;
    }

    // Snap satu garis [[lng,lat],...]. Mengembalikan { coords, ok }.
    async function snapLine(coords) {
        if (!coords || coords.length < 2) return { coords, ok: true };
        const out = [];
        let ok = true;
        for (let i = 0; i < coords.length - 1; i += CHUNK_SIZE - 1) {
            const chunk = coords.slice(i, i + CHUNK_SIZE);
            if (chunk.length < 2) break;
            let part = await fetchChunk(chunk);
            if (!part) { ok = false; part = chunk.slice(); } // gagal: pakai garis asli potongan ini
            if (out.length) part.shift();                     // hindari titik ganda di sambungan
            out.push(...part);
            await sleep(DELAY_MS);
        }
        return { coords: out, ok };
    }

    async function doSnapFeature(feature, key) {
        const g = feature.geometry;
        let newGeom, ok = true;
        if (g.type === 'LineString') {
            const r = await snapLine(g.coordinates);
            newGeom = { type: 'LineString', coordinates: r.coords }; ok = r.ok;
        } else {
            const lines = [];
            for (const line of g.coordinates) {
                const r = await snapLine(line);
                lines.push(r.coords); ok = ok && r.ok;
            }
            newGeom = { type: 'MultiLineString', coordinates: lines };
        }
        if (ok && key) cacheSet(key, newGeom); // jangan simpan hasil yang gagal sebagian
        return { ...feature, geometry: newGeom };
    }

    // Mengembalikan feature baru dengan geometri mengikuti jalan.
    // Jika OSRM tidak bisa dihubungi, mengembalikan garis asli (tidak error).
    function snapFeature(feature) {
        const g = feature && feature.geometry;
        if (!g || (g.type !== 'LineString' && g.type !== 'MultiLineString')) return Promise.resolve(feature);

        const kode = (feature.properties && feature.properties.geojson_kode) || '';
        const key  = kode ? `${kode}:${g.type}:${JSON.stringify(g.coordinates).length}` : '';

        const cached = key ? cacheGet(key) : null;
        if (cached) return Promise.resolve({ ...feature, geometry: cached });

        if (key && pending.has(key)) return pending.get(key).then(f => ({ ...feature, geometry: f.geometry }));

        const p = doSnapFeature(feature, key);
        if (key) { pending.set(key, p); p.finally(() => pending.delete(key)); }
        return p;
    }

    return { snapFeature };
})();
