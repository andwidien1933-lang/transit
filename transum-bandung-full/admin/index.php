<?php
require_once __DIR__ . '/auth.php';
requireAdminLogin();

$pdo = getDBConnection();

// Hitung statistik untuk Dashboard
$totalAngkot = 0;
$totalBus = 0;
$totalHalte = 0;
$totalFoto = 0;
$angkotList = [];
$busList = [];
$halteList = [];
$galeriList = [];

try { $totalAngkot = (int)$pdo->query("SELECT COUNT(*) FROM angkot")->fetchColumn(); } catch (Exception $e) {}
try { $totalBus = (int)$pdo->query("SELECT COUNT(*) FROM bus")->fetchColumn(); } catch (Exception $e) {}
try { $totalHalte = (int)$pdo->query("SELECT COUNT(*) FROM halte")->fetchColumn(); } catch (Exception $e) {}
try { $totalFoto = (int)$pdo->query("SELECT COUNT(*) FROM foto_transportasi")->fetchColumn(); } catch (Exception $e) {}

try { $angkotList = $pdo->query("SELECT * FROM angkot ORDER BY id DESC")->fetchAll(); } catch (Exception $e) {}
try { $busList = $pdo->query("SELECT * FROM bus ORDER BY id DESC")->fetchAll(); } catch (Exception $e) {}
try { $halteList = $pdo->query("SELECT * FROM halte ORDER BY id DESC")->fetchAll(); } catch (Exception $e) {}
try { $galeriList = $pdo->query("SELECT * FROM foto_transportasi ORDER BY id DESC")->fetchAll(); } catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrator — TRANSUM BANDUNG</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/bold/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/fill/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F1F5F9;
            color: #0F172A;
            display: flex;
            min-height: 100vh;
        }
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #071933 0%, #0B2447 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            padding: 24px 16px;
            flex-shrink: 0;
        }
        .sb-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 8px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            margin-bottom: 20px;
        }
        .sb-logo {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #1D4ED8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }
        .sb-brand strong { display: block; font-size: 0.96rem; font-weight: 800; }
        .sb-brand small { font-size: 0.72rem; color: #93C5FD; }
        .sb-nav { display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .sb-nav button, .sb-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 10px;
            border: none;
            background: transparent;
            color: #CBD5E1;
            font-family: inherit;
            font-size: 0.86rem;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .sb-nav button:hover, .sb-nav a:hover { background: rgba(255,255,255,0.10); color: #FFFFFF; }
        .sb-nav button.active { background: #1D4ED8; color: #FFFFFF; box-shadow: 0 4px 12px rgba(29,78,216,0.35); }
        .sb-logout { background: rgba(220,38,38,0.18) !important; color: #FCA5A5 !important; margin-top: auto; }
        .sb-logout:hover { background: #DC2626 !important; color: #FFFFFF !important; }

        /* Main Area */
        .main-wrap { flex: 1; display: flex; flex-direction: column; overflow-x: hidden; }
        .topbar {
            background: #FFFFFF;
            padding: 16px 28px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .topbar h2 { font-size: 1.15rem; font-weight: 800; color: #0B2447; }
        .admin-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #EFF6FF;
            color: #1D4ED8;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
        }
        .content { padding: 28px; }

        /* Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 26px;
        }
        .stat-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #E2E8F0;
            border-top: 3.5px solid #0B2447;
            box-shadow: 0 4px 14px rgba(11,36,71,0.06);
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #FFFFFF;
        }
        .stat-card h3 { font-size: 1.6rem; font-weight: 800; color: #0B2447; }
        .stat-card p { font-size: 0.78rem; color: #64748B; font-weight: 600; }

        /* Panels & Tables */
        .panel {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 22px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 14px rgba(11,36,71,0.05);
            display: none;
        }
        .panel.active { display: block; }
        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .panel-head h3 { font-size: 1.05rem; font-weight: 800; color: #0B2447; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid #E2E8F0; }
        th { background: #F8FAFC; color: #0B2447; font-weight: 800; }
        tr:hover td { background: #F8FAFC; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
        }
        .badge-blue { background: #EFF6FF; color: #1D4ED8; }
        .badge-red { background: #FEF2F2; color: #DC2626; }
        .badge-green { background: #ECFDF5; color: #059669; }
        .galeri-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
        }
        .galeri-item {
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            overflow: hidden;
            background: #FFFFFF;
        }
        .galeri-item img { width: 100%; height: 140px; object-fit: cover; display: block; }
        .galeri-item .info { padding: 12px; }
        .galeri-item strong { display: block; font-size: 0.85rem; color: #0B2447; margin-bottom: 2px; }
        .galeri-item small { color: #64748B; font-size: 0.75rem; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sb-brand">
            <div class="sb-logo"><i class="ph-fill ph-bus"></i></div>
            <div>
                <strong>TRANSUM</strong>
                <small>Admin Portal</small>
            </div>
        </div>
        <nav class="sb-nav">
            <button class="active" onclick="showTab('dashboard', this)"><i class="ph-bold ph-squares-four"></i> Ringkasan Data</button>
            <button onclick="showTab('angkot', this)"><i class="ph-bold ph-van"></i> Data Angkot</button>
            <button onclick="showTab('bus', this)"><i class="ph-bold ph-bus"></i> Data Bus</button>
            <button onclick="showTab('halte', this)"><i class="ph-bold ph-map-pin"></i> Halte & Terminal</button>
            <button onclick="showTab('galeri', this)"><i class="ph-bold ph-images"></i> Dokumentasi Foto</button>
            <a href="../index.php" target="_blank"><i class="ph-bold ph-globe"></i> Lihat Website Publik</a>
            <a href="logout.php" class="sb-logout"><i class="ph-bold ph-sign-out"></i> Keluar (Logout)</a>
        </nav>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <h2>Pengelolaan Data & Dokumentasi Transportasi Bandung Raya</h2>
            <div class="admin-pill"><i class="ph-fill ph-user-circle"></i> <?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?> (Administrator)</div>
        </header>

        <main class="content">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#1D4ED8;"><i class="ph-fill ph-van"></i></div>
                    <div><h3><?= $totalAngkot ?></h3><p>Trayek Angkot</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#DC2626;"><i class="ph-fill ph-bus"></i></div>
                    <div><h3><?= $totalBus ?></h3><p>Koridor Bus</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#059669;"><i class="ph-fill ph-map-pin"></i></div>
                    <div><h3><?= $totalHalte ?></h3><p>Halte & Terminal</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:#6D28D9;"><i class="ph-fill ph-camera"></i></div>
                    <div><h3><?= $totalFoto ?></h3><p>Dokumentasi Foto</p></div>
                </div>
            </div>

            <!-- TAB DASHBOARD -->
            <div id="tab-dashboard" class="panel active">
                <div class="panel-head">
                    <h3><i class="ph-bold ph-info"></i> Status Sistem Informasi TRANSUM BANDUNG</h3>
                    <span class="badge badge-green">Database MySQL Terhubung</span>
                </div>
                <p style="font-size:0.9rem; color:#475569; line-height:1.6;">
                    Selamat datang di <strong>Administrator Portal TRANSUM BANDUNG</strong>. Gunakan menu di sidebar sebelah kiri untuk meninjau data trayek <strong>Angkot</strong>, koridor <strong>Bus</strong>, titik <strong>Halte & Terminal</strong>, serta <strong>Dokumentasi Foto</strong> fisik armada yang tampil di website publik.
                </p>
            </div>

            <!-- TAB ANGKOT -->
            <div id="tab-angkot" class="panel">
                <div class="panel-head">
                    <h3><i class="ph-bold ph-van"></i> Daftar Trayek Angkot</h3>
                    <span class="badge badge-blue"><?= count($angkotList) ?> Trayek</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Nama Trayek</th><th>Rute / Wilayah</th><th>Tarif</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($angkotList)): ?>
                                <tr><td colspan="5" style="text-align:center;color:#64748B;">Belum ada data angkot di database.</td></tr>
                            <?php else: foreach ($angkotList as $a): ?>
                                <tr>
                                    <td><strong>#<?= (int)$a['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($a['nama_trayek'] ?? $a['nama_angkot'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($a['rute'] ?? $a['wilayah'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($a['tarif'] ?? '-') ?></td>
                                    <td><span class="badge badge-green">Aktif</span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB BUS -->
            <div id="tab-bus" class="panel">
                <div class="panel-head">
                    <h3><i class="ph-bold ph-bus"></i> Daftar Koridor Bus</h3>
                    <span class="badge badge-red"><?= count($busList) ?> Koridor</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Nama Bus / Koridor</th><th>Rute</th><th>Tarif</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($busList)): ?>
                                <tr><td colspan="5" style="text-align:center;color:#64748B;">Belum ada data bus di database.</td></tr>
                            <?php else: foreach ($busList as $b): ?>
                                <tr>
                                    <td><strong>#<?= (int)$b['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($b['nama_koridor'] ?? $b['nama_bus'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($b['rute'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($b['tarif'] ?? '-') ?></td>
                                    <td><span class="badge badge-green">Beroperasi</span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB HALTE -->
            <div id="tab-halte" class="panel">
                <div class="panel-head">
                    <h3><i class="ph-bold ph-map-pin"></i> Daftar Halte & Terminal</h3>
                    <span class="badge badge-green"><?= count($halteList) ?> Titik</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Nama Halte / Terminal</th><th>Wilayah</th><th>Koordinat (Lat, Lng)</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($halteList)): ?>
                                <tr><td colspan="4" style="text-align:center;color:#64748B;">Belum ada data halte di database.</td></tr>
                            <?php else: foreach ($halteList as $h): ?>
                                <tr>
                                    <td><strong>#<?= (int)$h['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($h['nama_halte'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($h['wilayah'] ?? '-') ?></td>
                                    <td><code><?= htmlspecialchars(($h['latitude'] ?? '-') . ', ' . ($h['longitude'] ?? '-')) ?></code></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB GALERI -->
            <div id="tab-galeri" class="panel">
                <div class="panel-head">
                    <h3><i class="ph-bold ph-images"></i> Dokumentasi Foto Transportasi</h3>
                    <span class="badge badge-blue"><?= count($galeriList) ?> Foto</span>
                </div>
                <div class="galeri-grid">
                    <?php if (empty($galeriList)): ?>
                        <p style="color:#64748B;">Belum ada dokumentasi foto di database.</p>
                    <?php else: foreach ($galeriList as $g): ?>
                        <div class="galeri-item">
                            <img src="../<?= htmlspecialchars($g['file_path'] ?? '') ?>" alt="<?= htmlspecialchars($g['nama_objek'] ?? '') ?>">
                            <div class="info">
                                <strong><?= htmlspecialchars($g['nama_objek'] ?? '-') ?></strong>
                                <small><?= htmlspecialchars($g['lokasi'] ?? '-') ?></small>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showTab(tabName, btn) {
            document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.sb-nav button').forEach(b => b.classList.remove('active'));
            document.getElementById('tab-' + tabName).classList.add('active');
            btn.classList.add('active');
        }
    </script>
</body>
</html>
