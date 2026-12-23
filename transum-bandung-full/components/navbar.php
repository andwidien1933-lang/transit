<?php
$activePage = $activePage ?? 'beranda';
?>
<header class="navbar">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>/index.php" class="brand">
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
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Buka Menu">
            <i class="ph-bold ph-list"></i>
        </button>
        <nav class="nav-links" id="navLinks">
            <a href="<?= BASE_URL ?>/index.php" class="<?= $activePage === 'beranda' ? 'active' : '' ?>"><i class="ph ph-house"></i> Beranda</a>
            <a href="<?= BASE_URL ?>/pages/cari-rute.php" class="<?= $activePage === 'cari-rute' ? 'active' : '' ?>"><i class="ph ph-magnifying-glass"></i> Cari Rute</a>
            <a href="<?= BASE_URL ?>/pages/angkot.php" class="<?= $activePage === 'angkot' ? 'active' : '' ?>"><i class="ph ph-van"></i> Angkot</a>
            <a href="<?= BASE_URL ?>/pages/bus.php" class="<?= $activePage === 'bus' ? 'active' : '' ?>"><i class="ph ph-bus"></i> Bus</a>
            <a href="<?= BASE_URL ?>/pages/peta.php" class="<?= $activePage === 'peta' ? 'active' : '' ?>"><i class="ph ph-map-trifold"></i> Peta</a>
            <a href="<?= BASE_URL ?>/pages/halte.php" class="<?= $activePage === 'halte' ? 'active' : '' ?>"><i class="ph ph-map-pin"></i> Halte & Terminal</a>
            <a href="<?= BASE_URL ?>/pages/tentang.php" class="<?= $activePage === 'tentang' ? 'active' : '' ?>"><i class="ph ph-info"></i> Tentang</a>
        </nav>
    </div>
</header>
