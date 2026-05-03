<?php
$page_title = 'Complaint Details';
include 'header.php';

// File size formatting function
if (!function_exists('formatFileSize')) {
  function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
      return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
      return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
      return number_format($bytes / 1024, 2) . ' KB';
    } else {
      return $bytes . ' bytes';
    }
  }
}

$complaint_id = (int)($_GET['id'] ?? 0);

if (!$complaint_id) {
    header('Location: complaints.php');
    exit();
}

// Get complaint details
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name as assigned_officer 
    FROM complaints c 
    LEFT JOIN users u ON c.assigned_officer_id = u.id 
    WHERE c.id = ?
");
$stmt->execute([$complaint_id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    header('Location: complaints.php');
    exit();
}

if (!isAdmin()) {
    $aid = isset($complaint['assigned_officer_id']) ? (int) $complaint['assigned_officer_id'] : 0;
    if ($aid !== (int) $_SESSION['user_id']) {
        $_SESSION['error_message'] = 'You can only open complaints assigned to your account.';
        header('Location: complaints.php');
        exit();
    }
}

// Get complaint attachments
$stmt = $pdo->prepare("
    SELECT * FROM complaint_attachments 
    WHERE complaint_id = ? 
    ORDER BY uploaded_at ASC
");
$stmt->execute([$complaint_id]);
$attachments = $stmt->fetchAll();

// Get status history
$stmt = $pdo->prepare("
    SELECT csh.*, u.full_name as changed_by_name
    FROM complaint_status_history csh
    LEFT JOIN users u ON csh.changed_by = u.id
    WHERE csh.complaint_id = ?
    ORDER BY csh.changed_at DESC
");
$stmt->execute([$complaint_id]);
$status_history = $stmt->fetchAll();

// Get proof attachments for each status history entry
foreach ($status_history as &$history) {
    $stmt = $pdo->prepare("
        SELECT pa.*, u.full_name as uploaded_by_name
        FROM proof_attachments pa
        LEFT JOIN users u ON pa.uploaded_by = u.id
        WHERE pa.status_history_id = ?
        ORDER BY pa.uploaded_at ASC
    ");
    $stmt->execute([$history['id']]);
    $history['proof_attachments'] = $stmt->fetchAll();
}

// Get review if exists
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE complaint_id = ?");
$stmt->execute([$complaint_id]);
$review = $stmt->fetch();
?>

<div class="page-header">
  <h1>Complaint Details</h1>
  <div class="header-actions">
    <a href="complaints.php" class="btn btn-secondary">
      <i class="fas fa-arrow-left"></i> Back to Complaints
    </a>
  </div>
</div>

<div class="complaint-details-grid">
  <!-- Complaint Information -->
  <div class="details-card">
    <div class="card-header">
      <h3><i class="fas fa-info-circle"></i> Complaint Information</h3>
    </div>
    <div class="card-body">
      <div class="info-grid">
        <div class="info-item">
          <label>Complaint Number:</label>
          <span class="complaint-number"><?php echo htmlspecialchars($complaint['complaint_number']); ?></span>
        </div>
        <div class="info-item">
          <label>Status:</label>
          <span class="status-badge <?php echo getStatusBadge($complaint['status']); ?>">
            <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
          </span>
        </div>
        <div class="info-item">
          <label>Priority:</label>
          <span class="priority-badge <?php echo getPriorityBadge($complaint['priority']); ?>">
            <?php echo ucfirst($complaint['priority']); ?>
          </span>
        </div>
        <div class="info-item">
          <label>Category:</label>
          <span><?php echo ucfirst(str_replace('_', ' ', $complaint['category'])); ?></span>
        </div>
        <div class="info-item">
          <label>Assigned Officer:</label>
          <span><?php echo $complaint['assigned_officer'] ? htmlspecialchars($complaint['assigned_officer']) : 'Unassigned'; ?></span>
        </div>
        <div class="info-item">
          <label>Submitted:</label>
          <span><?php echo formatDate($complaint['submitted_at']); ?></span>
        </div>
        <?php if ($complaint['status'] == 'resolved' || $complaint['status'] == 'closed'): ?>
        <div class="info-item">
          <label>Resolved:</label>
          <span><?php echo formatDate($complaint['updated_at']); ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Complainant Information -->
  <div class="details-card">
    <div class="card-header">
      <h3><i class="fas fa-user"></i> Complainant Information</h3>
    </div>
    <div class="card-body">
      <div class="info-grid">
        <div class="info-item">
          <label>Name:</label>
          <span><?php echo htmlspecialchars($complaint['complainant_name']); ?></span>
        </div>
        <?php if ($complaint['complainant_email']): ?>
        <div class="info-item">
          <label>Email:</label>
          <span><?php echo htmlspecialchars($complaint['complainant_email']); ?></span>
        </div>
        <?php endif; ?>
        <?php if ($complaint['complainant_phone']): ?>
        <div class="info-item">
          <label>Phone:</label>
          <span><?php echo htmlspecialchars($complaint['complainant_phone']); ?></span>
        </div>
        <?php endif; ?>
        <?php if ($complaint['complainant_address']): ?>
        <div class="info-item">
          <label>Address:</label>
          <span><?php echo htmlspecialchars($complaint['complainant_address']); ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Complaint Details -->
  <div class="details-card full-width">
    <div class="card-header">
      <h3><i class="fas fa-file-alt"></i> Complaint Details</h3>
    </div>
    <div class="card-body">
      <div class="complaint-content">
        <h4><?php echo htmlspecialchars($complaint['subject']); ?></h4>
        <p><strong>Location:</strong> <?php echo htmlspecialchars($complaint['location']); ?></p>
        <div class="description">
          <h5>Description:</h5>
          <p><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></p>
        </div>
        <?php if ($complaint['resolution_notes']): ?>
        <div class="resolution-notes">
          <h5>Resolution Notes:</h5>
          <p><?php echo nl2br(htmlspecialchars($complaint['resolution_notes'])); ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Attachments -->
  <?php if (!empty($attachments)): ?>
  <div class="details-card full-width">
    <div class="card-header">
      <h3><i class="fas fa-paperclip"></i> Attachments (<?php echo count($attachments); ?>)</h3>
    </div>
    <div class="card-body">
      <div class="attachments-grid">
        <?php foreach ($attachments as $attachment): ?>
          <div class="attachment-item">
            <?php
            $file_extension = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
            $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif']);
            ?>
            
            <?php if ($is_image): ?>
              <div class="attachment-preview">
                <div class="image-loading" style="display: flex; align-items: center; justify-content: center; min-height: 120px;">
                  <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--bamboo-green);"></i>
                </div>
                <img src="view_image.php?id=<?php echo $attachment['id']; ?>" 
                     alt="<?php echo htmlspecialchars($attachment['file_name']); ?>"
                     title="Click to view full size"
                     onclick="openImageModal('view_image.php?id=<?php echo $attachment['id']; ?>', '<?php echo htmlspecialchars($attachment['file_name']); ?>')"
                     onload="this.previousElementSibling.style.display='none';"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block'; this.previousElementSibling.style.display='none';"
                     style="display: none;">
                <div class="image-error" style="display: none; text-align: center; padding: 2rem; color: #666;">
                  <i class="fas fa-image" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                  <p>Image preview not available</p>
                  <a href="view_image.php?id=<?php echo $attachment['id']; ?>" target="_blank" class="btn btn-sm btn-primary">
                    <i class="fas fa-eye"></i> View Image
                  </a>
                </div>
              </div>
            <?php else: ?>
              <div class="attachment-icon">
                <i class="fas fa-file-<?php echo $file_extension === 'pdf' ? 'pdf' : ($file_extension === 'doc' || $file_extension === 'docx' ? 'word' : 'alt'); ?>"></i>
              </div>
            <?php endif; ?>
            
            <div class="attachment-info">
              <h5><?php echo htmlspecialchars($attachment['file_name']); ?></h5>
              <p><?php echo formatFileSize($attachment['file_size']); ?> • <?php echo formatDate($attachment['uploaded_at']); ?></p>
              <div class="attachment-actions">
                <?php if ($is_image): ?>
                  <a href="view_image.php?id=<?php echo $attachment['id']; ?>&download=1" 
                     class="btn btn-sm btn-primary">
                    <i class="fas fa-download"></i> Download
                  </a>
                  <a href="view_image.php?id=<?php echo $attachment['id']; ?>" 
                     target="_blank" class="btn btn-sm btn-info">
                    <i class="fas fa-eye"></i> View
                  </a>
                <?php else: ?>
                  <a href="view_image.php?id=<?php echo $attachment['id']; ?>" 
                     class="btn btn-sm btn-primary">
                    <i class="fas fa-download"></i> Download
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Status History -->
  <div class="details-card full-width">
    <div class="card-header">
      <h3><i class="fas fa-history"></i> Status History</h3>
    </div>
    <div class="card-body">
      <?php if (empty($status_history)): ?>
        <p class="no-data">No status changes recorded.</p>
      <?php else: ?>
        <div class="timeline">
          <?php foreach ($status_history as $history): ?>
            <div class="timeline-item">
              <div class="timeline-marker"></div>
              <div class="timeline-content">
                <h5>
                  <?php echo $history['old_status'] ? ucfirst(str_replace('_', ' ', $history['old_status'])) : 'Initial'; ?>
                  → <?php echo ucfirst(str_replace('_', ' ', $history['new_status'])); ?>
                </h5>
                <p class="timeline-meta">
                  By <?php echo htmlspecialchars($history['changed_by_name']); ?> • 
                  <?php echo formatDate($history['changed_at']); ?>
                </p>
                <?php if ($history['notes']): ?>
                  <p class="timeline-notes"><?php echo htmlspecialchars($history['notes']); ?></p>
                <?php endif; ?>
                
                <!-- Proof Attachments -->
                <?php if (!empty($history['proof_attachments'])): ?>
                  <div class="proof-attachments">
                    <h6><i class="fas fa-paperclip"></i> Proof Files:</h6>
                    <div class="proof-files-grid">
                      <?php foreach ($history['proof_attachments'] as $proof): ?>
                        <div class="proof-file-item">
                          <?php if (in_array(strtolower($proof['file_type']), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                            <!-- Image preview -->
                            <div class="proof-image">
                              <img src="<?php echo htmlspecialchars($proof['file_path']); ?>" 
                                   alt="<?php echo htmlspecialchars($proof['file_name']); ?>"
                                   onclick="openImageViewer('<?php echo htmlspecialchars($proof['file_path']); ?>')">
                            </div>
                          <?php elseif (in_array(strtolower($proof['file_type']), ['mp4', 'avi', 'mov'])): ?>
                            <!-- Video preview -->
                            <div class="proof-video">
                              <video controls>
                                <source src="<?php echo htmlspecialchars($proof['file_path']); ?>" type="video/<?php echo $proof['file_type']; ?>">
                                Your browser does not support the video tag.
                              </video>
                            </div>
                          <?php else: ?>
                            <!-- Document file -->
                            <div class="proof-document">
                              <i class="fas fa-file-<?php echo $proof['file_type'] === 'pdf' ? 'pdf' : 'alt'; ?>"></i>
                              <a href="<?php echo htmlspecialchars($proof['file_path']); ?>" target="_blank">
                                <?php echo htmlspecialchars($proof['file_name']); ?>
                              </a>
                            </div>
                          <?php endif; ?>
                          
                          <div class="proof-info">
                            <strong><?php echo htmlspecialchars($proof['file_name']); ?></strong>
                            <?php if ($proof['description']): ?>
                              <p class="proof-description"><?php echo htmlspecialchars($proof['description']); ?></p>
                            <?php endif; ?>
                            <small class="proof-meta">
                              <?php echo formatFileSize($proof['file_size']); ?> • 
                              Uploaded by <?php echo htmlspecialchars($proof['uploaded_by_name']); ?>
                            </small>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Conversation (Per-Complaint Chat) -->
  <div class="details-card full-width">
    <div class="card-header">
      <h3><i class="fas fa-comments"></i> Conversation</h3>
    </div>
    <div class="card-body">
      <div id="adminChatContainer" class="admin-chat" data-complaint="<?php echo htmlspecialchars($complaint['complaint_number']); ?>">
        <div style="display:flex; justify-content: space-between; align-items:center; margin-bottom: 0.25rem;">
          <span class="status-pill status-ok">Connected</span>
          <small style="color:#666;">Complaint: <?php echo htmlspecialchars($complaint['complaint_number']); ?></small>
        </div>
        <div id="adminChatWindow" class="admin-chat-window" aria-live="polite" aria-relevant="additions"></div>
        <div id="adminChatError" style="display:none;color:#dc3545;font-size:0.9rem;">Message not sent. Please try again.</div>
        <form id="adminChatForm" class="admin-chat-input" onsubmit="return adminSendChat(event)">
          <textarea id="adminChatMessage" placeholder="Type a message to the citizen..." rows="1"></textarea>
          <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Review -->
  <?php if ($review): ?>
  <div class="details-card full-width">
    <div class="card-header">
      <h3><i class="fas fa-star"></i> Citizen Review</h3>
    </div>
    <div class="card-body">
      <div class="review-content">
        <div class="rating-display">
          <div class="stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
            <?php endfor; ?>
          </div>
          <span class="rating-text"><?php echo $review['rating']; ?>/5 stars</span>
        </div>
        <?php if ($review['feedback']): ?>
          <div class="feedback">
            <h5>Feedback:</h5>
            <p><?php echo nl2br(htmlspecialchars($review['feedback'])); ?></p>
          </div>
        <?php endif; ?>
        <p class="review-meta">
          Submitted <?php echo formatDate($review['submitted_at']); ?>
          <?php if ($review['is_anonymous']): ?>
            <span class="anonymous-badge">Anonymous</span>
          <?php endif; ?>
        </p>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Image Modal -->
<div id="imageModal" class="modal">
  <div class="modal-content image-modal">
    <div class="modal-header">
      <h3 id="imageModalTitle">Image Preview</h3>
      <span class="close" onclick="closeImageModal()">&times;</span>
    </div>
    <div class="modal-body">
      <img id="modalImage" src="" alt="" style="max-width: 100%; height: auto;">
    </div>
  </div>
</div>

<style>
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 3rem;
  background: linear-gradient(135deg, var(--bamboo-green), #588157);
  color: white;
  padding: 2rem;
  border-radius: 15px;
  box-shadow: 0 8px 25px rgba(58, 90, 64, 0.3);
}

.page-header h1 {
  color: white;
  margin: 0;
  font-size: 2.2rem;
  font-weight: 700;
  text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.header-actions .btn {
  background: rgba(255,255,255,0.2);
  color: white;
  border: 2px solid rgba(255,255,255,0.3);
  backdrop-filter: blur(10px);
  transition: all 0.3s ease;
}

.header-actions .btn:hover {
  background: rgba(255,255,255,0.3);
  border-color: rgba(255,255,255,0.5);
  transform: translateY(-2px);
}

.complaint-details-grid {
  display: grid;
  gap: 2rem;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
}

/* removed inline chat thread sidebar styles */

.details-card {
  background: var(--white);
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1);
  overflow: hidden;
  transition: all 0.3s ease;
  border: 1px solid rgba(58, 90, 64, 0.1);
}

.details-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.details-card.full-width {
  grid-column: 1 / -1;
}

.card-header {
  background: linear-gradient(135deg, var(--bamboo-green), #588157);
  color: white;
  padding: 2rem;
  position: relative;
  overflow: hidden;
}

.card-header::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 50%);
  pointer-events: none;
}

.card-header h3 {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 1.3rem;
  font-weight: 600;
  position: relative;
  z-index: 1;
}

.card-header i {
  font-size: 1.2rem;
  opacity: 0.9;
}

.card-body {
  padding: 2.5rem;
  background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
}

.info-grid {
  display: grid;
  gap: 1.5rem;
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.25rem 1.5rem;
  background: white;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  border-left: 4px solid var(--bamboo-green);
  transition: all 0.3s ease;
}

.info-item:hover {
  transform: translateX(5px);
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.info-item:last-child {
  border-bottom: none;
}

.info-item label {
  font-weight: 700;
  color: var(--bamboo-green);
  font-size: 0.95rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-item span {
  font-weight: 600;
  color: #2c3e50;
}

.complaint-number {
  font-weight: bold;
  color: var(--bamboo-green);
  font-size: 1.2rem;
  background: linear-gradient(135deg, var(--bamboo-green), #588157);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.status-badge, .priority-badge {
  padding: 0.5rem 1rem;
  border-radius: 25px;
  font-size: 0.85rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
  transition: all 0.3s ease;
}

.status-badge:hover, .priority-badge:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.badge-warning { 
  background: linear-gradient(135deg, #ffc107, #e0a800); 
  color: #212529; 
  box-shadow: 0 2px 8px rgba(255, 193, 7, 0.3);
}
.badge-info { 
  background: linear-gradient(135deg, #17a2b8, #138496); 
  color: white; 
  box-shadow: 0 2px 8px rgba(23, 162, 184, 0.3);
}
.badge-success { 
  background: linear-gradient(135deg, #28a745, #1e7e34); 
  color: white; 
  box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}
.badge-primary { 
  background: linear-gradient(135deg, #007bff, #0056b3); 
  color: white; 
  box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
}
.badge-secondary { 
  background: linear-gradient(135deg, #6c757d, #545b62); 
  color: white; 
  box-shadow: 0 2px 8px rgba(108, 117, 125, 0.3);
}

.complaint-content {
  background: white;
  padding: 2rem;
  border-radius: 15px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  border: 1px solid rgba(58, 90, 64, 0.1);
}

.complaint-content h4 {
  color: var(--bamboo-green);
  margin-bottom: 1.5rem;
  font-size: 1.4rem;
  font-weight: 700;
  border-bottom: 3px solid var(--bamboo-green);
  padding-bottom: 0.5rem;
  display: inline-block;
}

.description, .resolution-notes {
  margin-top: 2rem;
  padding: 1.5rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 12px;
  border-left: 5px solid var(--bamboo-green);
}

.description h5, .resolution-notes h5 {
  color: var(--bamboo-green);
  margin-bottom: 1rem;
  font-size: 1.1rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.attachments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 2rem;
}

.attachment-item {
  background: white;
  border: 2px solid rgba(58, 90, 64, 0.1);
  border-radius: 15px;
  padding: 1.5rem;
  text-align: center;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  position: relative;
  overflow: hidden;
}

.attachment-item::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--bamboo-green), #588157);
}

.attachment-item:hover {
  border-color: var(--bamboo-green);
  transform: translateY(-8px);
  box-shadow: 0 8px 25px rgba(58, 90, 64, 0.2);
}

.attachment-preview {
  position: relative;
  overflow: hidden;
  border-radius: 10px;
  margin-bottom: 1rem;
}

.attachment-preview {
  position: relative;
  min-height: 120px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 10px;
  overflow: hidden;
}

.attachment-preview img {
  max-width: 100%;
  max-height: 180px;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  object-fit: cover;
  width: 100%;
  height: auto;
}

.attachment-preview img:hover {
  transform: scale(1.08);
  box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.attachment-preview img:not([src]) {
  display: none;
}

.image-error {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 120px;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 10px;
  border: 2px dashed #dee2e6;
}

.image-loading {
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 10px;
  border: 2px solid rgba(58, 90, 64, 0.1);
}

.attachment-preview img[style*="display: none"] {
  display: none !important;
}

.attachment-icon {
  font-size: 4rem;
  color: var(--bamboo-green);
  margin-bottom: 1rem;
  opacity: 0.8;
  transition: all 0.3s ease;
}

.attachment-item:hover .attachment-icon {
  transform: scale(1.1);
  opacity: 1;
}

.attachment-info h5 {
  margin: 0.75rem 0;
  color: var(--bamboo-green);
  font-size: 1rem;
  font-weight: 700;
  word-break: break-all;
  line-height: 1.3;
}

.attachment-info p {
  color: #666;
  font-size: 0.85rem;
  margin: 0.5rem 0;
  font-weight: 500;
}

.attachment-actions {
  display: flex;
  gap: 0.5rem;
  justify-content: center;
  margin-top: 1rem;
}

.attachment-actions .btn {
  padding: 0.5rem 1rem;
  font-size: 0.8rem;
  border-radius: 20px;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.attachment-actions .btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.timeline {
  position: relative;
  padding-left: 3rem;
}

.timeline::before {
  content: '';
  position: absolute;
  left: 1.5rem;
  top: 0;
  bottom: 0;
  width: 3px;
  background: linear-gradient(180deg, var(--bamboo-green), #588157);
  border-radius: 2px;
}

.timeline-item {
  position: relative;
  margin-bottom: 2.5rem;
  background: white;
  padding: 1.5rem;
  border-radius: 15px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  border-left: 4px solid var(--bamboo-green);
  transition: all 0.3s ease;
}

.timeline-item:hover {
  transform: translateX(5px);
  box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}

.timeline-marker {
  position: absolute;
  left: -3rem;
  top: 1.5rem;
  width: 16px;
  height: 16px;
  background: linear-gradient(135deg, var(--bamboo-green), #588157);
  border-radius: 50%;
  border: 4px solid white;
  box-shadow: 0 0 0 3px var(--bamboo-green), 0 4px 15px rgba(58, 90, 64, 0.3);
}

.timeline-content h5 {
  color: var(--bamboo-green);
  margin-bottom: 0.75rem;
  font-size: 1.1rem;
  font-weight: 700;
}

.timeline-meta {
  color: #666;
  font-size: 0.9rem;
  margin-bottom: 0.75rem;
  font-weight: 500;
}

.timeline-notes {
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  padding: 1rem;
  border-radius: 8px;
  margin-top: 0.75rem;
  font-style: italic;
  border-left: 3px solid var(--bamboo-green);
}

/* Proof Attachments Styles */
.proof-attachments {
  margin-top: 1rem;
  padding: 1rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 8px;
  border-left: 3px solid #17a2b8;
}

.proof-attachments h6 {
  color: #17a2b8;
  margin-bottom: 1rem;
  font-weight: 600;
}

.proof-files-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
}

.proof-file-item {
  background: white;
  border-radius: 8px;
  padding: 1rem;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  border: 1px solid #e0e0e0;
  transition: transform 0.2s ease;
}

.proof-file-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.proof-image img {
  width: 100%;
  height: 120px;
  object-fit: cover;
  border-radius: 5px;
  cursor: pointer;
  transition: transform 0.2s ease;
}

.proof-image img:hover {
  transform: scale(1.05);
}

.proof-video video {
  width: 100%;
  height: 120px;
  border-radius: 5px;
}

.proof-document {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem;
  background: #f8f9fa;
  border-radius: 5px;
  border: 1px solid #dee2e6;
}

.proof-document i {
  font-size: 1.5rem;
  color: #dc3545;
}

.proof-document a {
  color: #17a2b8;
  text-decoration: none;
  font-weight: 500;
}

.proof-document a:hover {
  text-decoration: underline;
}

.proof-info {
  margin-top: 0.5rem;
}

.proof-info strong {
  display: block;
  color: #333;
  font-size: 0.9rem;
  margin-bottom: 0.25rem;
}

.proof-description {
  color: #666;
  font-size: 0.8rem;
  margin: 0.25rem 0;
  font-style: italic;
}

.proof-meta {
  color: #999;
  font-size: 0.75rem;
}

.rating-display {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  margin-bottom: 2rem;
  padding: 1.5rem;
  background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
  border-radius: 15px;
  border-left: 5px solid #ffc107;
}

.stars {
  display: flex;
  gap: 0.5rem;
}

.stars i {
  color: #ddd;
  font-size: 1.5rem;
  transition: all 0.3s ease;
}

.stars i.active {
  color: #ffc107;
  text-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
  transform: scale(1.1);
}

.rating-text {
  font-weight: bold;
  color: var(--bamboo-green);
  font-size: 1.1rem;
  background: white;
  padding: 0.5rem 1rem;
  border-radius: 25px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.feedback {
  margin-top: 1.5rem;
  padding: 1.5rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border-radius: 12px;
  border-left: 5px solid var(--bamboo-green);
}

.feedback h5 {
  color: var(--bamboo-green);
  margin-bottom: 1rem;
  font-size: 1.1rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.review-meta {
  color: #666;
  font-size: 0.9rem;
  margin-top: 1.5rem;
  padding: 1rem;
  background: white;
  border-radius: 8px;
  border: 1px solid rgba(58, 90, 64, 0.1);
}

.anonymous-badge {
  background: linear-gradient(135deg, #6c757d, #545b62);
  color: white;
  padding: 0.4rem 0.8rem;
  border-radius: 15px;
  font-size: 0.75rem;
  font-weight: 600;
  margin-left: 0.5rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(108, 117, 125, 0.3);
}

.image-modal .modal-content {
  max-width: 90vw;
  max-height: 90vh;
}

.image-modal .modal-body {
  text-align: center;
  padding: 1rem;
}

.no-data {
  text-align: center;
  color: #666;
  font-style: italic;
  padding: 2rem;
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    gap: 1.5rem;
    text-align: center;
  }
  
  .complaint-details-grid {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }
  
  .attachments-grid {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }
  
  .info-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
  }
  
  .rating-display {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }
  
  .timeline {
    padding-left: 2rem;
  }
  
  .timeline-marker {
    left: -2rem;
    width: 12px;
    height: 12px;
  }
  
  .timeline-item {
    padding: 1rem;
  }
  
  .card-body {
    padding: 1.5rem;
  }
  
  .attachment-item {
    padding: 1rem;
  }
  
  .attachment-actions {
    flex-direction: column;
    gap: 0.5rem;
  }
  
  .attachment-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

<script>
function openImageModal(imageSrc, imageName) {
  document.getElementById('modalImage').src = imageSrc;
  document.getElementById('modalImage').alt = imageName;
  document.getElementById('imageModalTitle').textContent = imageName;
  document.getElementById('imageModal').style.display = 'block';
}

function closeImageModal() {
  document.getElementById('imageModal').style.display = 'none';
}

function openImageViewer(imageSrc) {
  openImageModal(imageSrc, 'Proof Image');
}

// Close modal when clicking outside
window.onclick = function(event) {
  const modal = document.getElementById('imageModal');
  if (event.target === modal) {
    closeImageModal();
  }
}
</script>

<!-- removed inline chat thread sidebar script -->

<style>
.admin-chat { display: grid; gap: 0.75rem; }
.admin-chat-window {
  height: 260px;
  overflow-y: auto;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  padding: 0.75rem;
  background: #fafafa;
}
.admin-chat-input { display: flex; gap: 0.5rem; align-items: center; }
.admin-chat-input input, .admin-chat-input textarea { flex: 1; border: 2px solid #e0e0e0; border-radius: 6px; padding: 0.6rem; resize: none; max-height: 120px; }
.admin-chat-message { display: flex; margin-bottom: 8px; }
.admin-chat-message .bubble { max-width: 75%; padding: 8px 12px; border-radius: 12px; font-size: 0.95rem; line-height: 1.3; }
.admin-chat-message.admin { justify-content: flex-end; }
.admin-chat-message.admin .bubble { background: #e8f0fe; }
.admin-chat-message.user .bubble { background: #d1ffd6; }
.admin-chat-meta { font-size: 0.75rem; color: #666; margin-top: 2px; }
@media (max-width: 768px) { .admin-chat-window { height: 220px; } }
</style>

<script>
let adminLastMsgId = 0;
let adminChatTimer = null;
let adminNewMsgAudio = null;

function adminFormatTime(ts) {
  try { const d = new Date(ts.replace(' ', 'T')); return d.toLocaleString(); } catch (_) { return ts; }
}

function adminAppendMessage(msg) {
  const win = document.getElementById('adminChatWindow');
  const div = document.createElement('div');
  const who = msg.sender_type === 'admin' ? 'admin' : 'user';
  div.className = `admin-chat-message ${who}`;
  const bubble = document.createElement('div');
  bubble.className = 'bubble';
  const label = who === 'admin' ? 'Admin' : 'Citizen';
  const safe = (msg.message || '').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  const content = safe.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1<\/a>');
  const meta = msg.created_at ? `<div class=\"admin-chat-meta\">${label} • ${adminFormatTime(msg.created_at)}</div>` : '';
  bubble.innerHTML = `${content} ${meta}`;
  div.appendChild(bubble);
  win.appendChild(div);
  const nearBottom = win.scrollHeight - win.scrollTop - win.clientHeight < 80;
  if (nearBottom) win.scrollTop = win.scrollHeight;
}

async function adminFetchMessages() {
  const container = document.getElementById('adminChatContainer');
  if (!container) return;
  const complaint = container.dataset.complaint;
  try {
    const res = await fetch(`../chat_api.php?action=list&complaint=${encodeURIComponent(complaint)}&since_id=${adminLastMsgId}`);
    const data = await res.json();
    if (Array.isArray(data.messages)) {
      const hadNew = data.messages.length > 0;
      data.messages.forEach(m => {
        adminAppendMessage(m);
        if (m.id > adminLastMsgId) adminLastMsgId = m.id;
      });
      if (hadNew) {
        try { if (!adminNewMsgAudio) { adminNewMsgAudio = new Audio('../assets/js/blank.mp3'); } adminNewMsgAudio.play().catch(()=>{}); } catch(_) {}
      }
    }
  } catch (_) {}
}

async function adminSendChat(e) {
  e.preventDefault();
  const input = document.getElementById('adminChatMessage');
  const text = input.value.trim();
  if (!text) return false;
  const container = document.getElementById('adminChatContainer');
  const complaint = container.dataset.complaint;
  try {
    // Optimistic UI for admin
    const optimistic = { sender_type: 'admin', message: text, created_at: new Date().toISOString().slice(0,19).replace('T',' ') };
    adminAppendMessage(optimistic);
    // Clear input immediately
    input.value = '';
    input.blur();
    const submitBtn = document.querySelector('#adminChatForm button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    const res = await fetch(`../chat_api.php?action=send`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ complaint: complaint, message: text })
    });
    const out = await res.json().catch(()=>({}));
    const errEl = document.getElementById('adminChatError');
    if (!res.ok || (out && out.error)) {
      errEl.textContent = `Message not sent. ${out && out.error ? 'Reason: ' + out.error : ''}`;
      errEl.style.display = 'block';
    } else {
      errEl.style.display = 'none';
    }
    input.value = '';
    adminFetchMessages();
  } catch (_) {}
  finally {
    const submitBtn = document.querySelector('#adminChatForm button[type="submit"]');
    if (submitBtn) submitBtn.disabled = false;
    input.focus();
  }
  return false;
}

// Enter to send, Shift+Enter newline + autoresize
document.addEventListener('DOMContentLoaded', function() {
  const box = document.getElementById('adminChatMessage');
  if (!box) return;
  box.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      document.getElementById('adminChatForm').dispatchEvent(new Event('submit'));
    }
    setTimeout(() => {
      box.style.height = 'auto';
      box.style.height = Math.min(box.scrollHeight, 120) + 'px';
    }, 0);
  });
});

function adminStartChat() {
  adminFetchMessages();
  if (adminChatTimer) clearInterval(adminChatTimer);
  adminChatTimer = setInterval(adminFetchMessages, 3000);
}

document.addEventListener('DOMContentLoaded', adminStartChat);
</script>

<?php include 'footer.php'; ?>
