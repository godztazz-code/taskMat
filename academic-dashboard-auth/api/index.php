<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$page = basename($path);

$allowedPages = [
    'index.php',
    'login.php',
    'register.php',
    'logout.php',
    'dashboard.php',
    'account.php',
    'settings.php',
    'add_task.php',
    'my_task.php',
    'priority_orbit.php',
    'study_planner.php',
    'risk_radar.php',
    'deadline_simulator.php'
];

if ($path === '/' || $page === 'index.php') {
    $page = 'login.php';
} elseif (!str_ends_with($page, '.php')) {
    $page .= '.php';
}

if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    exit('404 - Halaman tidak ditemukan');
}

$file = __DIR__ . '/../' . $page;

if (!file_exists($file)) {
    http_response_code(404);
    exit('File halaman tidak ditemukan: ' . htmlspecialchars($page));
}

require $file;