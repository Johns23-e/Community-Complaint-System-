<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if (!isStaffUser()) {
  http_response_code(403);
  echo json_encode(['error' => 'Forbidden']);
  exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

try {
  if ($action === 'list') {
    $officerFilter = '';
    $params = [];
    if (isOfficer()) {
      $officerFilter = ' AND c.assigned_officer_id = ? ';
      $params[] = (int) $_SESSION['user_id'];
    }

    $sql = "
      SELECT c.id as complaint_id,
             c.complaint_number,
             c.subject,
             lm.message,
             lm.created_at,
             lm.sender_type
      FROM complaints c
      LEFT JOIN (
        SELECT cm1.*
        FROM complaint_messages cm1
        JOIN (
          SELECT complaint_id, MAX(id) AS max_id
          FROM complaint_messages
          GROUP BY complaint_id
        ) cm2 ON cm1.id = cm2.max_id
      ) lm ON lm.complaint_id = c.id
      WHERE lm.id IS NOT NULL
      $officerFilter
      ORDER BY lm.created_at DESC
      LIMIT 100
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    echo json_encode(['conversations' => $rows]);
    exit;
  }
  http_response_code(400);
  echo json_encode(['error' => 'Unsupported action']);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Server error', 'detail' => $e->getMessage()]);
}


