
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Menangani preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Informasi API
http_response_code(200);

echo json_encode([
    "success" => true,
    "message" => "Academic Dashboard API berhasil dijalankan!",
    "application" => "Academic Dashboard",
    "database" => "Supabase PostgreSQL",
    "status" => "online",
    "version" => "1.0.0"
], JSON_PRETTY_PRINT);

