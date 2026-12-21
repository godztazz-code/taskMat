<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/app_settings.php';

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Mahasiswa';
$firstName = explode(' ', trim($userName))[0] ?: 'Mahasiswa';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$appSettings = getAppSettings($pdo, $userId);
$allowedPages = getAllowedDefaultPages();
$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $defaultPage = (string) ($_POST['default_page'] ?? 'dashboard.php');
        $defaultSubject = trim((string) ($_POST['default_subject'] ?? ''));
        $defaultDifficulty = (string) ($_POST['default_difficulty'] ?? 'Sedang');
        $defaultHours = (int) ($_POST['default_estimated_hours'] ?? 2);
        $dueSoonDays = (int) ($_POST['due_soon_days'] ?? 3);
        $overviewLimit = (int) ($_POST['overview_task_limit'] ?? 4);
        $showBriefing = isset($_POST['show_briefing']) ? 1 : 0;
        $calendarView = (string) ($_POST['calendar_default_view'] ?? 'month');
        $riskSens = (string) ($_POST['risk_sensitivity'] ?? 'normal');

        if (!array_key_exists($defaultPage, $allowedPages)) {
            $errors[] = 'Halaman utama default tidak valid.';
        }
        if (mb_strlen($defaultSubject) > 100) {
            $errors[] = 'Mata kuliah default maksimal 100 karakter.';
        }
        if (!in_array($defaultDifficulty, ['Mudah', 'Sedang', 'Sulit'], true)) {
            $errors[] = 'Tingkat kesulitan default tidak valid.';
        }
        if ($defaultHours < 1 || $defaultHours > 99) {
            $errors[] = 'Estimasi jam default harus antara 1 sampai 99 jam.';
        }
        if ($dueSoonDays < 1 || $dueSoonDays > 14) {
            $errors[] = 'Batas hari deadline dekat harus antara 1 sampai 14 hari.';
        }
        if ($overviewLimit < 2 || $overviewLimit > 10) {
            $errors[] = 'Jumlah tugas Next Up harus antara 2 sampai 10.';
        }
        if (!in_array($calendarView, ['month', 'week'], true)) {
            $errors[] = 'Tampilan default kalender tidak valid.';
        }
        if (!in_array($riskSens, ['normal', 'ketat', 'santai'], true)) {
            $errors[] = 'Sensitivitas Risk Radar tidak valid.';
        }

        $newData = [
            'default_page' => $defaultPage,
            'default_subject' => $defaultSubject,
            'default_difficulty' => $defaultDifficulty,
            'default_estimated_hours' => $defaultHours,
            'due_soon_days' => $dueSoonDays,
            'overview_task_limit' => $overviewLimit,
            'show_briefing' => $showBriefing,
            'calendar_default_view' => $calendarView,
            'risk_sensitivity' => $riskSens,
        ];

        if (empty($errors)) {
            saveAppSettings($pdo, $userId, $newData);
            header('Location: settings.php?saved=1');
            exit;
        }

        $appSettings = $newData;
    } elseif ($action === 'reset_settings') {
        $defaults = getDefaultAppSettings();
        saveAppSettings($pdo, $userId, $defaults);
        header('Location: settings.php?reset=1');
        exit;
    } elseif ($action === 'clear_completed_tasks') {
        $delStmt = $pdo->prepare("DELETE FROM tasks WHERE user_id = ? AND status = 'selesai'");
        $delStmt->execute([$userId]);
        $deletedCount = $delStmt->rowCount();
        header('Location: settings.php?cleared=' . $deletedCount);
        exit;
    }
}

if (isset($_GET['saved'])) {
    $notice = 'Semua pengaturan website berhasil disimpan dan langsung diterapkan.';
} elseif (isset($_GET['reset'])) {
    $notice = 'Pengaturan telah dikembalikan ke nilai awal.';
} elseif (isset($_GET['cleared'])) {
    $cnt = (int) $_GET['cleared'];
    $notice = $cnt > 0
        ? "{$cnt} tugas yang sudah selesai berhasil dibersihkan."
        : 'Tidak ada tugas selesai yang perlu dibersihkan.';
}

$completedCountStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'selesai'");
$completedCountStmt->execute([$userId]);
$completedTasksCount = (int) $completedCountStmt->fetchColumn();

$todayLabel = date('j M');
$dayLabel = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int) date('w')];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan | Academic Space</title>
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

            <a class="nav-item active" href="settings.php">
                <span class="nav-icon">⚙</span>
                <small>Pengaturan</small>
            </a>

            <a class="nav-item" href="logout.php">
                <span class="nav-icon">⎋</span>
                <small>Logout</small>
            </a>

            <a class="profile-mini" href="account.php" title="Kelola Akun">
                <span class="avatar">
                    <?= e(strtoupper(substr($firstName, 0, 1))) ?>
                </span>
                <small><?= e($firstName) ?></small>
            </a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">COMMAND CENTER / PENGATURAN</p>
                <h1>Pengaturan <span>Website.</span></h1>
                <p class="page-subtitle">
                    Atur preferensi navigasi, dashboard, formulir tambah tugas, kalender, dan sensitivitas Risk Radar dari satu tempat.
                </p>
            </div>

            <div class="header-actions">
                <a href="account.php" class="btn-outline">◎ &nbsp; Kelola Akun</a>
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
                <strong>Periksa kembali pengaturan:</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="settings.php" id="global-settings-form">
            <input type="hidden" name="action" value="save_settings">

            <div class="settings-grid">

                <!-- 1. NAVIGASI & OVERVIEW -->
                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">▦ &nbsp; NAVIGASI &amp; OVERVIEW</p>
                            <p class="muted-text">Terhubung dengan Login, Logo Brand, dan Dashboard.</p>
                            <div class="connected-chips">
                                <span class="connected-chip">login.php</span>
                                <span class="connected-chip">dashboard.php</span>
                            </div>
                        </div>
                    </div>

                    <div class="app-form">
                        <div class="field-group">
                            <label for="default_page">Halaman awal setelah masuk</label>
                            <select id="default_page" name="default_page">
                                <?php foreach ($allowedPages as $file => $label): ?>
                                    <option value="<?= e($file) ?>" <?= $appSettings['default_page'] === $file ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-help">Dipakai saat login berhasil dan saat mengklik logo utama di pojok kiri atas.</span>
                        </div>

                        <div class="form-two">
                            <div class="field-group">
                                <label for="overview_task_limit">Jumlah tugas di Next Up</label>
                                <input
                                    id="overview_task_limit"
                                    name="overview_task_limit"
                                    type="number"
                                    min="2"
                                    max="10"
                                    value="<?= (int) $appSettings['overview_task_limit'] ?>"
                                    required
                                >
                            </div>

                            <div class="field-group">
                                <label for="due_soon_days">Rentang deadline dekat (hari)</label>
                                <input
                                    id="due_soon_days"
                                    name="due_soon_days"
                                    type="number"
                                    min="1"
                                    max="14"
                                    value="<?= (int) $appSettings['due_soon_days'] ?>"
                                    required
                                >
                            </div>
                        </div>

                        <label class="switch-row">
                            <div>
                                <strong>Tampilkan AI Daily Briefing</strong>
                                <small>Menampilkan kartu ringkasan harian di bagian bawah Overview.</small>
                            </div>
                            <input
                                type="checkbox"
                                name="show_briefing"
                                value="1"
                                <?= (int) $appSettings['show_briefing'] === 1 ? 'checked' : '' ?>
                            >
                        </label>
                    </div>
                </article>

                <!-- 2. DEFAULT FORM TUGAS -->
                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">＋ &nbsp; FORM TAMBAH TUGAS</p>
                            <p class="muted-text">Terhubung dengan Quick Add di Dashboard dan halaman Tambah Tugas.</p>
                            <div class="connected-chips">
                                <span class="connected-chip">add_task.php</span>
                                <span class="connected-chip">dashboard.php</span>
                            </div>
                        </div>
                    </div>

                    <div class="app-form">
                        <div class="field-group">
                            <label for="default_subject">Mata kuliah / kategori default</label>
                            <input
                                id="default_subject"
                                name="default_subject"
                                type="text"
                                maxlength="100"
                                placeholder="Kosongkan jika tidak ingin terisi otomatis"
                                value="<?= e($appSettings['default_subject']) ?>"
                            >
                            <span class="field-help">Otomatis mengisi kolom mata kuliah saat membuat tugas baru.</span>
                        </div>

                        <div class="form-two">
                            <div class="field-group">
                                <label for="default_difficulty">Kesulitan default</label>
                                <select id="default_difficulty" name="default_difficulty">
                                    <?php foreach (['Mudah', 'Sedang', 'Sulit'] as $diff): ?>
                                        <option value="<?= e($diff) ?>" <?= $appSettings['default_difficulty'] === $diff ? 'selected' : '' ?>>
                                            <?= e($diff) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field-group">
                                <label for="default_estimated_hours">Estimasi default (jam)</label>
                                <input
                                    id="default_estimated_hours"
                                    name="default_estimated_hours"
                                    type="number"
                                    min="1"
                                    max="99"
                                    value="<?= (int) $appSettings['default_estimated_hours'] ?>"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                </article>

                <!-- 3. KALENDER & RISK RADAR -->
                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">◉ &nbsp; KALENDER &amp; RISK RADAR</p>
                            <p class="muted-text">Mengatur tampilan Study Planner dan tingkat sensitivitas Risk Radar.</p>
                            <div class="connected-chips">
                                <span class="connected-chip">study_planner.php</span>
                                <span class="connected-chip">risk_radar.php</span>
                            </div>
                        </div>
                    </div>

                    <div class="app-form">
                        <div class="field-group">
                            <label for="calendar_default_view">Tampilan awal Study Planner (Kalender)</label>
                            <select id="calendar_default_view" name="calendar_default_view">
                                <option value="month" <?= $appSettings['calendar_default_view'] === 'month' ? 'selected' : '' ?>>
                                    Bulanan (Kalender penuh 1 bulan)
                                </option>
                                <option value="week" <?= $appSettings['calendar_default_view'] === 'week' ? 'selected' : '' ?>>
                                    Mingguan (Kolom 7 hari)
                                </option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="risk_sensitivity">Sensitivitas deteksi Risk Radar</label>
                            <select id="risk_sensitivity" name="risk_sensitivity">
                                <option value="normal" <?= $appSettings['risk_sensitivity'] === 'normal' ? 'selected' : '' ?>>
                                    Normal (Tinggi ≥ 10/14, Sedang ≥ 6/14)
                                </option>
                                <option value="ketat" <?= $appSettings['risk_sensitivity'] === 'ketat' ? 'selected' : '' ?>>
                                    Ketat (Tinggi ≥ 8/14, Sedang ≥ 5/14)
                                </option>
                                <option value="santai" <?= $appSettings['risk_sensitivity'] === 'santai' ? 'selected' : '' ?>>
                                    Santai (Tinggi ≥ 12/14, Sedang ≥ 8/14)
                                </option>
                            </select>
                            <span class="field-help">Mode Ketat memperingatkan risiko lebih awal sebelum deadline semakin dekat.</span>
                        </div>
                    </div>
                </article>

                <!-- 4. AKUN & PEMELIHARAAN DATA -->
                <article class="panel-card">
                    <div class="card-head">
                        <div>
                            <p class="section-label">⚙ &nbsp; AKUN &amp; PEMELIHARAAN DATA</p>
                            <p class="muted-text">Pintasan pengelolaan profil akun dan pembersihan riwayat tugas.</p>
                            <div class="connected-chips">
                                <span class="connected-chip">account.php</span>
                                <span class="connected-chip">my_task.php</span>
                            </div>
                        </div>
                    </div>

                    <div class="app-form">
                        <div class="switch-row">
                            <div>
                                <strong>Profil &amp; Keamanan Akun</strong>
                                <small>Ubah nama, email, atau password akun mahasiswa.</small>
                            </div>
                            <a href="account.php" class="btn-outline">Buka Akun →</a>
                        </div>

                        <div class="switch-row">
                            <div>
                                <strong>Bersihkan Tugas Selesai (<?= $completedTasksCount ?>)</strong>
                                <small>Menghapus seluruh tugas berstatus selesai dari daftar tugasmu.</small>
                            </div>
                            <button
                                type="submit"
                                form="clear-completed-form"
                                class="btn-danger-soft"
                                <?= $completedTasksCount === 0 ? 'disabled' : '' ?>
                                onclick="return confirm('Yakin ingin menghapus semua <?= $completedTasksCount ?> tugas yang sudah selesai?')"
                            >
                                Bersihkan
                            </button>
                        </div>
                    </div>
                </article>

            </div>

            <div class="settings-footer-bar">
                <span class="muted-text">Perubahan pengaturan disimpan per akun di database dan aktif di semua perangkat.</span>
                <div class="settings-btn-group">
                    <button
                        type="submit"
                        form="reset-settings-form"
                        class="btn-outline"
                        onclick="return confirm('Kembalikan semua pengaturan ke default awal?')"
                    >
                        Reset Default
                    </button>
                    <button type="submit" class="btn-navy">
                        Simpan Semua Pengaturan <span>✓</span>
                    </button>
                </div>
            </div>
        </form>

        <form method="POST" action="settings.php" id="reset-settings-form">
            <input type="hidden" name="action" value="reset_settings">
        </form>

        <form method="POST" action="settings.php" id="clear-completed-form">
            <input type="hidden" name="action" value="clear_completed_tasks">
        </form>

        <footer class="page-footer">
            Academic Space <span>·</span> Organize your academic life.
        </footer>

    </main>

</div>

</body>
</html>
