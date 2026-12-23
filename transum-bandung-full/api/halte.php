<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$rows = $pdo->query("SELECT * FROM halte ORDER BY nama_halte ASC")->fetchAll();
jsonResponse(['status' => 'success', 'total' => count($rows), 'data' => $rows]);
