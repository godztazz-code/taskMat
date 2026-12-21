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

$error = '';
$notice = isset($_GET['added']) ? 'Tugas baru berhasil ditambahkan ke daftar tugasmu!' : '';

$title = '';
$subject = '';
$deadline = date('Y-m-d', strtotime('+1 day'));
if (isset($_GET['deadline'])) {
    $prefillDate = DateTime::createFromFormat('Y-m-d', (string) $_GET['deadline']);
    if ($prefillDate && $prefillDate->format('Y-m-d') === $_GET['deadline'] && $_GET['deadline'] >= date('Y-m-d')) {
        $deadline = $_GET['deadline'];
    }
}
$hours = 2;
$difficulty = 'Sedang';
$status = 'belum';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $deadline = $_POST['deadline'] ?? '';
    $hours = max(1, min(99, (int)($_POST['estimated_hours'] ?? 2)));
    $difficulty = $_POST['difficulty'] ?? 'Sedang';
    $status = $_POST['status'] ?? 'belum';

    $parsedDate = DateTime::createFromFormat('Y-m-d', $deadline);
    $validDate = $parsedDate && $parsedDate->format('Y-m-d') === $deadline;

    if ($title === '') {
        $error = 'Nama tugas wajib diisi.';
    } elseif (!$validDate) {
        $error = 'Format tanggal deadline tidak valid.';
    } elseif (!in_array($difficulty, ['Mudah', 'Sedang', 'Sulit'], true)) {
        $error = 'Pilihan tingkat kesulitan tidak valid.';
    } elseif (!in_array($status, ['belum', 'dikerjakan'], true)) {
        $error = 'Pilihan status awal tidak valid.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO tasks
            (user_id, title, subject, deadline, estimated_hours, difficulty, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $title,
            $subject !== '' ? $subject : 'Umum',
            $deadline,
            $hours,
            $difficulty,
            $status
        ]);

        header('Location: add_task.php?added=1');
        exit;
    }
}

/* MATA KULIAH YANG PERNAH DIPAKAI */
$subjectStmt = $pdo->prepare("
    SELECT subject
    FROM tasks
    WHERE user_id = ? AND subject <> '' AND subject <> 'Umum'
    GROUP BY subject
    ORDER BY MAX(id) DESC
    LIMIT 6
");
$subjectStmt->execute([$userId]);
$recentSubjects = $subjectStmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($recentSubjects)) {
    $recentSubjects = ['Kalkulus', 'Pemrograman Web', 'Basis Data', 'Struktur Data'];
}

/* RINGKASAN BEBAN AKTIF */
$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status <> 'selesai'), 0) AS active,
        COALESCE(SUM(
            status <> 'selesai'
            AND deadline >= CURDATE()
            AND deadline <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        ), 0) AS due_soon,
        COALESCE(SUM(CASE WHEN status <> 'selesai' THEN estimated_hours ELSE 0 END), 0) AS active_hours
    FROM tasks
    WHERE user_id = ?
");
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();

$todayLabel = date('j M');
$dayLabel = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int)date('w')];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Tugas | Academic Space</title>
    <link rel="stylesheet" href="assets/css/add_task.css">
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

            <a class="nav-item" href="study_planner.php">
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
                <p class="eyebrow">COMMAND CENTER / TAMBAH TUGAS</p>
                <h1>Tambah <span>Tugas Baru.</span></h1>
                <p class="page-subtitle">
                    Catat tugas akademikmu lengkap dengan deadline, estimasi waktu, dan tingkat kesulitan.
                </p>
            </div>

            <div class="header-actions">
                <a href="my_task.php" class="back-button">← &nbsp; Kembali ke My Tasks</a>

                <div class="date-card">
                    <small><?= strtoupper($dayLabel) ?></small>
                    <strong><?= e($todayLabel) ?></strong>
                </div>
            </div>

        </header>

        <?php if ($notice): ?>
            <div class="notice">
                <span><?= e($notice) ?></span>
                <a href="my_task.php">Lihat di My Tasks →</a>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- CONTENT GRID -->
        <section class="add-grid">

            <!-- FORM CARD -->
            <article class="form-card">

                <div class="card-heading">
                    <div>
                        <p class="section-label">＋ &nbsp; DETAIL TUGAS</p>
                        <p class="muted-text">
                            Semua data tugas akan otomatis dihitung ke dalam Priority Orbit.
                        </p>
                    </div>
                </div>

                <form method="POST" action="add_task.php" class="task-form" id="add-task-form">

                    <div class="field-group">
                        <div class="field-header">
                            <label for="title">Nama tugas</label>
                            <span class="field-hint">Maksimal 180 karakter</span>
                        </div>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            maxlength="180"
                            placeholder="Contoh: Revisi laporan praktikum modul 4"
                            value="<?= e($title) ?>"
                            required
                        >
                    </div>

                    <div class="field-group">
                        <div class="field-header">
                            <label for="subject">Mata kuliah / kategori</label>
                            <span class="field-hint">Opsional, default: Umum</span>
                        </div>
                        <input
                            id="subject"
                            name="subject"
                            type="text"
                            maxlength="100"
                            placeholder="Contoh: Basis Data"
                            value="<?= e($subject) ?>"
                        >
                        <div class="subject-chips">
                            <?php foreach ($recentSubjects as $item): ?>
                                <button
                                    type="button"
                                    class="chip-btn"
                                    data-subject="<?= e($item) ?>"
                                >
                                    <?= e($item) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-two">
                        <div class="field-group">
                            <label for="deadline">Deadline</label>
                            <input
                                id="deadline"
                                name="deadline"
                                type="date"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= e($deadline) ?>"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="estimated_hours">Estimasi waktu (jam)</label>
                            <input
                                id="estimated_hours"
                                name="estimated_hours"
                                type="number"
                                min="1"
                                max="99"
                                value="<?= (int)$hours ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="field-group">
                        <label>Tingkat kesulitan</label>
                        <div class="pill-group">
                            <label class="pill-option">
                                <input
                                    type="radio"
                                    name="difficulty"
                                    value="Mudah"
                                    <?= $difficulty === 'Mudah' ? 'checked' : '' ?>
                                >
                                <span class="pill-label">
                                    <i class="pill-dot easy"></i>
                                    Mudah
                                </span>
                            </label>

                            <label class="pill-option">
                                <input
                                    type="radio"
                                    name="difficulty"
                                    value="Sedang"
                                    <?= $difficulty === 'Sedang' ? 'checked' : '' ?>
                                >
                                <span class="pill-label">
                                    <i class="pill-dot medium"></i>
                                    Sedang
                                </span>
                            </label>

                            <label class="pill-option">
                                <input
                                    type="radio"
                                    name="difficulty"
                                    value="Sulit"
                                    <?= $difficulty === 'Sulit' ? 'checked' : '' ?>
                                >
                                <span class="pill-label">
                                    <i class="pill-dot hard"></i>
                                    Sulit
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="field-group">
                        <label>Status awal</label>
                        <div class="pill-group two-col">
                            <label class="pill-option">
                                <input
                                    type="radio"
                                    name="status"
                                    value="belum"
                                    <?= $status === 'belum' ? 'checked' : '' ?>
                                >
                                <span class="pill-label">Belum Dikerjakan</span>
                            </label>

                            <label class="pill-option">
                                <input
                                    type="radio"
                                    name="status"
                                    value="dikerjakan"
                                    <?= $status === 'dikerjakan' ? 'checked' : '' ?>
                                >
                                <span class="pill-label">Langsung Kerjakan</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="cancel-link">Batal</a>
                        <button type="submit" class="submit-button">
                            Simpan Tugas <span>＋</span>
                        </button>
                    </div>

                </form>

            </article>

            <!-- RIGHT SIDE: PREVIEW & SUMMARY -->
            <aside class="side-stack">

                <article class="preview-card">

                    <div class="preview-head">
                        <div>
                            <p class="section-label lime-label">◎ &nbsp; PREVIEW PRIORITAS</p>
                            <p class="muted-on-dark">Simulasi posisi di Priority Orbit</p>
                        </div>
                        <span class="priority-badge sedang" id="preview-badge">SEDANG</span>
                    </div>

                    <div class="preview-body">
                        <p class="preview-kicker" id="preview-status-text">BELUM DIKERJAKAN</p>
                        <h2 id="preview-title">Judul tugas akan muncul di sini</h2>
                        <p class="preview-subject" id="preview-subject">Umum</p>

                        <div class="preview-meta">
                            <span>◷ &nbsp;<span id="preview-deadline">-</span></span>
                            <span>◴ &nbsp;<span id="preview-hours">2</span> jam</span>
                            <span>⌁ &nbsp;<span id="preview-difficulty">Sedang</span></span>
                        </div>
                    </div>

                    <div class="reason-box">
                        <span class="sparkle">✧</span>
                        <div>
                            <strong>Estimasi analisis prioritas</strong>
                            <p id="preview-reason">
                                Tugas dengan deadline dekat dan tingkat kesulitan lebih tinggi akan otomatis ditempatkan lebih dekat ke pusat orbit.
                            </p>
                        </div>
                    </div>

                    <div class="focus-decoration"></div>

                </article>

                <article class="summary-card">
                    <p class="section-label lime-label">⌁ &nbsp; BEBAN AKTIF SAAT INI</p>
                    <p class="muted-on-dark">Kondisi tugasmu sebelum tugas baru ditambahkan</p>

                    <div class="summary-grid">
                        <div class="summary-cell">
                            <strong><?= (int)$stats['active'] ?></strong>
                            <span>Tugas aktif</span>
                        </div>
                        <div class="summary-cell">
                            <strong><?= (int)$stats['due_soon'] ?></strong>
                            <span>Deadline 3 hari</span>
                        </div>
                        <div class="summary-cell">
                            <strong><?= (int)$stats['active_hours'] ?> jam</strong>
                            <span>Estimasi beban</span>
                        </div>
                        <div class="summary-cell">
                            <strong><?= (int)$stats['total'] ?></strong>
                            <span>Total tercatat</span>
                        </div>
                    </div>
                </article>

            </aside>

        </section>

        <footer class="page-footer">
            Academic Space <span>·</span> Organize your academic life.
        </footer>

    </main>

</div>

<script>
(function () {
    const titleInput = document.getElementById('title');
    const subjectInput = document.getElementById('subject');
    const deadlineInput = document.getElementById('deadline');
    const hoursInput = document.getElementById('estimated_hours');
    const difficultyInputs = document.querySelectorAll('input[name="difficulty"]');
    const statusInputs = document.querySelectorAll('input[name="status"]');

    const previewBadge = document.getElementById('preview-badge');
    const previewStatus = document.getElementById('preview-status-text');
    const previewTitle = document.getElementById('preview-title');
    const previewSubject = document.getElementById('preview-subject');
    const previewDeadline = document.getElementById('preview-deadline');
    const previewHours = document.getElementById('preview-hours');
    const previewDifficulty = document.getElementById('preview-difficulty');
    const previewReason = document.getElementById('preview-reason');

    document.querySelectorAll('.chip-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            subjectInput.value = btn.dataset.subject || '';
            updatePreview();
        });
    });

    function getCheckedValue(inputs, fallback) {
        for (const input of inputs) {
            if (input.checked) return input.value;
        }
        return fallback;
    }

    function updatePreview() {
        const title = titleInput.value.trim();
        const subject = subjectInput.value.trim();
        const deadline = deadlineInput.value;
        const hours = Math.max(1, Math.min(99, parseInt(hoursInput.value || '2', 10) || 2));
        const difficulty = getCheckedValue(difficultyInputs, 'Sedang');
        const status = getCheckedValue(statusInputs, 'belum');

        previewTitle.textContent = title || 'Judul tugas akan muncul di sini';
        previewSubject.textContent = subject || 'Umum';
        previewHours.textContent = String(hours);
        previewDifficulty.textContent = difficulty;
        previewStatus.textContent = status === 'dikerjakan' ? 'SEDANG DIKERJAKAN' : 'BELUM DIKERJAKAN';

        let daysLeft = 5;
        if (deadline) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const due = new Date(deadline + 'T00:00:00');
            daysLeft = Math.round((due - today) / 86400000);
            previewDeadline.textContent = due.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            });
        } else {
            previewDeadline.textContent = '-';
        }

        let score = 0;
        if (daysLeft < 0) score += 60;
        else if (daysLeft === 0) score += 50;
        else if (daysLeft <= 2) score += 40;
        else if (daysLeft <= 5) score += 25;
        else score += 10;

        if (difficulty === 'Sulit') score += 30;
        else if (difficulty === 'Sedang') score += 20;
        else score += 10;

        score += Math.min(hours * 2, 20);

        let priority = 'Rendah';
        let badgeClass = 'rendah';
        if (score >= 70) {
            priority = 'Tinggi';
            badgeClass = 'tinggi';
        } else if (score >= 45) {
            priority = 'Sedang';
            badgeClass = 'sedang';
        }

        previewBadge.textContent = priority.toUpperCase();
        previewBadge.className = 'priority-badge ' + badgeClass;

        const reasons = [];
        if (daysLeft < 0) reasons.push('deadline telah lewat');
        else if (daysLeft === 0) reasons.push('deadline hari ini');
        else if (daysLeft <= 2) reasons.push('deadline sangat dekat');

        if (difficulty === 'Sulit') reasons.push('tingkat kesulitan tinggi');
        if (hours >= 3) reasons.push('membutuhkan waktu pengerjaan cukup lama');

        if (reasons.length === 0) {
            reasons.push('deadline masih cukup jauh dan beban pengerjaan relatif ringan');
        }

        const text = reasons.join(', ');
        previewReason.textContent = text.charAt(0).toUpperCase() + text.slice(1) + '.';
    }

    [titleInput, subjectInput, deadlineInput, hoursInput].forEach(el => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });
    difficultyInputs.forEach(el => el.addEventListener('change', updatePreview));
    statusInputs.forEach(el => el.addEventListener('change', updatePreview));

    updatePreview();
})();
</script>

</body>
</html>
