<?php
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: complaint_form.php');
    exit();
}

try {
    // Sanitize and validate input
    $complainant_name = sanitizeInput($_POST['complainant_name']);
    $complainant_email = sanitizeInput($_POST['complainant_email']);
    $complainant_phone = sanitizeInput($_POST['complainant_phone']);
    $complainant_address = sanitizeInput($_POST['complainant_address']);
    $barangay = sanitizeInput($_POST['barangay']);
    $location = sanitizeInput($_POST['location']);
    $subject = sanitizeInput($_POST['subject']);
    $description = sanitizeInput($_POST['description']);
    $category = sanitizeInput($_POST['category']);
    $priority = sanitizeInput($_POST['priority']);

    // Validate required fields
    if (empty($complainant_name) || empty($barangay) || empty($location) || empty($subject) || empty($description) || empty($category)) {
        throw new Exception('Please fill in all required fields.');
    }

    // Validate email if provided
    if (!empty($complainant_email) && !validateEmail($complainant_email)) {
        throw new Exception('Please provide a valid email address.');
    }

    // Validate phone if provided
    if (!empty($complainant_phone) && !validatePhone($complainant_phone)) {
        throw new Exception('Please provide a valid phone number.');
    }

    // Generate complaint number
    $complaint_number = generateComplaintNumber();

    // Start transaction
    $pdo->beginTransaction();

    // Insert complaint
    $stmt = $pdo->prepare("
        INSERT INTO complaints (
            complaint_number, complainant_name, complainant_email, complainant_phone,
            complainant_address, subject, description, category, priority, location
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    // Combine barangay and specific location for the location field
    $full_location = $barangay . ', ' . $location;
    
    $stmt->execute([
        $complaint_number, $complainant_name, $complainant_email, $complainant_phone,
        $complainant_address, $subject, $description, $category, $priority, $full_location
    ]);

    $complaint_id = $pdo->lastInsertId();

    // Handle file uploads
    if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
        $upload_dir = 'assets/uploads/complaints';
        
        foreach ($_FILES['attachments']['name'] as $key => $filename) {
            if (!empty($filename)) {
                $file = [
                    'name' => $_FILES['attachments']['name'][$key],
                    'type' => $_FILES['attachments']['type'][$key],
                    'tmp_name' => $_FILES['attachments']['tmp_name'][$key],
                    'error' => $_FILES['attachments']['error'][$key],
                    'size' => $_FILES['attachments']['size'][$key]
                ];

                $upload_result = uploadFile($file, $upload_dir);
                
                if ($upload_result['success']) {
                    $stmt = $pdo->prepare("
                        INSERT INTO complaint_attachments (complaint_id, file_name, file_path, file_type, file_size)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $complaint_id,
                        $upload_result['file_name'],
                        $upload_result['file_path'],
                        $file['type'],
                        $file['size']
                    ]);
                }
            }
        }
    }

    // Log status change
    logStatusChange($pdo, $complaint_id, null, 'pending', 1, 'Complaint submitted');

    $pdo->commit();

    // Send notification email (placeholder)
    if (!empty($complainant_email)) {
        $email_subject = "Complaint Submitted - $complaint_number";
        $email_message = "Dear $complainant_name,\n\nYour complaint has been successfully submitted.\n\nComplaint Number: $complaint_number\nSubject: $subject\n\nWe will review your complaint and get back to you soon.\n\nThank you for helping improve our community.\n\nDulag Municipal Office";
        sendEmailNotification($complainant_email, $email_subject, $email_message);
    }

    // Redirect to success page
    header("Location: complaint_success.php?complaint_number=" . urlencode($complaint_number));
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $_SESSION['error_message'] = $e->getMessage();
    header('Location: complaint_form.php');
    exit();
}
?>
