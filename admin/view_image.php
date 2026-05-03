<?php
session_start();
include '../includes/db_connect.php';
include '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$file_id = (int)($_GET['id'] ?? 0);

if (!$file_id) {
    header('HTTP/1.0 404 Not Found');
    exit('File not found');
}

// Get file information
$stmt = $pdo->prepare("
    SELECT ca.*, c.complaint_number 
    FROM complaint_attachments ca
    JOIN complaints c ON ca.complaint_id = c.id
    WHERE ca.id = ?
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    header('HTTP/1.0 404 Not Found');
    exit('File not found in database');
}

// Check if file exists on disk
if (!file_exists($file['file_path'])) {
    // Try alternative paths
    $alternative_paths = [
        '../' . $file['file_path'],
        '../assets/uploads/complaints/' . basename($file['file_path']),
        'assets/uploads/complaints/' . basename($file['file_path']),
        '../uploads/complaints/' . basename($file['file_path'])
    ];
    
    $file_found = false;
    foreach ($alternative_paths as $alt_path) {
        if (file_exists($alt_path)) {
            $file['file_path'] = $alt_path;
            $file_found = true;
            break;
        }
    }
    
    if (!$file_found) {
        header('HTTP/1.0 404 Not Found');
        exit('File not found on disk: ' . $file['file_path']);
    }
}

// Check if it's an image
$file_extension = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
$is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Check if download is requested
$download = isset($_GET['download']) && $_GET['download'] == '1';

// Set appropriate headers
if ($is_image && !$download) {
    // For image viewing
    $mime_type = mime_content_type($file['file_path']);
    header('Content-Type: ' . $mime_type);
    header('Content-Length: ' . filesize($file['file_path']));
    header('Cache-Control: public, max-age=3600');
    header('Content-Disposition: inline; filename="' . $file['file_name'] . '"');
} else {
    // For file download
    $mime_type = mime_content_type($file['file_path']);
    header('Content-Type: ' . $mime_type);
    header('Content-Length: ' . filesize($file['file_path']));
    header('Content-Disposition: attachment; filename="' . $file['file_name'] . '"');
}

// Output the file
readfile($file['file_path']);
?>