<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $plainPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (strlen($plainPassword) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($plainPassword !== $confirmPassword) $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $insert->execute([$name, $email, $hashedPassword]);

            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            session_regenerate_id(true);

            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Academic Space</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="auth-layout">
    <section class="auth-panel">
        <a class="brand" href="login.php"><span class="brand-mark">A</span> academic<span>space</span></a>
        <div class="auth-content">
            <p class="eyebrow">MULAI PERJALANANMU</p>
            <h1>Buat akun<br><span>barumu.</span></h1>
            <p class="subtitle">Satu ruang untuk mengatur tugas, waktu, dan perjalanan akademikmu.</p>

            <?php if ($errors): ?>
                <div class="alert error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="auth-form">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" placeholder="Masukkan nama lengkap"
                       value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" placeholder="nama@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" required>

                <label for="confirm_password">Konfirmasi password</label>
                <input id="confirm_password" name="confirm_password" type="password" placeholder="Ulangi password" minlength="8" required>

                <button class="primary-button" type="submit">Buat akun <span>→</span></button>
            </form>
            <p class="switch-auth">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </div>
        <p class="footer-note">© 2026 Academic Space. Organize your academic life.</p>
    </section>

    <aside class="visual-panel">
        <div class="visual-top"><span>YOUR PERSONAL COMMAND CENTER</span><span class="live-dot">● LIVE</span></div>
        <div class="visual-copy">
            <p class="eyebrow light">PLAN BETTER. ACHIEVE MORE.</p>
            <h2>Ruang kecil<br>untuk <span>pencapaian</span><br>yang besar.</h2>
            <p>Kelola prioritasmu, selesaikan tugas tepat waktu, dan tetap fokus pada tujuan.</p>
        </div>
        <div class="mini-card">
            <div class="mini-card-head"><span>WEEKLY PROGRESS</span><span>↗</span></div>
            <div class="progress-number">78<span>%</span></div>
            <div class="progress-track"><i></i></div>
            <div class="progress-foot"><span>Keep your momentum</span><span>+12.5%</span></div>
        </div>
        <div class="visual-orb orb-one"></div><div class="visual-orb orb-two"></div>
    </aside>
</main>
</body>
</html>
