
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$userId = (int) $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Mahasiswa';

// Ambil tugas aktif dari database
$stmt = $pdo->prepare("
    SELECT id, title, subject, deadline, estimated_hours, difficulty, status
    FROM tasks
    WHERE user_id = ? AND status != 'selesai'
    ORDER BY deadline ASC
");

$stmt->execute([$userId]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Data dikirim ke JavaScript untuk simulasi
$tasksJson = json_encode(
    $tasks,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Deadline Simulator | Academic Space</title>

    <link rel="stylesheet" href="assets/css/deadline_simulator.css">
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

            <a href="my_tasks.php" class="nav-item">
                <span>☷</span>
                <small>My Tasks</small>
            </a>

            <a href="priority_orbit.php" class="nav-item">
                <span>◎</span>
                <small>Priority Orbit</small>
            </a>

            <a href="dashboard.php#briefing" class="nav-item">
                <span>♧</span>
                <small>AI Copilot</small>
            </a>

            <a href="risk_radar.php" class="nav-item">
                <span>◉</span>
                <small>Risk Radar</small>
            </a>

            <a href="deadline_simulator.php" class="nav-item active">
                <span>◷</span>
                <small>Simulator</small>
            </a>

        </nav>

        <div class="side-bottom">
            <a href="dashboard.php" class="setting-icon">⚙</a>

            <div class="avatar">
                <?= htmlspecialchars(strtoupper(substr($userName, 0, 2))) ?>
            </div>

            <small><?= htmlspecialchars($userName) ?></small>
        </div>

    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <header class="page-header">

            <div>
                <p class="eyebrow">WHAT-IF ANALYSIS SYSTEM</p>

                <h1>Deadline Simulator</h1>

                <p>
                    Simulasikan dampak perubahan deadline terhadap beban akademikmu.
                </p>
            </div>

            <div class="simulation-label">
                ◉ SIMULATION MODE
            </div>

        </header>

        <section class="simulator-layout">

            <!-- INPUT PANEL -->
            <div class="input-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-label">01 / SIMULATION INPUT</span>
                        <h2>Atur skenario tugas</h2>
                        <p>Ubah deadline untuk melihat kemungkinan dampaknya.</p>
                    </div>

                    <div class="heading-icon">◷</div>
                </div>

                <div class="form-group">

                    <label for="taskSelect">Pilih tugas</label>

                    <select id="taskSelect">
                        <option value="">-- Pilih tugas --</option>

                        <?php foreach ($tasks as $task): ?>
                            <option value="<?= (int)$task['id'] ?>">
                                <?= htmlspecialchars($task['title']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="original-deadline">

                    <div>
                        <small>DEADLINE SAAT INI</small>
                        <strong id="oldDeadline">-</strong>
                    </div>

                    <div class="deadline-arrow">→</div>

                    <div>
                        <small>DEADLINE SIMULASI</small>
                        <strong id="newDeadlinePreview">-</strong>
                    </div>

                </div>

                <div class="form-group">

                    <label for="newDeadline">
                        Tentukan deadline baru
                    </label>

                    <input type="date" id="newDeadline">

                    <small class="input-hint">
                        Tanggal ini hanya digunakan untuk simulasi.
                    </small>

                </div>

                <div class="selected-task-info" id="selectedInfo">

                    <span class="section-label">TASK INFORMATION</span>

                    <div class="info-grid">

                        <div>
                            <small>Mata kuliah</small>
                            <strong id="taskSubject">-</strong>
                        </div>

                        <div>
                            <small>Estimasi pengerjaan</small>
                            <strong id="taskHours">-</strong>
                        </div>

                        <div>
                            <small>Tingkat kesulitan</small>
                            <strong id="taskDifficulty">-</strong>
                        </div>

                    </div>

                </div>

                <button class="simulate-button" id="simulateBtn">
                    ◉ SIMULATE CHANGES
                    <span>→</span>
                </button>

                <button class="reset-button" id="resetBtn">
                    Reset simulasi
                </button>

                <p class="input-note">
                    Perubahan deadline tidak akan disimpan ke database.
                </p>

            </div>

            <!-- RESULT PANEL -->
            <div class="result-panel">

                <div class="result-heading">
                    <span class="section-label">02 / SIMULATION RESULT</span>
                    <span class="result-status" id="resultStatus">
                        WAITING
                    </span>
                </div>

                <div class="result-placeholder" id="placeholder">

                    <div class="placeholder-icon">◷</div>

                    <h2>Belum ada simulasi</h2>

                    <p>
                        Pilih tugas dan tentukan deadline baru
                        untuk melihat hasil analisis.
                    </p>

                </div>

                <div id="resultContent" class="result-content" hidden>

                    <h2 id="resultTitle">-</h2>

                    <p class="result-subject" id="resultSubject">-</p>

                    <!-- RISK COMPARISON -->
                    <div class="comparison-grid">

                        <div class="comparison-card">
                            <small>RISIKO SAAT INI</small>
                            <strong id="oldRisk">-</strong>
                            <span id="oldScore">-</span>
                        </div>

                        <div class="comparison-card">
                            <small>RISIKO SIMULASI</small>
                            <strong id="newRisk">-</strong>
                            <span id="newScore">-</span>
                        </div>

                    </div>

                    <!-- WORKLOAD -->
                    <div class="workload-section">

                        <div class="workload-header">
                            <strong>Beban tugas 7 hari ke depan</strong>
                            <span id="workloadChange">-</span>
                        </div>

                        <div class="workload-row">
                            <span>Sebelum</span>
                            <div class="progress-track">
                                <div class="progress-fill before-fill"
                                     id="beforeBar"></div>
                            </div>
                            <strong id="beforeHours">0 jam</strong>
                        </div>

                        <div class="workload-row">
                            <span>Simulasi</span>
                            <div class="progress-track">
                                <div class="progress-fill after-fill"
                                     id="afterBar"></div>
                            </div>
                            <strong id="afterHours">0 jam</strong>
                        </div>

                    </div>

                    <!-- ANALYSIS -->
                    <div class="analysis-box">
                        <span>ⓘ ANALISIS PERUBAHAN</span>
                        <p id="analysisText">-</p>
                    </div>

                    <!-- RECOMMENDATION -->
                    <div class="recommendation-box">
                        <span>✦ REKOMENDASI</span>
                        <p id="recommendationText">-</p>
                    </div>

                    <div class="result-footer">
                        <span>SIMULASI SELESAI</span>
                        <span>DATA ASLI TIDAK BERUBAH</span>
                    </div>

                </div>

            </div>

        </section>

        <!-- BOTTOM INFORMATION -->
        <section class="information-panel">

            <div class="information-icon">ⓘ</div>

            <div>
                <strong>Bagaimana simulasi ini bekerja?</strong>

                <p>
                    Sistem membandingkan deadline asli dan deadline alternatif
                    menggunakan algoritma perhitungan risiko, estimasi waktu,
                    dan total beban tugas dalam tujuh hari ke depan.
                </p>
            </div>

        </section>

    </main>

</div>

<script>
const tasks = <?= $tasksJson ?: '[]' ?>;

const today = new Date();
today.setHours(0, 0, 0, 0);

const taskSelect = document.getElementById('taskSelect');
const newDeadlineInput = document.getElementById('newDeadline');

let selectedTask = null;

function parseDate(value) {
    const parts = value.split('-').map(Number);
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function formatDate(value) {
    return parseDate(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric'
    });
}

function daysBetween(date) {
    return Math.ceil((parseDate(date) - today) / 86400000);
}

// MENGHITUNG SKOR RISIKO
function calculateRisk(task, deadline) {

    const days = daysBetween(deadline);

    let score = 0;

    // Faktor deadline
    if (days < 0) {
        score += 6;
    } else if (days === 0) {
        score += 6;
    } else if (days <= 2) {
        score += 5;
    } else if (days <= 5) {
        score += 3;
    } else if (days <= 7) {
        score += 2;
    } else {
        score += 1;
    }

    // Faktor kesulitan
    const difficulty = String(task.difficulty).toLowerCase();

    if (difficulty === 'sulit') {
        score += 4;
    } else if (difficulty === 'sedang') {
        score += 2;
    } else {
        score += 1;
    }

    // Faktor estimasi waktu
    const hours = Number(task.estimated_hours) || 0;

    if (hours >= 4) {
        score += 2;
    } else if (hours >= 2) {
        score += 1;
    }

    score = Math.min(score, 14);

    let category;

    if (score >= 10) {
        category = 'Tinggi';
    } else if (score >= 6) {
        category = 'Sedang';
    } else {
        category = 'Rendah';
    }

    return {
        score,
        category,
        days
    };
}

// MENGHITUNG BEBAN TUGAS DALAM 7 HARI
function calculateWorkload(changedTask, alternativeDeadline = null) {

    const limit = new Date(today);
    limit.setDate(limit.getDate() + 7);

    let totalHours = 0;

    tasks.forEach(task => {

        let deadline = parseDate(task.deadline);

        if (Number(task.id) === Number(changedTask.id)
            && alternativeDeadline) {
            deadline = parseDate(alternativeDeadline);
        }

        if (deadline >= today && deadline <= limit) {
            totalHours += Number(task.estimated_hours) || 0;
        }

    });

    return totalHours;
}

// MENAMPILKAN INFORMASI TUGAS
taskSelect.addEventListener('change', function() {

    selectedTask = tasks.find(
        task => Number(task.id) === Number(this.value)
    );

    if (!selectedTask) return;

    document.getElementById('oldDeadline').textContent =
        formatDate(selectedTask.deadline);

    document.getElementById('newDeadlinePreview').textContent = '-';

    newDeadlineInput.value = selectedTask.deadline;
    newDeadlineInput.min = today.toLocaleDateString('en-CA');

    document.getElementById('taskSubject').textContent =
        selectedTask.subject;

    document.getElementById('taskHours').textContent =
        (Number(selectedTask.estimated_hours) || 0) + ' jam';

    document.getElementById('taskDifficulty').textContent =
        selectedTask.difficulty;

    document.getElementById('placeholder').hidden = false;
    document.getElementById('resultContent').hidden = true;
    document.getElementById('resultStatus').textContent = 'WAITING';
});

// PREVIEW DEADLINE
newDeadlineInput.addEventListener('change', function() {

    document.getElementById('newDeadlinePreview').textContent =
        this.value ? formatDate(this.value) : '-';

});

// MENJALANKAN SIMULASI
document.getElementById('simulateBtn').addEventListener('click', function() {

    if (!selectedTask) {
        alert('Silakan pilih tugas terlebih dahulu.');
        return;
    }

    const newDeadline = newDeadlineInput.value;

    if (!newDeadline) {
        alert('Silakan tentukan deadline baru.');
        return;
    }

    const oldDeadline = selectedTask.deadline;

    if (newDeadline === oldDeadline) {
        alert('Deadline simulasi sama dengan deadline asli.');
        return;
    }

    if (parseDate(newDeadline) < today) {
        alert('Deadline simulasi tidak boleh sebelum hari ini.');
        return;
    }

    // ANALISIS RISIKO
    const before = calculateRisk(selectedTask, oldDeadline);
    const after = calculateRisk(selectedTask, newDeadline);

    // ANALISIS BEBAN
    const workloadBefore = calculateWorkload(selectedTask);
    const workloadAfter = calculateWorkload(
        selectedTask,
        newDeadline
    );

    // TAMPILKAN HASIL
    document.getElementById('placeholder').hidden = true;
    document.getElementById('resultContent').hidden = false;
    document.getElementById('resultStatus').textContent = 'COMPLETED';

    document.getElementById('resultTitle').textContent =
        selectedTask.title;

    document.getElementById('resultSubject').textContent =
        selectedTask.subject;

    document.getElementById('oldRisk').textContent =
        before.category;

    document.getElementById('newRisk').textContent =
        after.category;

    document.getElementById('oldScore').textContent =
        'Skor ' + before.score + '/14';

    document.getElementById('newScore').textContent =
        'Skor ' + after.score + '/14';

    const riskOrder = {
        'Rendah': 1,
        'Sedang': 2,
        'Tinggi': 3
    };

    // HITUNG PERUBAHAN
    const riskDifference = after.score - before.score;
    const workloadDifference = workloadAfter - workloadBefore;

    const changeElement = document.getElementById('workloadChange');

    if (workloadDifference > 0) {
        changeElement.textContent =
            '+' + workloadDifference + ' jam';
        changeElement.style.color = '#ed777f';
    } else if (workloadDifference < 0) {
        changeElement.textContent =
            workloadDifference + ' jam';
        changeElement.style.color = '#739c45';
    } else {
        changeElement.textContent = 'Tidak berubah';
        changeElement.style.color = '#9296a5';
    }

    document.getElementById('beforeHours').textContent =
        workloadBefore + ' jam';

    document.getElementById('afterHours').textContent =
        workloadAfter + ' jam';

    const maxWorkload = Math.max(
        workloadBefore,
        workloadAfter,
        1
    );

    document.getElementById('beforeBar').style.width =
        (workloadBefore / maxWorkload * 100) + '%';

    document.getElementById('afterBar').style.width =
        (workloadAfter / maxWorkload * 100) + '%';

    // ANALISIS PERUBAHAN
    let analysis = '';

    if (riskDifference > 0) {
        analysis =
            'Perubahan deadline meningkatkan skor risiko sebesar ' +
            riskDifference +
            ' poin. Tugas membutuhkan perhatian lebih besar.';
    } else if (riskDifference < 0) {
        analysis =
            'Perubahan deadline menurunkan skor risiko sebesar ' +
            Math.abs(riskDifference) +
            ' poin berdasarkan jarak waktu pengerjaan.';
    } else {
        analysis =
            'Perubahan deadline tidak mengubah kategori dan skor risiko tugas.';
    }

    if (workloadDifference > 0) {
        analysis +=
            ' Beban tugas dalam tujuh hari ke depan juga meningkat.';
    } else if (workloadDifference < 0) {
        analysis +=
            ' Beban tugas dalam tujuh hari ke depan berkurang.';
    }

    document.getElementById('analysisText').textContent = analysis;

    // REKOMENDASI
    let recommendation = '';

    if (after.score > before.score) {
        recommendation =
            'Sebaiknya pertimbangkan kembali perubahan deadline. ' +
            'Risiko keterlambatan meningkat. Prioritaskan pengerjaan tugas.';
    } else if (after.score < before.score) {
        recommendation =
            'Skenario ini memiliki skor risiko lebih rendah. ' +
            'Namun tetap pastikan perubahan deadline diperbolehkan dosen.';
    } else {
        recommendation =
            'Perubahan deadline tidak memberikan penurunan risiko. ' +
            'Pertahankan jadwal awal jika tidak ada kebutuhan mendesak.';
    }

    if (workloadDifference > 0) {
        recommendation +=
            ' Perhatikan juga peningkatan beban tugas dalam waktu dekat.';
    }

    document.getElementById('recommendationText').textContent =
        recommendation;

});

// RESET
document.getElementById('resetBtn').addEventListener('click', function() {

    taskSelect.value = '';
    newDeadlineInput.value = '';

    selectedTask = null;

    document.getElementById('oldDeadline').textContent = '-';
    document.getElementById('newDeadlinePreview').textContent = '-';

    document.getElementById('taskSubject').textContent = '-';
    document.getElementById('taskHours').textContent = '-';
    document.getElementById('taskDifficulty').textContent = '-';

    document.getElementById('placeholder').hidden = false;
    document.getElementById('resultContent').hidden = true;

    document.getElementById('resultStatus').textContent = 'WAITING';

});
</script>

</body>
</html>