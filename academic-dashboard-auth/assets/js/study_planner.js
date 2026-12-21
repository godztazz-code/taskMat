(function () {
    const data = window.CALENDAR_DATA || { tasks: [], today: '' };
    let tasks = Array.isArray(data.tasks) ? data.tasks : [];

    const DAY_SHORT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const DAY_FULL = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const MONTH_FULL = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    let currentView = 'month'; // 'month' | 'week'
    let statusFilter = 'all'; // 'all' | 'active' | 'completed'
    let anchorDate = parseIsoDate(data.today) || new Date();
    let activeTaskId = null;

    const monthPanelEl = document.getElementById('month-view-panel');
    const weekPanelEl = document.getElementById('week-view-panel');
    const monthGridEl = document.getElementById('month-grid');
    const weekColumnsEl = document.getElementById('week-columns');
    const rangeLabelEl = document.getElementById('calendar-range-label');

    const taskModalEl = document.getElementById('task-modal');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalStartBtn = document.getElementById('modal-start-btn');
    const modalCompleteBtn = document.getElementById('modal-complete-btn');

    const dayModalEl = document.getElementById('day-modal');
    const dayModalCloseBtn = document.getElementById('day-modal-close-btn');
    const dayModalTitleEl = document.getElementById('day-modal-title');
    const dayModalListEl = document.getElementById('day-modal-list');

    function parseIsoDate(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const [y, m, d] = str.split('-').map(Number);
        return new Date(y, m - 1, d);
    }

    function toIsoDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function addDays(date, days) {
        const copy = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        copy.setDate(copy.getDate() + days);
        return copy;
    }

    function getMonday(date) {
        const day = date.getDay();
        const diff = day === 0 ? -6 : 1 - day;
        return addDays(date, diff);
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[ch]);
    }

    function formatDisplayDate(dateStr) {
        const d = parseIsoDate(dateStr);
        if (!d) return dateStr;
        return `${DAY_FULL[d.getDay()]}, ${d.getDate()} ${MONTH_SHORT[d.getMonth()]} ${d.getFullYear()}`;
    }

    function deadlineDiffLabel(dateStr, status) {
        if (status === 'selesai') return 'Sudah selesai';
        const today = parseIsoDate(data.today) || new Date();
        const due = parseIsoDate(dateStr);
        if (!due) return '-';
        const diff = Math.round((due - today) / 86400000);
        if (diff < 0) return `Terlambat ${Math.abs(diff)} hari`;
        if (diff === 0) return 'Hari ini';
        if (diff === 1) return 'Besok';
        return `${diff} hari lagi`;
    }

    function getFilteredTasks() {
        return tasks.filter(t => {
            if (statusFilter === 'active') return t.status !== 'selesai';
            if (statusFilter === 'completed') return t.status === 'selesai';
            return true;
        });
    }

    function renderTaskChipHtml(t) {
        const isDone = t.status === 'selesai';
        const prioClass = String(t.priority || 'Sedang').toLowerCase();
        return `
            <button
                type="button"
                class="task-chip ${prioClass} ${isDone ? 'is-done' : ''}"
                data-open-task="${t.id}"
                title="${escapeHtml(t.title)} — ${escapeHtml(t.subject)}"
            >
                <span class="task-chip-title">${isDone ? '✓ ' : ''}${escapeHtml(t.title)}</span>
                <span class="task-chip-sub">${escapeHtml(t.subject)} · ${t.estimated_hours} jam</span>
            </button>
        `;
    }

    function renderMonthView() {
        const year = anchorDate.getFullYear();
        const month = anchorDate.getMonth();
        rangeLabelEl.textContent = `${MONTH_FULL[month]} ${year}`;

        const firstOfMonth = new Date(year, month, 1);
        const lastOfMonth = new Date(year, month + 1, 0);
        const startGrid = getMonday(firstOfMonth);

        const totalDaysToShow = (() => {
            const endWeekday = lastOfMonth.getDay() === 0 ? 7 : lastOfMonth.getDay();
            const endGrid = addDays(lastOfMonth, 7 - endWeekday);
            return Math.round((endGrid - startGrid) / 86400000) + 1;
        })();

        const filtered = getFilteredTasks();
        const byDate = {};
        filtered.forEach(t => {
            if (!byDate[t.deadline]) byDate[t.deadline] = [];
            byDate[t.deadline].push(t);
        });

        let html = '<div class="month-weekdays">';
        DAY_SHORT.forEach(name => {
            html += `<div class="month-weekday">${name}</div>`;
        });
        html += '</div><div class="month-days">';

        const MAX_VISIBLE = 3;

        for (let i = 0; i < totalDaysToShow; i++) {
            const cellDate = addDays(startGrid, i);
            const iso = toIsoDate(cellDate);
            const isOutside = cellDate.getMonth() !== month;
            const isToday = iso === data.today;
            const dayTasks = byDate[iso] || [];

            const addLink = iso >= data.today
                ? `<a href="add_task.php?deadline=${encodeURIComponent(iso)}" class="cell-add-link" title="Tambah tugas pada tanggal ini">+</a>`
                : '';

            html += `
                <div class="month-cell ${isOutside ? 'is-outside' : ''} ${isToday ? 'is-today' : ''}">
                    <div class="cell-head">
                        <span class="cell-day-num">${cellDate.getDate()}</span>
                        ${addLink}
                    </div>
            `;

            dayTasks.slice(0, MAX_VISIBLE).forEach(t => {
                html += renderTaskChipHtml(t);
            });

            if (dayTasks.length > MAX_VISIBLE) {
                const remain = dayTasks.length - MAX_VISIBLE;
                html += `
                    <button type="button" class="more-btn" data-open-day="${iso}">
                        +${remain} tugas lainnya
                    </button>
                `;
            }

            html += '</div>';
        }

        html += '</div>';
        monthGridEl.innerHTML = html;
    }

    function renderWeekView() {
        const monday = getMonday(anchorDate);
        const sunday = addDays(monday, 6);
        rangeLabelEl.textContent = `${monday.getDate()} ${MONTH_SHORT[monday.getMonth()]} – ${sunday.getDate()} ${MONTH_SHORT[sunday.getMonth()]} ${sunday.getFullYear()}`;

        const filtered = getFilteredTasks();
        const byDate = {};
        filtered.forEach(t => {
            if (!byDate[t.deadline]) byDate[t.deadline] = [];
            byDate[t.deadline].push(t);
        });

        let html = '';
        for (let i = 0; i < 7; i++) {
            const d = addDays(monday, i);
            const iso = toIsoDate(d);
            const isToday = iso === data.today;
            const dayTasks = byDate[iso] || [];

            html += `
                <div class="week-col ${isToday ? 'is-today' : ''}">
                    <div class="week-col-head">
                        <small>${DAY_SHORT[i]}</small>
                        <strong>${d.getDate()} ${MONTH_SHORT[d.getMonth()]}</strong>
                    </div>
                    <div class="week-col-body">
            `;

            if (dayTasks.length === 0) {
                html += '<div class="week-empty">Tidak ada deadline</div>';
            } else {
                dayTasks.forEach(t => {
                    const isDone = t.status === 'selesai';
                    const prioClass = String(t.priority || 'Sedang').toLowerCase();
                    const pillClass = isDone ? 'selesai' : prioClass;
                    const pillText = isDone ? 'SELESAI' : String(t.priority).toUpperCase();

                    html += `
                        <button type="button" class="week-task-card ${prioClass} ${isDone ? 'is-done' : ''}" data-open-task="${t.id}">
                            <div class="week-task-top">
                                <span class="priority-pill ${pillClass}">${pillText}</span>
                            </div>
                            <strong>${escapeHtml(t.title)}</strong>
                            <span class="week-task-sub">${escapeHtml(t.subject)}</span>
                            <div class="week-task-meta">
                                <span>◴ ${t.estimated_hours} jam</span>
                                <span>⌁ ${escapeHtml(t.difficulty)}</span>
                            </div>
                        </button>
                    `;
                });
            }

            html += '</div></div>';
        }

        weekColumnsEl.innerHTML = html;
    }

    function renderCalendar() {
        if (currentView === 'month') {
            monthPanelEl.classList.remove('hidden');
            weekPanelEl.classList.add('hidden');
            renderMonthView();
        } else {
            monthPanelEl.classList.add('hidden');
            weekPanelEl.classList.remove('hidden');
            renderWeekView();
        }
    }

    function refreshSummaryStats() {
        const todayStr = data.today;
        const todayDate = parseIsoDate(todayStr) || new Date();
        const weekEndStr = toIsoDate(addDays(todayDate, 7));

        let active = 0;
        let dueWeek = 0;
        let overdue = 0;
        let completed = 0;

        tasks.forEach(t => {
            if (t.status === 'selesai') {
                completed++;
            } else {
                active++;
                if (t.deadline < todayStr) overdue++;
                else if (t.deadline <= weekEndStr) dueWeek++;
            }
        });

        document.getElementById('stat-active').textContent = String(active);
        document.getElementById('stat-week').textContent = String(dueWeek);
        document.getElementById('stat-overdue').textContent = String(overdue);
        document.getElementById('stat-completed').textContent = String(completed);
    }

    function openTaskModal(taskId) {
        const t = tasks.find(item => Number(item.id) === Number(taskId));
        if (!t) return;

        activeTaskId = t.id;

        const isDone = t.status === 'selesai';
        const prioBadge = document.getElementById('modal-priority');
        prioBadge.textContent = isDone ? 'SELESAI' : `PRIORITAS ${String(t.priority).toUpperCase()}`;
        prioBadge.className = `priority-pill ${isDone ? 'selesai' : String(t.priority).toLowerCase()}`;

        const statusLabels = {
            belum: 'Belum Dikerjakan',
            dikerjakan: 'Sedang Dikerjakan',
            selesai: 'Selesai'
        };

        document.getElementById('modal-title').textContent = t.title;
        document.getElementById('modal-subject').textContent = t.subject;
        document.getElementById('modal-deadline').textContent = formatDisplayDate(t.deadline);
        document.getElementById('modal-deadline-note').textContent = deadlineDiffLabel(t.deadline, t.status);
        document.getElementById('modal-hours').textContent = `${t.estimated_hours} jam`;
        document.getElementById('modal-difficulty').textContent = t.difficulty;
        document.getElementById('modal-status').textContent = statusLabels[t.status] || t.status;
        document.getElementById('modal-task-link').href = `my_task.php?search=${encodeURIComponent(t.title)}`;

        if (t.status === 'belum') {
            modalStartBtn.classList.remove('hidden');
            modalCompleteBtn.textContent = '✓ Tandai Selesai';
            modalCompleteBtn.dataset.nextAction = 'complete_task';
        } else if (t.status === 'dikerjakan') {
            modalStartBtn.classList.add('hidden');
            modalCompleteBtn.textContent = '✓ Tandai Selesai';
            modalCompleteBtn.dataset.nextAction = 'complete_task';
        } else {
            modalStartBtn.classList.add('hidden');
            modalCompleteBtn.textContent = '↺ Buka Kembali';
            modalCompleteBtn.dataset.nextAction = 'reopen_task';
        }

        taskModalEl.classList.remove('hidden');
        taskModalEl.setAttribute('aria-hidden', 'false');
    }

    function closeTaskModal() {
        taskModalEl.classList.add('hidden');
        taskModalEl.setAttribute('aria-hidden', 'true');
        activeTaskId = null;
    }

    function openDayModal(dateStr) {
        const dayTasks = getFilteredTasks().filter(t => t.deadline === dateStr);
        dayModalTitleEl.textContent = formatDisplayDate(dateStr);
        dayModalListEl.innerHTML = dayTasks.map(renderTaskChipHtml).join('');
        dayModalEl.classList.remove('hidden');
        dayModalEl.setAttribute('aria-hidden', 'false');
    }

    function closeDayModal() {
        dayModalEl.classList.add('hidden');
        dayModalEl.setAttribute('aria-hidden', 'true');
    }

    async function updateTaskStatus(taskId, action) {
        try {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('task_id', String(taskId));
            formData.append('ajax', '1');

            const res = await fetch('study_planner.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });

            if (!res.ok) throw new Error('Update failed');
            const json = await res.json();
            if (json && json.ok) {
                tasks = tasks.map(t => (
                    Number(t.id) === Number(taskId)
                        ? Object.assign({}, t, { status: json.status })
                        : t
                ));
                refreshSummaryStats();
                renderCalendar();
                if (activeTaskId !== null && Number(activeTaskId) === Number(taskId)) {
                    openTaskModal(taskId);
                }
            }
        } catch (err) {
            window.location.reload();
        }
    }

    // View switchers
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            currentView = btn.dataset.view === 'week' ? 'week' : 'month';
            document.querySelectorAll('.view-btn').forEach(b => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            renderCalendar();
        });
    });

    // Status filter
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            statusFilter = btn.dataset.status || 'all';
            document.querySelectorAll('.filter-btn').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
            renderCalendar();
        });
    });

    // Date navigation
    document.getElementById('btn-today').addEventListener('click', () => {
        anchorDate = parseIsoDate(data.today) || new Date();
        renderCalendar();
    });

    document.getElementById('btn-prev').addEventListener('click', () => {
        if (currentView === 'month') {
            anchorDate = new Date(anchorDate.getFullYear(), anchorDate.getMonth() - 1, 1);
        } else {
            anchorDate = addDays(anchorDate, -7);
        }
        renderCalendar();
    });

    document.getElementById('btn-next').addEventListener('click', () => {
        if (currentView === 'month') {
            anchorDate = new Date(anchorDate.getFullYear(), anchorDate.getMonth() + 1, 1);
        } else {
            anchorDate = addDays(anchorDate, 7);
        }
        renderCalendar();
    });

    // Delegated click handlers
    document.addEventListener('click', evt => {
        const taskBtn = evt.target.closest('[data-open-task]');
        if (taskBtn) {
            closeDayModal();
            openTaskModal(taskBtn.dataset.openTask);
            return;
        }

        const dayBtn = evt.target.closest('[data-open-day]');
        if (dayBtn) {
            openDayModal(dayBtn.dataset.openDay);
        }
    });

    // Modal handlers
    modalCloseBtn.addEventListener('click', closeTaskModal);
    dayModalCloseBtn.addEventListener('click', closeDayModal);

    taskModalEl.addEventListener('click', evt => {
        if (evt.target === taskModalEl) closeTaskModal();
    });
    dayModalEl.addEventListener('click', evt => {
        if (evt.target === dayModalEl) closeDayModal();
    });

    document.addEventListener('keydown', evt => {
        if (evt.key === 'Escape') {
            closeTaskModal();
            closeDayModal();
        }
    });

    modalStartBtn.addEventListener('click', () => {
        if (activeTaskId !== null) {
            updateTaskStatus(activeTaskId, 'start_task');
        }
    });

    modalCompleteBtn.addEventListener('click', () => {
        if (activeTaskId !== null) {
            const action = modalCompleteBtn.dataset.nextAction || 'complete_task';
            updateTaskStatus(activeTaskId, action);
        }
    });

    renderCalendar();
})();
