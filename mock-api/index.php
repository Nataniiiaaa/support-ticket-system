<?php
// ==========================================
// MOCK CUSTOMER API - buat testing lokal doang
// ==========================================
// Jalankan TERPISAH dari XAMPP, pakai PHP built-in server:
//   php -S localhost:9000 mock-api/index.php
//
// Ini nyimulasiin API asli: butuh Bearer Token, response JSON,
// support filter ?status= dan ?search=, dan GET /customers/{id}

header('Content-Type: application/json');

// --- Cek Bearer Token (samain sama API_TOKEN di config.php) ---
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';
$expectedToken = 'test123';

if ($authHeader !== "Bearer $expectedToken") {
    http_response_code(401);
    echo json_encode(['message' => 'Unauthorized']);
    exit;
}

// --- Data customer dummy ---
$customers = [
    ['id' => 1, 'name' => 'Budi Santoso', 'status' => 'active'],
    ['id' => 2, 'name' => 'Siti Aminah', 'status' => 'active'],
    ['id' => 3, 'name' => 'Andi Wijaya', 'status' => 'inactive'],
    ['id' => 4, 'name' => 'Dewi Lestari', 'status' => 'active'],
    ['id' => 5, 'name' => 'Hendra Pratama', 'status' => 'active'],
    ['id' => 6, 'name' => 'Rina Kurnia', 'status' => 'inactive'],
    ['id' => 7, 'name' => 'Agus Salim', 'status' => 'active'],
    ['id' => 8, 'name' => 'Lina Marlina', 'status' => 'inactive'],
    ['id' => 9, 'name' => 'Fajar Nugroho', 'status' => 'active'],
    ['id' => 10, 'name' => 'Maya Sari', 'status' => 'active'],
];

// --- Routing sederhana ---
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/')); // contoh: ['customers', '2']

if ($segments[0] !== 'customers') {
    http_response_code(404);
    echo json_encode(['message' => 'Not found']);
    exit;
}

// GET /customers/{id}
if (isset($segments[1]) && $segments[1] !== '') {
    $id = (int) $segments[1];
    $found = array_values(array_filter($customers, fn($c) => $c['id'] === $id));
    if (!$found) {
        http_response_code(404);
        echo json_encode(['message' => 'Customer not found']);
        exit;
    }
    echo json_encode($found[0]);
    exit;
}

// GET /customers?status=active
$result = $customers;
if (!empty($_GET['status'])) {
    $result = array_values(array_filter($result, fn($c) => $c['status'] === $_GET['status']));
}

// GET /customers?search=budi
if (!empty($_GET['search'])) {
    $keyword = strtolower($_GET['search']);
    $result = array_values(array_filter($result, fn($c) => str_contains(strtolower($c['name']), $keyword)));
}

echo json_encode($result);
