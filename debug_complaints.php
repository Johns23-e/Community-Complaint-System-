<?php
include 'includes/db_connect.php';
include 'includes/functions.php';

$stmt = $pdo->query('
    SELECT c.id, c.complaint_number, c.subject, c.status, c.assigned_officer_id, u.full_name as assigned_officer
    FROM complaints c
    LEFT JOIN users u ON c.assigned_officer_id = u.id
    ORDER BY c.submitted_at DESC
    LIMIT 10
');
$complaints = $stmt->fetchAll();

echo 'Recent Complaints (Last 10):<br>';
echo str_repeat('=', 80) . '<br>';
foreach ($complaints as $complaint) {
    echo 'ID: ' . $complaint['id'] . '<br>';
    echo 'Complaint Number: ' . $complaint['complaint_number'] . '<br>';
    echo 'Subject: ' . $complaint['subject'] . '<br>';
    echo 'Status: ' . $complaint['status'] . '<br>';
    echo 'Assigned Officer ID: ' . ($complaint['assigned_officer_id'] ?? 'NULL') . '<br>';
    echo 'Assigned Officer Name: ' . ($complaint['assigned_officer'] ?? 'NULL') . '<br>';
    echo str_repeat('-', 40) . '<br>';
}
?>
