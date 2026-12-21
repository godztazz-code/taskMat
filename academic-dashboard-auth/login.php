<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$notice = isset($_GET['logout']) ? 'Kamu telah berhasil keluar. Silakan masuk kembali untuk melanjutkan.' : '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $plainPassword = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $plainPassword === '') {
        $error = 'Masukkan email dan password yang valid.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($plainPassword, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Email atau password yang kamu masukkan salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Academic Space</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="auth-layout">
    <section class="auth-panel">
        <a class="brand" href="login.php"><span class="brand-mark">A</span> academic<span>space</span></a>
        <div class="auth-content">
            <p class="eyebrow">WELCOME BACK / HARI INI</p>
            <h1>Selamat datang<br><span>kembali.</span></h1>
            <p class="subtitle">Masuk dan lanjutkan langkah kecilmu menuju pencapaian besar.</p>

            <?php if ($notice): ?>
                <div class="alert success"><p><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error"><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" placeholder="nama@email.com"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                <div class="label-row"><label for="password">Password</label><span>Minimal 8 karakter</span></div>
                <input id="password" name="password" type="password" placeholder="Masukkan password" required>

                <button class="primary-button" type="submit">Masuk ke dashboard <span>→</span></button>
            </form>
            <p class="switch-auth">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
        </div>
        <p class="footer-note">© 2026 Academic Space. Organize your academic life.</p>
    </section>

    <aside class="visual-panel">
        <div class="visual-top"><span>YOUR PERSONAL COMMAND CENTER</span><span class="live-dot">● LIVE</span></div>
        <div class="visual-copy">
            <p class="eyebrow light">FOCUS ON WHAT MATTERS</p>
            <h2>Atur waktumu.<br><span>Raih tujuanmu.</span></h2>
            <p>Semua tugas, deadline, dan prioritas akademik dalam satu tempat.</p>
        </div>
        <div class="mini-card">
            <div class="mini-card-head"><span>TODAY'S FOCUS</span><span>✳</span></div>
            <div class="focus-task"><span class="task-dot"></span><div><b>Stay productive</b><small>One task at a time</small></div></div>
            <div class="focus-task"><span class="task-dot muted"></span><div><b>Manage your time</b><small>Make every hour count</small></div></div>
            <div class="focus-task"><span class="task-dot muted"></span><div><b>Reach your goals</b><small>Progress over perfection</small></div></div>
        </div>
        <div class="visual-orb orb-one"></div><div class="visual-orb orb-two"></div>
    </aside>
</main>
</body>
</html>
