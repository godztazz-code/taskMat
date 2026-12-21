<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/app_settings.php';

$userId = (int) $_SESSION['user_id'];
$appSettings = getAppSettings($pdo, $userId);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$userStmt = $pdo->prepare('SELECT id, name, email, password, created_at FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit;
}

$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $newName = trim((string) ($_POST['name'] ?? ''));
        $newEmail = trim((string) ($_POST['email'] ?? ''));

        if ($newName === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($newName) > 100) {
            $errors[] = 'Nama lengkap maksimal 100 karakter.';
        }

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if (empty($errors)) {
            $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dupStmt->execute([$newEmail, $userId]);
            if ($dupStmt->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            } else {
                $updStmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
                $updStmt->execute([$newName, $newEmail, $userId]);

                $_SESSION['user_name'] = $newName;
                header('Location: account.php?profile_updated=1');
                exit;
            }
        }

        $user['name'] = $newName;
        $user['email'] = $newEmail;
    } elseif ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) $user['password'])) {
            $errors[] = 'Password saat ini tidak sesuai.';
        }
        if (strlen($newPassword) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Konfirmasi password baru tidak sama.';
        }

        if (empty($errors)) {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $pwdStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $pwdStmt->execute([$hashed, $userId]);

            header('Location: account.php?password_updated=1');
            exit;
        }
    }
}

if (isset($_GET['profile_updated'])) {
    $notice = 'Profil akun berhasil diperbarui.';
} elseif (isset($_GET['password_updated'])) {
    $notice = 'Password berhasil diubah.';
}

$statStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'dikerjakan'), 0) AS working,
        COALESCE(SUM(status = 'selesai'), 0) AS completed
    FROM tasks
    WHERE user_id = ?
");
$statStmt->execute([$userId]);
$taskStats = $statStmt->fetch(PDO::FETCH_ASSOC);

$totalTasks = (int) ($taskStats['total'] ?? 0);
$completedTasks = (int) ($taskStats['completed'] ?? 0);
$completionRate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

$userName = (string) $user['name'];
$firstName = explode(' ', trim($userName))[0] ?: 'Mahasiswa';
$initial = strtoupper(substr($firstName, 0, 1));
$joinedDate = date('d M Y', strtotime((string) $user['created_at']));
$todayLabel = date('j M');
$dayLabel = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int) date('w')];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya | Academic Space</title>
    <link rel="stylesheet" href="assets/css/account_settings.css">
</head>
<body>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a class="side-brand" href="<?= e($appSettings['default_page']) ?>">
            <span>◎</span>
        </a>

        <nav class="side-nav">

            <a class="nav-item" href="dashboard.php">
                <span class="nav-icon">▦</span>
                <small>Overview</small>
            </a>

            <a class="nav-item" href="my_task.php">
                <span class="nav-icon">☷</span>
                <small>My Tasks</small>
            </a>

            <a class="nav-item" href="priority_orbit.php">
                <span class="nav-icon">◎</span>
                <small>Priority Orbit</small>
            </a>

            <a class="nav-item" href="study_planner.php">
                <span class="nav-icon">◫</span>
                <small>Study Planner</small>
            </a>

            <a class="nav-item" href="risk_radar.php">
                <span class="nav-icon">◉</span>
                <small>Risk Radar</small>
            </a>

        </nav>

        <div class="side-bottom">

            <a class="nav-item" href="settings.php">
                <span class="nav-icon">⚙</span>
                <small>Pengaturan</small>
            </a>

            <a class="nav-item" href="logout.php">
                <span class="nav-icon">⎋</span>
                <small>Logout</small>
            </a>

            <a class="profile-mini active" href="account.php" title="Kelola Akun">
                <span class="avatar"><?= e($initial) ?></span>
                <small><?= e($firstName) ?></small>
            </a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">COMMAND CENTER / AKUN SAYA</p>
                <h1>Profil &amp; <span>Akun.</span></h1>
                <p class="page-subtitle">
                    Kelola identitas mahasiswa, keamanan password, dan pantau ringkasan progresmu.
                </p>
            </div>

            <div class="header-actions">
                <a href="settings.php" class="btn-outline">⚙ &nbsp; Pengaturan Web</a>
                <div class="date-card">
                    <small><?= strtoupper($dayLabel) ?></small>
                    <strong><?= e($todayLabel) ?></strong>
                </div>
            </div>
        </header>

        <?php if ($notice): ?>
            <div class="notice"><?= e($notice) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert-error">
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="account-grid">

            <!-- KARTU IDENTITAS AKUN -->
            <article class="profile-hero-card">

                <div class="hero-top">
                    <div class="hero-avatar"><?= e($initial) ?></div>
                    <div class="hero-identity">
                        <h2><?= e($userName) ?></h2>
                        <p><?= e($user['email']) ?></p>
                        <small>Bergabung sejak <?= e($joinedDate) ?></small>
                    </div>
                </div>

                <div class="hero-stats">
                    <div class="hero-stat-cell">
                        <strong><?= $totalTasks ?></strong>
                        <span>Total tugas</span>
                    </div>
                    <div class="hero-stat-cell">
                        <strong><?= (int) ($taskStats['working'] ?? 0) ?></strong>
                        <span>Dikerjakan</span>
                    </div>
                    <div class="hero-stat-cell">
                        <strong><?= $completedTasks ?></strong>
                        <span>Tugas selesai</span>
                    </div>
                    <div class="hero-stat-cell">
                        <strong><?= $completionRate ?>%</strong>
                        <span>Penyelesaian</span>
                    </div>
                </div>

                <div class="hero-actions">
                    <a href="settings.php" class="btn-lime-full">
                        <span>Buka Pengaturan Website</span>
                        <span>→</span>
                    </a>
                    <a href="logout.php" class="btn-dark-ghost">
                        <span>Keluar dari Akun</span>
                        <span>⎋</span>
                    </a>
                </div>

            </article>

            <!-- FORM EDIT PROFIL & PASSWORD -->
            <div class="forms-stack">

                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">INFORMASI PROFIL</p>
                            <p class="muted-text">Nama yang diperbarui akan langsung tampil di Dashboard dan sidebar.</p>
                        </div>
                    </div>

                    <form method="POST" action="account.php" class="app-form">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-two">
                            <div class="field-group">
                                <label for="name">Nama lengkap</label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    maxlength="100"
                                    value="<?= e($user['name']) ?>"
                                    required
                                >
                            </div>

                            <div class="field-group">
                                <label for="email">Alamat email</label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    maxlength="150"
                                    value="<?= e($user['email']) ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn-navy">
                                Simpan Perubahan Profil <span>✓</span>
                            </button>
                        </div>
                    </form>
                </article>

                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">KEAMANAN AKUN</p>
                            <p class="muted-text">Gunakan kombinasi password minimal 8 karakter untuk keamanan akunmu.</p>
                        </div>
                    </div>

                    <form method="POST" action="account.php" class="app-form">
                        <input type="hidden" name="action" value="change_password">

                        <div class="field-group">
                            <label for="current_password">Password saat ini</label>
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                placeholder="Masukkan password saat ini"
                                required
                            >
                        </div>

                        <div class="form-two">
                            <div class="field-group">
                                <label for="new_password">Password baru</label>
                                <input
                                    id="new_password"
                                    name="new_password"
                                    type="password"
                                    minlength="8"
                                    placeholder="Minimal 8 karakter"
                                    required
                                >
                            </div>

                            <div class="field-group">
                                <label for="confirm_password">Konfirmasi password baru</label>
                                <input
                                    id="confirm_password"
                                    name="confirm_password"
                                    type="password"
                                    minlength="8"
                                    placeholder="Ulangi password baru"
                                    required
                                >
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn-navy">
                                Perbarui Password <span>→</span>
                            </button>
                        </div>
                    </form>
                </article>

            </div>

        </section>

        <footer class="page-footer">
            Academic Space <span>·</span> Organize your academic life.
        </footer>

    </main>

</div>

</body>
</html>
