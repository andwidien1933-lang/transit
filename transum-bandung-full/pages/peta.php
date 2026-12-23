<?php
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Peta Interaktif Bandung Raya — TRANSUM BANDUNG';
$activePage = 'peta';
$loadLeaflet = true;
$extraScript = 'map.js';
require_once __DIR__ . '/../components/header.php';
require_once __DIR__ . '/../components/navbar.php';
?>

<div class="container" style="padding-top:20px;">
    <div class="dashboard-main" style="grid-template-columns: 350px 1fr; padding-top:0;">
        <aside class="panel-card">
            <div class="panel-title"><h3><i class="ph-bold ph-stack"></i> Kontrol Peta Bandung Raya</h3></div>
            <button type="button" id="btnPetaGps" class="btn btn-navy btn-block" style="margin-bottom:14px;"><i class="ph-bold ph-crosshair"></i> Tampilkan Lokasi GPS Saya</button>

            <div style="display:flex; flex-direction:column; gap:8px; font-size:0.85rem; margin-bottom:16px;">
                <label><input type="checkbox" id="layerAngkot" checked> Jalur Angkot (Garis Biru)</label>
                <label><input type="checkbox" id="layerBus" checked> Koridor Bus (Garis Merah)</label>
                <label><input type="checkbox" id="layerHalte" checked> Titik Halte & Simpul Transit</label>
                <label><input type="checkbox" id="layerTerminal" checked> Terminal Bandung Raya</label>
                <label><input type="checkbox" id="layerBatas" checked> Batas Kota / Kabupaten</label>
                <label><input type="checkbox" id="layerKecamatan"> Batas Kecamatan</label>
            </div>

            <a href="<?= BASE_URL ?>/pages/peta.php" class="btn btn-outline btn-block btn-sm">Reset Filter Peta</a>
        </aside>

        <main class="panel-card" style="padding:12px;">
            <div id="interactiveMap" style="width:100%; height:560px; border-radius:10px; background:#E2E8F0;"></div>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/../components/footer.php'; ?>
