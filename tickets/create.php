<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require __DIR__ . '/../guard/guard_api.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$customerId  = trim($_POST['customer_id'] ?? '');
$subject     = trim($_POST['subject'] ?? '');
$description = trim($_POST['description'] ?? '');
$priority    = trim($_POST['priority'] ?? '');
$status      = trim($_POST['status'] ?? '');
$assignedTo  = trim($_POST['assigned_to'] ?? '');
$resolution  = trim($_POST['resolution'] ?? '');

$errors = [];
if ($customerId === '') $errors[] = 'Customer wajib dipilih.';
if ($subject === '')    $errors[] = 'Subject wajib diisi.';
if (!in_array($priority, ['low', 'medium', 'high'], true)) $errors[] = 'Priority tidak valid.';
if (!in_array($status, ['open', 'progress', 'closed'], true)) $errors[] = 'Status tidak valid.';

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['error' => implode(' ', $errors)]);
    exit;
}

// closed_at otomatis keisi KALAU ticket langsung dibuat dengan status "closed"
$closedAt = ($status === 'closed') ? date('Y-m-d H:i:s') : null;

try {
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO tickets (customer_id, subject, description, priority, status, assigned_to, resolution, closed_at)
         VALUES (:customer_id, :subject, :description, :priority, :status, :assigned_to, :resolution, :closed_at)"
    );
    $stmt->execute([
        ':customer_id' => $customerId,
        ':subject'     => $subject,
        ':description' => $description,
        ':priority'    => $priority,
        ':status'      => $status,
        ':assigned_to' => $assignedTo !== '' ? $assignedTo : null,
        ':resolution'  => $resolution !== '' ? $resolution : null,
        ':closed_at'   => $closedAt,
    ]);

    echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal menyimpan ticket.']);
}