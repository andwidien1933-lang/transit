<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$halteList = $pdo->query("SELECT id, nama_halte, wilayah, latitude, longitude FROM halte ORDER BY nama_halte ASC")->fetchAll();

$pageTitle = 'Cari Rekomendasi Rute — TRANSUM BANDUNG';
$activePage = 'cari-rute';
$loadLeaflet = true;
$extraScript = 'gps-routing.js';
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1><i class="ph-bold ph-navigation-arrow"></i> Sistem Rekomendasi Transportasi Cerdas</h1>
        <p>Perencanaan perjalanan berbasis GPS pengguna dan graph-based routing lintas wilayah Bandung Raya.</p>
    </div>
</div>

<div class="container">
    <div class="dashboard-main" style="padding-top:0;">
        <div>
            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-bold ph-sliders"></i> Parameter Perjalanan</h3>
                    <span id="gpsStatusBadge" class="gps-status-pill"><i class="ph-fill ph-navigation-arrow"></i> GPS Siap</span>
                </div>
                <form id="smartRouteForm">
                    <div class="gps-input-row">
                        <div class="input-box-styled">
                            <i class="ph-fill ph-map-pin" style="color:var(--angkot-blue); font-size:1.2rem;"></i>
                            <div style="width:100%;">
                                <small style="display:block;font-size:0.7rem;color:var(--text-muted);font-weight:700;">LOKASI AWAL (GPS atau Manual)</small>
                                <select id="selectAsal" name="asal_halte">
                                    <option value="GPS_ACTIVE" id="optGpsPos" hidden>Posisi GPS Saya</option>
                                    <option value="12" selected>Sarijadi, Kota Bandung</option>
                                    <?php foreach ($halteList as $h): ?>
                                        <option value="<?= (int)$h['id'] ?>" data-lat="<?= e($h['latitude']) ?>" data-lng="<?= e($h['longitude']) ?>"><?= e($h['nama_halte']) ?> (<?= e($h['wilayah']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" id="btnUseGps" class="btn btn-navy"><i class="ph-bold ph-crosshair"></i> Gunakan Lokasi Saya</button>
                    </div>

                    <div style="display:flex; justify-content:space-between; margin-bottom:12px; font-size:0.78rem; color:var(--text-secondary);">
                        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                            <input type="checkbox" id="toggleWatchGps"> Mode Pelacakan Live (<code>watchPosition</code>)
                        </label>
                        <span id="gpsAccuracyText">Akurasi: -</span>
                    </div>

                    <div class="gps-input-row">
                        <div class="input-box-styled">
                            <i class="ph-fill ph-map-pin" style="color:var(--bus-red); font-size:1.2rem;"></i>
                            <div style="width:100%;">
                                <small style="display:block;font-size:0.7rem;color:var(--text-muted);font-weight:700;">LOKASI TUJUAN (Nama Tempat / Titik Peta)</small>
                                <select id="selectTujuan" name="tujuan_halte">
                                    <option value="MAP_POINT" id="optMapDest" hidden>Titik Dipilih pada Peta</option>
                                    <?php foreach ($halteList as $h): ?>
                                        <option value="<?= (int)$h['id'] ?>" <?= (int)$h['id'] === 1 ? 'selected' : '' ?> data-lat="<?= e($h['latitude']) ?>" data-lng="<?= e($h['longitude']) ?>"><?= e($h['nama_halte']) ?> (<?= e($h['wilayah']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" id="btnPickOnMap" class="btn btn-outline"><i class="ph-bold ph-map-pin-plus"></i> Pilih Titik di Peta</button>
                    </div>

                    <button type="submit" class="btn btn-red btn-block" style="padding:12px;"><i class="ph-bold ph-magnifying-glass"></i> CARI REKOMENDASI TRANSPORTASI</button>
                </form>
            </div>

            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-fill ph-star" style="color:#F59E0B;"></i> Alternatif Rekomendasi</h3>
                    <select id="sortRekomendasi" class="form-control" style="padding:5px 10px; font-size:0.78rem; width:auto;">
                        <option value="tercepat">Urutkan: Tercepat</option>
                        <option value="termurah">Urutkan: Termurah</option>
                        <option value="transit">Urutkan: Paling Sedikit Transit</option>
                        <option value="jalan">Urutkan: Jalan Kaki Terpendek</option>
                    </select>
                </div>
                <div id="rekomendasiContainer"></div>
            </div>
        </div>

        <div>
            <div class="panel-card">
                <div class="panel-title">
                    <h3><i class="ph-bold ph-map-trifold"></i> Visualisasi Jalur, GPS & Transit</h3>
                    <div class="map-legend-inline">
                        <span><i class="dot-leg" style="background:var(--angkot-blue);"></i>Angkot</span>
                        <span><i class="dot-leg" style="background:var(--bus-red);"></i>Bus</span>
                        <span><i class="dot-leg" style="background:#059669;"></i>Transit</span>
                    </div>
                </div>
                <div id="dashboardMap" class="dashboard-map-box" style="height:520px;"></div>
                <div style="display:flex; justify-content:space-between; margin-top:10px; font-size:0.78rem; color:var(--text-secondary);">
                    <span id="mapModeHint">Klik tombol <strong>Pilih Titik di Peta</strong> lalu klik lokasi tujuan di peta.</span>
                    <div>
                        <label><input type="checkbox" id="chkBatasWilayah" checked> Batas Kota/Kab</label>
                        <label style="margin-left:8px;"><input type="checkbox" id="chkKecamatan"> Kecamatan</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="routeDetailModal">
    <div class="modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid var(--border);">
            <h3 id="routeModalTitle" style="color:var(--navy);">Detail Rute Rekomendasi</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('routeDetailModal').classList.remove('show')"><i class="ph-bold ph-x"></i></button>
        </div>
        <div id="routeModalBody"></div>
    </div>
</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
