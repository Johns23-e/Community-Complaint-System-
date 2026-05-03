<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Ensure table exists to prevent silent failures if migration hasn't run
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS complaint_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        complaint_id INT NOT NULL,
        sender_type ENUM('user','admin') NOT NULL,
        sender_id INT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_complaint_created (complaint_id, created_at),
        CONSTRAINT fk_cm_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {
    respond(['error' => 'DB error creating table', 'detail' => $e->getMessage()], 500);
}

if ($method === 'GET' && $action === 'list') {
    $complaintNumber = isset($_GET['complaint']) ? sanitizeInput($_GET['complaint']) : '';
    $sinceId = isset($_GET['since_id']) ? (int)$_GET['since_id'] : 0;

    if (!$complaintNumber) {
        respond(['error' => 'Missing complaint number'], 400);
    }

    $stmt = $pdo->prepare('SELECT id FROM complaints WHERE complaint_number = ?');
    $stmt->execute([$complaintNumber]);
    $complaint = $stmt->fetch();
    if (!$complaint) {
        respond(['error' => 'Complaint not found'], 404);
    }

    $params = [$complaint['id']];
    $whereSince = '';
    if ($sinceId > 0) {
        $whereSince = ' AND cm.id > ? ';
        $params[] = $sinceId;
    }

    $sql = 'SELECT cm.id, cm.complaint_id, cm.sender_type, cm.sender_id, cm.message, cm.created_at '
         . 'FROM complaint_messages cm '
         . 'WHERE cm.complaint_id = ?' . $whereSince . ' '
         . 'ORDER BY cm.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll();

    respond(['messages' => $messages]);
}

if ($method === 'POST' && $action === 'send') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        // Fallback to form encoded
        $input = $_POST;
    }

    $complaintNumber = isset($input['complaint']) ? sanitizeInput($input['complaint']) : '';
    $message = isset($input['message']) ? trim($input['message']) : '';

    if (!$complaintNumber || $message === '') {
        respond(['error' => 'Missing fields'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, assigned_officer_id FROM complaints WHERE complaint_number = ?');
    $stmt->execute([$complaintNumber]);
    $complaint = $stmt->fetch();
    if (!$complaint) {
        respond(['error' => 'Complaint not found'], 404);
    }

    $fromPublic = isset($input['from_public']) ? (bool)$input['from_public'] : false;

    if (!$fromPublic && !isStaffUser()) {
        respond(['error' => 'Unauthorized'], 403);
    }

    if (!$fromPublic && isOfficer()) {
        $aid = isset($complaint['assigned_officer_id']) ? (int) $complaint['assigned_officer_id'] : 0;
        if ($aid !== (int) ($_SESSION['user_id'] ?? 0)) {
            respond(['error' => 'You can only reply on complaints assigned to you'], 403);
        }
    }
    $senderType = $fromPublic ? 'user' : (isStaffUser() ? 'admin' : 'user');
    $senderId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    $stmt = $pdo->prepare('INSERT INTO complaint_messages (complaint_id, sender_type, sender_id, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$complaint['id'], $senderType, $senderId, $message]);

    respond(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
}

respond(['error' => 'Unsupported action'], 400);


