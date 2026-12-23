<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$terminals = $pdo->query("SELECT * FROM terminal ORDER BY nama_terminal ASC")->fetchAll();
$haltes = $pdo->query("SELECT * FROM halte ORDER BY nama_halte ASC")->fetchAll();
$fotosSimpul = $pdo->query("SELECT * FROM foto_transportasi WHERE kategori IN ('Halte', 'Terminal') ORDER BY id ASC")->fetchAll();

$pageTitle = 'Halte, Terminal & Galeri — TRANSUM BANDUNG';
$activePage = 'halte';
$loadLeaflet = true;
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1><i class="ph-bold ph-map-pin"></i> Halte, Terminal & Simpul Transit Bandung Raya</h1>
        <p>Koordinat pemberhentian resmi, wilayah kecamatan/kota, dan dokumentasi lokasi.</p>
    </div>
</div>

<div class="container">
    <div class="panel-card">
        <div id="halteMap" class="dashboard-map-box" style="height:360px;"></div>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-buildings"></i> Daftar Terminal Bandung Raya</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Nama Terminal</th><th>Wilayah / Kecamatan</th><th>Alamat</th><th>Koordinat</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($terminals as $t): ?>
                    <tr>
                        <td><strong><?= e($t['nama_terminal']) ?></strong></td>
                        <td><?= e($t['wilayah']) ?> (Kec. <?= e($t['kecamatan']) ?>)</td>
                        <td><?= e($t['alamat']) ?></td>
                        <td><code><?= e($t['latitude']) ?>, <?= e($t['longitude']) ?></code></td>
                        <td><span class="badge <?= badgeClass($t['status_verifikasi']) ?>"><?= e($t['status_verifikasi']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-map-pin"></i> Daftar Halte & Simpul Transit</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Kode</th><th>Nama Halte</th><th>Wilayah / Kecamatan</th><th>Layanan</th><th>Transit</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($haltes as $h): ?>
                    <tr>
                        <td><code><?= e($h['kode_halte']) ?></code></td>
                        <td><strong><?= e($h['nama_halte']) ?></strong></td>
                        <td><?= e($h['wilayah']) ?> (Kec. <?= e($h['kecamatan']) ?>)</td>
                        <td><?= e($h['jenis_layanan']) ?></td>
                        <td><?= (int)$h['is_titik_transit'] === 1 ? '<span class="badge badge-verified">Simpul Transit</span>' : 'Halte Reguler' ?></td>
                        <td><span class="badge <?= badgeClass($h['status_verifikasi']) ?>"><?= e($h['status_verifikasi']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-camera"></i> Galeri Foto Halte & Terminal</h3></div>
        <div class="card-grid">
            <?php foreach ($fotosSimpul as $f): ?>
            <div class="card" style="padding:14px;">
                <img src="<?= BASE_URL ?>/<?= e($f['file_path']) ?>" alt="<?= e($f['nama_objek']) ?>" style="width:100%; height:170px; object-fit:cover; border-radius:8px; margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span class="badge badge-angkot"><?= e($f['kategori']) ?></span>
                    <span class="badge <?= badgeClass($f['status_verifikasi']) ?>"><?= e($f['status_verifikasi']) ?></span>
                </div>
                <strong style="color:var(--navy);"><?= e($f['nama_objek']) ?></strong>
                <small style="color:var(--text-muted); display:block; margin:4px 0;">Lokasi: <?= e($f['lokasi']) ?></small>
                <p style="font-size:0.82rem; color:var(--text-secondary); margin-bottom:6px;"><?= e($f['deskripsi']) ?></p>
                <small style="color:var(--text-muted);">Sumber: <?= e($f['sumber_foto']) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof L === 'undefined' || !document.getElementById('halteMap')) return;
    const m = L.map('halteMap').setView([-6.9147, 107.6098], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(m);
    const terms = <?= json_encode($terminals) ?>;
    const halts = <?= json_encode($haltes) ?>;
    terms.forEach(t => L.circleMarker([+t.latitude, +t.longitude], { radius: 8, color: '#0B2447', fillOpacity: 0.9 }).bindPopup(`<strong>${t.nama_terminal}</strong><br>${t.wilayah}`).addTo(m));
    halts.forEach(h => L.circleMarker([+h.latitude, +h.longitude], { radius: 6, color: '#1D4ED8', fillOpacity: 0.85 }).bindPopup(`<strong>${h.nama_halte}</strong><br>${h.wilayah}`).addTo(m));
});
</script>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
