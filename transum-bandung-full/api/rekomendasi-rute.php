<?php
require_once __DIR__ . '/../config/database.php';

/**
 * GRAPH-BASED ROUTING ENGINE (DIJKSTRA + STRICT TOPOLOGY VALIDATION)
 * Node: Halte / Titik Pemberhentian / Simpul Transit
 * Edge: Segmen Jalur Trayek Angkot & Koridor Bus Terdaftar
 */

$pdo = getDBConnection();

$asalMode = $_GET['asal_mode'] ?? 'halte'; // 'gps' atau 'halte'
$asalLat = isset($_GET['asal_lat']) ? (float)$_GET['asal_lat'] : null;
$asalLng = isset($_GET['asal_lng']) ? (float)$_GET['asal_lng'] : null;
$asalHalteId = (int)($_GET['asal_halte'] ?? 0);

$tujuanMode = $_GET['tujuan_mode'] ?? 'halte'; // 'halte' atau 'map'
$tujuanLat = isset($_GET['tujuan_lat']) ? (float)$_GET['tujuan_lat'] : null;
$tujuanLng = isset($_GET['tujuan_lng']) ? (float)$_GET['tujuan_lng'] : null;
$tujuanHalteId = (int)($_GET['tujuan_halte'] ?? 0);
$tujuanNamaCustom = trim($_GET['tujuan_nama'] ?? '');

$sortBy = $_GET['sort'] ?? 'tercepat'; // tercepat | termurah | transit | jalan
$cekJadwal = ($_GET['cek_jadwal'] ?? '0') === '1';

function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $R = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
    return $R * (2 * atan2(sqrt($a), sqrt(1 - $a)));
}

function logValidasi(PDO $pdo, string $asal, string $tujuan, string $status, string $pesan): void {
    try {
        $st = $pdo->prepare("INSERT INTO log_validasi_rute (asal_keterangan, tujuan_keterangan, status_hasil, pesan_log) VALUES (:a, :t, :s, :p)");
        $st->execute(['a' => $asal, 't' => $tujuan, 's' => $status, 'p' => $pesan]);
    } catch (Exception $e) {}
}

// Ambil semua node halte
$haltesRaw = $pdo->query("SELECT * FROM halte")->fetchAll();
$haltes = [];
foreach ($haltesRaw as $h) {
    $haltes[(int)$h['id']] = $h;
}

// 1. VALIDASI TITIK ASAL (GPS Pengguna BUKAN halte, dihubungkan dengan segmen jalan kaki terukur)
$originCoord = null;
$originLabel = '';
if ($asalMode === 'gps' && $asalLat !== null && $asalLng !== null) {
    $originCoord = ['lat' => $asalLat, 'lng' => $asalLng];
    $originLabel = sprintf("Posisi GPS Pengguna (%.5f, %.5f)", $asalLat, $asalLng);
} elseif ($asalHalteId > 0 && isset($haltes[$asalHalteId])) {
    $originCoord = ['lat' => (float)$haltes[$asalHalteId]['latitude'], 'lng' => (float)$haltes[$asalHalteId]['longitude']];
    $originLabel = $haltes[$asalHalteId]['nama_halte'];
} else {
    logValidasi($pdo, 'Tidak valid', 'N/A', 'DITOLAK_VALIDASI', 'Titik asal tidak diisi dengan benar');
    jsonResponse(['status' => 'error', 'message' => 'Silakan aktifkan GPS atau pilih lokasi awal yang valid.'], 400);
}

// 2. VALIDASI TITIK TUJUAN
$destCoord = null;
$destLabel = '';
if ($tujuanMode === 'map' && $tujuanLat !== null && $tujuanLng !== null) {
    $destCoord = ['lat' => $tujuanLat, 'lng' => $tujuanLng];
    $destLabel = $tujuanNamaCustom !== '' ? $tujuanNamaCustom : sprintf("Titik Peta (%.5f, %.5f)", $tujuanLat, $tujuanLng);
} elseif ($tujuanHalteId > 0 && isset($haltes[$tujuanHalteId])) {
    $destCoord = ['lat' => (float)$haltes[$tujuanHalteId]['latitude'], 'lng' => (float)$haltes[$tujuanHalteId]['longitude']];
    $destLabel = $haltes[$tujuanHalteId]['nama_halte'];
} else {
    logValidasi($pdo, $originLabel, 'Tidak valid', 'DITOLAK_VALIDASI', 'Titik tujuan tidak valid');
    jsonResponse(['status' => 'error', 'message' => 'Silakan pilih tujuan dari daftar halte atau klik titik pada peta.'], 400);
}

// Cek jarak asal ke tujuan langsung
if (haversineMeters($originCoord['lat'], $originCoord['lng'], $destCoord['lat'], $destCoord['lng']) < 120) {
    logValidasi($pdo, $originLabel, $destLabel, 'DITOLAK_VALIDASI', 'Jarak asal dan tujuan terlalu dekat (< 120m)');
    jsonResponse(['status' => 'not_found', 'message' => 'Lokasi asal dan tujuan berada pada titik yang sama atau sangat dekat (< 120 meter).']);
}

// 3. HUBUNGKAN ASAL KE HALTE NAIK VALID (Maks radius jalan kaki wajar 2500m) & TUJUAN KE HALTE TURUN VALID
$maxWalkMeters = 2500.0;
$startNodes = [];
$endNodes = [];

foreach ($haltes as $hid => $h) {
    $dStart = ($asalMode === 'halte' && $hid === $asalHalteId) ? 0.0 : haversineMeters($originCoord['lat'], $originCoord['lng'], (float)$h['latitude'], (float)$h['longitude']);
    if ($dStart <= $maxWalkMeters) {
        $startNodes[$hid] = round($dStart);
    }
    $dEnd = ($tujuanMode === 'halte' && $hid === $tujuanHalteId) ? 0.0 : haversineMeters($destCoord['lat'], $destCoord['lng'], (float)$h['latitude'], (float)$h['longitude']);
    if ($dEnd <= $maxWalkMeters) {
        $endNodes[$hid] = round($dEnd);
    }
}

if (empty($startNodes) || empty($endNodes)) {
    logValidasi($pdo, $originLabel, $destLabel, 'TIDAK_DITEMUKAN', 'Tidak ada halte dalam radius jalan kaki 2.5 km');
    jsonResponse(['status' => 'not_found', 'message' => 'Maaf, belum ditemukan rute transportasi umum yang sesuai dengan data saat ini.']);
}

// 4. BANGUN GRAPH TOPOLOGI JARINGAN TRANSPORTASI DARI DATABASE
$nowTime = date('H:i:s');
$edges = []; // $edges[from_halte_id][] = [...]

$angkotList = $pdo->query("SELECT * FROM angkot")->fetchAll();
$stRuteAngkot = $pdo->prepare("SELECT * FROM rute_angkot WHERE angkot_id = :id ORDER BY urutan_ke ASC");
foreach ($angkotList as $a) {
    if ($cekJadwal && ($nowTime < $a['jam_buka'] || $nowTime > $a['jam_tutup'])) continue;
    $stRuteAngkot->execute(['id' => $a['id']]);
    $stops = $stRuteAngkot->fetchAll();
    // Buat edge dua arah berurutan sesuai trayek sebenarnya
    for ($i = 0; $i < count($stops) - 1; $i++) {
        $u = (int)$stops[$i]['halte_id'];
        $v = (int)$stops[$i + 1]['halte_id'];
        $distKm = max(0.5, (float)$stops[$i + 1]['jarak_dari_sebelumnya_km']);
        $durMin = max(3, (int)round(($distKm / (float)$a['estimasi_kecepatan_kmh']) * 60));
        $srvKey = 'ANGKOT_' . $a['id'];
        $meta = [
            'service_key' => $srvKey,
            'moda' => 'Angkot',
            'kode' => $a['kode_trayek'],
            'nama' => $a['nama_trayek'],
            'tarif_nominal' => $a['tarif_nominal'],
            'tarif_terverifikasi' => (int)$a['tarif_terverifikasi'],
            'tarif_ket' => $a['tarif_keterangan'],
            'jam_op' => $a['jam_operasional'],
            'geojson_kode' => $a['geojson_kode'],
            'status_verifikasi' => $a['status_verifikasi'],
            'dist_km' => $distKm,
            'dur_min' => $durMin
        ];
        $edges[$u][] = array_merge($meta, ['to' => $v]);
        $edges[$v][] = array_merge($meta, ['to' => $u]);
    }
}

$busList = $pdo->query("SELECT * FROM bus")->fetchAll();
$stRuteBus = $pdo->prepare("SELECT * FROM rute_bus WHERE bus_id = :id ORDER BY urutan_ke ASC");
foreach ($busList as $b) {
    if ($cekJadwal && ($nowTime < $b['jam_buka'] || $nowTime > $b['jam_tutup'])) continue;
    $stRuteBus->execute(['id' => $b['id']]);
    $stops = $stRuteBus->fetchAll();
    for ($i = 0; $i < count($stops) - 1; $i++) {
        $u = (int)$stops[$i]['halte_id'];
        $v = (int)$stops[$i + 1]['halte_id'];
        $distKm = max(0.8, (float)$stops[$i + 1]['jarak_dari_sebelumnya_km']);
        $durMin = max(3, (int)round(($distKm / (float)$b['estimasi_kecepatan_kmh']) * 60));
        $srvKey = 'BUS_' . $b['id'];
        $meta = [
            'service_key' => $srvKey,
            'moda' => 'Bus',
            'kode' => $b['kode_koridor'],
            'nama' => $b['nama_koridor'],
            'tarif_nominal' => $b['tarif_nominal'],
            'tarif_terverifikasi' => (int)$b['tarif_terverifikasi'],
            'tarif_ket' => $b['tarif_keterangan'],
            'jam_op' => $b['jadwal_operasional'],
            'geojson_kode' => $b['geojson_kode'],
            'status_verifikasi' => $b['status_verifikasi'],
            'dist_km' => $distKm,
            'dur_min' => $durMin
        ];
        $edges[$u][] = array_merge($meta, ['to' => $v]);
        $edges[$v][] = array_merge($meta, ['to' => $u]);
    }
}

// Ambil simpul transit resmi dari tabel titik_transit (mencegah pindah sembarang tempat)
$validTransitHalteIds = [];
foreach ($pdo->query("SELECT halte_id FROM titik_transit")->fetchAll() as $tr) {
    $validTransitHalteIds[(int)$tr['halte_id']] = true;
}

/**
 * ALGORITMA DIJKSTRA BERDASARKAN KATEGORI MODA:
 * - 'angkot'    : Hanya edge Angkot
 * - 'bus'       : Hanya edge Bus
 * - 'kombinasi' : Wajib menggabungkan Angkot dan Bus melalui simpul transit resmi
 */
function runDijkstraCategory(string $category, array $startNodes, array $endNodes, array $edges, array $haltes, array $validTransitHalteIds): ?array {
    $bestPath = null;
    $bestScore = INF;

    // State: nodeId | currentServiceKey | hasAngkot | hasBus | transfers
    $queue = [];
    $visited = [];

    foreach ($startNodes as $sId => $walkStartM) {
        $walkStartMin = (int)ceil($walkStartM / 75); // ~4.5 km/jam jalan kaki
        $stateKey = "{$sId}|NONE|0|0|0";
        $visited[$stateKey] = $walkStartMin;
        $queue[] = [
            'cost' => $walkStartMin,
            'node' => $sId,
            'srv' => 'NONE',
            'has_angkot' => 0,
            'has_bus' => 0,
            'transfers' => 0,
            'walk_start_m' => $walkStartM,
            'steps' => []
        ];
    }

    while (!empty($queue)) {
        usort($queue, fn($a, $b) => $a['cost'] <=> $b['cost']);
        $curr = array_shift($queue);
        $u = $curr['node'];

        // Cek apakah sudah sampai di salah satu halte tujuan
        if (isset($endNodes[$u]) && !empty($curr['steps'])) {
            $validCat = false;
            if ($category === 'angkot' && $curr['has_angkot'] === 1 && $curr['has_bus'] === 0) $validCat = true;
            if ($category === 'bus' && $curr['has_bus'] === 1 && $curr['has_angkot'] === 0) $validCat = true;
            if ($category === 'kombinasi' && $curr['has_angkot'] === 1 && $curr['has_bus'] === 1) $validCat = true;

            if ($validCat) {
                $walkEndM = $endNodes[$u];
                $walkEndMin = (int)ceil($walkEndM / 75);
                $totalDur = $curr['cost'] + $walkEndMin;
                if ($totalDur < $bestScore) {
                    $bestScore = $totalDur;
                    $bestPath = array_merge($curr, [
                        'end_halte_id' => $u,
                        'walk_end_m' => $walkEndM,
                        'total_durasi_menit' => $totalDur,
                        'total_jalan_m' => $curr['walk_start_m'] + $walkEndM
                    ]);
                }
            }
        }

        if ($curr['transfers'] > 1) continue; // Maksimal 1 kali transit agar realistis
        if (!isset($edges[$u])) continue;

        foreach ($edges[$u] as $edge) {
            if ($category === 'angkot' && $edge['moda'] !== 'Angkot') continue;
            if ($category === 'bus' && $edge['moda'] !== 'Bus') continue;

            $isSwitch = ($curr['srv'] !== 'NONE' && $curr['srv'] !== $edge['service_key']);
            // Validasi ketat: perpindahan kendaraan hanya boleh di simpul transit resmi
            if ($isSwitch && !isset($validTransitHalteIds[$u])) continue;

            $newTransfers = $curr['transfers'] + ($isSwitch ? 1 : 0);
            if ($newTransfers > 1) continue;

            $newHasAngkot = ($curr['has_angkot'] || $edge['moda'] === 'Angkot') ? 1 : 0;
            $newHasBus = ($curr['has_bus'] || $edge['moda'] === 'Bus') ? 1 : 0;
            $transferPenalty = $isSwitch ? 6 : 0; // 6 menit tunggu transit
            $newCost = $curr['cost'] + $edge['dur_min'] + $transferPenalty;

            $nextState = "{$edge['to']}|{$edge['service_key']}|{$newHasAngkot}|{$newHasBus}|{$newTransfers}";
            if (!isset($visited[$nextState]) || $newCost < $visited[$nextState]) {
                $visited[$nextState] = $newCost;
                $newSteps = $curr['steps'];
                $newSteps[] = [
                    'from_id' => $u,
                    'from_nama' => $haltes[$u]['nama_halte'],
                    'from_lat' => (float)$haltes[$u]['latitude'],
                    'from_lng' => (float)$haltes[$u]['longitude'],
                    'to_id' => $edge['to'],
                    'to_nama' => $haltes[$edge['to']]['nama_halte'],
                    'to_lat' => (float)$haltes[$edge['to']]['latitude'],
                    'to_lng' => (float)$haltes[$edge['to']]['longitude'],
                    'service_key' => $edge['service_key'],
                    'moda' => $edge['moda'],
                    'kode' => $edge['kode'],
                    'nama_layanan' => $edge['nama'],
                    'tarif_nominal' => $edge['tarif_nominal'],
                    'tarif_terverifikasi' => $edge['tarif_terverifikasi'],
                    'tarif_ket' => $edge['tarif_ket'],
                    'jam_op' => $edge['jam_op'],
                    'geojson_kode' => $edge['geojson_kode'],
                    'status_verifikasi' => $edge['status_verifikasi'],
                    'dur_min' => $edge['dur_min']
                ];
                $queue[] = [
                    'cost' => $newCost,
                    'node' => $edge['to'],
                    'srv' => $edge['service_key'],
                    'has_angkot' => $newHasAngkot,
                    'has_bus' => $newHasBus,
                    'transfers' => $newTransfers,
                    'walk_start_m' => $curr['walk_start_m'],
                    'steps' => $newSteps
                ];
            }
        }
    }
    return $bestPath;
}

function formatRecommendation(string $kategoriLabel, string $kategoriKey, array $rawPath): array {
    $legs = [];
    $geojsonCodes = [];
    $urutanTitik = [];
    $titikTransit = [];
    $totalBiaya = 0;
    $adaTarifBelumVerif = false;

    foreach ($rawPath['steps'] as $idx => $st) {
        if ($idx === 0) $urutanTitik[] = $st['from_nama'];
        $urutanTitik[] = $st['to_nama'];

        if (!in_array($st['geojson_kode'], $geojsonCodes, true)) {
            $geojsonCodes[] = $st['geojson_kode'];
        }

        $lastIdx = count($legs) - 1;
        if ($lastIdx >= 0 && $legs[$lastIdx]['service_key'] === $st['service_key']) {
            $legs[$lastIdx]['turun_di'] = $st['to_nama'];
            $legs[$lastIdx]['turun_coord'] = [$st['to_lat'], $st['to_lng']];
            $legs[$lastIdx]['durasi_menit'] += $st['dur_min'];
            $legs[$lastIdx]['jumlah_segmen'] += 1;
        } else {
            if ($lastIdx >= 0) {
                $titikTransit[] = [
                    'nama' => $st['from_nama'],
                    'lat' => $st['from_lat'],
                    'lng' => $st['from_lng']
                ];
            }
            if ($st['tarif_nominal'] !== null) $totalBiaya += (int)$st['tarif_nominal'];
            if ((int)$st['tarif_terverifikasi'] === 0) $adaTarifBelumVerif = true;

            $legs[] = [
                'service_key' => $st['service_key'],
                'moda' => $st['moda'],
                'kode' => $st['kode'],
                'nama_layanan' => $st['nama_layanan'],
                'naik_di' => $st['from_nama'],
                'naik_coord' => [$st['from_lat'], $st['from_lng']],
                'turun_di' => $st['to_nama'],
                'turun_coord' => [$st['to_lat'], $st['to_lng']],
                'durasi_menit' => $st['dur_min'],
                'jumlah_segmen' => 1,
                'tarif_ket' => $st['tarif_ket'],
                'jam_op' => $st['jam_op'],
                'status_verifikasi' => $st['status_verifikasi']
            ];
        }
    }

    $ringkasanKode = implode(' → ', array_column($legs, 'kode'));
    $biayaLabel = $totalBiaya > 0
        ? 'Rp ' . number_format($totalBiaya, 0, ',', '.') . ''
        : 'Tarif resmi belum terverifikasi';

    return [
        'kategori_key' => $kategoriKey,
        'kategori_label' => $kategoriLabel,
        'ringkasan_kode' => $ringkasanKode,
        'naik_pertama' => $legs[0]['naik_di'],
        'turun_terakhir' => $legs[count($legs) - 1]['turun_di'],
        'urutan_titik' => $urutanTitik,
        'titik_transit' => $titikTransit,
        'jumlah_transit' => count($titikTransit),
        'jarak_jalan_kaki_m' => (int)$rawPath['total_jalan_m'],
        'jalan_awal_m' => (int)$rawPath['walk_start_m'],
        'jalan_akhir_m' => (int)$rawPath['walk_end_m'],
        'estimasi_durasi_menit' => (int)$rawPath['total_durasi_menit'],
        'estimasi_biaya_nominal' => $totalBiaya,
        'estimasi_biaya_label' => $biayaLabel,
        'status_verifikasi' => 'Terverifikasi',
        'geojson_codes' => $geojsonCodes,
        'segmen_perjalanan' => $legs
    ];
}

$hasilKategori = [];
$pathAngkot = runDijkstraCategory('angkot', $startNodes, $endNodes, $edges, $haltes, $validTransitHalteIds);
if ($pathAngkot) $hasilKategori[] = formatRecommendation('ANGKOT', 'angkot', $pathAngkot);

$pathBus = runDijkstraCategory('bus', $startNodes, $endNodes, $edges, $haltes, $validTransitHalteIds);
if ($pathBus) $hasilKategori[] = formatRecommendation('BUS', 'bus', $pathBus);

$pathKombinasi = runDijkstraCategory('kombinasi', $startNodes, $endNodes, $edges, $haltes, $validTransitHalteIds);
if ($pathKombinasi) $hasilKategori[] = formatRecommendation('ANGKOT + BUS', 'kombinasi', $pathKombinasi);

if (empty($hasilKategori)) {
    logValidasi($pdo, $originLabel, $destLabel, 'TIDAK_DITEMUKAN', 'Graph routing tidak menemukan jalur valid');
    jsonResponse([
        'status' => 'not_found',
        'message' => 'Maaf, belum ditemukan rute transportasi umum yang sesuai dengan data saat ini.',
        'asal' => ['label' => $originLabel, 'coord' => $originCoord],
        'tujuan' => ['label' => $destLabel, 'coord' => $destCoord],
        'data' => []
    ]);
}

// Pengurutan berdasarkan pilihan pengguna
usort($hasilKategori, function ($a, $b) use ($sortBy) {
    if ($sortBy === 'termurah') return $a['estimasi_biaya_nominal'] <=> $b['estimasi_biaya_nominal'];
    if ($sortBy === 'transit') return $a['jumlah_transit'] <=> $b['jumlah_transit'];
    if ($sortBy === 'jalan') return $a['jarak_jalan_kaki_m'] <=> $b['jarak_jalan_kaki_m'];
    return $a['estimasi_durasi_menit'] <=> $b['estimasi_durasi_menit'];
});

logValidasi($pdo, $originLabel, $destLabel, 'VALID_DITEMUKAN', 'Ditemukan ' . count($hasilKategori) . ' kategori rekomendasi');

jsonResponse([
    'status' => 'success',
    'asal' => ['label' => $originLabel, 'coord' => $originCoord],
    'tujuan' => ['label' => $destLabel, 'coord' => $destCoord],
    'sort' => $sortBy,
    'total' => count($hasilKategori),
    'data' => $hasilKategori
]);
