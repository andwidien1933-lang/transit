<?php
$loadLeaflet = $loadLeaflet ?? false;
$extraScript = $extraScript ?? '';
?>
<footer class="footer-pro">
    <div class="container footer-pro-grid">
        <div class="footer-col-brand">
            <div class="brand" style="margin-bottom:10px;">
                <div class="brand-logo brand-logo-modern"><svg viewBox="0 0 40 40" width="26" height="26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <rect x="6" y="7" width="28" height="21" rx="5" fill="#FFFFFF" fill-opacity="0.96"/>
  <rect x="9" y="11" width="22" height="10" rx="2.2" fill="#0B2447"/>
  <path d="M12 13.5H19M12 17H16" stroke="#38BDF8" stroke-width="1.6" stroke-linecap="round"/>
  <circle cx="13" cy="24.5" r="2" fill="#F59E0B"/>
  <circle cx="27" cy="24.5" r="2" fill="#F59E0B"/>
  <rect x="17" y="23.5" width="6" height="2" rx="1" fill="#0B2447"/>
  <rect x="10" y="28" width="5" height="4" rx="1.5" fill="#1E293B"/>
  <rect x="25" y="28" width="5" height="4" rx="1.5" fill="#1E293B"/>
  <rect x="4" y="13" width="2.2" height="5" rx="1" fill="#F59E0B"/>
  <rect x="33.8" y="13" width="2.2" height="5" rx="1" fill="#F59E0B"/>
</svg></div>
                <div class="brand-text">
                    <strong>TRANSUM BANDUNG</strong>
                    <small>Sistem Informasi Transportasi Umum Bandung Raya</small>
                </div>
            </div>
            <p class="footer-desc">Cakupan wilayah aglomerasi: Kota Bandung, Kabupaten Bandung, Kabupaten Bandung Barat, Kota Cimahi, dan wilayah penyangga Sumedang.</p>
            <div class="footer-course-badge">
                <i class="ph-fill ph-graduation-cap"></i>
                <span>Tugas Besar Basis Data &amp; Pemrograman 2LG</span>
            </div>
        </div>

        <div class="footer-col-dev">
            <span class="footer-label">Program Studi:</span>
            <strong class="prodi-title">PROGRAM STUDI MANAJEMEN LOGISTIK</strong>
            <div class="logo-box-wrap">
                <img src="<?= BASE_URL ?>/assets/images/logo-manajemen-logistik.png" alt="Logo S1 Manajemen Logistik ULBI" class="prodi-logo-img">
            </div>
        </div>

        <div class="footer-col-team">
            <span class="footer-label">Developed by:</span>
            <ol class="team-list">
                <li><span class="num-pill">1</span> Ahmad</li>
                <li><span class="num-pill">2</span> Samuel</li>
                <li><span class="num-pill">3</span> Rifki</li>
                <li><span class="num-pill">4</span> Frastama</li>
                <li><span class="num-pill">5</span> Fachrul</li>
            </ol>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-flex">
            <span>&copy; <?= date('Y') ?> TRANSUM BANDUNG &mdash; Tugas Besar Basis Data &amp; Pemrograman 2LG | Peta Dasar &copy; Kontributor OpenStreetMap.</span>
            <span class="footer-motto">"Satu Peta, Semua Rute, Mudah Menjelajahi Bandung."</span>
        </div>
    </div>
</footer>


<!-- GLOBAL IMAGE LIGHTBOX MODAL -->
<div class="lightbox-overlay" id="imageLightbox" onclick="if(event.target===this) tutupLightbox();">
    <div class="lightbox-dialog" role="dialog" aria-modal="true" aria-labelledby="lightboxCaption">
        <button type="button" class="lightbox-close" onclick="tutupLightbox()" aria-label="Tutup pratinjau">&times;</button>
        <img id="lightboxImg" src="" alt="Pratinjau Gambar" class="lightbox-img">
        <div id="lightboxCaption" class="lightbox-caption"></div>
    </div>
</div>

<script>
    window.APP_CONFIG = {
        baseUrl: "<?= BASE_URL ?>"
    };
</script>
<?php if ($loadLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="<?= BASE_URL ?>/assets/js/road-snap.js?v=17"></script>
<?php endif; ?>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=17"></script>
<?php if (!empty($extraScript)): ?>
<script src="<?= BASE_URL ?>/assets/js/<?= e($extraScript) ?>?v=17"></script>
<?php endif; ?>
</body>
</html>
