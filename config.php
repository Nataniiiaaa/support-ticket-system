<?php
// ==========================================
// KONFIGURASI
// ==========================================
// Bagian API_BASE_URL & API_TOKEN akan diisi ULANG saat hari-H
// (penguji kasih base URL + token pas mulai test).

// --- Database Lokal ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'ticket_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- Customer API (eksternal, master data) ---
define('API_BASE_URL', 'https://contoh-base-url.test/api'); // GANTI saat hari-H
define('API_TOKEN', 'GANTI_DENGAN_TOKEN_ASLI');              // GANTI saat hari-H

// --- Koneksi PDO ---
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // biar error kelihatan, bukan silent fail
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
