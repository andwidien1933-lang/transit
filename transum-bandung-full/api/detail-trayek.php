<?php
require_once __DIR__ . '/../config/database.php';
$jenis = $_GET['jenis'] ?? '';
$id = (int)($_GET['id'] ?? 0);
if (!in_array($jenis, ['angkot', 'bus'], true) || $id <= 0) {
    jsonResponse(['status' => 'error', 'message' => 'Parameter tidak valid.'], 400);
}
$pdo = getDBConnection();
if ($jenis === 'angkot') {
    $stmt = $pdo->prepare("SELECT a.*, s.nama_instansi, s.tanggal_pembaruan FROM angkot a LEFT JOIN sumber_data s ON a.sumber_id = s.id WHERE a.id = :id");
    $stmt->execute(['id' => $id]);
    $detail = $stmt->fetch();
    if (!$detail) jsonResponse(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
    $stR = $pdo->prepare("SELECT h.kode_halte, h.nama_halte, h.wilayah, ra.urutan_ke FROM rute_angkot ra JOIN halte h ON ra.halte_id = h.id WHERE ra.angkot_id = :id ORDER BY ra.urutan_ke ASC");
    $stR->execute(['id' => $id]);
    $detail['urutan_halte'] = $stR->fetchAll();
    $stF = $pdo->prepare("SELECT * FROM foto_transportasi WHERE ref_kode = :kode LIMIT 1");
    $stF->execute(['kode' => $detail['kode_trayek']]);
    $detail['foto'] = $stF->fetch() ?: null;
} else {
    $stmt = $pdo->prepare("SELECT b.*, s.nama_instansi, s.tanggal_pembaruan FROM bus b LEFT JOIN sumber_data s ON b.sumber_id = s.id WHERE b.id = :id");
    $stmt->execute(['id' => $id]);
    $detail = $stmt->fetch();
    if (!$detail) jsonResponse(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
    $stR = $pdo->prepare("SELECT h.kode_halte, h.nama_halte, h.wilayah, rb.urutan_ke FROM rute_bus rb JOIN halte h ON rb.halte_id = h.id WHERE rb.bus_id = :id ORDER BY rb.urutan_ke ASC");
    $stR->execute(['id' => $id]);
    $detail['urutan_halte'] = $stR->fetchAll();
    $stF = $pdo->prepare("SELECT * FROM foto_transportasi WHERE ref_kode = :kode LIMIT 1");
    $stF->execute(['kode' => $detail['kode_koridor']]);
    $detail['foto'] = $stF->fetch() ?: null;
}
jsonResponse(['status' => 'success', 'jenis' => $jenis, 'data' => $detail]);
