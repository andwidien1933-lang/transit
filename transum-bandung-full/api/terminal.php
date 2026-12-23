<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$rows = $pdo->query("SELECT * FROM terminal ORDER BY nama_terminal ASC")->fetchAll();
jsonResponse(['status' => 'success', 'total' => count($rows), 'data' => $rows]);
