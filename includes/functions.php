<?php
// Common utility functions for the Community Complaint System

require_once __DIR__ . '/crypto_password.php';

/**
 * Generate a unique complaint number
 */
function generateComplaintNumber() {
    $prefix = 'CCS';
    $year = date('Y');
    $month = date('m');
    $random = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return $prefix . $year . $month . $random;
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Normalize username for storage/login (plain identifier — never HTML-encoded).
 */
function normalizeUsernameInput($raw) {
    return trim(stripslashes((string) ($raw ?? '')));
}

/**
 * Validate email address
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone number (Philippines format)
 */
function validatePhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return preg_match('/^(\+63|0)[0-9]{10}$/', $phone);
}

/**
 * Upload file with validation
 */
function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }

    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File too large'];
    }

    $fileName = uniqid('', true) . '_' . basename($file['name']);
    $normalizedDir = rtrim($uploadDir, "/\\");
    $filePath = $normalizedDir . DIRECTORY_SEPARATOR . $fileName;

    if (!is_dir($normalizedDir)) {
        mkdir($normalizedDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return [
            'success' => true,
            'file_path' => str_replace('\\', '/', $filePath),
            'file_name' => $fileName,
            'file_extension' => $fileExtension,
            'file_type' => $file['type'] ?? null,
            'file_size' => $file['size'] ?? null
        ];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Get status badge class
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => 'badge-warning',
        'in_progress' => 'badge-info',
        'under_review' => 'badge-primary',
        'resolved' => 'badge-success',
        'closed' => 'badge-secondary'
    ];
    return $badges[$status] ?? 'badge-secondary';
}

/**
 * Get priority badge class
 */
function getPriorityBadge($priority) {
    $badges = [
        'low' => 'badge-success',
        'medium' => 'badge-warning',
        'high' => 'badge-danger',
        'urgent' => 'badge-dark'
    ];
    return $badges[$priority] ?? 'badge-warning';
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Normalize role from DB into session values the app expects.
 * Legacy DBs may use ENUM('admin','staff') instead of 'officer'.
 */
function normalizeUserRole($role) {
    $r = strtolower(trim((string) $role));
    if ($r === 'staff') {
        return 'officer';
    }
    return $r;
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if user is an officer (registered staff, not system admin)
 */
function isOfficer() {
    $r = $_SESSION['user_role'] ?? '';
    return $r === 'officer' || $r === 'staff';
}

/**
 * Officer/staff session that may act on behalf of the municipality (admin or officer)
 */
function isStaffUser() {
    $r = $_SESSION['user_role'] ?? '';
    return in_array($r, ['admin', 'officer', 'staff'], true);
}

/**
 * True if this complaint is assigned to the given user (typically current officer)
 */
function officerOwnsComplaint($pdo, $complaintId, $userId) {
    $stmt = $pdo->prepare('SELECT id FROM complaints WHERE id = ? AND assigned_officer_id = ?');
    $stmt->execute([(int) $complaintId, (int) $userId]);
    return (bool) $stmt->fetch();
}

/**
 * Redirect to login if not authenticated
 */
/**
 * Web root-relative base path (e.g. "/CCS" or "") for Location headers.
 */
function appBasePath() {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = dirname(str_replace('\\', '/', $script));
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '';
    }
    return rtrim($dir, '/');
}

/** Absolute-from-domain-root URL path, e.g. appUrl('admin/dashboard.php') → /CCS/admin/dashboard.php */
function appUrl($relativePath) {
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $base = appBasePath();
    return ($base === '' ? '' : $base) . '/' . $relativePath;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Redirect to admin area if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit();
    }
}

/**
 * Get user by ID
 */
function getUserById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Log complaint status change
 */
function logStatusChange($pdo, $complaintId, $oldStatus, $newStatus, $userId, $notes = '') {
    $stmt = $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, old_status, new_status, changed_by, notes) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$complaintId, $oldStatus, $newStatus, $userId, $notes]);
    return $pdo->lastInsertId();
}

/**
 * Upload proof attachment for status updates
 */
function uploadProofAttachment($pdo, $complaintId, $statusHistoryId, $file, $description = '', $uploadedBy) {
    $uploadDir = 'assets/uploads/proofs';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Upload the file
    $uploadResult = uploadFile($file, $uploadDir, ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'avi', 'mov', 'pdf', 'doc', 'docx']);
    
    if (!$uploadResult['success']) {
        return ['success' => false, 'message' => $uploadResult['message']];
    }
    
    // Save to database
    $stmt = $pdo->prepare("
        INSERT INTO proof_attachments (complaint_id, status_history_id, file_name, file_path, file_type, file_size, description, uploaded_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([
        $complaintId,
        $statusHistoryId,
        $uploadResult['file_name'],
        $uploadResult['file_path'],
        $uploadResult['file_type'],
        $uploadResult['file_size'],
        $description,
        $uploadedBy
    ]);
    
    return ['success' => $result, 'attachment_id' => $pdo->lastInsertId()];
}

/**
 * Get proof attachments for a complaint
 */
function getProofAttachments($pdo, $complaintId) {
    $stmt = $pdo->prepare("
        SELECT pa.*, u.full_name as uploaded_by_name, csh.changed_at, csh.new_status
        FROM proof_attachments pa
        JOIN users u ON pa.uploaded_by = u.id
        JOIN complaint_status_history csh ON pa.status_history_id = csh.id
        WHERE pa.complaint_id = ?
        ORDER BY pa.uploaded_at DESC
    ");
    $stmt->execute([$complaintId]);
    return $stmt->fetchAll();
}

/**
 * Get proof attachments for a specific status history entry
 */
function getProofAttachmentsByStatusHistory($pdo, $statusHistoryId) {
    $stmt = $pdo->prepare("
        SELECT pa.*, u.full_name as uploaded_by_name
        FROM proof_attachments pa
        JOIN users u ON pa.uploaded_by = u.id
        WHERE pa.status_history_id = ?
        ORDER BY pa.uploaded_at DESC
    ");
    $stmt->execute([$statusHistoryId]);
    return $stmt->fetchAll();
}

/**
 * Send email notification (placeholder - implement with actual email service)
 */
function sendEmailNotification($to, $subject, $message) {
    // This is a placeholder - implement with PHPMailer or similar
    // For now, just log the email
    error_log("Email to $to: $subject - $message");
    return true;
}

/**
 * Get complaint statistics
 */
function getComplaintStats($pdo) {
    $stats = [];
    
    // Total complaints
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM complaints");
    $stats['total'] = $stmt->fetch()['total'];
    
    // Complaints by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM complaints GROUP BY status");
    $statusCounts = $stmt->fetchAll();
    foreach ($statusCounts as $row) {
        $stats['by_status'][$row['status']] = $row['count'];
    }
    
    // Complaints by category
    $stmt = $pdo->query("SELECT category, COUNT(*) as count FROM complaints GROUP BY category");
    $categoryCounts = $stmt->fetchAll();
    foreach ($categoryCounts as $row) {
        $stats['by_category'][$row['category']] = $row['count'];
    }
    
    return $stats;
}
?>
