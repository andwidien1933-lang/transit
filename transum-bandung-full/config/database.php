<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'transum_bandung');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$projectRoot = preg_replace('#/(pages|api)$#', '', rtrim($scriptDir, '/'));
define('BASE_URL', $protocol . '://' . $host . ($projectRoot ?: '/transum-bandung'));

function getDBConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
                header('Content-Type: application/json; charset=utf-8', true, 500);
                echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal. Pastikan MySQL di XAMPP aktif.']);
                exit;
            }
            die("<div style='font-family:sans-serif;padding:24px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:12px;margin:24px;'>
                <strong>Kesalahan Koneksi Database:</strong> Pastikan layanan MySQL di XAMPP berjalan dan database <code>transum_bandung</code> sudah diimpor.
            </div>");
        }
    }
    return $pdo;
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function badgeClass(string $status): string {
    if ($status === 'Terverifikasi') return 'badge-verified';
    if ($status === 'Data belum lengkap') return 'badge-incomplete';
    return 'badge-demo';
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
