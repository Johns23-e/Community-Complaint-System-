<?php
include 'includes/db_connect.php';
include 'includes/functions.php';

$stmt = $pdo->query('SELECT id, full_name, role FROM users WHERE role IN ("officer", "admin")');
$officers = $stmt->fetchAll();

echo 'Available Officers:<br>';
foreach ($officers as $officer) {
    echo $officer['id'] . ': ' . $officer['full_name'] . ' (' . $officer['role'] . ')<br>';
}
?>
