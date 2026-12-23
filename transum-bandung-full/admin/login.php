<?php
require_once __DIR__ . '/auth.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah! (Default: admin / admin123)';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator — TRANSUM BANDUNG</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #071933 0%, #0B2447 50%, #1D4ED8 100%);
            padding: 20px;
        }
        .login-card {
            background: #FFFFFF;
            width: 100%;
            max-width: 420px;
            border-radius: 20px;
            padding: 36px 32px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            text-align: center;
        }
        .login-logo {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: linear-gradient(135deg, #0B2447 0%, #1D4ED8 100%);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 14px;
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.3);
        }
        h1 { font-size: 1.25rem; font-weight: 800; color: #0B2447; margin-bottom: 4px; }
        p.sub { font-size: 0.84rem; color: #64748B; margin-bottom: 24px; }
        .alert-err {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: left;
        }
        .form-group { text-align: left; margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.8rem; font-weight: 700; color: #0B2447; margin-bottom: 6px; }
        .input-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1.5px solid #CBD5E1;
            border-radius: 12px;
            padding: 10px 14px;
            background: #F8FAFC;
        }
        .input-wrap:focus-within { border-color: #1D4ED8; background: #FFFFFF; box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14); }
        .input-wrap i { color: #64748B; font-size: 1.15rem; }
        .input-wrap input {
            border: none;
            background: transparent;
            width: 100%;
            outline: none;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            color: #0F172A;
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #071933 0%, #0B2447 50%, #1D4ED8 100%);
            color: #FFFFFF;
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 800;
            cursor: pointer;
            margin-top: 6px;
            box-shadow: 0 8px 20px rgba(11, 36, 71, 0.3);
            transition: transform 0.15s ease;
        }
        .btn-login:hover { transform: translateY(-1px); }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 20px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #1D4ED8;
            text-decoration: none;
        }
        .hint {
            margin-top: 16px;
            font-size: 0.75rem;
            color: #64748B;
            background: #F1F5F9;
            padding: 8px 12px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo"><i class="ph-fill ph-shield-check"></i></div>
        <h1>ADMINISTRATOR PORTAL</h1>
        <p class="sub">TRANSUM BANDUNG — Panel Pengelolaan Data</p>

        <?php if ($error): ?>
            <div class="alert-err"><i class="ph-fill ph-warning-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-wrap">
                    <i class="ph-bold ph-user"></i>
                    <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="ph-bold ph-lock-key"></i>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>
            <button type="submit" class="btn-login"><i class="ph-bold ph-sign-in"></i> MASUK KE PANEL ADMIN</button>
        </form>

        <div class="hint">Demo Login: Username <strong>admin</strong> | Password <strong>admin123</strong></div>
        <a href="../index.php" class="back-link"><i class="ph-bold ph-arrow-left"></i> Kembali ke Beranda Publik</a>
    </div>
</body>
</html>
