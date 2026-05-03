<?php
include 'includes/db_connect.php';
include 'includes/functions.php';

$pdo->query('UPDATE complaints SET assigned_officer_id = 3 WHERE id = 16');
$pdo->query('UPDATE complaints SET assigned_officer_id = 4 WHERE id = 10');

echo 'Assigned officers to some complaints for testing.<br>';
?>
