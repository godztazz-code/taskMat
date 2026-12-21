(function () {
    const tasks = Array.isArray(window.RISK_RADAR_TASKS) ? window.RISK_RADAR_TASKS : [];
    if (tasks.length === 0) return;

    const ringColors = {
        tinggi: '#ed777f',
        sedang: '#f0c15d',
        rendah: '#7888f5'
    };

    const gaugeRing = document.getElementById('gauge-ring');
    const gaugeScore = document.getElementById('gauge-score');
    const titleEl = document.getElementById('insight-title');
    const subjectEl = document.getElementById('insight-subject');
    const bannerEl = document.getElementById('insight-banner');
    const badgeEl = document.getElementById('insight-badge');
    const scoreTextEl = document.getElementById('insight-score');
    const reasonEl = document.getElementById('insight-reason');
    const adviceEl = document.getElementById('insight-advice');
    const linkEl = document.getElementById('insight-link');

    function selectRiskTask(taskId) {
        const task = tasks.find(t => Number(t.id) === Number(taskId));
        if (!task) return;

        const key = String(task.risk_key || 'rendah');

        if (gaugeRing) {
            gaugeRing.setAttribute('stroke', ringColors[key] || ringColors.rendah);
        }
        if (gaugeScore) {
            gaugeScore.textContent = String(task.score);
            gaugeScore.className = 'gauge-score ' + key;
        }

        titleEl.textContent = task.title;
        subjectEl.textContent = task.subject;
        bannerEl.className = 'insight-banner ' + key;
        badgeEl.textContent = task.risk_badge;
        scoreTextEl.textContent = `Skor ${task.score}/14`;
        reasonEl.textContent = task.reason;
        adviceEl.textContent = task.advice;
        linkEl.href = `my_task.php?search=${encodeURIComponent(task.title)}`;

        document.querySelectorAll('.risk-row').forEach(row => {
            row.classList.toggle('selected', Number(row.dataset.taskId) === Number(taskId));
        });
    }

    document.querySelectorAll('.risk-row').forEach(row => {
        row.addEventListener('click', () => {
            selectRiskTask(row.dataset.taskId);
        });
    });
})();
