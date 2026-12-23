<?php
require_once __DIR__ . '/config/database.php';

$pdo = getDBConnection();
$halteList = $pdo->query("SELECT id, nama_halte, wilayah, latitude, longitude FROM halte ORDER BY nama_halte ASC")->fetchAll();
$galeriPreview = $pdo->query("SELECT * FROM foto_transportasi ORDER BY id ASC LIMIT 4")->fetchAll();

$bannerExists = file_exists(__DIR__ . '/assets/images/bandung-juara-bg.jpg');

$pageTitle = 'TRANSUM BANDUNG — Sistem Informasi Transportasi Umum Bandung Raya';
$activePage = 'beranda';
$loadLeaflet = true;
$extraScript = 'gps-routing.js';
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<div class="container">
    <main class="dashboard-main">
        <!-- KOLOM KIRI: BANNER + PENCARIAN GPS + REKOMENDASI -->
        <div>
            <div class="hero-banner-card <?= $bannerExists ? 'has-bg' : '' ?>" style="<?= $bannerExists ? "background-image: linear-gradient(95deg, rgba(11,36,71,0.94) 38%, rgba(15,61,122,0.68) 68%, rgba(11,36,71,0.18) 100%), url('" . BASE_URL . "/assets/images/bandung-juara-bg.jpg?v=21');" : '' ?>">
                <div class="hero-banner-overlay">
                    <div class="hero-pill-badge"><i class="ph-fill ph-seal-check"></i> Data Jaringan & Tarif Bandung Raya Terverifikasi</div>
                    <h1>Transportasi Umum Lebih Mudah di Bandung Raya</h1>
                    <p>Cari rute berdasarkan lokasi GPS Anda, dapatkan rekomendasi Angkot, Bus, maupun kombinasi multimoda lintas wilayah Bandung Raya.</p>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-title">
                    <h2><i class="ph-bold ph-magnifying-glass"></i> Cari Perjalanan</h2>
                    <span id="gpsStatusBadge" class="gps-status-pill"><i class="ph-fill ph-navigation-arrow"></i> GPS Siap</span>
                </div>

                <form id="smartRouteForm">
                    <!-- LOKASI AWAL -->
                    <div class="gps-input-row">
                        <div class="input-box-styled">
                            <i class="ph-fill ph-map-pin" style="color:var(--angkot-blue); font-size:1.2rem;"></i>
                            <div style="width:100%;">
                                <small style="display:block;font-size:0.7rem;color:var(--text-muted);font-weight:700;">Lokasi Anda (GPS / Manual)</small>
                                <select id="selectAsal" name="asal_halte">
                                    <option value="GPS_ACTIVE" id="optGpsPos" hidden>Posisi GPS Saya (Menunggu koordinat...)</option>
                                    <option value="12" selected>Halte Sarijadi (Jl. Sarijadi Raya) — Kota Bandung</option>
                                    <?php foreach ($halteList as $h): ?>
                                        <option value="<?= (int)$h['id'] ?>" data-lat="<?= e($h['latitude']) ?>" data-lng="<?= e($h['longitude']) ?>"><?= e($h['nama_halte']) ?> — <?= e($h['wilayah']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" id="btnUseGps" class="btn btn-navy"><i class="ph-bold ph-crosshair"></i> Gunakan Lokasi Saya</button>
                    </div>

                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; font-size:0.78rem; color:var(--text-secondary);">
                        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                            <input type="checkbox" id="toggleWatchGps"> Aktifkan Pelacakan Live (<code>watchPosition</code>)
                        </label>
                        <span id="gpsAccuracyText">Akurasi: -</span>
                    </div>

                    <!-- LOKASI TUJUAN -->
                    <div class="gps-input-row">
                        <div class="input-box-styled">
                            <i class="ph-fill ph-map-pin" style="color:var(--bus-red); font-size:1.2rem;"></i>
                            <div style="width:100%;">
                                <small style="display:block;font-size:0.7rem;color:var(--text-muted);font-weight:700;">Tujuan Perjalanan (Pilih Daftar atau Klik Peta)</small>
                                <select id="selectTujuan" name="tujuan_halte">
                                    <option value="MAP_POINT" id="optMapDest" hidden>Titik Dipilih pada Peta</option>
                                    <?php foreach ($halteList as $h): ?>
                                        <option value="<?= (int)$h['id'] ?>" <?= (int)$h['id'] === 1 ? 'selected' : '' ?> data-lat="<?= e($h['latitude']) ?>" data-lng="<?= e($h['longitude']) ?>"><?= e($h['nama_halte']) ?> — <?= e($h['wilayah']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" id="btnPickOnMap" class="btn btn-outline" title="Klik titik tujuan langsung pada peta"><i class="ph-bold ph-map-pin-plus"></i> Pilih di Peta</button>
                    </div>

                    <button type="submit" class="btn btn-red btn-block" style="padding:12px; font-size:0.92rem;">
                        <i class="ph-bold ph-magnifying-glass"></i> CARI REKOMENDASI TRANSPORTASI
                    </button>
                </form>
            </div>

            <!-- HASIL REKOMENDASI RUTE -->
            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-fill ph-star" style="color:#F59E0B;"></i> Rekomendasi Rute Terbaik</h3>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <label for="sortRekomendasi" style="font-size:0.76rem; font-weight:700; color:var(--text-muted);">Urutkan:</label>
                        <select id="sortRekomendasi" class="form-control" style="padding:5px 10px; font-size:0.78rem; width:auto;">
                            <option value="tercepat">Tercepat</option>
                            <option value="termurah">Termurah</option>
                            <option value="transit">Paling Sedikit Transit</option>
                            <option value="jalan">Jalan Kaki Terpendek</option>
                        </select>
                    </div>
                </div>

                <div id="rekomendasiContainer">
                    <p style="font-size:0.85rem; color:var(--text-muted); text-align:center; padding:18px;">Memuat rekomendasi rute awal...</p>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: PETA BANDUNG RAYA + GALERI TRANSPORTASI -->
        <div>
            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-bold ph-map-trifold"></i> Peta Rute Transportasi Bandung Raya</h3>
                    <div class="map-legend-inline">
                        <span><i class="dot-leg" style="background:var(--angkot-blue);"></i>Rute Angkot</span>
                        <span><i class="dot-leg" style="background:var(--bus-red);"></i>Rute Bus</span>
                        <span><i class="dot-leg" style="background:#0B2447;"></i>Halte</span>
                        <span><i class="dot-leg" style="background:#059669;"></i>Transit</span>
                    </div>
                </div>
                <div id="dashboardMap" class="dashboard-map-box"></div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px; font-size:0.76rem; color:var(--text-secondary); flex-wrap:wrap; gap:8px;">
                    <span id="mapModeHint">Klik tombol <strong>Pilih di Peta</strong> untuk menandai tujuan langsung di peta.</span>
                    <div style="display:flex; gap:10px;">
                        <label><input type="checkbox" id="chkBatasWilayah" checked> Batas Kota/Kab</label>
                        <label><input type="checkbox" id="chkKecamatan"> Kecamatan</label>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-bold ph-camera"></i> Galeri Transportasi</h3>
                    <a href="<?= BASE_URL ?>/pages/angkot.php" class="btn btn-navy btn-sm">Lihat Semua <i class="ph-bold ph-arrow-right"></i></a>
                </div>
                <div class="gallery-grid-4">
                    <?php foreach ($galeriPreview as $g): ?>
                    <div class="gallery-mini-card" onclick="bukaLightboxFoto(this)" data-src="<?= BASE_URL ?>/<?= e($g['file_path']) ?>" data-title="<?= e($g['nama_objek']) ?>" data-loc="<?= e($g['lokasi']) ?>" data-desc="<?= e($g['deskripsi']) ?>">
                        <img src="<?= BASE_URL ?>/<?= e($g['file_path']) ?>" alt="<?= e($g['nama_objek']) ?>" class="clickable-img" title="Klik untuk memperbesar" onclick="bukaLightbox(this.src, this.alt)">
                        <div class="g-info">
                            <strong><?= e($g['nama_objek']) ?></strong>
                            <small><?= e($g['lokasi']) ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- MODAL DETAIL REKOMENDASI -->
<div class="modal-backdrop" id="routeDetailModal">
    <div class="modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid var(--border);">
            <h3 id="routeModalTitle" style="color:var(--navy);">Detail Rute Rekomendasi</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('routeDetailModal').classList.remove('show')"><i class="ph-bold ph-x"></i></button>
        </div>
        <div id="routeModalBody"></div>
    </div>
</div>

<!-- MODAL LIGHTBOX GALERI -->
<div class="modal-backdrop" id="galleryLightboxModal" onclick="if(event.target===this)this.classList.remove('show')">
    <div class="modal-box" style="max-width:720px; padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <div>
                <span class="badge badge-verified" style="margin-bottom:4px;"><i class="ph-fill ph-seal-check"></i> Dokumentasi Terverifikasi</span>
                <h3 id="lbTitle" style="color:var(--navy);"></h3>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('galleryLightboxModal').classList.remove('show')"><i class="ph-bold ph-x"></i></button>
        </div>
        <img id="lbImg" src="" alt="" style="width:100%; max-height:420px; object-fit:cover; border-radius:12px; margin-bottom:12px;">
        <p id="lbLoc" style="font-size:0.84rem; font-weight:700; color:var(--navy); margin-bottom:4px;"></p>
        <p id="lbDesc" style="font-size:0.84rem; color:var(--text-secondary);"></p>
    </div>
</div>
<script>
function bukaLightboxFoto(el) {
    document.getElementById('lbImg').src = el.dataset.src;
    document.getElementById('lbTitle').textContent = el.dataset.title;
    document.getElementById('lbLoc').textContent = 'Lokasi: ' + el.dataset.loc;
    document.getElementById('lbDesc').textContent = el.dataset.desc;
    document.getElementById('galleryLightboxModal').classList.add('show');
}
</script>
<?php require_once __DIR__ . '/components/footer.php'; ?>
