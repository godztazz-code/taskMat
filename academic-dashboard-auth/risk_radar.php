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

function formatTanggalIndo(string $dateStr): string
{
    $months = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $m = (int) date('n', $ts);
    return date('j', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

$appSettings = getAppSettings($pdo, $userId);
$sensitivity = $appSettings['risk_sensitivity'];

$thresholds = match ($sensitivity) {
    'ketat' => ['high' => 8, 'medium' => 5],
    'santai' => ['high' => 12, 'medium' => 8],
    default => ['high' => 10, 'medium' => 6],
};

$stmt = $pdo->prepare("
    SELECT *
    FROM tasks
    WHERE user_id = ? AND status <> 'selesai'
    ORDER BY deadline ASC, id ASC
");
$stmt->execute([$userId]);
$rawTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = new DateTimeImmutable('today');
$tasks = [];

foreach ($rawTasks as $t) {
    $deadlineDate = new DateTimeImmutable((string) $t['deadline']);
    $daysLeft = (int) $today->diff($deadlineDate)->format('%r%a');
    $hours = max(1, (int) $t['estimated_hours']);
    $difficulty = (string) $t['difficulty'];
    $status = (string) $t['status'];

    // Skor Risiko Maksimal 14
    // 1. Urgensi deadline (1-6)
    if ($daysLeft < 0) {
        $deadlineScore = 6;
    } elseif ($daysLeft === 0) {
        $deadlineScore = 5;
    } elseif ($daysLeft <= 2) {
        $deadlineScore = 4;
    } elseif ($daysLeft <= 4) {
        $deadlineScore = 3;
    } elseif ($daysLeft <= 7) {
        $deadlineScore = 2;
    } else {
        $deadlineScore = 1;
    }

    // 2. Beban jam pengerjaan (1-4)
    if ($hours >= 5) {
        $effortScore = 4;
    } elseif ($hours >= 3) {
        $effortScore = 3;
    } elseif ($hours === 2) {
        $effortScore = 2;
    } else {
        $effortScore = 1;
    }

    // 3. Tingkat kesulitan (1-3)
    if ($difficulty === 'Sulit') {
        $diffScore = 3;
    } elseif ($difficulty === 'Sedang') {
        $diffScore = 2;
    } else {
        $diffScore = 1;
    }

    // 4. Progres belum dimulai (+1)
    $progressScore = ($status === 'belum') ? 1 : 0;

    $score = min(14, $deadlineScore + $effortScore + $diffScore + $progressScore);

    if ($score >= $thresholds['high']) {
        $riskKey = 'tinggi';
        $riskBadge = 'TINGGI RISK';
        $advice = 'Mulai pengerjaan hari ini dan pecah tugas menjadi beberapa bagian.';
    } elseif ($score >= $thresholds['medium']) {
        $riskKey = 'sedang';
        $riskBadge = 'SEDANG RISK';
        $advice = 'Jadwalkan waktu fokus dalam 1–2 hari ke depan agar tidak mendekati deadline.';
    } else {
        $riskKey = 'rendah';
        $riskBadge = 'RENDAH RISK';
        $advice = 'Pantau secara berkala dan cicil pengerjaan agar beban tidak menumpuk.';
    }

    if ($daysLeft < 0) {
        $dayDesc = 'deadline sudah terlewat ' . abs($daysLeft) . ' hari';
    } elseif ($daysLeft === 0) {
        $dayDesc = 'deadline hari ini';
    } else {
        $dayDesc = $daysLeft . ' hari menuju deadline';
    }

    $progressPct = ($status === 'dikerjakan') ? '50%' : '0%';
    $reason = sprintf(
        '%s; estimasi pekerjaan tersisa %.1f jam; tingkat kesulitan %s; progres saat ini %s.',
        $dayDesc,
        (float) $hours,
        strtolower($difficulty),
        $progressPct
    );

    $tasks[] = [
        'id' => (int) $t['id'],
        'title' => (string) $t['title'],
        'subject' => (string) $t['subject'],
        'deadline' => (string) $t['deadline'],
        'deadline_label' => formatTanggalIndo((string) $t['deadline']),
        'estimated_hours' => $hours,
        'difficulty' => $difficulty,
        'status' => $status,
        'score' => $score,
        'risk_key' => $riskKey,
        'risk_badge' => $riskBadge,
        'reason' => $reason,
        'advice' => $advice,
    ];
}

usort($tasks, function (array $a, array $b): int {
    if ($b['score'] !== $a['score']) {
        return $b['score'] <=> $a['score'];
    }
    return strcmp($a['deadline'], $b['deadline']);
});

$highCount = count(array_filter($tasks, fn(array $t): bool => $t['risk_key'] === 'tinggi'));
$mediumCount = count(array_filter($tasks, fn(array $t): bool => $t['risk_key'] === 'sedang'));
$lowCount = count(array_filter($tasks, fn(array $t): bool => $t['risk_key'] === 'rendah'));

$selected = $tasks[0] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risk Radar | Academic Space</title>
    <link rel="stylesheet" href="assets/css/risk_radar.css">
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

            <a class="nav-item active" href="risk_radar.php">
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
                <p class="eyebrow">EARLY WARNING SYSTEM</p>
                <h1>Risk Radar</h1>
                <p class="page-subtitle">
                    Deteksi dini hambatan akademik sebelum berubah menjadi keterlambatan.
                </p>
            </div>

            <div class="disclaimer-pill">
                <span>ⓘ</span>
                <span>ESTIMASI, BUKAN PREDIKSI PASTI</span>
            </div>
        </header>

        <section class="radar-layout">

            <!-- LEFT PANEL: RISK LIST -->
            <article class="radar-list-card">

                <div class="radar-summary-bar">
                    <div class="summary-item">
                        <div class="sum-top">
                            <i class="dot tinggi"></i>
                            <strong><?= $highCount ?></strong>
                        </div>
                        <small>TINGGI RISK</small>
                    </div>

                    <div class="summary-item">
                        <div class="sum-top">
                            <i class="dot sedang"></i>
                            <strong><?= $mediumCount ?></strong>
                        </div>
                        <small>SEDANG RISK</small>
                    </div>

                    <div class="summary-item">
                        <div class="sum-top">
                            <i class="dot rendah"></i>
                            <strong><?= $lowCount ?></strong>
                        </div>
                        <small>RENDAH RISK</small>
                    </div>
                </div>

                <div class="risk-list" id="risk-list">
                    <?php if (!empty($tasks)): ?>
                        <?php foreach ($tasks as $idx => $task): ?>
                            <button
                                type="button"
                                class="risk-row <?= e($task['risk_key']) ?> <?= $idx === 0 ? 'selected' : '' ?>"
                                data-task-id="<?= (int) $task['id'] ?>"
                            >
                                <span class="row-accent <?= e($task['risk_key']) ?>"></span>

                                <div class="row-main">
                                    <span class="row-subject"><?= e($task['subject']) ?></span>
                                    <strong class="row-title"><?= e($task['title']) ?></strong>
                                </div>

                                <div class="row-right">
                                    <div class="row-deadline">
                                        <small>Deadline</small>
                                        <strong><?= e($task['deadline_label']) ?></strong>
                                    </div>

                                    <span class="risk-pill <?= e($task['risk_key']) ?>">
                                        <?= e($task['risk_badge']) ?>
                                    </span>

                                    <span class="row-arrow">→</span>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-radar">
                            <p>Belum ada tugas aktif untuk dipantau oleh Risk Radar.</p>
                            <a href="add_task.php" class="empty-add-link">+ Tambah Tugas</a>
                        </div>
                    <?php endif; ?>
                </div>

            </article>

            <!-- RIGHT PANEL: RISK INSIGHT -->
            <aside class="insight-card" id="insight-card">

                <?php if ($selected): ?>
                    <div class="radar-gauge" id="radar-gauge">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle cx="60" cy="60" r="46" fill="none" stroke="#e4e6ed" stroke-width="4" stroke-dasharray="10 6"/>
                            <circle cx="60" cy="60" r="32" fill="none" stroke="#e9ebf1" stroke-width="5"/>
                            <line x1="60" y1="60" x2="94" y2="26" stroke="#7888f5" stroke-width="2.2" stroke-linecap="round"/>
                            <circle id="gauge-ring" cx="60" cy="60" r="19" fill="#ffffff" stroke="<?= $selected['risk_key'] === 'tinggi' ? '#ed777f' : ($selected['risk_key'] === 'sedang' ? '#f0c15d' : '#7888f5') ?>" stroke-width="3.5"/>
                        </svg>
                        <strong id="gauge-score" class="gauge-score <?= e($selected['risk_key']) ?>">
                            <?= (int) $selected['score'] ?>
                        </strong>
                    </div>

                    <p class="insight-eyebrow">RISK INSIGHT</p>
                    <h2 id="insight-title"><?= e($selected['title']) ?></h2>
                    <p class="insight-subject" id="insight-subject"><?= e($selected['subject']) ?></p>

                    <div class="insight-banner <?= e($selected['risk_key']) ?>" id="insight-banner">
                        <strong id="insight-badge"><?= e($selected['risk_badge']) ?></strong>
                        <span id="insight-score">Skor <?= (int) $selected['score'] ?>/14</span>
                    </div>

                    <div class="insight-block">
                        <small>ALASAN RISIKO</small>
                        <p id="insight-reason"><?= e($selected['reason']) ?></p>
                    </div>

                    <div class="advice-box">
                        <small>TINDAKAN DISARANKAN</small>
                        <p id="insight-advice"><?= e($selected['advice']) ?></p>
                    </div>

                    <a
                        id="insight-link"
                        href="my_task.php?search=<?= urlencode($selected['title']) ?>"
                        class="insight-cta"
                    >
                        Buka ruang tugas <span>→</span>
                    </a>

                    <p class="insight-footnote">
                        Penilaian ini adalah estimasi berbasis data tugas, bukan jaminan hasil.
                    </p>
                <?php else: ?>
                    <div class="empty-insight">
                        <div class="radar-gauge">
                            <svg viewBox="0 0 120 120" aria-hidden="true">
                                <circle cx="60" cy="60" r="46" fill="none" stroke="#e4e6ed" stroke-width="4" stroke-dasharray="10 6"/>
                                <circle cx="60" cy="60" r="32" fill="none" stroke="#e9ebf1" stroke-width="5"/>
                                <circle cx="60" cy="60" r="19" fill="#ffffff" stroke="#d5d8e2" stroke-width="3"/>
                            </svg>
                            <strong class="gauge-score rendah">0</strong>
                        </div>
                        <h2>Semua tugas aman</h2>
                        <p class="insight-footnote">Tambahkan tugas baru untuk melihat analisis risiko di sini.</p>
                    </div>
                <?php endif; ?>

            </aside>

        </section>

        <footer class="page-footer">
            Academic Space <span>·</span> Early Warning System · Sensitivitas: <?= e(ucfirst($sensitivity)) ?>
        </footer>

    </main>

</div>

<script>
window.RISK_RADAR_TASKS = <?= json_encode($tasks, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="assets/js/risk_radar.js"></script>

</body>
</html>
