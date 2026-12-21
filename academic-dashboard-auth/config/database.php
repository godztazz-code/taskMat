<?php
$host = 'localhost';
$dbname = 'academic_dashboard';
$username = 'root';
$password = ''; // Default XAMPP biasanya kosong. Sesuaikan jika MySQL kamu memakai password.

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    exit('Koneksi database gagal. Periksa pengaturan di config/database.php.');
}
