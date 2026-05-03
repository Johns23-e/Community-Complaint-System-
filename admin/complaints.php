<?php
$page_title = 'Complaints Management';
include 'header.php';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        if (!isAdmin()) {
            if ($action === 'bulk_action') {
                throw new Exception('You do not have permission for bulk operations.');
            }
            if ($action === 'assign') {
                throw new Exception('Only administrators can assign officers.');
            }
            if ($action === 'status_update') {
                $cidCheck = isset($_POST['complaint_id']) ? (int) $_POST['complaint_id'] : 0;
                if (!$cidCheck || !officerOwnsComplaint($pdo, $cidCheck, $_SESSION['user_id'])) {
                    throw new Exception('You can only update complaints assigned to you.');
                }
            }
        }

        $pdo->beginTransaction();
        
        // Handle bulk operations
        if ($action === 'bulk_action' && isset($_POST['selected_complaints'])) {
            $selected_complaints = $_POST['selected_complaints'];
            $bulk_action = $_POST['bulk_action_type'];
            $bulk_value = $_POST['bulk_value'] ?? '';
            $bulk_notes = sanitizeInput($_POST['bulk_notes'] ?? '');
            
            if (empty($selected_complaints)) {
                throw new Exception('Please select at least one complaint.');
            }
            
            $updated_count = 0;
            
            foreach ($selected_complaints as $complaint_id) {
                $complaint_id = (int)$complaint_id;
                
                // Get current status for logging
                $stmt = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
                $stmt->execute([$complaint_id]);
                $complaint = $stmt->fetch();
                
                if (!$complaint) continue;
                
                $old_status = $complaint['status'];
                $new_status = $old_status;
                
                switch ($bulk_action) {
                    case 'assign_officer':
                        if ($bulk_value) {
                            $stmt = $pdo->prepare("UPDATE complaints SET assigned_officer_id = ? WHERE id = ?");
                            $stmt->execute([$bulk_value, $complaint_id]);
                        }
                        break;
                    case 'update_status':
                        if ($bulk_value) {
                            $new_status = $bulk_value;
                            $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
                            $stmt->execute([$new_status, $complaint_id]);
                        }
                        break;
                    case 'delete':
                        // Soft delete by updating status to 'deleted'
                        $stmt = $pdo->prepare("UPDATE complaints SET status = 'deleted' WHERE id = ?");
                        $stmt->execute([$complaint_id]);
                        $new_status = 'deleted';
                        break;
                }
                
                // Log status change
                if ($new_status !== $old_status) {
                    logStatusChange($pdo, $complaint_id, $old_status, $new_status, $_SESSION['user_id'], $bulk_notes);
                }
                
                $updated_count++;
            }
            
            $pdo->commit();
            $_SESSION['success_message'] = "Bulk operation completed successfully. Updated $updated_count complaint(s).";
            header('Location: complaints.php');
            exit();
            
        } else {
            // Handle single complaint operations
            $complaint_id = (int)$_POST['complaint_id'];
            
            $stmt = $pdo->prepare("SELECT status FROM complaints WHERE id = ?");
            $stmt->execute([$complaint_id]);
            $complaint = $stmt->fetch();
            
            if (!$complaint) {
                throw new Exception('Complaint not found.');
            }
            
            $old_status = $complaint['status'];
            $new_status = $old_status;
            
            switch ($action) {
                case 'assign':
                    $officer_id = (int)$_POST['officer_id'];
                    $stmt = $pdo->prepare("UPDATE complaints SET assigned_officer_id = ? WHERE id = ?");
                    $stmt->execute([$officer_id, $complaint_id]);
                    break;
                case 'status_update':
                    $new_status = $_POST['new_status'];
                    $notes = sanitizeInput($_POST['notes']);
                    $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $complaint_id]);
                    break;
            }
            
        // Log status change
        if ($new_status !== $old_status) {
            $statusHistoryId = logStatusChange($pdo, $complaint_id, $old_status, $new_status, $_SESSION['user_id'], $notes ?? '');
            
            // Handle proof attachments if uploaded
            if (isset($_FILES['proof_files']) && !empty($_FILES['proof_files']['name'][0])) {
                $proofFiles = $_FILES['proof_files'];
                $proofDescriptions = $_POST['proof_descriptions'] ?? [];
                
                for ($i = 0; $i < count($proofFiles['name']); $i++) {
                    if ($proofFiles['error'][$i] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $proofFiles['name'][$i],
                            'type' => $proofFiles['type'][$i],
                            'tmp_name' => $proofFiles['tmp_name'][$i],
                            'error' => $proofFiles['error'][$i],
                            'size' => $proofFiles['size'][$i]
                        ];
                        
                        $description = $proofDescriptions[$i] ?? '';
                        uploadProofAttachment($pdo, $complaint_id, $statusHistoryId, $file, $description, $_SESSION['user_id']);
                    }
                }
            }
        }
            
            $pdo->commit();
            $_SESSION['success_message'] = 'Complaint updated successfully.';
            header('Location: complaints.php');
            exit();
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
}

if ($category_filter) {
    $where_conditions[] = "c.category = ?";
    $params[] = $category_filter;
}

if ($search) {
    $where_conditions[] = "(c.subject LIKE ? OR c.description LIKE ? OR c.complaint_number LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!isAdmin()) {
    $where_conditions[] = 'c.assigned_officer_id = ?';
    $params[] = $_SESSION['user_id'];
}

$where_clause = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get complaints
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name as assigned_officer 
    FROM complaints c 
    LEFT JOIN users u ON c.assigned_officer_id = u.id 
    $where_clause
    ORDER BY c.submitted_at DESC
");
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// Get officers for assignment (admin UI only)
$officers = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'officer' AND is_active = 1");
    $officers = $stmt->fetchAll();
}

$colspan_empty = isAdmin() ? 10 : 9;
?>

<?php if (isset($_SESSION['success_message'])): ?>
  <div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
  </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
  <div class="alert alert-error">
    <i class="fas fa-exclamation-circle"></i>
    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
  </div>
<?php endif; ?>

<div class="page-header">
  <h1><?php echo isAdmin() ? 'Complaints management' : 'My assigned complaints'; ?></h1>
  <div class="header-actions">
    <button class="btn btn-primary" onclick="openFilterModal()">
      <i class="fas fa-filter"></i> Filter
    </button>
  </div>
</div>

<?php if (isAdmin()): ?>
<!-- Bulk Operations Bar -->
<div id="bulkOperationsBar" class="bulk-operations-bar" style="display: none;">
  <div class="bulk-info">
    <span id="selectedCount">0</span> complaint(s) selected
  </div>
  <div class="bulk-actions">
    <button class="btn btn-sm btn-primary" onclick="openBulkModal('assign_officer')">
      <i class="fas fa-user-plus"></i> Assign Officer
    </button>
    <button class="btn btn-sm btn-warning" onclick="openBulkModal('update_status')">
      <i class="fas fa-edit"></i> Update Status
    </button>
    <button class="btn btn-sm btn-danger" onclick="openBulkModal('delete')">
      <i class="fas fa-trash"></i> Delete
    </button>
    <button class="btn btn-sm btn-secondary" onclick="clearSelection()">
      <i class="fas fa-times"></i> Clear
    </button>
  </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="filters-bar">
  <form method="GET" class="filters-form" id="filterForm">
    <div class="filter-group">
      <label for="status">Status:</label>
      <select name="status" id="status">
        <option value="">All Status</option>
        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
        <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
        <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
      </select>
    </div>
    
    <div class="filter-group">
      <label for="category">Category:</label>
      <select name="category" id="category">
        <option value="">All Categories</option>
        <option value="waste_management" <?php echo $category_filter === 'waste_management' ? 'selected' : ''; ?>>Waste Management</option>
        <option value="road_infrastructure" <?php echo $category_filter === 'road_infrastructure' ? 'selected' : ''; ?>>Road Infrastructure</option>
        <option value="water_supply" <?php echo $category_filter === 'water_supply' ? 'selected' : ''; ?>>Water Supply</option>
        <option value="electricity" <?php echo $category_filter === 'electricity' ? 'selected' : ''; ?>>Electricity</option>
        <option value="safety_concerns" <?php echo $category_filter === 'safety_concerns' ? 'selected' : ''; ?>>Safety Concerns</option>
        <option value="noise_pollution" <?php echo $category_filter === 'noise_pollution' ? 'selected' : ''; ?>>Noise Pollution</option>
        <option value="public_services" <?php echo $category_filter === 'public_services' ? 'selected' : ''; ?>>Public Services</option>
        <option value="environment" <?php echo $category_filter === 'environment' ? 'selected' : ''; ?>>Environment</option>
        <option value="health" <?php echo $category_filter === 'health' ? 'selected' : ''; ?>>Health</option>
        <option value="other" <?php echo $category_filter === 'other' ? 'selected' : ''; ?>>Other</option>
      </select>
    </div>
    
    <div class="filter-group">
      <label for="search">Search:</label>
      <input type="text" name="search" id="search" placeholder="Search complaints..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    
    <div class="filter-actions">
      <button type="submit" class="btn btn-primary" id="applyFilters">
        <i class="fas fa-filter"></i> Apply Filters
      </button>
      <a href="complaints.php" class="btn btn-secondary" id="clearFilters">
        <i class="fas fa-times"></i> Clear
      </a>
    </div>
  </form>
  
  <!-- Filter Results Info -->
  <?php if ($status_filter || $category_filter || $search): ?>
  <div class="filter-results">
    <p><strong>Filtered Results:</strong> 
      <?php if ($status_filter): ?>
        Status: <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $status_filter)); ?></span>
      <?php endif; ?>
      <?php if ($category_filter): ?>
        Category: <span class="badge badge-secondary"><?php echo ucfirst(str_replace('_', ' ', $category_filter)); ?></span>
      <?php endif; ?>
      <?php if ($search): ?>
        Search: <span class="badge badge-warning">"<?php echo htmlspecialchars($search); ?>"</span>
      <?php endif; ?>
      <span class="badge badge-primary"><?php echo count($complaints); ?> results</span>
    </p>
  </div>
  <?php endif; ?>
</div>

<!-- Complaints Table -->
<div class="table-container">
  <table class="data-table">
    <thead>
      <tr>
        <?php if (isAdmin()): ?>
        <th>
          <input type="checkbox" id="selectAll" onchange="toggleAllSelection()">
        </th>
        <?php endif; ?>
        <th>Complaint #</th>
        <th>Subject</th>
        <th>Complainant</th>
        <th>Category</th>
        <th>Status</th>
        <th>Priority</th>
        <th>Assigned To</th>
        <th>Submitted</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($complaints)): ?>
        <tr>
          <td colspan="<?php echo (int) $colspan_empty; ?>" class="empty-state">
            <i class="fas fa-inbox"></i>
            <p>No complaints found</p>
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($complaints as $complaint): ?>
          <tr>
            <?php if (isAdmin()): ?>
            <td>
              <input type="checkbox" class="complaint-checkbox" value="<?php echo $complaint['id']; ?>" onchange="updateSelection()">
            </td>
            <?php endif; ?>
            <td>
              <a href="complaint_details.php?id=<?php echo $complaint['id']; ?>" class="complaint-link">
                <?php echo htmlspecialchars($complaint['complaint_number']); ?>
              </a>
            </td>
            <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
            <td><?php echo htmlspecialchars($complaint['complainant_name']); ?></td>
            <td><?php echo ucfirst(str_replace('_', ' ', $complaint['category'])); ?></td>
            <td>
              <span class="status-badge <?php echo getStatusBadge($complaint['status']); ?>">
                <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
              </span>
            </td>
            <td>
              <span class="priority-badge <?php echo getPriorityBadge($complaint['priority']); ?>">
                <?php echo ucfirst($complaint['priority']); ?>
              </span>
            </td>
            <td><?php echo $complaint['assigned_officer'] ? htmlspecialchars($complaint['assigned_officer']) : 'Unassigned'; ?></td>
            <td><?php echo formatDate($complaint['submitted_at']); ?></td>
            <td>
              <div class="action-buttons">
                <a href="complaint_details.php?id=<?php echo $complaint['id']; ?>" class="btn btn-sm btn-info">
                  <i class="fas fa-eye"></i>
                </a>
                <button class="btn btn-sm btn-primary" onclick="openActionModal(<?php echo $complaint['id']; ?>, '<?php echo $complaint['status']; ?>', '<?php echo $complaint['assigned_officer_id'] ?? ''; ?>')">
                  <i class="fas fa-edit"></i>
                </button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- End main content -->

<!-- Action Modal -->
<div id="actionModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Update Complaint</h3>
      <span class="close" onclick="closeActionModal()">&times;</span>
    </div>
    <form method="POST" id="actionForm" enctype="multipart/form-data">
      <input type="hidden" name="complaint_id" id="modal_complaint_id">
      <input type="hidden" name="action" id="modal_action">
      
      <div class="modal-body">
        <?php if (isAdmin()): ?>
        <div id="assignSection" style="display: none;">
          <div class="form-group">
            <label>Assign to Officer:</label>
            <select name="officer_id" id="officer_select">
              <option value="">Select Officer</option>
              <?php foreach ($officers as $officer): ?>
                <option value="<?php echo $officer['id']; ?>"><?php echo htmlspecialchars($officer['full_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <?php endif; ?>

        <div id="statusSection" style="display: none;">
          <div class="form-group">
            <label>Update Status:</label>
            <select name="new_status" id="status_select">
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="under_review">Under Review</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
            </select>
          </div>
          <div class="form-group">
            <label>Notes:</label>
            <textarea name="notes" rows="3" placeholder="Add notes about this update..."></textarea>
          </div>
          <div class="form-group">
            <label>Proof Files (Optional):</label>
            <div id="proofFilesContainer">
              <div class="proof-file-item">
                <input type="file" name="proof_files[]" accept="image/*,video/*,.pdf,.doc,.docx" class="proof-file-input">
                <input type="text" name="proof_descriptions[]" placeholder="Description (optional)" class="proof-description">
                <button type="button" class="btn btn-sm btn-danger remove-proof" onclick="removeProofFile(this)">Remove</button>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-secondary" onclick="addProofFile()">
              <i class="fas fa-plus"></i> Add Another File
            </button>
            <small class="form-text">Upload images, videos, or documents as proof of work done. Max 5MB per file.</small>
          </div>
        </div>
      </div>
      
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Update</button>
        <button type="button" class="btn btn-secondary" onclick="closeActionModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Bulk Operations Modal -->
<div id="bulkModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="bulkModalTitle">Bulk Operation</h3>
      <span class="close" onclick="closeBulkModal()">&times;</span>
    </div>
    <form method="POST" id="bulkForm">
      <input type="hidden" name="action" value="bulk_action">
      <input type="hidden" name="bulk_action_type" id="bulk_action_type">
      <div id="selectedComplaintsContainer"></div>
      
      <div class="modal-body">
        <div id="bulkAssignSection" style="display: none;">
          <div class="form-group">
            <label>Assign to Officer:</label>
            <select name="bulk_value" id="bulk_officer_select">
              <option value="">Select Officer</option>
              <?php foreach ($officers as $officer): ?>
                <option value="<?php echo $officer['id']; ?>"><?php echo htmlspecialchars($officer['full_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        
        <div id="bulkStatusSection" style="display: none;">
          <div class="form-group">
            <label>Update Status:</label>
            <select name="bulk_value" id="bulk_status_select">
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="under_review">Under Review</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>
        
        <div id="bulkDeleteSection" style="display: none;">
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Warning:</strong> This action will delete the selected complaints. This action cannot be undone.
          </div>
        </div>
        
        <div class="form-group">
          <label>Notes (Optional):</label>
          <textarea name="bulk_notes" rows="3" placeholder="Add notes about this bulk operation..."></textarea>
        </div>
      </div>
      
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary" id="bulkSubmitBtn">Execute</button>
        <button type="button" class="btn btn-secondary" onclick="closeBulkModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<style>
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
}

.page-header h1 {
  color: var(--bamboo-green);
  margin: 0;
}

.filters-bar {
  background: var(--white);
  padding: 1.5rem;
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  margin-bottom: 2rem;
}

/* Removed inline chat sidebar styles */

.filters-form {
  display: flex;
  gap: 1rem;
  align-items: end;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.filter-group label {
  font-weight: 600;
  color: #333;
  font-size: 0.9rem;
}

.filter-group select,
.filter-group input {
  padding: 0.5rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 0.9rem;
}

.filter-group select:focus,
.filter-group input:focus {
  outline: none;
  border-color: #3a5a40;
  box-shadow: 0 0 0 2px rgba(58, 90, 64, 0.2);
}

.filter-actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.filter-results {
  margin-top: 1rem;
  padding: 1rem;
  background: #f8f9fa;
  border-radius: 5px;
  border-left: 4px solid #3a5a40;
}

.filter-results p {
  margin: 0;
  font-size: 0.9rem;
}

.badge {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
  font-weight: 600;
  border-radius: 3px;
  margin: 0 0.25rem;
}

.badge-info {
  background-color: #17a2b8;
  color: white;
}

.badge-secondary {
  background-color: #6c757d;
  color: white;
}

.badge-warning {
  background-color: #ffc107;
  color: #212529;
}

.badge-primary {
  background-color: #3a5a40;
  color: white;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.filter-group label {
  font-weight: 600;
  color: var(--bamboo-green);
  font-size: 0.9rem;
}

.filter-group input,
.filter-group select {
  padding: 0.5rem;
  border: 2px solid #e0e0e0;
  border-radius: 5px;
  font-size: 0.9rem;
}

.table-container {
  background: var(--white);
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  overflow: hidden;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table th {
  background: var(--bamboo-green);
  color: white;
  padding: 1rem;
  text-align: left;
  font-weight: 600;
}

.data-table td {
  padding: 1rem;
  border-bottom: 1px solid #e0e0e0;
}

.data-table tr:hover {
  background-color: #f8f9fa;
}

.complaint-link {
  color: var(--bamboo-green);
  text-decoration: none;
  font-weight: 600;
}

.complaint-link:hover {
  text-decoration: underline;
}

.status-badge, .priority-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: bold;
}

.badge-warning { background: #fff3cd; color: #856404; }
.badge-info { background: #d1ecf1; color: #0c5460; }
.badge-success { background: #d4edda; color: #155724; }
.badge-primary { background: #cce5ff; color: #004085; }
.badge-secondary { background: #e2e3e5; color: #383d41; }

.action-buttons {
  display: flex;
  gap: 0.5rem;
}

.btn-sm {
  padding: 0.5rem 0.75rem;
  font-size: 0.8rem;
}

.empty-state {
  text-align: center;
  padding: 3rem;
  color: #666;
}

.empty-state i {
  font-size: 3rem;
  margin-bottom: 1rem;
  opacity: 0.5;
}

.modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.5);
}

.modal-content {
  background-color: var(--white);
  margin: 5% auto;
  padding: 0;
  border-radius: 10px;
  width: 90%;
  max-width: 500px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.modal-header {
  padding: 1.5rem;
  border-bottom: 1px solid #e0e0e0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-header h3 {
  margin: 0;
  color: var(--bamboo-green);
}

.close {
  font-size: 1.5rem;
  cursor: pointer;
  color: #666;
}

.modal-body {
  padding: 1.5rem;
}

.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid #e0e0e0;
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

.form-group {
  margin-bottom: 1rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: var(--bamboo-green);
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 0.75rem;
  border: 2px solid #e0e0e0;
  border-radius: 5px;
  font-size: 1rem;
}

.alert {
  padding: 1rem;
  border-radius: 5px;
  margin-bottom: 1rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.alert-success {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

.alert-warning {
  background: #fff3cd;
  color: #856404;
  border: 1px solid #ffeaa7;
}

/* Bulk Operations Styles */
.bulk-operations-bar {
  background: var(--bamboo-green);
  color: white;
  padding: 1rem 1.5rem;
  border-radius: 10px;
  margin-bottom: 1rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.bulk-info {
  font-weight: 600;
  font-size: 1.1rem;
}

.bulk-actions {
  display: flex;
  gap: 0.5rem;
}

.bulk-actions .btn {
  background: rgba(255,255,255,0.2);
  border: 1px solid rgba(255,255,255,0.3);
  color: white;
}

.bulk-actions .btn:hover {
  background: rgba(255,255,255,0.3);
  border-color: rgba(255,255,255,0.5);
}

.complaint-checkbox {
  transform: scale(1.2);
  cursor: pointer;
}

#selectAll {
  transform: scale(1.2);
  cursor: pointer;
}

/* Proof File Upload Styles */
.proof-file-item {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  margin-bottom: 0.5rem;
  padding: 0.5rem;
  background: #f8f9fa;
  border-radius: 5px;
  border: 1px solid #e0e0e0;
}

.proof-file-input {
  flex: 1;
  padding: 0.5rem;
  border: 1px solid #ddd;
  border-radius: 3px;
}

.proof-description {
  flex: 1;
  padding: 0.5rem;
  border: 1px solid #ddd;
  border-radius: 3px;
}

.remove-proof {
  background: #dc3545;
  color: white;
  border: none;
  padding: 0.25rem 0.5rem;
  border-radius: 3px;
  cursor: pointer;
}

.remove-proof:hover {
  background: #c82333;
}

.form-text {
  color: #6c757d;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}

.btn-info {
  background-color: #17a2b8;
  color: white;
}

.btn-info:hover {
  background-color: #138496;
}

@media (max-width: 768px) {
  .filters-form {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filter-actions {
    justify-content: center;
    margin-top: 1rem;
  }
  
  .filter-results {
    text-align: center;
  }
  
  .data-table {
    font-size: 0.9rem;
  }
  
  .data-table th,
  .data-table td {
    padding: 0.75rem 0.5rem;
  }
}
</style>

<script>
var CCS_IS_ADMIN = <?php echo isAdmin() ? 'true' : 'false'; ?>;

function openActionModal(complaintId, currentStatus, assignedOfficer) {
  document.getElementById('modal_complaint_id').value = complaintId;
  var os = document.getElementById('officer_select');
  if (os) os.value = assignedOfficer;
  document.getElementById('status_select').value = currentStatus;
  
  document.getElementById('actionModal').style.display = 'block';
}

function closeActionModal() {
  document.getElementById('actionModal').style.display = 'none';
}

// Bulk Operations Functions
function updateSelection() {
  const checkboxes = document.querySelectorAll('.complaint-checkbox:checked');
  const selectedCount = checkboxes.length;
  const bulkBar = document.getElementById('bulkOperationsBar');
  const countSpan = document.getElementById('selectedCount');
  
  countSpan.textContent = selectedCount;
  
  if (selectedCount > 0) {
    bulkBar.style.display = 'flex';
  } else {
    bulkBar.style.display = 'none';
  }
  
  // Update select all checkbox
  const selectAllCheckbox = document.getElementById('selectAll');
  const totalCheckboxes = document.querySelectorAll('.complaint-checkbox').length;
  
  if (selectedCount === 0) {
    selectAllCheckbox.indeterminate = false;
    selectAllCheckbox.checked = false;
  } else if (selectedCount === totalCheckboxes) {
    selectAllCheckbox.indeterminate = false;
    selectAllCheckbox.checked = true;
  } else {
    selectAllCheckbox.indeterminate = true;
  }
}

// Filter functionality
document.addEventListener('DOMContentLoaded', function() {
  // Auto-submit form when filters change
  const statusSelect = document.getElementById('status');
  const categorySelect = document.getElementById('category');
  const searchInput = document.getElementById('search');
  const filterForm = document.getElementById('filterForm');
  
  // Auto-submit on status/category change
  if (statusSelect) {
    statusSelect.addEventListener('change', function() {
      filterForm.submit();
    });
  }
  
  if (categorySelect) {
    categorySelect.addEventListener('change', function() {
      filterForm.submit();
    });
  }
  
  // Search with debounce
  if (searchInput) {
    let searchTimeout;
    searchInput.addEventListener('input', function() {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(function() {
        filterForm.submit();
      }, 500); // Wait 500ms after user stops typing
    });
  }
  
  // Clear filters functionality
  const clearButton = document.getElementById('clearFilters');
  if (clearButton) {
    clearButton.addEventListener('click', function(e) {
      e.preventDefault();
      window.location.href = 'complaints.php';
    });
  }
  
  // Show loading state when applying filters
  const applyButton = document.getElementById('applyFilters');
  if (applyButton) {
    applyButton.addEventListener('click', function() {
      this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Applying...';
      this.disabled = true;
    });
  }
});

// Removed inline chat sidebar script

function toggleAllSelection() {
  const selectAllCheckbox = document.getElementById('selectAll');
  const checkboxes = document.querySelectorAll('.complaint-checkbox');
  
  checkboxes.forEach(checkbox => {
    checkbox.checked = selectAllCheckbox.checked;
  });
  
  updateSelection();
}

function clearSelection() {
  const checkboxes = document.querySelectorAll('.complaint-checkbox');
  const selectAllCheckbox = document.getElementById('selectAll');
  
  checkboxes.forEach(checkbox => {
    checkbox.checked = false;
  });
  
  selectAllCheckbox.checked = false;
  selectAllCheckbox.indeterminate = false;
  
  updateSelection();
}

function openBulkModal(actionType) {
  const selectedCheckboxes = document.querySelectorAll('.complaint-checkbox:checked');
  
  if (selectedCheckboxes.length === 0) {
    alert('Please select at least one complaint.');
    return;
  }
  
  // Set the action type
  document.getElementById('bulk_action_type').value = actionType;
  
  // Clear previous selections
  document.getElementById('bulkAssignSection').style.display = 'none';
  document.getElementById('bulkStatusSection').style.display = 'none';
  document.getElementById('bulkDeleteSection').style.display = 'none';
  
  // Show appropriate section
  switch (actionType) {
    case 'assign_officer':
      document.getElementById('bulkModalTitle').textContent = 'Bulk Assign Officer';
      document.getElementById('bulkAssignSection').style.display = 'block';
      document.getElementById('bulkSubmitBtn').textContent = 'Assign Officer';
      break;
    case 'update_status':
      document.getElementById('bulkModalTitle').textContent = 'Bulk Update Status';
      document.getElementById('bulkStatusSection').style.display = 'block';
      document.getElementById('bulkSubmitBtn').textContent = 'Update Status';
      break;
    case 'delete':
      document.getElementById('bulkModalTitle').textContent = 'Bulk Delete Complaints';
      document.getElementById('bulkDeleteSection').style.display = 'block';
      document.getElementById('bulkSubmitBtn').textContent = 'Delete Complaints';
      document.getElementById('bulkSubmitBtn').className = 'btn btn-danger';
      break;
  }
  
  // Populate selected complaints
  const container = document.getElementById('selectedComplaintsContainer');
  container.innerHTML = '';
  
  selectedCheckboxes.forEach(checkbox => {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'selected_complaints[]';
    input.value = checkbox.value;
    container.appendChild(input);
  });
  
  document.getElementById('bulkModal').style.display = 'block';
}

function closeBulkModal() {
  document.getElementById('bulkModal').style.display = 'none';
  document.getElementById('bulkSubmitBtn').className = 'btn btn-primary';
}

// Proof File Upload Functions
function addProofFile() {
  const container = document.getElementById('proofFilesContainer');
  const newItem = document.createElement('div');
  newItem.className = 'proof-file-item';
  newItem.innerHTML = `
    <input type="file" name="proof_files[]" accept="image/*,video/*,.pdf,.doc,.docx" class="proof-file-input">
    <input type="text" name="proof_descriptions[]" placeholder="Description (optional)" class="proof-description">
    <button type="button" class="btn btn-sm btn-danger remove-proof" onclick="removeProofFile(this)">Remove</button>
  `;
  container.appendChild(newItem);
}

function removeProofFile(button) {
  const container = document.getElementById('proofFilesContainer');
  if (container.children.length > 1) {
    button.parentElement.remove();
  } else {
    alert('At least one file input is required.');
  }
}

// Handle action type selection
document.addEventListener('DOMContentLoaded', function() {
  const actionButtons = document.querySelectorAll('[onclick*="openActionModal"]');
  actionButtons.forEach(button => {
    button.addEventListener('click', function() {
      var as = document.getElementById('assignSection');
      if (as && CCS_IS_ADMIN) as.style.display = 'block';
      document.getElementById('statusSection').style.display = 'block';
      document.getElementById('modal_action').value = 'status_update';
    });
  });
});

// Close modal when clicking outside
window.onclick = function(event) {
  const actionModal = document.getElementById('actionModal');
  const bulkModal = document.getElementById('bulkModal');
  
  if (event.target === actionModal) {
    closeActionModal();
  }
  
  if (event.target === bulkModal) {
    closeBulkModal();
  }
}
</script>

<?php include 'footer.php'; ?>
