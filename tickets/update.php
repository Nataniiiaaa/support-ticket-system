<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

$db = getDB();

// GET ?id=X -> ambil 1 ticket buat isi form edit
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? '';
    $stmt = $db->prepare("SELECT * FROM tickets WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        http_response_code(404);
        echo json_encode(['error' => 'Ticket tidak ditemukan.']);
        exit;
    }
    echo json_encode($ticket);
    exit;
}

// POST -> update ticket
// (dipakai POST bukan PUT beneran, karena form HTML native cuma support GET/POST.
//  Ini cukup buat level junior; kalau mau "proper REST" bisa pakai method override.)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = trim($_POST['id'] ?? '');
    $customerId = trim($_POST['customer_id'] ?? '');
    $subject    = trim($_POST['subject'] ?? '');
    $priority   = trim($_POST['priority'] ?? '');
    $status     = trim($_POST['status'] ?? '');

    $errors = [];
    if ($id === '')         $errors[] = 'ID ticket tidak valid.';
    if ($customerId === '') $errors[] = 'Customer wajib dipilih.';
    if ($subject === '')    $errors[] = 'Subject wajib diisi.';
    if (!in_array($priority, ['low', 'medium', 'high'], true)) $errors[] = 'Priority tidak valid.';
    if (!in_array($status, ['open', 'in_progress', 'closed'], true)) $errors[] = 'Status tidak valid.';

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => implode(' ', $errors)]);
        exit;
    }

    $stmt = $db->prepare(
        "UPDATE tickets
         SET customer_id = :customer_id, subject = :subject, priority = :priority, status = :status
         WHERE id = :id"
    );
    $stmt->execute([
        ':id'          => $id,
        ':customer_id' => $customerId,
        ':subject'     => $subject,
        ':priority'    => $priority,
        ':status'      => $status,
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Ticket tidak ditemukan atau tidak ada perubahan.']);
        exit;
    }

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
