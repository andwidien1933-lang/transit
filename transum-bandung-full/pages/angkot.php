<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$daftarAngkot = $pdo->query("SELECT a.*, s.nama_instansi, s.tanggal_pembaruan FROM angkot a LEFT JOIN sumber_data s ON a.sumber_id = s.id ORDER BY a.kode_trayek ASC")->fetchAll();
$fotosAngkot = $pdo->query("SELECT * FROM foto_transportasi WHERE kategori = 'Angkot' ORDER BY id ASC")->fetchAll();

$pageTitle = 'Trayek & Galeri Angkot Bandung Raya — TRANSUM BANDUNG';
$activePage = 'angkot';
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1><i class="ph-bold ph-van"></i> Trayek & Dokumentasi Angkot Bandung Raya</h1>
        <p>Direktori lintasan trayek angkot dalam kota maupun lintas wilayah Kota Cimahi dan Bandung Raya.</p>
    </div>
</div>

<div class="container">
    <div class="panel-card" style="padding:14px 18px; margin-bottom:22px;">
        <div class="input-box-styled" style="margin:0;">
            <i class="ph-bold ph-magnifying-glass" style="color:var(--navy); font-size:1.15rem;"></i>
            <input type="text" id="filterAngkotInput" placeholder="Cari kode trayek, nama rute, atau jalan yang dilalui (misal: Dago, Sarijadi, Cicaheum)...">
        </div>
    </div>
    <div class="card-grid" id="listGrid" style="margin-bottom:36px;">
        <?php foreach ($daftarAngkot as $a): ?>
        <div class="card" style="border-top:4px solid var(--angkot-blue);">
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <span class="badge badge-angkot"><?= e($a['kode_trayek']) ?></span>
                    <span class="badge <?= badgeClass($a['status_verifikasi']) ?>"><?= e($a['status_verifikasi']) ?></span>
                </div>
                <h3 style="font-size:1.08rem; color:var(--navy); margin-bottom:8px;"><?= e($a['nama_trayek']) ?></h3>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Wilayah:</strong> <?= e($a['lintas_wilayah']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Rute:</strong> <?= e($a['titik_awal']) ?> ↔ <?= e($a['titik_akhir']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Ruas Jalan:</strong> <?= e($a['jalan_dilalui']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Tarif:</strong> <?= e($a['tarif_keterangan']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:14px;"><strong>Jam Operasional:</strong> <?= e($a['jam_operasional']) ?></p>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailTrayek('angkot', <?= (int)$a['id'] ?>)">Detail Trayek</button>
                <a href="<?= BASE_URL ?>/pages/peta.php?kode=<?= urlencode($a['geojson_kode']) ?>" class="btn btn-blue btn-sm">Lihat di Peta</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-camera"></i> Galeri Foto Armada Angkot</h3></div>
        <div class="card-grid">
            <?php foreach ($fotosAngkot as $f): ?>
            <div class="card" style="padding:14px;">
                <img src="<?= BASE_URL ?>/<?= e($f['file_path']) ?>" alt="<?= e($f['nama_objek']) ?>" style="width:100%; height:170px; object-fit:cover; border-radius:8px; margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span class="badge badge-angkot"><?= e($f['kategori']) ?></span>
                    <span class="badge <?= badgeClass($f['status_verifikasi']) ?>"><?= e($f['status_verifikasi']) ?></span>
                </div>
                <strong style="color:var(--navy); font-size:0.95rem;"><?= e($f['nama_objek']) ?></strong>
                <small style="color:var(--text-muted); display:block; margin:4px 0;">Lokasi: <?= e($f['lokasi']) ?></small>
                <p style="font-size:0.82rem; color:var(--text-secondary); margin-bottom:6px;"><?= e($f['deskripsi']) ?></p>
                <small style="color:var(--text-muted);">Sumber: <?= e($f['sumber_foto']) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="detailModal">
    <div class="modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 id="modalTitle" style="color:var(--navy);">Detail Trayek</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="tutupModal()">Tutup</button>
        </div>
        <div id="modalBody">Memuat...</div>
    </div>
</div>

<script>
document.getElementById('filterAngkotInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#listGrid .card').forEach(card => {
        card.style.display = card.textContent.toLowerCase().includes(q) ? 'flex' : 'none';
    });
});
</script>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
