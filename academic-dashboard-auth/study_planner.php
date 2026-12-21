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

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $taskId = (int) ($_POST['task_id'] ?? 0);
    $isAjax = (
        strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || ($_POST['ajax'] ?? '') === '1'
    );

    $statusMap = [
        'start_task' => 'dikerjakan',
        'complete_task' => 'selesai',
        'reopen_task' => 'belum',
    ];

    if (isset($statusMap[$action]) && $taskId > 0) {
        $newStatus = $statusMap[$action];
        $updStmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
        $updStmt->execute([$newStatus, $taskId, $userId]);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => true,
                'task_id' => $taskId,
                'status' => $newStatus,
            ]);
            exit;
        }

        header('Location: study_planner.php?updated=1');
        exit;
    }
}

$stmt = $pdo->prepare('
    SELECT *
    FROM tasks
    WHERE user_id = ?
    ORDER BY deadline ASC, id ASC
');
$stmt->execute([$userId]);
$rawTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = new DateTimeImmutable('today');
$todayStr = $today->format('Y-m-d');
$weekEndStr = $today->modify('+7 days')->format('Y-m-d');

$stats = [
    'active' => 0,
    'due_week' => 0,
    'overdue' => 0,
    'completed' => 0,
];

$tasksForJs = [];

foreach ($rawTasks as $t) {
    $deadlineStr = (string) $t['deadline'];
    $deadlineDate = new DateTimeImmutable($deadlineStr);
    $daysLeft = (int) $today->diff($deadlineDate)->format('%r%a');
    $status = (string) $t['status'];

    if ($status === 'selesai') {
        $stats['completed']++;
    } else {
        $stats['active']++;
        if ($deadlineStr < $todayStr) {
            $stats['overdue']++;
        } elseif ($deadlineStr <= $weekEndStr) {
            $stats['due_week']++;
        }
    }

    // Skor prioritas konsisten dengan Priority Orbit
    if ($daysLeft < 0) {
        $score = 60;
    } elseif ($daysLeft === 0) {
        $score = 50;
    } elseif ($daysLeft <= 2) {
        $score = 40;
    } elseif ($daysLeft <= 5) {
        $score = 25;
    } else {
        $score = 10;
    }

    if ($t['difficulty'] === 'Sulit') {
        $score += 30;
    } elseif ($t['difficulty'] === 'Sedang') {
        $score += 20;
    } else {
        $score += 10;
    }

    $score += min((int) $t['estimated_hours'] * 2, 20);

    if ($score >= 70) {
        $priority = 'Tinggi';
    } elseif ($score >= 45) {
        $priority = 'Sedang';
    } else {
        $priority = 'Rendah';
    }

    $tasksForJs[] = [
        'id' => (int) $t['id'],
        'title' => (string) $t['title'],
        'subject' => (string) $t['subject'],
        'deadline' => $deadlineStr,
        'estimated_hours' => (int) $t['estimated_hours'],
        'difficulty' => (string) $t['difficulty'],
        'status' => $status,
        'priority' => $priority,
        'days_left' => $daysLeft,
    ];
}

$todayLabel = date('j M');
$dayLabel = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int) date('w')];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Planner | Academic Space</title>
    <link rel="stylesheet" href="assets/css/study_planner.css">
</head>
<body>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a class="side-brand" href="dashboard.php">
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

            <a class="nav-item active" href="study_planner.php">
                <span class="nav-icon">◫</span>
                <small>Study Planner</small>
            </a>

            <a class="nav-item" href="dashboard.php#stats">
                <span class="nav-icon">◉</span>
                <small>Risk Radar</small>
            </a>

        </nav>

        <div class="side-bottom">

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
                <p class="eyebrow">COMMAND CENTER / STUDY PLANNER</p>
                <h1>Kalender <span>Tugas.</span></h1>
                <p class="page-subtitle">
                    Pantau seluruh deadline dan prioritas tugas akademikmu dalam tampilan kalender yang rapi.
                </p>
            </div>

            <div class="header-actions">
                <a href="add_task.php" class="add-task-button">+ Tambah Tugas</a>
                <div class="date-card">
                    <small><?= strtoupper($dayLabel) ?></small>
                    <strong><?= e($todayLabel) ?></strong>
                </div>
            </div>
        </header>

        <!-- RINGKASAN -->
        <section class="summary-grid" aria-label="Ringkasan tugas">
            <article class="summary-card">
                <span class="summary-label">Tugas Aktif</span>
                <strong class="summary-value" id="stat-active"><?= (int) $stats['active'] ?></strong>
                <small class="summary-sub">Belum diselesaikan</small>
            </article>

            <article class="summary-card">
                <span class="summary-label">Deadline 7 Hari</span>
                <strong class="summary-value" id="stat-week"><?= (int) $stats['due_week'] ?></strong>
                <small class="summary-sub">Minggu ini</small>
            </article>

            <article class="summary-card <?= $stats['overdue'] > 0 ? 'card-warn' : '' ?>">
                <span class="summary-label">Terlambat</span>
                <strong class="summary-value" id="stat-overdue"><?= (int) $stats['overdue'] ?></strong>
                <small class="summary-sub">Melewati deadline</small>
            </article>

            <article class="summary-card">
                <span class="summary-label">Selesai</span>
                <strong class="summary-value" id="stat-completed"><?= (int) $stats['completed'] ?></strong>
                <small class="summary-sub">Tugas tuntas</small>
            </article>
        </section>

        <!-- KALENDER TUGAS -->
        <section class="calendar-card">

            <div class="calendar-toolbar">
                <div class="toolbar-left">
                    <div class="view-switcher" role="tablist" aria-label="Tampilan kalender">
                        <button type="button" class="view-btn active" data-view="month" role="tab" aria-selected="true">
                            Bulanan
                        </button>
                        <button type="button" class="view-btn" data-view="week" role="tab" aria-selected="false">
                            Mingguan
                        </button>
                    </div>

                    <div class="date-nav">
                        <button type="button" class="nav-arrow-btn" id="btn-today">Hari Ini</button>
                        <button type="button" class="nav-icon-btn" id="btn-prev" aria-label="Periode sebelumnya">‹</button>
                        <span class="range-label" id="calendar-range-label">-</span>
                        <button type="button" class="nav-icon-btn" id="btn-next" aria-label="Periode berikutnya">›</button>
                    </div>
                </div>

                <div class="toolbar-right">
                    <div class="status-filter" id="status-filter">
                        <button type="button" class="filter-btn active" data-status="all">Semua</button>
                        <button type="button" class="filter-btn" data-status="active">Aktif</button>
                        <button type="button" class="filter-btn" data-status="completed">Selesai</button>
                    </div>

                    <div class="priority-legend">
                        <span><i class="legend-dot high"></i> Tinggi</span>
                        <span><i class="legend-dot medium"></i> Sedang</span>
                        <span><i class="legend-dot low"></i> Rendah</span>
                        <span><i class="legend-dot done"></i> Selesai</span>
                    </div>
                </div>
            </div>

            <!-- BULANAN -->
            <div id="month-view-panel" class="calendar-view-panel">
                <div class="month-scroll">
                    <div class="month-grid" id="month-grid"></div>
                </div>
            </div>

            <!-- MINGGUAN -->
            <div id="week-view-panel" class="calendar-view-panel hidden">
                <div class="week-columns" id="week-columns"></div>
            </div>

            <?php if (empty($rawTasks)): ?>
                <div class="calendar-empty-banner">
                    <p>Belum ada tugas tercatat. Tambahkan tugas pertamamu untuk melihatnya langsung di kalender.</p>
                    <a href="add_task.php" class="btn-secondary-link">+ Tambah Tugas Pertama</a>
                </div>
            <?php endif; ?>

        </section>

        <footer class="page-footer">
            Academic Space <span>·</span> Organize your academic life.
        </footer>

    </main>

</div>

<!-- MODAL DETAIL TUGAS -->
<div class="modal-backdrop hidden" id="task-modal" aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-top">
            <span class="priority-pill" id="modal-priority">PRIORITAS</span>
            <button type="button" class="modal-close" id="modal-close-btn" aria-label="Tutup detail">×</button>
        </div>

        <h2 id="modal-title">Nama Tugas</h2>
        <p class="modal-subject" id="modal-subject">Mata Kuliah</p>

        <div class="modal-grid">
            <div>
                <small>Deadline</small>
                <strong id="modal-deadline">-</strong>
            </div>
            <div>
                <small>Keterangan Waktu</small>
                <strong id="modal-deadline-note">-</strong>
            </div>
            <div>
                <small>Estimasi Pengerjaan</small>
                <strong id="modal-hours">-</strong>
            </div>
            <div>
                <small>Tingkat Kesulitan</small>
                <strong id="modal-difficulty">-</strong>
            </div>
            <div>
                <small>Status Tugas</small>
                <strong id="modal-status">-</strong>
            </div>
        </div>

        <div class="modal-actions">
            <a href="my_task.php" id="modal-task-link" class="btn-secondary">Buka di My Tasks</a>
            <button type="button" id="modal-start-btn" class="btn-secondary hidden">▶ Mulai Kerjakan</button>
            <button type="button" id="modal-complete-btn" class="btn-primary-lime">✓ Tandai Selesai</button>
        </div>
    </div>
</div>

<!-- MODAL DAFTAR TUGAS PER TANGGAL (UNTUK "+X LAINNYA" DI BULANAN) -->
<div class="modal-backdrop hidden" id="day-modal" aria-hidden="true">
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="day-modal-title">
        <div class="modal-top">
            <span class="eyebrow modal-eyebrow">TUGAS PADA TANGGAL</span>
            <button type="button" class="modal-close" id="day-modal-close-btn" aria-label="Tutup">×</button>
        </div>
        <h2 id="day-modal-title">-</h2>
        <div class="day-modal-list" id="day-modal-list"></div>
    </div>
</div>

<script>
window.CALENDAR_DATA = {
    tasks: <?= json_encode($tasksForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    today: <?= json_encode($todayStr) ?>
};
</script>
<script src="assets/js/study_planner.js"></script>

</body>
</html>
