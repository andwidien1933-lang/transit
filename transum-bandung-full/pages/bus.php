<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$daftarBus = $pdo->query("SELECT b.*, s.nama_instansi, s.tanggal_pembaruan FROM bus b LEFT JOIN sumber_data s ON b.sumber_id = s.id ORDER BY b.kode_koridor ASC")->fetchAll();
$fotosBus = $pdo->query("SELECT * FROM foto_transportasi WHERE kategori = 'Bus' ORDER BY id ASC")->fetchAll();

$pageTitle = 'Koridor & Galeri Bus Bandung Raya — TRANSUM BANDUNG';
$activePage = 'bus';
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1><i class="ph-bold ph-bus"></i> Layanan Bus & Koridor Bandung Raya</h1>
        <p>Jaringan koridor bus aglomerasi lintas Kota Bandung, Cimahi, Kabupaten Bandung Barat, Kabupaten Bandung, dan Jatinangor.</p>
    </div>
</div>

<div class="container">
    <div class="panel-card" style="padding:14px 18px; margin-bottom:22px;">
        <div class="input-box-styled" style="margin:0;">
            <i class="ph-bold ph-magnifying-glass" style="color:var(--navy); font-size:1.15rem;"></i>
            <input type="text" id="filterBusInput" placeholder="Cari koridor bus, wilayah lintasan, atau halte (misal: Padalarang, Cimahi, Jatinangor)...">
        </div>
    </div>
    <div class="card-grid" id="listGrid" style="margin-bottom:36px;">
        <?php foreach ($daftarBus as $b): ?>
        <div class="card" style="border-top:4px solid var(--bus-red);">
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <span class="badge badge-bus"><?= e($b['kode_koridor']) ?></span>
                    <span class="badge <?= badgeClass($b['status_verifikasi']) ?>"><?= e($b['status_verifikasi']) ?></span>
                </div>
                <h3 style="font-size:1.08rem; color:var(--navy); margin-bottom:8px;"><?= e($b['nama_koridor']) ?></h3>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Lintas Wilayah:</strong> <?= e($b['lintas_wilayah']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Koridor:</strong> <?= e($b['titik_awal']) ?> ↔ <?= e($b['titik_akhir']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:6px;"><strong>Tarif:</strong> <?= e($b['tarif_keterangan']) ?></p>
                <p style="font-size:0.84rem; color:var(--text-secondary); margin-bottom:14px;"><strong>Jadwal:</strong> <?= e($b['jadwal_operasional']) ?></p>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="bukaDetailTrayek('bus', <?= (int)$b['id'] ?>)">Detail Koridor</button>
                <a href="<?= BASE_URL ?>/pages/peta.php?kode=<?= urlencode($b['geojson_kode']) ?>" class="btn btn-red btn-sm">Lihat di Peta</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-camera"></i> Galeri Foto Armada Bus</h3></div>
        <div class="card-grid">
            <?php foreach ($fotosBus as $f): ?>
            <div class="card" style="padding:14px;">
                <img src="<?= BASE_URL ?>/<?= e($f['file_path']) ?>" alt="<?= e($f['nama_objek']) ?>" style="width:100%; height:170px; object-fit:cover; border-radius:8px; margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span class="badge badge-bus"><?= e($f['kategori']) ?></span>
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
            <h3 id="modalTitle" style="color:var(--navy);">Detail Koridor Bus</h3>
            <button type="button" class="btn btn-outline btn-sm" onclick="tutupModal()">Tutup</button>
        </div>
        <div id="modalBody">Memuat...</div>
    </div>
</div>

<script>
document.getElementById('filterBusInput')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#listGrid .card').forEach(card => {
        card.style.display = card.textContent.toLowerCase().includes(q) ? 'flex' : 'none';
    });
});
</script>
<?php require_once __DIR__ . '/../components/footer.php'; ?>
