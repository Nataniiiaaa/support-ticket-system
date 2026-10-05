<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require __DIR__ . '/../guard/guard_api.php';

$db = getDB();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = trim($_POST['id'] ?? '');
    $customerId  = trim($_POST['customer_id'] ?? '');
    $subject     = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = trim($_POST['priority'] ?? '');
    $status      = trim($_POST['status'] ?? '');
    $assignedTo  = trim($_POST['assigned_to'] ?? '');
    $resolution  = trim($_POST['resolution'] ?? '');

    $errors = [];
    if ($id === '')         $errors[] = 'ID ticket tidak valid.';
    if ($customerId === '') $errors[] = 'Customer wajib dipilih.';
    if ($subject === '')    $errors[] = 'Subject wajib diisi.';
    if (!in_array($priority, ['low', 'medium', 'high'], true)) $errors[] = 'Priority tidak valid.';
    if (!in_array($status, ['open', 'progress', 'closed'], true)) $errors[] = 'Status tidak valid.';

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['error' => implode(' ', $errors)]);
        exit;
    }

    // Pastikan ticket ada, sekaligus ambil closed_at lama biar nggak "reset jam" tiap di-edit
    $existing = $db->prepare("SELECT closed_at FROM tickets WHERE id = :id");
    $existing->execute([':id' => $id]);
    $row = $existing->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Ticket tidak ditemukan.']);
        exit;
    }

    if ($status === 'closed') {
        $closedAt = $row['closed_at'] ?: date('Y-m-d H:i:s');
    } else {
        $closedAt = null; // status dibuka lagi -> closed_at direset
    }

    try {
        $stmt = $db->prepare(
            "UPDATE tickets
             SET customer_id = :customer_id, subject = :subject, description = :description,
                 priority = :priority, status = :status, assigned_to = :assigned_to,
                 resolution = :resolution, closed_at = :closed_at
             WHERE id = :id"
        );
        $stmt->execute([
            ':id'          => $id,
            ':customer_id' => $customerId,
            ':subject'     => $subject,
            ':description' => $description,
            ':priority'    => $priority,
            ':status'      => $status,
            ':assigned_to' => $assignedTo !== '' ? $assignedTo : null,
            ':resolution'  => $resolution !== '' ? $resolution : null,
            ':closed_at'   => $closedAt,
        ]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal mengupdate ticket.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);