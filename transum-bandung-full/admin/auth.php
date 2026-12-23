<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Kredensial default Administrator (sesuai keperluan demo lokal XAMPP)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');
