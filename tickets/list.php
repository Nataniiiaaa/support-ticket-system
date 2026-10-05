<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/customer_client.php';
require __DIR__ . '/../guard/guard_api.php';

try {
    $db = getDB();

    $search   = trim($_GET['search'] ?? '');
    $status   = trim($_GET['status'] ?? '');
    $priority = trim($_GET['priority'] ?? '');
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $perPage  = 10;
    $offset   = ($page - 1) * $perPage;

    // Bangun WHERE clause dinamis, TETAP pakai prepared statement (bind param, bukan concat string)
    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = "subject LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    if (in_array($status, ['open', 'progress', 'closed'], true)) {
        $where[] = "status = :status";
        $params[':status'] = $status;
    }
    if (in_array($priority, ['low', 'medium', 'high'], true)) {
        $where[] = "priority = :priority";
        $params[':priority'] = $priority;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // Hitung total data (buat info "halaman X dari Y")
    $countStmt = $db->prepare("SELECT COUNT(*) FROM tickets $whereSql");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    // Ambil data sesuai filter + pagination
    $stmt = $db->prepare("SELECT * FROM tickets $whereSql ORDER BY created_at ASC LIMIT :limit OFFSET :offset");
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $tickets = $stmt->fetchAll();

    $customerResult = fetchCustomers();
    $customerMap = [];

    if ($customerResult['ok']) {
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
        'customer_api_warning' => $customerResult['ok'] ? null : $customerResult['error'],
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total_rows' => $totalRows,
            'total_pages' => $totalPages,
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data ticket.']);
}