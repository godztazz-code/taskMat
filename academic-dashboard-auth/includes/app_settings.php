<?php

function ensureUserSettingsTable(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    $exists = $pdo->query("SELECT to_regclass('public.user_settings')")->fetchColumn();
    if (!$exists) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_settings (
                id BIGSERIAL PRIMARY KEY,
                user_id BIGINT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
                default_page VARCHAR(50) NOT NULL DEFAULT 'dashboard.php',
                default_subject VARCHAR(100) NOT NULL DEFAULT '',
                default_difficulty VARCHAR(10) NOT NULL DEFAULT 'Sedang'
                    CHECK (default_difficulty IN ('Mudah', 'Sedang', 'Sulit')),
                default_estimated_hours INTEGER NOT NULL DEFAULT 2,
                due_soon_days INTEGER NOT NULL DEFAULT 3,
                overview_task_limit INTEGER NOT NULL DEFAULT 4,
                show_briefing SMALLINT NOT NULL DEFAULT 1,
                calendar_default_view VARCHAR(10) NOT NULL DEFAULT 'month'
                    CHECK (calendar_default_view IN ('month', 'week')),
                risk_sensitivity VARCHAR(10) NOT NULL DEFAULT 'normal'
                    CHECK (risk_sensitivity IN ('normal', 'ketat', 'santai')),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
        // Tutup akses lewat API publik Supabase
        $pdo->exec("ALTER TABLE user_settings ENABLE ROW LEVEL SECURITY");
    }

    $checked = true;
}

function getDefaultAppSettings(): array
{
    return [
        'default_page' => 'dashboard.php',
        'default_subject' => '',
        'default_difficulty' => 'Sedang',
        'default_estimated_hours' => 2,
        'due_soon_days' => 3,
        'overview_task_limit' => 4,
        'show_briefing' => 1,
        'calendar_default_view' => 'month',
        'risk_sensitivity' => 'normal',
    ];
}

function getAllowedDefaultPages(): array
{
    return [
        'dashboard.php' => 'Overview (Dashboard)',
        'my_task.php' => 'My Tasks',
        'priority_orbit.php' => 'Priority Orbit',
        'study_planner.php' => 'Study Planner (Kalender)',
        'risk_radar.php' => 'Risk Radar',
    ];
}

function getAppSettings(PDO $pdo, int $userId): array
{
    ensureUserSettingsTable($pdo);

    $defaults = getDefaultAppSettings();
    $stmt = $pdo->prepare('SELECT * FROM user_settings WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return $defaults;
    }

    $allowedPages = array_keys(getAllowedDefaultPages());
    $defaultPage = in_array((string) $row['default_page'], $allowedPages, true)
        ? (string) $row['default_page']
        : $defaults['default_page'];

    $difficulty = in_array((string) $row['default_difficulty'], ['Mudah', 'Sedang', 'Sulit'], true)
        ? (string) $row['default_difficulty']
        : $defaults['default_difficulty'];

    $calView = in_array((string) $row['calendar_default_view'], ['month', 'week'], true)
        ? (string) $row['calendar_default_view']
        : $defaults['calendar_default_view'];

    $riskSens = in_array((string) $row['risk_sensitivity'], ['normal', 'ketat', 'santai'], true)
        ? (string) $row['risk_sensitivity']
        : $defaults['risk_sensitivity'];

    return [
        'default_page' => $defaultPage,
        'default_subject' => trim((string) ($row['default_subject'] ?? '')),
        'default_difficulty' => $difficulty,
        'default_estimated_hours' => max(1, min(99, (int) ($row['default_estimated_hours'] ?? 2))),
        'due_soon_days' => max(1, min(14, (int) ($row['due_soon_days'] ?? 3))),
        'overview_task_limit' => max(2, min(10, (int) ($row['overview_task_limit'] ?? 4))),
        'show_briefing' => ((int) ($row['show_briefing'] ?? 1)) === 1 ? 1 : 0,
        'calendar_default_view' => $calView,
        'risk_sensitivity' => $riskSens,
    ];
}

function saveAppSettings(PDO $pdo, int $userId, array $data): void
{
    ensureUserSettingsTable($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO user_settings (
            user_id,
            default_page,
            default_subject,
            default_difficulty,
            default_estimated_hours,
            due_soon_days,
            overview_task_limit,
            show_briefing,
            calendar_default_view,
            risk_sensitivity
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT (user_id) DO UPDATE SET
            default_page = EXCLUDED.default_page,
            default_subject = EXCLUDED.default_subject,
            default_difficulty = EXCLUDED.default_difficulty,
            default_estimated_hours = EXCLUDED.default_estimated_hours,
            due_soon_days = EXCLUDED.due_soon_days,
            overview_task_limit = EXCLUDED.overview_task_limit,
            show_briefing = EXCLUDED.show_briefing,
            calendar_default_view = EXCLUDED.calendar_default_view,
            risk_sensitivity = EXCLUDED.risk_sensitivity,
            updated_at = CURRENT_TIMESTAMP
    ");

    $stmt->execute([
        $userId,
        $data['default_page'],
        $data['default_subject'],
        $data['default_difficulty'],
        (int) $data['default_estimated_hours'],
        (int) $data['due_soon_days'],
        (int) $data['overview_task_limit'],
        (int) $data['show_briefing'],
        $data['calendar_default_view'],
        $data['risk_sensitivity'],
    ]);
}