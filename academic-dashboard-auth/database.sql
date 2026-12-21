CREATE DATABASE IF NOT EXISTS academic_dashboard
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE academic_dashboard;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    subject VARCHAR(100) NOT NULL DEFAULT 'Umum',
    deadline DATE NOT NULL,
    estimated_hours INT UNSIGNED NOT NULL DEFAULT 1,
    difficulty ENUM('Mudah', 'Sedang', 'Sulit') NOT NULL DEFAULT 'Sedang',
    status ENUM('belum', 'dikerjakan', 'selesai') NOT NULL DEFAULT 'belum',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tasks_user_status (user_id, status, deadline),
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    default_page VARCHAR(50) NOT NULL DEFAULT 'dashboard.php',
    default_subject VARCHAR(100) NOT NULL DEFAULT '',
    default_difficulty ENUM('Mudah', 'Sedang', 'Sulit') NOT NULL DEFAULT 'Sedang',
    default_estimated_hours INT UNSIGNED NOT NULL DEFAULT 2,
    due_soon_days INT UNSIGNED NOT NULL DEFAULT 3,
    overview_task_limit INT UNSIGNED NOT NULL DEFAULT 4,
    show_briefing TINYINT(1) NOT NULL DEFAULT 1,
    calendar_default_view ENUM('month', 'week') NOT NULL DEFAULT 'month',
    risk_sensitivity ENUM('normal', 'ketat', 'santai') NOT NULL DEFAULT 'normal',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
