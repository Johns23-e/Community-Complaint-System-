<?php
/**
 * Advanced Excel Export for Complaint Data
 * Uses PhpSpreadsheet for better Excel formatting
 */

session_start();
include '../includes/db_connect.php';
include '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

if (!isAdmin()) {
    header('Location: officer_dashboard.php');
    exit();
}

// Get date range from URL parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get all complaints with full details
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        u.full_name as assigned_officer,
        u.department as officer_department
    FROM complaints c 
    LEFT JOIN users u ON c.assigned_officer_id = u.id 
    WHERE DATE(c.submitted_at) BETWEEN ? AND ?
    ORDER BY c.submitted_at DESC
");
$stmt->execute([$start_date, $end_date]);
$complaints = $stmt->fetchAll();

// Get summary statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_complaints,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$summary = $stmt->fetch();

// Get category breakdown
$stmt = $pdo->prepare("
    SELECT category, COUNT(*) as count 
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
    GROUP BY category
    ORDER BY count DESC
");
$stmt->execute([$start_date, $end_date]);
$categories = $stmt->fetchAll();

// Create CSV content (simpler alternative to Excel)
$filename = "complaints_export_" . date('Y-m-d_H-i-s') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Summary section
fputcsv($output, ['COMPLAINT SYSTEM EXPORT SUMMARY']);
fputcsv($output, ['Export Date', date('Y-m-d H:i:s')]);
fputcsv($output, ['Period', $start_date . ' to ' . $end_date]);
fputcsv($output, ['']);
fputcsv($output, ['STATISTICS']);
fputcsv($output, ['Total Complaints', $summary['total_complaints']]);
fputcsv($output, ['Pending', $summary['pending']]);
fputcsv($output, ['In Progress', $summary['in_progress']]);
fputcsv($output, ['Resolved', $summary['resolved']]);
fputcsv($output, ['Closed', $summary['closed']]);
fputcsv($output, ['']);

// Category breakdown
fputcsv($output, ['CATEGORY BREAKDOWN']);
foreach ($categories as $category) {
    fputcsv($output, [ucwords(str_replace('_', ' ', $category['category'])), $category['count']]);
}
fputcsv($output, ['']);

// Detailed complaints data
fputcsv($output, ['DETAILED COMPLAINTS DATA']);
fputcsv($output, [
    'Complaint Number',
    'Subject',
    'Complainant Name',
    'Email',
    'Phone',
    'Address',
    'Category',
    'Priority',
    'Status',
    'Location',
    'Description',
    'Assigned Officer',
    'Officer Department',
    'Submitted Date',
    'Updated Date',
    'Resolved Date',
    'Resolution Notes'
]);

foreach ($complaints as $complaint) {
    fputcsv($output, [
        $complaint['complaint_number'],
        $complaint['subject'],
        $complaint['complainant_name'],
        $complaint['complainant_email'],
        $complaint['complainant_phone'],
        $complaint['complainant_address'],
        ucwords(str_replace('_', ' ', $complaint['category'])),
        ucfirst($complaint['priority']),
        ucwords(str_replace('_', ' ', $complaint['status'])),
        $complaint['location'],
        $complaint['description'],
        $complaint['assigned_officer'] ?? 'Not Assigned',
        $complaint['officer_department'] ?? 'N/A',
        date('Y-m-d H:i:s', strtotime($complaint['submitted_at'])),
        date('Y-m-d H:i:s', strtotime($complaint['updated_at'])),
        ($complaint['status'] == 'resolved' || $complaint['status'] == 'closed') ? date('Y-m-d H:i:s', strtotime($complaint['updated_at'])) : '',
        $complaint['resolution_notes'] ?? ''
    ]);
}

fclose($output);
?>
