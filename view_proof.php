<?php
/**
 * View Proof Attachments for Users
 * Allows users to view images and download files from admin updates
 */

session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

$file_id = (int)($_GET['id'] ?? 0);

if (!$file_id) {
    header('HTTP/1.0 404 Not Found');
    exit('File not found');
}

// Get file information
$stmt = $pdo->prepare("
    SELECT pa.*, c.complaint_number, csh.changed_at
    FROM proof_attachments pa
    JOIN complaint_status_history csh ON pa.status_history_id = csh.id
    JOIN complaints c ON csh.complaint_id = c.id
    WHERE pa.id = ?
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
        '../assets/uploads/proofs/' . basename($file['file_path']),
        'assets/uploads/proofs/' . basename($file['file_path']),
        '../uploads/proofs/' . basename($file['file_path']),
        'uploads/proofs/' . basename($file['file_path']),
        '../' . ltrim($file['file_path'], '/'),
        ltrim($file['file_path'], '/')
    ];
    
    $file_found = false;
    foreach ($alternative_paths as $alt_path) {
        // Clean up double slashes and normalize path
        $alt_path = preg_replace('#/+#', '/', $alt_path);
        $alt_path = str_replace('//', '/', $alt_path);
        
        if (file_exists($alt_path)) {
            $file['file_path'] = $alt_path;
            $file_found = true;
            break;
        }
    }
    
    if (!$file_found) {
        // Try to find the file by filename in common upload directories
        $filename = basename($file['file_path']);
        $search_dirs = [
            'assets/uploads/proofs/',
            '../assets/uploads/proofs/',
            'assets/uploads/complaints/',
            '../assets/uploads/complaints/',
            'uploads/proofs/',
            '../uploads/proofs/',
            'uploads/complaints/',
            '../uploads/complaints/'
        ];
        
        foreach ($search_dirs as $dir) {
            $test_path = $dir . $filename;
            $test_path = preg_replace('#/+#', '/', $test_path);
            
            if (file_exists($test_path)) {
                $file['file_path'] = $test_path;
                $file_found = true;
                break;
            }
        }
    }
    
    if (!$file_found) {
        header('HTTP/1.0 404 Not Found');
        exit('File not found on disk: ' . $file['file_path'] . '<br>Original path: ' . $file['file_path']);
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
