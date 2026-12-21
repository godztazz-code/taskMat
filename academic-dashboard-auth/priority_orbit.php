
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$userId = (int) $_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// AMBIL DATA TUGAS
$stmt = $pdo->prepare("
    SELECT *
    FROM tasks
    WHERE user_id = ? AND status != 'selesai'
    ORDER BY deadline ASC
");

$stmt->execute([$userId]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HITUNG PRIORITAS
$today = new DateTime('today');

foreach ($tasks as &$task) {
    $deadline = new DateTime($task['deadline']);
    $daysLeft = (int)$today->diff($deadline)->format('%r%a');

    $score = 0;

    // PRIORITAS BERDASARKAN DEADLINE
    if ($daysLeft < 0) {
        $score += 60;
    } elseif ($daysLeft === 0) {
        $score += 50;
    } elseif ($daysLeft <= 2) {
        $score += 40;
    } elseif ($daysLeft <= 5) {
        $score += 25;
    } else {
        $score += 10;
    }

    // BERDASARKAN KESULITAN
    if ($task['difficulty'] === 'Sulit') {
        $score += 30;
    } elseif ($task['difficulty'] === 'Sedang') {
        $score += 20;
    } else {
        $score += 10;
    }

    // BERDASARKAN ESTIMASI WAKTU
    $score += min((int)$task['estimated_hours'] * 2, 20);

    $task['score'] = $score;
    $task['days_left'] = $daysLeft;

    if ($score >= 70) {
        $task['priority'] = 'Tinggi';
        $task['color'] = '#ed777f';
    } elseif ($score >= 45) {
        $task['priority'] = 'Sedang';
        $task['color'] = '#f0c15d';
    } else {
        $task['priority'] = 'Rendah';
        $task['color'] = '#7888f5';
    }

    // ALASAN PRIORITAS
    $reasons = [];

    if ($daysLeft < 0) {
        $reasons[] = 'deadline telah lewat';
    } elseif ($daysLeft === 0) {
        $reasons[] = 'deadline hari ini';
    } elseif ($daysLeft <= 2) {
        $reasons[] = 'deadline sangat dekat';
    }

    if ($task['difficulty'] === 'Sulit') {
        $reasons[] = 'tingkat kesulitan tinggi';
    }

    if ((int)$task['estimated_hours'] >= 3) {
        $reasons[] = 'membutuhkan waktu pengerjaan cukup lama';
    }

    if (empty($reasons)) {
        $reasons[] = 'deadline masih cukup jauh dan beban pengerjaan relatif ringan';
    }

    $task['reason'] = ucfirst(implode(', ', $reasons)) . '.';
}
unset($task);

// URUTKAN DARI PRIORITAS TERTINGGI
usort($tasks, function($a, $b) {
    return $b['score'] <=> $a['score'];
});

// STATISTIK
$total = count($tasks);

$high = count(array_filter($tasks, fn($t) => $t['priority'] === 'Tinggi'));
$medium = count(array_filter($tasks, fn($t) => $t['priority'] === 'Sedang'));
$low = count(array_filter($tasks, fn($t) => $t['priority'] === 'Rendah'));

$selected = $tasks[0] ?? null;

$userName = $_SESSION['user_name'] ?? 'Mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Priority Orbit | Academic Space</title>

    <link rel="stylesheet" href="assets/css/priority_orbit.css">
</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a href="dashboard.php" class="brand">◎</a>

        <nav class="side-nav">

            <a href="dashboard.php" class="nav-item">
                <span>▦</span>
                <small>Overview</small>
            </a>

            <a href="my_task.php" class="nav-item">
                <span>☷</span>
                <small>My Tasks</small>
            </a>

            <a href="priority_orbit.php" class="nav-item active">
                <span>◎</span>
                <small>Priority Orbit</small>
            </a>

            <a href="study_planner.php" class="nav-item">
                <span>◫</span>
                <small>Study Planner</small>
            </a>


            <a href="dashboard.php#stats" class="nav-item">
                <span>◉</span>
                <small>Risk Radar</small>
            </a>

        </nav>

        <div class="side-bottom">
            <a href="logout.php" class="nav-item">
                <span>⎋</span>
                <small>Logout</small>
            </a>

            <span class="avatar">
                <?= e(strtoupper(substr($userName, 0, 1))) ?>
            </span>
            <small><?= e($userName) ?></small>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">

            <p class="eyebrow">PRIORITY NAVIGATION</p>

            <h1>Priority Orbit</h1>

            <p>
                Jarak ke pusat menunjukkan seberapa cepat tugas
                membutuhkan perhatianmu.
            </p>

        </header>

        <!-- ORBIT DAN DETAIL -->
        <section class="orbit-layout">

            <div class="orbit-card">

                <div class="orbit-label label-low">RENDAH</div>
                <div class="orbit-label label-medium">SEDANG</div>
                <div class="orbit-label label-high">TINGGI</div>

                <div class="orbit">

                    <div class="orbit-ring ring-low"></div>
                    <div class="orbit-ring ring-medium"></div>
                    <div class="orbit-ring ring-high"></div>

                    <div class="orbit-center">
                        <span>NOW</span>
                    </div>

                    <?php foreach ($tasks as $i => $task): ?>

                        <?php
                        // POSISI NODE BERDASARKAN PRIORITAS
                        $angle = ($i * 137.5) * M_PI / 180;

                        if ($task['priority'] === 'Tinggi') {
                            $radius = 65 + ($i % 2) * 15;
                        } elseif ($task['priority'] === 'Sedang') {
                            $radius = 125 + ($i % 3) * 12;
                        } else {
                            $radius = 195 + ($i % 3) * 12;
                        }

                        $x = 50 + cos($angle) * $radius / 620 * 100;
                        $y = 50 + sin($angle) * $radius / 330 * 100;
                        ?>

                        <button
                            type="button"
                            class="orbit-node <?= strtolower($task['priority']) ?>"
                            style="left:<?= $x ?>%;top:<?= $y ?>%;"
                            data-id="<?= (int)$task['id'] ?>"
                            aria-label="<?= e($task['title']) ?>"
                            title="<?= e($task['title']) ?>"
                        >
                            <?= e(strtoupper(substr($task['title'], 0, 2))) ?>
                        </button>

                    <?php endforeach; ?>

                </div>

                <div class="orbit-legend">
                    <span><i class="dot high"></i> Tinggi</span>
                    <span><i class="dot medium"></i> Sedang</span>
                    <span><i class="dot low"></i> Rendah</span>
                </div>

                <div class="orbit-count">
                    <?= $total ?> tugas aktif
                </div>

            </div>

            <!-- DETAIL NODE -->
            <aside class="detail-card">

                <div class="detail-top">
                    <span>NODE TERPILIH</span>

                    <span id="detail-priority" class="priority-badge">
                        <?= $selected ? e(strtoupper($selected['priority'])) : '-' ?>
                    </span>
                </div>

                <div id="detail-content">

                    <?php if ($selected): ?>

                        <h2><?= e($selected['title']) ?></h2>

                        <p class="subject">
                            <?= e($selected['subject']) ?>
                        </p>

                        <div class="detail-info">

                            <div>
                                <small>Deadline</small>
                                <strong>
                                    <?= e(date('d M Y', strtotime($selected['deadline']))) ?>
                                </strong>
                            </div>

                            <div>
                                <small>Kesulitan</small>
                                <strong><?= e($selected['difficulty']) ?></strong>
                            </div>

                            <div>
                                <small>Estimasi</small>
                                <strong><?= (int)$selected['estimated_hours'] ?> jam</strong>
                            </div>

                        </div>

                        <div class="reason-box">
                            <strong>✧ Alasan posisi orbit</strong>
                            <p><?= e($selected['reason']) ?></p>
                        </div>

                        <a
                            href="my_tasks.php?search=<?= urlencode($selected['title']) ?>"
                            class="detail-button"
                        >
                            Buka detail <span>→</span>
                        </a>

                    <?php else: ?>

                        <div class="empty-detail">
                            <h2>Belum ada tugas aktif</h2>
                            <p>Tambahkan tugas untuk melihat Priority Orbit.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </aside>

        </section>

        <!-- DAFTAR ALTERNATIF -->
        <section class="alternative-card">

            <div class="alternative-heading">
                <h3>DAFTAR ALTERNATIF / AKSESIBILITAS</h3>
                <span><?= $total ?> tugas aktif</span>
            </div>

            <div class="alternative-list">

                <?php if ($tasks): ?>

                    <?php foreach ($tasks as $task): ?>

                        <button
                            type="button"
                            class="alternative-item"
                            data-id="<?= (int)$task['id'] ?>"
                        >

                            <i class="dot <?= strtolower($task['priority']) ?>"></i>

                            <strong><?= e($task['title']) ?></strong>

                            <span class="alt-subject">
                                <?= e($task['subject']) ?>
                            </span>

                            <span class="alt-priority">
                                <?= e($task['priority']) ?>
                            </span>

                            <span class="arrow">→</span>

                        </button>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="empty-list">
                        Belum ada tugas. Tambahkan tugas terlebih dahulu.
                    </p>

                <?php endif; ?>

            </div>

        </section>

        <footer>
            Academic Space · Priority Navigation System
        </footer>

    </main>

</div>

<script>
const taskData = <?= json_encode(
    $tasks,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

function selectTask(id) {

    const task = taskData.find(t => Number(t.id) === Number(id));

    if (!task) return;

    const priority = task.priority.toLowerCase();

    const deadline = new Date(task.deadline + 'T00:00:00');

    const formattedDate = deadline.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric'
    });

    document.getElementById('detail-priority').textContent =
        task.priority.toUpperCase();

    document.getElementById('detail-priority').className =
        'priority-badge ' + priority;

    document.getElementById('detail-content').innerHTML = `
        <h2>${escapeHTML(task.title)}</h2>

        <p class="subject">${escapeHTML(task.subject)}</p>

        <div class="detail-info">
            <div>
                <small>Deadline</small>
                <strong>${formattedDate}</strong>
            </div>

            <div>
                <small>Kesulitan</small>
                <strong>${escapeHTML(task.difficulty)}</strong>
            </div>

            <div>
                <small>Estimasi</small>
                <strong>${Number(task.estimated_hours)} jam</strong>
            </div>
        </div>

        <div class="reason-box">
            <strong>✧ Alasan posisi orbit</strong>
            <p>${escapeHTML(task.reason)}</p>
        </div>

        <a href="my_tasks.php?search=${encodeURIComponent(task.title)}"
           class="detail-button">
            Buka detail <span>→</span>
        </a>
    `;

    document.querySelectorAll('.orbit-node, .alternative-item')
        .forEach(node => {
            node.classList.toggle(
                'selected',
                Number(node.dataset.id) === Number(id)
            );
        });
}

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

document.querySelectorAll('[data-id]').forEach(node => {
    node.addEventListener('click', () => {
        selectTask(node.dataset.id);
    });
});

// PILIH NODE PERTAMA
if (taskData.length > 0) {
    selectTask(taskData[0].id);
}
</script>

</body>
</html>
