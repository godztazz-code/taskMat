
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Mahasiswa';
$firstName = explode(' ', trim($userName))[0] ?: 'Mahasiswa';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDeadline($date) {
    return date('d M Y', strtotime($date));
}

function deadlineLabel($date) {
    $today = new DateTime('today');
    $due = new DateTime($date);
    $diff = (int)$today->diff($due)->format('%r%a');

    if ($diff < 0) return 'Terlambat ' . abs($diff) . ' hari';
    if ($diff === 0) return 'Hari ini';
    if ($diff === 1) return 'Besok';

    return $diff . ' hari lagi';
}

$notice = '';

/* TAMBAH TUGAS */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'add_task'
) {
    $title = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $deadline = $_POST['deadline'] ?? '';
    $hours = max(1, min(99, (int)($_POST['estimated_hours'] ?? 1)));
    $difficulty = $_POST['difficulty'] ?? 'Sedang';

    if (
        $title !== '' &&
        $deadline !== '' &&
        in_array($difficulty, ['Mudah', 'Sedang', 'Sulit'], true)
    ) {
        $stmt = $pdo->prepare("
            INSERT INTO tasks
            (user_id, title, subject, deadline, estimated_hours, difficulty, status)
            VALUES (?, ?, ?, ?, ?, ?, 'belum')
        ");

        $stmt->execute([
            $userId,
            $title,
            $subject ?: 'Umum',
            $deadline,
            $hours,
            $difficulty
        ]);

        header('Location: dashboard.php?added=1');
        exit;
    }

    $notice = 'Lengkapi data tugas dengan benar.';
}

/* MULAI / SELESAIKAN TUGAS */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    in_array($_POST['action'] ?? '', ['start_task', 'complete_task'], true)
) {
    $taskId = (int)($_POST['task_id'] ?? 0);

    $newStatus = $_POST['action'] === 'start_task'
        ? 'dikerjakan'
        : 'selesai';

    $stmt = $pdo->prepare("
        UPDATE tasks
        SET status = ?
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$newStatus, $taskId, $userId]);

    header('Location: dashboard.php#focus');
    exit;
}

if (isset($_GET['added'])) {
    $notice = 'Tugas berhasil ditambahkan!';
}

/* STATISTIK - POSTGRESQL */
$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,

        COUNT(*) FILTER (
            WHERE status = 'dikerjakan'
        ) AS in_progress,

        COUNT(*) FILTER (
            WHERE status = 'selesai'
        ) AS completed,

        COUNT(*) FILTER (
            WHERE status <> 'selesai'
            AND deadline >= CURRENT_DATE
            AND deadline <= CURRENT_DATE + INTERVAL '3 days'
        ) AS due_soon

    FROM tasks
    WHERE user_id = ?
");

$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();

/* TUGAS PRIORITAS - POSTGRESQL */
$focusStmt = $pdo->prepare("
    SELECT *
    FROM tasks
    WHERE user_id = ?
    AND status <> 'selesai'
    ORDER BY
        (deadline < CURRENT_DATE) DESC,
        deadline ASC,
        CASE difficulty
            WHEN 'Sulit' THEN 1
            WHEN 'Sedang' THEN 2
            WHEN 'Mudah' THEN 3
            ELSE 4
        END
    LIMIT 1
");

$focusStmt->execute([$userId]);
$focusTask = $focusStmt->fetch();

/* DAFTAR TUGAS */
$upcomingStmt = $pdo->prepare("
    SELECT *
    FROM tasks
    WHERE user_id = ?
    AND status <> 'selesai'
    ORDER BY deadline ASC
    LIMIT 4
");

$upcomingStmt->execute([$userId]);
$upcomingTasks = $upcomingStmt->fetchAll();

/* GRAFIK BEBAN MINGGUAN - POSTGRESQL */
$weekStmt = $pdo->prepare("
    SELECT
        EXTRACT(DOW FROM deadline)::INTEGER AS day_num,
        SUM(estimated_hours) AS hours
    FROM tasks
    WHERE user_id = ?
    AND status <> 'selesai'
    AND deadline BETWEEN
        CURRENT_DATE - INTERVAL '6 days'
        AND CURRENT_DATE + INTERVAL '7 days'
    GROUP BY EXTRACT(DOW FROM deadline)
");

$weekStmt->execute([$userId]);
$weekRows = $weekStmt->fetchAll();

/*
    PostgreSQL EXTRACT(DOW):
    Minggu = 0
    Senin  = 1
    Selasa = 2
    Rabu   = 3
    Kamis  = 4
    Jumat  = 5
    Sabtu  = 6
*/

$weekHours = array_fill(0, 7, 0);

foreach ($weekRows as $row) {
    $weekHours[(int)$row['day_num']] = (int)$row['hours'];
}

$totalWeekHours = array_sum($weekHours);
$maxWeekHours = max(1, max($weekHours));

$chartPoints = [];

foreach (array_values($weekHours) as $i => $hours) {
    $x = 8 + ($i * 47);
    $y = 76 - (($hours / $maxWeekHours) * 54);
    $chartPoints[] = $x . ',' . $y;
}

$chartPolyline = implode(' ', $chartPoints);

$focusIsOverdue = $focusTask &&
    $focusTask['deadline'] < date('Y-m-d');

$focusReason = $focusTask
    ? ($focusIsOverdue
        ? 'Deadline tugas ini sudah terlewat. Segera selesaikan agar tidak semakin menumpuk.'
        : 'Tugas ini memiliki deadline paling dekat dari daftar tugas aktifmu.')
    : 'Belum ada tugas aktif. Tambahkan tugas pertamamu untuk mulai mengatur prioritas.';

$todayLabel = date('j M');

$dayLabel = [
    'Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'
][(int)date('w')];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Command Center | Academic Space</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body class="app-body">

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a class="side-brand" href="dashboard.php">
            <span>◎</span>
        </a>

        <nav class="side-nav">

            <a class="nav-item active" href="dashboard.php">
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

            <a class="nav-item" href="#profile">
                <span class="nav-icon">⚙</span>
                <small>Pengaturan</small>
            </a>

            <a class="nav-item" href="logout.php">
                <span class="nav-icon">⎋</span>
                <small>Logout</small>
            </a>

            <div class="profile-mini">
                <span class="avatar">
                    <?= e(strtoupper(substr($firstName, 0, 1))) ?>
                </span>
                <small><?= e($firstName) ?></small>
            </div>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="page-header">

            <div>
                <p class="eyebrow">COMMAND CENTER / HARI INI</p>

                <h1>
                    Selamat datang kembali,
                    <span><?= e($firstName) ?>.</span>
                </h1>

                <p class="page-subtitle">
                    Setiap tugas punya waktunya.
                    Mulai dari yang paling penting.
                </p>
            </div>

            <div class="date-card">
                <small><?= strtoupper($dayLabel) ?></small>
                <strong><?= e($todayLabel) ?></strong>
            </div>

        </header>

        <?php if ($notice): ?>
            <div class="notice"><?= e($notice) ?></div>
        <?php endif; ?>

        <!-- TOP GRID -->
        <section class="top-grid">

            <!-- FOCUS ZONE -->
            <article class="focus-card" id="focus">

                <div class="card-heading">

                    <div>
                        <p class="section-label lime-label">
                            ◎ &nbsp; FOCUS ZONE
                        </p>

                        <p class="muted-on-dark">
                            Rekomendasi utama untuk dikerjakan sekarang
                        </p>
                    </div>

                    <span class="priority-tag">
                        PRIORITAS TINGGI
                    </span>

                </div>

                <?php if ($focusTask): ?>

                    <div class="focus-main">

                        <div class="focus-number">01</div>

                        <div class="focus-info">

                            <p class="task-kicker">
                                TUGAS PRIORITAS
                            </p>

                            <h2><?= e($focusTask['title']) ?></h2>

                            <p class="focus-subject">
                                <?= e($focusTask['subject']) ?>
                            </p>

                            <div class="task-meta">

                                <span>
                                    ◷ &nbsp;
                                    <?= e(formatDeadline($focusTask['deadline'])) ?>
                                </span>

                                <span>
                                    ◴ &nbsp;
                                    <?= (int)$focusTask['estimated_hours'] ?> jam
                                </span>

                                <span>
                                    ⌁ &nbsp;
                                    <?= e($focusTask['difficulty']) ?>
                                </span>

                            </div>

                        </div>

                    </div>

                    <div class="reason-box">

                        <span class="sparkle">✧</span>

                        <div>
                            <strong>Mengapa ini prioritas?</strong>

                            <p><?= e($focusReason) ?></p>
                        </div>

                    </div>

                    <div class="focus-actions">

                        <?php if ($focusTask['status'] === 'belum'): ?>

                            <form method="POST">
                                <input type="hidden" name="action" value="start_task">
                                <input type="hidden" name="task_id" value="<?= (int)$focusTask['id'] ?>">

                                <button class="start-button" type="submit">
                                    ▶ &nbsp; MULAI KERJAKAN
                                </button>
                            </form>

                        <?php else: ?>

                            <form method="POST">
                                <input type="hidden" name="action" value="complete_task">
                                <input type="hidden" name="task_id" value="<?= (int)$focusTask['id'] ?>">

                                <button class="start-button" type="submit">
                                    ✓ &nbsp; TANDAI SELESAI
                                </button>
                            </form>

                        <?php endif; ?>

                        <a class="text-link" href="#upcoming">
                            Lihat daftar tugas &nbsp;→
                        </a>

                    </div>

                <?php else: ?>

                    <div class="empty-focus">
                        <div class="focus-number">✳</div>

                        <div>
                            <h2>Belum ada tugas aktif</h2>

                            <p class="focus-subject">
                                Tambahkan tugas pertamamu agar dashboard
                                bisa menyusun prioritas.
                            </p>
                        </div>
                    </div>

                    <div class="reason-box">
                        <span class="sparkle">✧</span>

                        <div>
                            <strong>Siap mulai?</strong>
                            <p><?= e($focusReason) ?></p>
                        </div>
                    </div>

                    <div class="focus-actions">
                        <a class="start-button button-link" href="add_task.php">
                            ＋ &nbsp; TAMBAH TUGAS
                        </a>
                    </div>

                <?php endif; ?>

                <div class="focus-decoration"></div>

            </article>

            <!-- ACADEMIC PULSE -->
            <article class="pulse-card" id="stats">

                <div class="pulse-heading">

                    <div>
                        <p class="section-label">
                            ⌁ &nbsp; ACADEMIC PULSE
                        </p>

                        <p class="muted-on-dark">
                            Ringkasan ritme akademikmu
                        </p>
                    </div>

                    <span class="live-tag">LIVE</span>

                </div>

                <div class="stats-grid">

                    <div class="stat-cell">
                        <strong><?= (int)$stats['total'] ?></strong>
                        <span>Total tugas</span>
                    </div>

                    <div class="stat-cell">
                        <strong><?= (int)$stats['in_progress'] ?></strong>
                        <span>Dikerjakan</span>
                    </div>

                    <div class="stat-cell">
                        <strong><?= (int)$stats['completed'] ?></strong>
                        <span>Selesai</span>
                    </div>

                    <div class="stat-cell">
                        <strong><?= (int)$stats['due_soon'] ?></strong>
                        <span>Deadline dekat</span>
                    </div>

                </div>

                <div class="weekly-heading">
                    <span>Beban mingguan</span>
                    <strong><?= $totalWeekHours ?> jam</strong>
                </div>

                <div class="chart-wrap">

                    <svg viewBox="0 0 300 100">

                        <defs>
                            <linearGradient id="chartFill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#c7f36b" stop-opacity=".35"/>
                                <stop offset="100%" stop-color="#c7f36b" stop-opacity=".02"/>
                            </linearGradient>
                        </defs>

                        <polygon
                            points="<?= e($chartPolyline) ?> 290,90 8,90"
                            fill="url(#chartFill)"
                        />

                        <polyline
                            points="<?= e($chartPolyline) ?>"
                            fill="none"
                            stroke="#c7f36b"
                            stroke-width="2.4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                    </svg>

                </div>

                <div class="chart-days">
                    <span>Min</span>
                    <span>Sen</span>
                    <span>Sel</span>
                    <span>Rab</span>
                    <span>Kam</span>
                    <span>Jum</span>
                    <span>Sab</span>
                </div>

            </article>

        </section>

        <!-- LOWER GRID -->
        <section class="lower-grid">

            <!-- NEXT UP -->
            <article class="upcoming-card" id="upcoming">

                <div class="upcoming-header">

                    <div>
                        <p class="section-label dark-label">
                            ◷ &nbsp; NEXT UP
                        </p>

                        <p class="muted-text">
                            Tugas berikutnya dalam lintasanmu
                        </p>
                    </div>

                    <a href="add_task.php">Tambah tugas ＋</a>

                </div>

                <?php if ($upcomingTasks): ?>

                    <div class="task-list">

                        <?php foreach ($upcomingTasks as $index => $task): ?>

                            <div class="task-row">

                                <span class="row-number">
                                    <?= sprintf('%02d', $index + 1) ?>
                                </span>

                                <span class="status-dot <?= $task['status'] === 'dikerjakan' ? 'working' : '' ?>"></span>

                                <div class="row-task-info">

                                    <strong><?= e($task['title']) ?></strong>

                                    <small>
                                        <?= e($task['subject']) ?>
                                        ·
                                        <?= e(formatDeadline($task['deadline'])) ?>
                                    </small>

                                </div>

                                <span class="deadline-pill <?= strtotime($task['deadline']) < strtotime('today') ? 'late' : '' ?>">
                                    <?= e(deadlineLabel($task['deadline'])) ?>
                                </span>

                                <form method="POST" class="row-action">

                                    <input type="hidden" name="action" value="complete_task">

                                    <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">

                                    <button type="submit" aria-label="Tandai selesai">
                                        →
                                    </button>

                                </form>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-list">
                        Belum ada tugas. Tambahkan tugas untuk melihat daftar deadline di sini.
                    </div>

                <?php endif; ?>

            </article>

            <!-- QUICK ADD -->
            <article class="add-task-card" id="add-task">

                <div class="add-card-heading">

                    <div>
                        <p class="section-label dark-label">
                            ＋ &nbsp; QUICK ADD
                        </p>

                        <p class="muted-text">
                            Catat tugas baru dengan cepat
                        </p>
                    </div>

                </div>

                <form method="POST" class="quick-form">

                    <input type="hidden" name="action" value="add_task">

                    <label for="title">Nama tugas</label>

                    <input
                        id="title"
                        name="title"
                        type="text"
                        maxlength="180"
                        placeholder="Contoh: Revisi laporan praktikum"
                        required
                    >

                    <label for="subject">Mata kuliah / kategori</label>

                    <input
                        id="subject"
                        name="subject"
                        type="text"
                        maxlength="100"
                        placeholder="Contoh: Kalkulus"
                    >

                    <div class="form-two">

                        <div>
                            <label for="deadline">Deadline</label>

                            <input
                                id="deadline"
                                name="deadline"
                                type="date"
                                min="<?= date('Y-m-d') ?>"
                                required
                            >
                        </div>

                        <div>
                            <label for="estimated_hours">Estimasi (jam)</label>

                            <input
                                id="estimated_hours"
                                name="estimated_hours"
                                type="number"
                                min="1"
                                max="99"
                                value="2"
                            >
                        </div>

                    </div>

                    <label for="difficulty">Kesulitan</label>

                    <select id="difficulty" name="difficulty">
                        <option>Mudah</option>
                        <option selected>Sedang</option>
                        <option>Sulit</option>
                    </select>

                    <button class="add-button" type="submit">
                        Simpan tugas <span>＋</span>
                    </button>

                </form>

            </article>

        </section>

        <footer class="page-footer">
            Kelompok 5 punya <span>·</span>
            Task Mate
        </footer>

    </main>

</div>

</body>
</html>
