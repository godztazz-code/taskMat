
<?php

// LOAD FILE .ENV UNTUK LOCAL DEVELOPMENT
$envPath = __DIR__ . '/../includes/.env';

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);

        $key = trim($key);
        $value = trim($value);

        // Menghilangkan tanda kutip jika ada
        $value = trim($value, "\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

// AMBIL KONFIGURASI DARI ENVIRONMENT
$host = getenv('DB_HOST');
$port = getenv('DB_PORT') ?: '5432';
$dbname = getenv('DB_DATABASE') ?: 'postgres';
$username = getenv('DB_USERNAME');
$password = getenv('DB_PASSWORD');
$sslmode = getenv('DB_SSLMODE') ?: 'require';

// VALIDASI ENV
if (!$host || !$username || !$password) {
    exit('Konfigurasi database belum lengkap. Periksa Environment Variables.');
}

// KONEKSI SUPABASE POSTGRESQL
try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=$sslmode",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true
        ]
    );

} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    exit('Koneksi database gagal. Periksa konfigurasi Supabase.');
}
