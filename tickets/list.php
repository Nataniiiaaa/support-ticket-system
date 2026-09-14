<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/customer_client.php';

try {
    $db = getDB();
    $tickets = $db->query("SELECT * FROM tickets ORDER BY created_at DESC")->fetchAll();

    // Ambil SEMUA customer sekali aja (bukan 1 API call per ticket!)
    // Kalau ticket ada 50 baris, jangan panggil API 50x -- lambat & boros kuota.
    $customerResult = fetchCustomers();
    $customerMap = [];

    if ($customerResult['ok']) {
        // NOTE: sesuaikan 'id' dan 'name' dengan struktur JSON asli
        // dari Customer API yang dikasih penguji saat hari-H.
        $list = $customerResult['data']['data'] ?? $customerResult['data'];
        foreach ($list as $c) {
            $customerMap[$c['id']] = $c['name'] ?? '(nama tidak tersedia)';
        }
    }

    foreach ($tickets as &$t) {
        $t['customer_name'] = $customerMap[$t['customer_id']] ?? '(customer tidak ditemukan)';
    }

    echo json_encode([
        'tickets' => $tickets,
        // dikirim ke frontend biar bisa dikasih tau "nama customer mungkin ga akurat"
        'customer_api_warning' => $customerResult['ok'] ? null : $customerResult['error'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data ticket.']);
}
