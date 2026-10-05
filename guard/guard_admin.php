<?php
require __DIR__ . '/guard.php'; // cek dulu udah login apa belum

if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Akses ditolak. Halaman ini khusus admin.');
}