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

// PROSES UPDATE STATUS DAN HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $taskId = (int)($_POST['task_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = $pdo->prepare(
            "DELETE FROM tasks WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$taskId, $userId]);
    }

    if ($action === 'start') {
        $stmt = $pdo->prepare(
            "UPDATE tasks SET status = 'dikerjakan'
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$taskId, $userId]);
    }

    if ($action === 'complete') {
        $stmt = $pdo->prepare(
            "UPDATE tasks SET status = 'selesai'
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$taskId, $userId]);
    }

    header('Location: my_task.php');
    exit;
}

// FILTER STATUS
$filter = $_GET['status'] ?? 'semua';

$allowedFilters = [
    'semua',
    'belum',
    'dikerjakan',
    'selesai'
];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'semua';
}

// PENCARIAN
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM tasks WHERE user_id = ?";
$params = [$userId];

if ($filter !== 'semua') {
    $sql .= " AND status = ?";
    $params[] = $filter;
}

if ($search !== '') {
    $sql .= " AND (title ILIKE ? OR subject ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= "
    ORDER BY
    CASE status
        WHEN 'dikerjakan' THEN 1
        WHEN 'belum' THEN 2
        WHEN 'selesai' THEN 3
    END,
    deadline ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// STATISTIK
$countStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status = 'belum') AS pending,
        COUNT(*) FILTER (WHERE status = 'dikerjakan') AS progress,
        COUNT(*) FILTER (WHERE status = 'selesai') AS completed
    FROM tasks
    WHERE user_id = ?
");

$countStmt->execute([$userId]);
$counts = $countStmt->fetch();

$userName = $_SESSION['user_name'] ?? 'Mahasiswa';
$firstName = explode(' ', trim($userName))[0] ?: 'Mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Tasks | Academic Space</title>

    <link rel="stylesheet" href="assets/css/my_tasks.css">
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

            <a href="my_task.php" class="nav-item active">
                <span>☷</span>
                <small>My Tasks</small>
            </a>

            <a href="priority_orbit.php" class="nav-item">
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
                <?= e(strtoupper(substr($firstName, 0, 1))) ?>
            </span>

            <small><?= e($firstName) ?></small>

        </div>

    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <header class="page-header">

            <div>
                <p class="eyebrow">COMMAND CENTER / MY TASKS</p>

                <h1>Kelola <span>Tugasmu.</span></h1>

                <p class="subtitle">
                    Semua tugas akademikmu dalam satu tempat.
                    Atur prioritas dan selesaikan satu per satu.
                </p>
            </div>

            <a href="add_task.php" class="add-task-button">
                + Tambah Tugas
            </a>

        </header>

        <!-- STATISTIK -->
        <section class="stats">

            <div class="stat-card">
                <span>Total Tugas</span>
                <strong><?= (int)$counts['total'] ?></strong>
            </div>

            <div class="stat-card">
                <span>Belum Dikerjakan</span>
                <strong><?= (int)$counts['pending'] ?></strong>
            </div>

            <div class="stat-card">
                <span>Sedang Dikerjakan</span>
                <strong><?= (int)$counts['progress'] ?></strong>
            </div>

            <div class="stat-card">
                <span>Selesai</span>
                <strong><?= (int)$counts['completed'] ?></strong>
            </div>

        </section>

        <!-- TASK CONTENT -->
        <section class="task-container">

            <div class="task-heading">

                <div>
                    <h2>Daftar Tugas</h2>
                    <p>Kelola dan pantau perkembangan tugasmu.</p>
                </div>

                <span class="task-total">
                    <?= count($tasks) ?> tugas ditemukan
                </span>

            </div>

            <!-- SEARCH -->
            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Cari nama tugas atau mata kuliah..."
                    value="<?= e($search) ?>"
                >

                <input
                    type="hidden"
                    name="status"
                    value="<?= e($filter) ?>"
                >

                <button type="submit">Cari</button>

            </form>

            <!-- FILTER -->
            <div class="filter-tabs">

                <?php
                $filters = [
                    'semua' => 'Semua',
                    'belum' => 'Belum Dikerjakan',
                    'dikerjakan' => 'Dikerjakan',
                    'selesai' => 'Selesai'
                ];
                ?>

                <?php foreach ($filters as $key => $label): ?>

                    <a
                        href="?status=<?= e($key) ?>&search=<?= urlencode($search) ?>"
                        class="<?= $filter === $key ? 'selected' : '' ?>"
                    >
                        <?= e($label) ?>
                    </a>

                <?php endforeach; ?>

            </div>

            <!-- LIST -->
            <div class="task-list">

                <?php if (count($tasks) > 0): ?>

                    <?php foreach ($tasks as $task): ?>

                        <?php
                        $statusLabels = [
                            'belum' => 'Belum Dikerjakan',
                            'dikerjakan' => 'Sedang Dikerjakan',
                            'selesai' => 'Selesai'
                        ];

                        $deadline = new DateTime($task['deadline']);
                        $today = new DateTime('today');

                        $isLate = (
                            $deadline < $today &&
                            $task['status'] !== 'selesai'
                        );
                        ?>

                        <article class="task-item">

                            <div class="task-indicator <?= e($task['status']) ?>"></div>

                            <div class="task-details">

                                <h3><?= e($task['title']) ?></h3>

                                <p><?= e($task['subject']) ?></p>

                                <div class="task-information">

                                    <span>
                                        ◷ <?= e($deadline->format('d M Y')) ?>
                                    </span>

                                    <span>
                                        ◴ <?= (int)$task['estimated_hours'] ?> jam
                                    </span>

                                    <span>
                                        ⌁ <?= e($task['difficulty']) ?>
                                    </span>

                                </div>

                            </div>

                            <div class="task-actions">

                                <span class="status <?= e($task['status']) ?>">
                                    <?= e($statusLabels[$task['status']] ?? $task['status']) ?>
                                </span>

                                <?php if ($isLate): ?>
                                    <span class="late-label">Terlambat</span>
                                <?php endif; ?>

                                <div class="action-buttons">

                                    <?php if ($task['status'] === 'belum'): ?>

                                        <form method="POST">
                                            <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                            <input type="hidden" name="action" value="start">

                                            <button class="btn-start" type="submit">
                                                Mulai
                                            </button>
                                        </form>

                                    <?php elseif ($task['status'] === 'dikerjakan'): ?>

                                        <form method="POST">
                                            <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                            <input type="hidden" name="action" value="complete">

                                            <button class="btn-complete" type="submit">
                                                Selesaikan
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                    <form method="POST" onsubmit="return confirm('Yakin ingin menghapus tugas ini?')">

                                        <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                        <input type="hidden" name="action" value="delete">

                                        <button class="btn-delete" type="submit">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <span>☷</span>

                        <h3>Tidak ada tugas ditemukan</h3>

                        <p>
                            Coba ubah filter atau tambahkan tugas baru.
                        </p>

                        <a href="add_task.php">
                            + Tambah Tugas
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <footer>
            Academic Space · Organize your academic life.
        </footer>

    </main>

</div>

</body>
</html>