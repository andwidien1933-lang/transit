<?php
require_once __DIR__ . '/../config/database.php';
$layer = $_GET['layer'] ?? 'all';
$pdo = getDBConnection();
$baseDataDir = __DIR__ . '/../data/';

function loadGeoJson(string $path): array {
    if (!file_exists($path)) return ['type' => 'FeatureCollection', 'features' => []];
    $d = json_decode(file_get_contents($path), true);
    return is_array($d) ? $d : ['type' => 'FeatureCollection', 'features' => []];
}

$result = [];
if ($layer === 'batas' || $layer === 'all') {
    $result['batas'] = loadGeoJson($baseDataDir . 'batas-bandung-raya.geojson');
    $result['kecamatan'] = loadGeoJson($baseDataDir . 'kecamatan-bandung-raya.geojson');
}
if ($layer === 'angkot' || $layer === 'all') {
    $geo = loadGeoJson($baseDataDir . 'rute-angkot.geojson');
    $rows = $pdo->query("SELECT * FROM angkot")->fetchAll();
    $map = [];
    foreach ($rows as $r) $map[$r['geojson_kode']] = $r;
    foreach ($geo['features'] as &$f) {
        $c = $f['properties']['geojson_kode'] ?? '';
        if (isset($map[$c])) $f['properties'] = array_merge($f['properties'], $map[$c]);
    }
    $result['angkot'] = $geo;
}
if ($layer === 'bus' || $layer === 'all') {
    $geo = loadGeoJson($baseDataDir . 'rute-bus.geojson');
    $rows = $pdo->query("SELECT * FROM bus")->fetchAll();
    $map = [];
    foreach ($rows as $r) $map[$r['geojson_kode']] = $r;
    foreach ($geo['features'] as &$f) {
        $c = $f['properties']['geojson_kode'] ?? '';
        if (isset($map[$c])) $f['properties'] = array_merge($f['properties'], $map[$c]);
    }
    $result['bus'] = $geo;
}

jsonResponse(['status' => 'success', 'data' => $result]);
