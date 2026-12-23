<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$sumberList = $pdo->query("SELECT * FROM sumber_data ORDER BY tanggal_pembaruan DESC")->fetchAll();
$logs = $pdo->query("SELECT * FROM log_validasi_rute ORDER BY id DESC LIMIT 10")->fetchAll();

$pageTitle = 'Tentang & Validasi Data — TRANSUM BANDUNG';
$activePage = 'tentang';
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="page-header">
    <div class="container">
        <h1><i class="ph-bold ph-info"></i> Tentang TRANSUM BANDUNG & Validasi Data</h1>
        <p>Prinsip transparansi data, cakupan Bandung Raya, dan pencatatan validasi pencarian rute.</p>
    </div>
</div>

<div class="container">
    <div class="card-grid" style="margin-bottom:28px;">
        <div class="card">
            <h3 style="color:var(--navy); margin-bottom:8px;">Metodologi Graph-Based Routing</h3>
            <p style="font-size:0.88rem; color:var(--text-secondary);">Sistem memodelkan setiap halte dan simpul transit sebagai <em>node</em> serta trayek angkot dan koridor bus sebagai <em>edge</em> berarah. Perpindahan moda hanya diizinkan pada simpul transit resmi guna mencegah rekomendasi rute fiktif.</p>
        </div>
        <div class="card">
            <h3 style="color:var(--navy); margin-bottom:8px;">Label Status Informasi</h3>
            <p style="font-size:0.88rem; color:var(--text-secondary); margin-bottom:8px;">Setiap entitas diberi tanda klasifikasi kejujuran data:</p>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <span class="badge badge-verified">Terverifikasi</span>
                <span class="badge badge-incomplete">Data belum lengkap</span>
                <span class="badge badge-demo">Informasi demo</span>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-database"></i> Sumber Data & Tanggal Pembaruan</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Instansi</th><th>Dokumen</th><th>Pembaruan</th><th>Keterangan</th></tr></thead>
                <tbody>
                    <?php foreach ($sumberList as $s): ?>
                    <tr><td><strong><?= e($s['nama_instansi']) ?></strong></td><td><?= e($s['jenis_dokumen']) ?></td><td><code><?= e($s['tanggal_pembaruan']) ?></code></td><td><?= e($s['keterangan']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-title"><h3><i class="ph-bold ph-shield-check"></i> Log Validasi Pencarian Rute Terbaru</h3></div>
        <div class="table-responsive">
            <table>
                <thead><tr><th>Waktu</th><th>Asal</th><th>Tujuan</th><th>Status Validasi</th><th>Catatan Sistem</th></tr></thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5">Belum ada catatan pencarian rute.</td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <tr>
                            <td><code><?= e($l['waktu_pencarian']) ?></code></td>
                            <td><?= e($l['asal_keterangan']) ?></td>
                            <td><?= e($l['tujuan_keterangan']) ?></td>
                            <td><strong><?= e($l['status_hasil']) ?></strong></td>
                            <td><?= e($l['pesan_log']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
