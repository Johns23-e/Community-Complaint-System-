<?php
/**
 * Excel Export for Complaint Data
 * Exports all complaint information to Excel format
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

// Set headers for Excel download
$filename = "complaints_export_" . date('Y-m-d_H-i-s') . ".xls";
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Start Excel output
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\"\n";
echo " xmlns:o=\"urn:schemas-microsoft-com:office:office\"\n";
echo " xmlns:x=\"urn:schemas-microsoft-com:office:excel\"\n";
echo " xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\"\n";
echo " xmlns:html=\"http://www.w3.org/TR/REC-html40\">\n";

// Define styles
echo "<Styles>\n";
echo "<Style ss:ID=\"Header\">\n";
echo "<Font ss:Bold=\"1\"/>\n";
echo "<Interior ss:Color=\"#3a5a40\" ss:Pattern=\"Solid\"/>\n";
echo "<Font ss:Color=\"#FFFFFF\"/>\n";
echo "</Style>\n";
echo "<Style ss:ID=\"Date\">\n";
echo "<NumberFormat ss:Format=\"Short Date\"/>\n";
echo "</Style>\n";
echo "</Styles>\n";

// Start worksheet
echo "<Worksheet ss:Name=\"Complaints Export\">\n";
echo "<Table>\n";

// Header row
echo "<Row ss:StyleID=\"Header\">\n";
echo "<Cell><Data ss:Type=\"String\">Complaint Number</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Subject</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Complainant Name</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Email</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Phone</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Address</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Category</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Priority</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Status</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Location</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Description</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Assigned Officer</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Officer Department</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Submitted Date</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Updated Date</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Resolved Date</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Resolution Notes</Data></Cell>\n";
echo "</Row>\n";

// Data rows
foreach ($complaints as $complaint) {
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['complaint_number']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['subject']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['complainant_name']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['complainant_email']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['complainant_phone']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['complainant_address']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . ucwords(str_replace('_', ' ', $complaint['category'])) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . ucfirst($complaint['priority']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . ucwords(str_replace('_', ' ', $complaint['status'])) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['location']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['description']) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['assigned_officer'] ?? 'Not Assigned') . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['officer_department'] ?? 'N/A') . "</Data></Cell>\n";
    echo "<Cell ss:StyleID=\"Date\"><Data ss:Type=\"DateTime\">" . date('Y-m-d\TH:i:s', strtotime($complaint['submitted_at'])) . "</Data></Cell>\n";
    echo "<Cell ss:StyleID=\"Date\"><Data ss:Type=\"DateTime\">" . date('Y-m-d\TH:i:s', strtotime($complaint['updated_at'])) . "</Data></Cell>\n";
    echo "<Cell ss:StyleID=\"Date\"><Data ss:Type=\"DateTime\">" . ($complaint['status'] == 'resolved' || $complaint['status'] == 'closed' ? date('Y-m-d\TH:i:s', strtotime($complaint['updated_at'])) : '') . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"String\">" . htmlspecialchars($complaint['resolution_notes'] ?? '') . "</Data></Cell>\n";
    echo "</Row>\n";
}

echo "</Table>\n";
echo "</Worksheet>\n";

// Summary worksheet
echo "<Worksheet ss:Name=\"Summary\">\n";
echo "<Table>\n";

// Summary header
echo "<Row ss:StyleID=\"Header\">\n";
echo "<Cell><Data ss:Type=\"String\">Summary Report</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\">Period: " . $start_date . " to " . $end_date . "</Data></Cell>\n";
echo "</Row>\n";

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

// Summary data
echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">Total Complaints</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"Number\">" . $summary['total_complaints'] . "</Data></Cell>\n";
echo "</Row>\n";

echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">Pending</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"Number\">" . $summary['pending'] . "</Data></Cell>\n";
echo "</Row>\n";

echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">In Progress</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"Number\">" . $summary['in_progress'] . "</Data></Cell>\n";
echo "</Row>\n";

echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">Resolved</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"Number\">" . $summary['resolved'] . "</Data></Cell>\n";
echo "</Row>\n";

echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">Closed</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"Number\">" . $summary['closed'] . "</Data></Cell>\n";
echo "</Row>\n";

// Category breakdown
echo "<Row>\n";
echo "<Cell><Data ss:Type=\"String\">Category Breakdown</Data></Cell>\n";
echo "<Cell><Data ss:Type=\"String\"></Data></Cell>\n";
echo "</Row>\n";

$stmt = $pdo->prepare("
    SELECT category, COUNT(*) as count 
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
    GROUP BY category
    ORDER BY count DESC
");
$stmt->execute([$start_date, $end_date]);
$categories = $stmt->fetchAll();

foreach ($categories as $category) {
    echo "<Row>\n";
    echo "<Cell><Data ss:Type=\"String\">" . ucwords(str_replace('_', ' ', $category['category'])) . "</Data></Cell>\n";
    echo "<Cell><Data ss:Type=\"Number\">" . $category['count'] . "</Data></Cell>\n";
    echo "</Row>\n";
}

echo "</Table>\n";
echo "</Worksheet>\n";

echo "</Workbook>\n";
?>
