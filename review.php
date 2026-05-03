<?php 
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';
include 'includes/header.php';

$complaint_number = isset($_GET['complaint']) ? sanitizeInput($_GET['complaint']) : '';
$complaint = null;

// Get complaint details if complaint number is provided
if (!empty($complaint_number)) {
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE complaint_number = ?");
    $stmt->execute([$complaint_number]);
    $complaint = $stmt->fetch();
    
    if ($complaint) {
        // Get status history with proof attachments
        $stmt = $pdo->prepare("
            SELECT csh.*, u.full_name as changed_by_name
            FROM complaint_status_history csh
            LEFT JOIN users u ON csh.changed_by = u.id
            WHERE csh.complaint_id = ?
            ORDER BY csh.changed_at DESC
        ");
        $stmt->execute([$complaint['id']]);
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
    } else {
        // Provide a helpful error if complaint number not found
        $error_message = 'We could not find a complaint with that number. Please double-check and try again.';
    }
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $complaint_id = sanitizeInput($_POST['complaint_id']);
        $rating = (int)$_POST['rating'];
        $feedback = sanitizeInput($_POST['feedback']);
        $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;

        // Validate rating
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Please select a valid rating.');
        }

        // Check if review already exists
        $stmt = $pdo->prepare("SELECT id FROM reviews WHERE complaint_id = ?");
        $stmt->execute([$complaint_id]);
        if ($stmt->fetch()) {
            throw new Exception('A review has already been submitted for this complaint.');
        }

        // Insert review
        $stmt = $pdo->prepare("
            INSERT INTO reviews (complaint_id, rating, feedback, is_anonymous)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$complaint_id, $rating, $feedback, $is_anonymous]);

        $success_message = 'Thank you for your feedback! Your review has been submitted successfully.';
        
        // Clear complaint data to prevent resubmission
        $complaint = null;
        $complaint_number = '';

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<section class="review-section">
  <div class="container">
    <div class="page-header">
      <h1>⭐ Rate Your Experience</h1>
      <p>Help us improve by sharing your feedback about how we handled your complaint</p>
    </div>

    <?php if ($success_message): ?>
      <div class="success-message">
        <div class="success-icon">✅</div>
        <h3>Thank You!</h3>
        <p><?php echo $success_message; ?></p>
        <a href="index.php" class="btn btn-primary">Return to Home</a>
      </div>
    <?php else: ?>
      <?php if ($error_message): ?>
        <div class="error-message">
          <div class="error-icon">⚠️</div>
          <p><?php echo $error_message; ?></p>
        </div>
      <?php endif; ?>

      <?php if (!$complaint): ?>
        <div class="complaint-lookup">
          <h3>Enter Your Complaint Number</h3>
          <p>To submit a review, please enter your complaint number below.</p>
          
          <form method="GET" class="lookup-form">
            <div class="form-group">
              <input type="text" name="complaint" placeholder="Enter complaint number (e.g., CCS2025100001)" 
                     value="<?php echo htmlspecialchars($complaint_number); ?>" required>
              <button type="submit" class="btn btn-primary">Look Up Complaint</button>
            </div>
          </form>
        </div>

        <!-- Quick Chat by Complaint Number -->
        <div class="review-form-container">
          <div class="complaint-summary">
            <h3>💬 Quick Chat</h3>
            <div class="complaint-info">
              <p>Enter your complaint number below to start chatting with the admin, even without loading full details.</p>
              <div class="chat-help" id="chatHelp">
                <details>
                  <summary><strong>How this chat works</strong></summary>
                  <ul>
                    <li>Use your exact complaint number (e.g., <em>CCS2025101234</em>).</li>
                    <li>Your conversation is saved and will load automatically when you return.</li>
                    <li>Messages appear as chat bubbles with timestamps and sender (User/Admin).</li>
                    <li>Press Enter to send, Shift+Enter for a new line.</li>
                    <li>New messages arrive automatically; you’ll see an indicator when they do.</li>
                    <li>Works on mobile and desktop; no page reloads needed.</li>
                  </ul>
                </details>
              </div>
              <div class="form-group">
                <label for="chatComplaintInput">Complaint Number</label>
                <div style="display: grid; grid-template-columns: 1fr auto; gap: 0.5rem; align-items: center;">
                  <input type="text" id="chatComplaintInput" placeholder="CCS2025100001" value="<?php echo htmlspecialchars($complaint_number); ?>">
                  <span id="chatStatusLookup" class="status-pill status-idle">Waiting</span>
                </div>
                <small>Tip: Use the exact number from your submission success page or email (e.g., CCS2025101234).</small>
              </div>
            </div>
          </div>

          <div class="chat-container" id="chatContainerLookup">
            <div class="chat-window" id="chatWindowLookup" aria-live="polite" aria-relevant="additions">
              <div id="chatEmptyLookup" class="chat-empty">
                Enter your complaint number to view messages.
              </div>
            </div>
            <div id="chatErrorLookup" style="display:none;color:#dc3545;font-size:0.9rem;margin-bottom:0.25rem;">Message not sent. Please check complaint number and try again.</div>
            <form class="chat-input-row" id="chatFormLookup" onsubmit="return sendChatMessageLookup(event)">
              <textarea id="chatMessageLookup" placeholder="Type your message..." rows="1"></textarea>
              <button type="submit" id="chatSendBtnLookup" class="btn btn-primary" disabled>Send</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="review-form-container">
          <div class="complaint-summary">
            <h3>Complaint Details</h3>
            <div class="complaint-info">
              <p><strong>Complaint Number:</strong> <?php echo htmlspecialchars($complaint['complaint_number']); ?></p>
              <p><strong>Subject:</strong> <?php echo htmlspecialchars($complaint['subject']); ?></p>
              <p><strong>Status:</strong> 
                <span class="status-badge <?php echo getStatusBadge($complaint['status']); ?>">
                  <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                </span>
              </p>
              <p><strong>Submitted:</strong> <?php echo formatDate($complaint['submitted_at']); ?></p>
            </div>
          </div>

          

          <!-- Admin Updates Section -->
          <?php if (!empty($status_history)): ?>
          <div class="admin-updates">
            <h3>📋 Admin Updates</h3>
            <p>See the progress updates and images from our team:</p>
            
            <div class="updates-timeline">
              <?php foreach ($status_history as $update): ?>
                <div class="update-item">
                  <div class="update-header">
                    <div class="update-status">
                      <span class="status-badge <?php echo getStatusBadge($update['new_status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $update['new_status'])); ?>
                      </span>
                    </div>
                    <div class="update-meta">
                      <span class="update-date"><?php echo formatDate($update['changed_at'], 'M d, Y g:i A'); ?></span>
                      <?php if ($update['changed_by_name']): ?>
                        <span class="update-by">by <?php echo htmlspecialchars($update['changed_by_name']); ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                  
                  <?php if ($update['notes']): ?>
                    <div class="update-notes">
                      <p><?php echo nl2br(htmlspecialchars($update['notes'])); ?></p>
                    </div>
                  <?php endif; ?>
                  
                  <!-- Proof Images -->
                  <?php if (!empty($update['proof_attachments'])): ?>
                    <div class="proof-images">
                      <h4>📸 Evidence & Updates</h4>
                      <div class="images-grid">
                        <?php foreach ($update['proof_attachments'] as $proof): ?>
                          <?php
                          $file_extension = strtolower(pathinfo($proof['file_name'], PATHINFO_EXTENSION));
                          $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                          ?>
                          
                          <div class="proof-item">
                            <?php if ($is_image): ?>
                              <div class="image-preview">
                                <img src="view_proof.php?id=<?php echo $proof['id']; ?>" 
                                     alt="<?php echo htmlspecialchars($proof['file_name']); ?>"
                                     onclick="openImageModal('view_proof.php?id=<?php echo $proof['id']; ?>', '<?php echo htmlspecialchars($proof['file_name']); ?>')"
                                     title="Click to view full size">
                              </div>
                            <?php else: ?>
                              <div class="file-icon">
                                <i class="fas fa-file-<?php echo $file_extension === 'pdf' ? 'pdf' : ($file_extension === 'doc' || $file_extension === 'docx' ? 'word' : 'alt'); ?>"></i>
                              </div>
                            <?php endif; ?>
                            
                            <div class="proof-info">
                              <p class="proof-name"><?php echo htmlspecialchars($proof['file_name']); ?></p>
                              <?php if ($proof['description']): ?>
                                <p class="proof-description"><?php echo htmlspecialchars($proof['description']); ?></p>
                              <?php endif; ?>
                              <div class="proof-actions">
                                <?php if ($is_image): ?>
                                  <a href="view_proof.php?id=<?php echo $proof['id']; ?>" target="_blank" class="btn btn-sm">View</a>
                                <?php endif; ?>
                                <a href="view_proof.php?id=<?php echo $proof['id']; ?>&download=1" class="btn btn-sm">Download</a>
                              </div>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <form method="POST" class="review-form">
            <input type="hidden" name="complaint_id" value="<?php echo $complaint['id']; ?>">
            
            <div class="form-group">
              <label>How would you rate our service? *</label>
              <div class="rating-container">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <label class="rating-option">
                    <input type="radio" name="rating" value="<?php echo $i; ?>" required>
                    <span class="star">⭐</span>
                    <span class="rating-text"><?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?></span>
                  </label>
                <?php endfor; ?>
              </div>
            </div>

            <div class="form-group">
              <label for="feedback">Additional Comments (Optional)</label>
              <textarea id="feedback" name="feedback" rows="4" 
                        placeholder="Please share any additional feedback about your experience..."></textarea>
            </div>

            <div class="form-group">
              <label class="checkbox-label">
                <input type="checkbox" name="is_anonymous" value="1">
                Submit anonymously
              </label>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Submit Review</button>
              <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
          </form>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<style>
/* 🌟 Enhanced Background with Pattern */
.review-section {
  padding: 3rem 0;
  background: linear-gradient(135deg, #f8f9fa 0%, #e8f0ec 50%, #f0f4f2 100%);
  background-image:
    radial-gradient(circle at 25% 25%, rgba(58, 90, 64, 0.05) 0%, transparent 50%),
    radial-gradient(circle at 75% 75%, rgba(47, 82, 51, 0.03) 0%, transparent 50%);
  min-height: 100vh;
  position: relative;
  overflow: hidden;
}

.review-section::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%233a5a40' fill-opacity='0.02'%3E%3Ccircle cx='30' cy='30' r='1.5'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  pointer-events: none;
}

.container {
  max-width: 950px;
  margin: 0 auto;
  padding: 0 2rem;
  position: relative;
  z-index: 1;
}

/* ✨ Enhanced Header with Animations */
.page-header {
  text-align: center;
  margin-bottom: 4rem;
  position: relative;
}

.page-header h1 {
  font-family: 'Poppins', sans-serif;
  color: #2f5233;
  font-size: 3rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  letter-spacing: 1px;
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 1rem;
  text-shadow: 0 2px 4px rgba(0,0,0,0.1);
  animation: slideInUp 0.8s ease-out;
}

.page-header h1::before {
  content: '';
  font-size: 2.5rem;
  animation: bounce 2s infinite;
}

.page-header h1::after {
  content: '';
  position: absolute;
  width: 120px;
  height: 6px;
  background: linear-gradient(90deg, #3a5a40, #5c8d64, #3a5a40);
  left: 50%;
  bottom: -15px;
  transform: translateX(-50%);
  border-radius: 3px;
  animation: expandWidth 1s ease-out 0.5s both;
}

.page-header p {
  color: #5a6c5d;
  font-size: 1.2rem;
  font-weight: 400;
  max-width: 600px;
  margin: 0 auto;
  line-height: 1.6;
  animation: fadeInUp 0.8s ease-out 0.3s both;
}

/* 🎉 Enhanced Success/Error Messages */
.success-message, .error-message {
  text-align: center;
  padding: 3rem 2.5rem;
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1), 0 0 0 1px rgba(255,255,255,0.2);
  margin-bottom: 3rem;
  position: relative;
  overflow: hidden;
  animation: slideInScale 0.6s ease-out;
}

.success-message::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #3a5a40, #5c8d64);
}

.error-message::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #dc3545, #e74c3c);
}

.success-icon, .error-icon {
  font-size: 4rem;
  margin-bottom: 1.5rem;
  display: block;
  animation: bounceIn 0.8s ease-out;
}

.success-message h3 {
  color: #2f5233;
  margin-bottom: 1rem;
  font-size: 1.5rem;
  font-weight: 600;
}

.error-message h3 {
  color: #721c24;
  margin-bottom: 1rem;
  font-size: 1.5rem;
  font-weight: 600;
}

.success-message p, .error-message p {
  font-size: 1.1rem;
  line-height: 1.6;
  margin: 0;
}

/* 🔍 Enhanced Complaint Lookup */
.complaint-lookup {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(15px);
  padding: 3rem 2.5rem;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1), 0 0 0 1px rgba(255,255,255,0.2);
  text-align: center;
  margin-bottom: 3rem;
  position: relative;
  animation: fadeInUp 0.8s ease-out 0.4s both;
  border: 1px solid rgba(58, 90, 64, 0.1);
}

.complaint-lookup::before {
  content: '';
  position: absolute;
  top: -2px;
  left: -2px;
  right: -2px;
  bottom: -2px;
  background: linear-gradient(135deg, rgba(58, 90, 64, 0.1), rgba(92, 141, 100, 0.1));
  border-radius: 22px;
  z-index: -1;
}

.complaint-lookup h3 {
  color: #2f5233;
  font-size: 1.8rem;
  font-weight: 600;
  margin-bottom: 1rem;
  position: relative;
}

.complaint-lookup h3::after {
  content: '🔍';
  margin-left: 0.5rem;
  animation: pulse 2s infinite;
}

.complaint-lookup p {
  color: #5a6c5d;
  font-size: 1.1rem;
  margin-bottom: 2rem;
  line-height: 1.6;
}

.lookup-form .form-group {
  display: flex;
  gap: 1rem;
  align-items: center;
  justify-content: center;
  flex-wrap: wrap;
}

.lookup-form input {
  padding: 1rem 1.5rem;
  border: 2px solid rgba(58, 90, 64, 0.2);
  border-radius: 12px;
  font-size: 1rem;
  min-width: 320px;
  background: rgba(255, 255, 255, 0.8);
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.lookup-form input:focus {
  border-color: #3a5a40;
  box-shadow: 0 0 0 3px rgba(58, 90, 64, 0.1), 0 2px 12px rgba(0,0,0,0.1);
  outline: none;
  background: white;
}

/* 📋 Enhanced Review Form Container */
.review-form-container {
  display: grid;
  gap: 2.5rem;
  animation: fadeInUp 0.8s ease-out 0.5s both;
}

.complaint-summary {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(15px);
  padding: 2.5rem;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1), 0 0 0 1px rgba(255,255,255,0.2);
  border: 1px solid rgba(58, 90, 64, 0.1);
  position: relative;
  transition: all 0.3s ease;
}

.complaint-summary:hover {
  transform: translateY(-2px);
  box-shadow: 0 15px 40px rgba(0,0,0,0.15), 0 0 0 1px rgba(255,255,255,0.3);
}

.complaint-summary h3 {
  color: #2f5233;
  font-size: 1.6rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.complaint-summary h3::before {
  content: '📋';
  font-size: 1.4rem;
}

.complaint-info p {
  margin-bottom: 0.75rem;
  font-size: 1rem;
  line-height: 1.6;
  color: #4a5d4a;
}

.complaint-info p strong {
  color: #2f5233;
  font-weight: 600;
}

.status-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: bold;
}

.badge-success { background: #d4edda; color: #155724; }
.badge-warning { background: #fff3cd; color: #856404; }
.badge-info { background: #d1ecf1; color: #0c5460; }
.badge-primary { background: #cce5ff; color: #004085; }
.badge-secondary { background: #e2e3e5; color: #383d41; }

/* 📝 Enhanced Review Form */
.review-form {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(15px);
  padding: 3rem;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1), 0 0 0 1px rgba(255,255,255,0.2);
  border: 1px solid rgba(58, 90, 64, 0.1);
  position: relative;
  animation: fadeInUp 0.8s ease-out 0.6s both;
}

.review-form::before {
  content: '';
  position: absolute;
  top: -2px;
  left: -2px;
  right: -2px;
  bottom: -2px;
  background: linear-gradient(135deg, rgba(58, 90, 64, 0.1), rgba(92, 141, 100, 0.1));
  border-radius: 22px;
  z-index: -1;
}

.form-group {
  margin-bottom: 2rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: #374151;
  font-size: 0.875rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  line-height: 1.4;
}

/* ⭐ Enhanced Star Rating System */
.rating-container {
  display: flex;
  gap: 1.5rem;
  flex-wrap: wrap;
  justify-content: center;
  margin: 2rem 0;
}

.rating-option {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 1.5rem 1rem;
  border: 2px solid rgba(58, 90, 64, 0.2);
  border-radius: 16px;
  cursor: pointer;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  min-width: 140px;
  background: rgba(255, 255, 255, 0.8);
  backdrop-filter: blur(10px);
  position: relative;
  overflow: hidden;
}

.rating-option::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(58, 90, 64, 0.1), transparent);
  transition: left 0.5s;
}

.rating-option:hover {
  border-color: #3a5a40;
  background: rgba(58, 90, 64, 0.05);
  transform: translateY(-4px) scale(1.02);
  box-shadow: 0 8px 25px rgba(58, 90, 64, 0.15);
}

.rating-option:hover::before {
  left: 100%;
}

.rating-option input[type="radio"] {
  display: none;
}

.rating-option input[type="radio"]:checked + .star {
  transform: scale(1.3);
  color: #f5b301;
  filter: drop-shadow(0 0 8px rgba(245, 179, 1, 0.6));
  animation: starPulse 0.6s ease-out;
}

.rating-option input[type="radio"]:checked ~ * {
  color: #2f5233;
  font-weight: 700;
}

.star {
  font-size: 2.5rem;
  margin-bottom: 0.75rem;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

.rating-text {
  font-size: 1rem;
  font-weight: 600;
  color: #5a6c5d;
  transition: all 0.3s ease;
}

textarea {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 1rem;
  resize: vertical;
  background: #ffffff;
  transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
  line-height: 1.5;
  font-family: inherit;
}

textarea:focus {
  border-color: #9ca3af;
  box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1);
  outline: none;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
}

.form-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
}

.btn {
  padding: 0.75rem 2rem;
  border: none;
  border-radius: 5px;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-block;
}

.btn-primary {
  background-color: var(--bamboo-green);
  color: white;
}

.btn-primary:hover {
  background-color: #2d4a32;
}

.btn-secondary {
  background-color: #6c757d;
  color: white;
}

.btn-secondary:hover {
  background-color: #5a6268;
}

/* Admin Updates Styles */
.admin-updates {
  background: #f8f9fa;
  border-radius: 10px;
  padding: 2rem;
  margin: 2rem 0;
  border-left: 4px solid #3a5a40;
}

.admin-updates h3 {
  color: #3a5a40;
  margin-bottom: 1rem;
  font-size: 1.5rem;
}

.updates-timeline {
  margin-top: 1.5rem;
}

.update-item {
  background: white;
  border-radius: 8px;
  padding: 1.5rem;
  margin-bottom: 1.5rem;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  border-left: 3px solid #17a2b8;
}

.update-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.update-meta {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.25rem;
}

.update-date {
  font-weight: 600;
  color: #666;
  font-size: 0.9rem;
}

.update-by {
  font-size: 0.8rem;
  color: #888;
  font-style: italic;
}

.update-notes {
  background: #f8f9fa;
  padding: 1rem;
  border-radius: 5px;
  margin-bottom: 1rem;
  border-left: 3px solid #3a5a40;
}

.update-notes p {
  margin: 0;
  line-height: 1.6;
}

.proof-images {
  margin-top: 1rem;
}

.proof-images h4 {
  color: #17a2b8;
  margin-bottom: 1rem;
  font-size: 1.1rem;
}

.images-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
}

.proof-item {
  background: white;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: transform 0.2s;
}

.proof-item:hover {
  transform: translateY(-2px);
}

.image-preview {
  position: relative;
  height: 150px;
  overflow: hidden;
}

.image-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  cursor: pointer;
  transition: transform 0.2s;
}

.image-preview img:hover {
  transform: scale(1.05);
}

.file-icon {
  height: 150px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f8f9fa;
  color: #666;
  font-size: 3rem;
}

.proof-info {
  padding: 1rem;
}

.proof-name {
  font-weight: 600;
  margin-bottom: 0.5rem;
  font-size: 0.9rem;
  word-break: break-word;
}

.proof-description {
  font-size: 0.8rem;
  color: #666;
  margin-bottom: 1rem;
  line-height: 1.4;
}

.proof-actions {
  display: flex;
  gap: 0.5rem;
}

.proof-actions .btn {
  padding: 0.25rem 0.75rem;
  font-size: 0.8rem;
  text-decoration: none;
  border-radius: 4px;
  background: #3a5a40;
  color: white;
  transition: background-color 0.2s;
}

.proof-actions .btn:hover {
  background: #2d4432;
}

/* Image Modal Styles */
.image-modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.8);
  display: none;
  z-index: 1000;
  align-items: center;
  justify-content: center;
}

.image-modal-content {
  max-width: 90%;
  max-height: 90%;
  position: relative;
}

.image-modal img {
  max-width: 100%;
  max-height: 100%;
  border-radius: 8px;
}

.image-modal-close {
  position: absolute;
  top: -40px;
  right: 0;
  color: white;
  font-size: 2rem;
  cursor: pointer;
  background: rgba(0,0,0,0.5);
  border-radius: 50%;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.image-modal-close:hover {
  background: rgba(0,0,0,0.7);
}

@media (max-width: 768px) {
  .lookup-form .form-group {
    flex-direction: column;
  }
  
  .lookup-form input {
    min-width: auto;
    width: 100%;
  }
  
  .rating-container {
    justify-content: center;
  }
  
  .rating-option {
    min-width: 100px;
  }
  
  .form-actions {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
  }
  
  .images-grid {
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  }
  
  .update-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .update-meta {
    align-items: flex-start;
  }
}

/* 🌄 Background Gradient */
.review-section {
  background: linear-gradient(135deg, #f8f9fa 0%, #e8f0ec 100%);
  padding: 3rem 0;
  animation: fadeIn 0.8s ease-in-out;
}

/* ✨ Glassmorphism Container */
.container {
  max-width: 900px;
  margin: 0 auto;
  background: rgba(255, 255, 255, 0.65);
  backdrop-filter: blur(10px);
  border-radius: 20px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.08);
  padding: 2.5rem;
}

/* 💚 Animated Header */
.page-header h1 {
  font-family: 'Poppins', sans-serif;
  color: #2f5233;
  font-size: 2.5rem;
  letter-spacing: 1px;
  position: relative;
}
.page-header h1::after {
  content: '';
  position: absolute;
  width: 80px;
  height: 4px;
  background-color: #3a5a40;
  left: 50%;
  bottom: -10px;
  transform: translateX(-50%);
  border-radius: 2px;
}

/* ⭐ Interactive Star Rating */
.rating-option .star {
  font-size: 2.2rem;
  transition: transform 0.3s ease, color 0.3s ease;
}
.rating-option:hover .star {
  color: #f5b301;
  transform: scale(1.2);
}
.rating-option input[type="radio"]:checked + .star {
  color: #f5b301;
}
/* 💬 Chat Bubble Upgrade */
.chat-window {
  background: rgba(255,255,255,0.9);
  border: 1px solid rgba(0,0,0,0.1);
  border-radius: 8px;
  overflow-y: auto;
  scroll-behavior: smooth;
}
.chat-message .bubble {
  border-radius: 16px;
  padding: 10px 14px;
  animation: fadeUp 0.3s ease;
  word-wrap: break-word;
}
.chat-message.user .bubble {
  background: #d9fdd3;
  color: #1b3a2a;
}
.chat-message.admin .bubble {
  background: #e4e9fd;
  color: #202124;
}

/* 🎨 Buttons */
.btn-primary {
  background: linear-gradient(135deg, #3a5a40, #5c8d64);
  border: none;
  color: white;
  transition: all 0.3s ease;
  border-radius: 8px;
  padding: 0.6rem 1rem;
  font-weight: 500;
}
.btn-primary:hover {
  background: linear-gradient(135deg, #2d4a32, #4e7853);
  transform: translateY(-2px);
}

/* 📦 Complaint Card Glow */
.complaint-summary {
  border-left: 5px solid #3a5a40;
  box-shadow: 0 6px 12px rgba(0,0,0,0.05);
  transition: transform 0.3s;
}
.complaint-summary:hover {
  transform: translateY(-4px);
}

/* 🧭 Fade + Slide Animations */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(5px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInMessage {
  from { opacity: 0; transform: translateY(10px) scale(0.95); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}

/* 💬 Enhanced Chat Layout */
.chat-container {
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  padding: 1.5rem;
  border-radius: 16px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1), 0 0 0 1px rgba(255,255,255,0.2);
  max-width: 650px;
  margin: 0 auto;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(58, 90, 64, 0.1);
}

.chat-window {
  height: 300px;
  overflow-y: auto;
  border: 1px solid #e0e0e0;
  border-radius: 12px;
  padding: 1rem;
  background: #ffffff;
  margin-bottom: 1rem;
  scroll-behavior: smooth;
  box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}

.chat-message {
  display: flex;
  margin-bottom: 1rem;
  animation: slideInMessage 0.3s ease-out;
}

.chat-message .bubble {
  max-width: 70%;
  padding: 0.75rem 1rem;
  border-radius: 18px;
  font-size: 0.95rem;
  line-height: 1.4;
  position: relative;
  word-wrap: break-word;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.chat-message.user {
  justify-content: flex-end;
}

.chat-message.user .bubble {
  background: linear-gradient(135deg, #3a5a40, #5c8d64);
  color: white;
  border-bottom-right-radius: 4px;
}

.chat-message.admin .bubble {
  background: linear-gradient(135deg, #e8f0fe, #f0f4f8);
  color: #374151;
  border-bottom-left-radius: 4px;
}

.chat-meta {
  font-size: 0.75rem;
  color: #9ca3af;
  margin-top: 0.25rem;
  font-weight: 500;
}

.chat-input-row {
  display: flex;
  gap: 0.75rem;
  align-items: flex-end;
}

.chat-input-row textarea {
  flex: 1;
  border: 1px solid #d1d5db;
  border-radius: 12px;
  padding: 0.75rem 1rem;
  resize: none;
  max-height: 120px;
  font-size: 0.95rem;
  background: #ffffff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  line-height: 1.4;
  font-family: inherit;
}

.chat-input-row textarea:focus {
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  outline: none;
}

/* 📱 RESPONSIVE DESIGN */
@media (max-width: 768px) {
  .chat-container {
    padding: 1rem;
    border-radius: 12px;
    max-width: 100%;
  }

  .chat-window {
    height: 250px;
    padding: 0.75rem;
    border-radius: 8px;
  }

  .chat-message .bubble {
    max-width: 80%;
    font-size: 0.9rem;
    padding: 0.6rem 0.8rem;
    border-radius: 16px;
  }

  .chat-input-row {
    gap: 0.5rem;
  }

  .chat-input-row textarea {
    font-size: 0.9rem;
    padding: 0.6rem 0.8rem;
    border-radius: 10px;
  }

  .btn-primary {
    padding: 0.6rem 1rem;
    font-size: 0.9rem;
    border-radius: 10px;
  }
}

/* 📸 Image Modal */
.image-modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0; top: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.7);
  align-items: center;
  justify-content: center;
}

.image-modal-content {
  position: relative;
  max-width: 90%;
  max-height: 90%;
}

.image-modal-content img {
  width: 100%;
  height: auto;
  border-radius: 10px;
}

.image-modal-close {
  position: absolute;
  top: -20px;
  right: 0;
  color: white;
  font-size: 28px;
  cursor: pointer;
}
.status-pill { padding: 6px 10px; border-radius: 999px; font-size: 0.8rem; font-weight: 700; }
.status-idle { background: #e9ecef; color: #495057; }
.status-ok { background: #d4edda; color: #155724; }
.status-error { background: #f8d7da; color: #721c24; }
.chat-help { margin-top: 0.5rem; }
.chat-help details { background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px; padding: 0.5rem 0.75rem; }
.chat-help summary { cursor: pointer; }
.chat-help ul { margin: 0.5rem 0 0 1rem; }
</style>

<!-- 🖼️ Image Modal -->
<div id="imageModal" class="image-modal">
  <div class="image-modal-content">
    <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
    <img id="modalImage" src="" alt="">
  </div>
</div>

<script>
function openImageModal(imageSrc, imageName) {
  const modal = document.getElementById('imageModal');
  const modalImage = document.getElementById('modalImage');
  modalImage.src = imageSrc;
  modalImage.alt = imageName;
  modal.style.display = 'flex';
}

function closeImageModal() {
  document.getElementById('imageModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
  const modal = document.getElementById('imageModal');
  if (event.target === modal) closeImageModal();
};

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
  if (event.key === 'Escape') closeImageModal();
});
</script>


<script>
let lastMessageId = 0;
let chatPollTimer = null;

function formatTime(ts) {
  try {
    const d = new Date(ts.replace(' ', 'T'));
    return d.toLocaleString();
  } catch (_) { return ts; }
}

function appendMessage(msg) {
  const win = document.getElementById('chatWindow');
  const div = document.createElement('div');
  const who = msg.sender_type === 'admin' ? 'admin' : 'user';
  div.className = `chat-message ${who}`;
  const bubble = document.createElement('div');
  bubble.className = 'bubble';
  const label = who === 'admin' ? 'Admin' : 'You';
  const meta = msg.created_at ? `<div class=\"chat-meta\">${label} • ${formatTime(msg.created_at)}</div>` : '';
  bubble.innerHTML = `${msg.message.replace(/</g,'&lt;').replace(/>/g,'&gt;')} ${meta}`;
  div.appendChild(bubble);
  win.appendChild(div);
  win.scrollTop = win.scrollHeight;
}

async function fetchMessages() {
  const container = document.getElementById('chatContainer');
  if (!container) return;
  const complaint = container.dataset.complaint;
  try {
    const res = await fetch(`/chat_api.php?action=list&complaint=${encodeURIComponent(complaint)}&since_id=${lastMessageId}`);
    const data = await res.json();
    if (Array.isArray(data.messages)) {
      data.messages.forEach(m => {
        appendMessage(m);
        if (m.id > lastMessageId) lastMessageId = m.id;
      });
    }
  } catch (e) {
    // silent fail
  }
}

async function sendChatMessage(e) {
  e.preventDefault();
  const input = document.getElementById('chatMessage');
  const text = input.value.trim();
  if (!text) return false;
  const container = document.getElementById('chatContainer');
  const complaint = container.dataset.complaint;
  try {
    // Optimistic UI
    const optimistic = { sender_type: 'user', message: text, created_at: new Date().toISOString().slice(0,19).replace('T',' ') };
    appendMessage(optimistic);
    // Clear input immediately
    input.value = '';
    input.blur();
    const submitBtn = document.querySelector('#chatForm button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    const res = await fetch('/chat_api.php?action=send', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ complaint: complaint, message: text })
    });
    const out = await res.json();
    if (!res.ok || out.error) {
      document.getElementById('chatError').style.display = 'block';
    } else {
      document.getElementById('chatError').style.display = 'none';
    }
    // Sync with server to capture IDs and admin echoes
    fetchMessages();
  } catch (e) {}
  finally {
    const submitBtn = document.querySelector('#chatForm button[type="submit"]');
    if (submitBtn) submitBtn.disabled = false;
    input.focus();
  }
  return false;
}

function startChatPolling() {
  fetchMessages();
  if (chatPollTimer) clearInterval(chatPollTimer);
  chatPollTimer = setInterval(fetchMessages, 3000);
}

document.addEventListener('DOMContentLoaded', startChatPolling);

// Lookup Chat (without loaded complaint details)
let lastMessageIdLookup = 0;
let chatPollTimerLookup = null;
let chatNewMsgAudio = null;
let wasWindowFocused = true;

// Simple URL linkify
function linkify(text) {
  const urlRegex = /(https?:\/\/[^\s]+)/g;
  return text.replace(urlRegex, function(url) {
    const safe = url.replace(/</g,'&lt;').replace(/>/g,'&gt;');
    return '<a href="' + safe + '" target="_blank" rel="noopener noreferrer">' + safe + '</a>';
  });
}

function appendMessageLookup(msg) {
  const win = document.getElementById('chatWindowLookup');
  if (!win) return;
  const div = document.createElement('div');
  const who = msg.sender_type === 'admin' ? 'admin' : 'user';
  div.className = `chat-message ${who}`;
  const bubble = document.createElement('div');
  bubble.className = 'bubble';
  const label = who === 'admin' ? 'Admin' : 'You';
  const safe = (msg.message || '').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  const content = linkify(safe);
  bubble.innerHTML = `${content}<div class=\"chat-meta\">${label}${msg.created_at ? ' • ' + formatTime(msg.created_at) : ''}</div>`;
  div.appendChild(bubble);
  win.appendChild(div);
  // Smart autoscroll: only if near bottom
  const nearBottom = win.scrollHeight - win.scrollTop - win.clientHeight < 80;
  if (nearBottom) {
    win.scrollTop = win.scrollHeight;
  }
}

async function fetchMessagesLookup() {
  const cnum = (document.getElementById('chatComplaintInput') || {}).value || '';
  if (!cnum) return;
  try {
    const res = await fetch(`chat_api.php?action=list&complaint=${encodeURIComponent(cnum)}&since_id=${lastMessageIdLookup}`);
    const data = await res.json();
    if (Array.isArray(data.messages)) {
      const hadNew = data.messages.length > 0;
      data.messages.forEach(m => {
        appendMessageLookup(m);
        if (m.id > lastMessageIdLookup) lastMessageIdLookup = m.id;
      });
      if (hadNew && !wasWindowFocused) {
        try { if (!chatNewMsgAudio) { chatNewMsgAudio = new Audio('assets/js/blank.mp3'); } chatNewMsgAudio.play().catch(()=>{}); } catch(_) {}
        const pill = document.getElementById('chatStatusLookup');
        if (pill) { pill.textContent = 'New messages'; pill.className = 'status-pill status-ok'; }
      }
    }
  } catch (_) {}
}

async function sendChatMessageLookup(e) {
  e.preventDefault();
  const input = document.getElementById('chatMessageLookup');
  const cnum = (document.getElementById('chatComplaintInput') || {}).value || '';
  const text = input.value.trim();
  if (!text || !cnum) return false;
  try {
    input.value = '';
    input.blur();
    const btn = document.querySelector('#chatFormLookup button[type="submit"]');
    if (btn) btn.disabled = true;
    const res = await fetch('chat_api.php?action=send', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ complaint: cnum, message: text, from_public: true })
    });
    const out = await res.json();
    if (!res.ok || out.error) {
      document.getElementById('chatErrorLookup').style.display = 'block';
    } else {
      document.getElementById('chatErrorLookup').style.display = 'none';
    }
    fetchMessagesLookup();
  } catch (_) {}
  finally {
    const btn = document.querySelector('#chatFormLookup button[type="submit"]');
    if (btn) btn.disabled = false;
    input.focus();
  }
  return false;
}

function startLookupChat() {
  fetchMessagesLookup();
  if (chatPollTimerLookup) clearInterval(chatPollTimerLookup);
  chatPollTimerLookup = setInterval(fetchMessagesLookup, 3000);
}

document.addEventListener('DOMContentLoaded', startLookupChat);

// UI helpers for lookup chat
function setLookupStatus(state) {
  const pill = document.getElementById('chatStatusLookup');
  if (!pill) return;
  pill.className = 'status-pill ' + (state === 'connected' ? 'status-ok' : state === 'error' ? 'status-error' : 'status-idle');
  pill.textContent = state === 'connected' ? 'Connected' : state === 'error' ? 'Error' : 'Waiting';
}

// Enable/disable send based on complaint number presence
document.addEventListener('DOMContentLoaded', function() {
  const cInput = document.getElementById('chatComplaintInput');
  const sendBtn = document.getElementById('chatSendBtnLookup');
  const msgBox = document.getElementById('chatMessageLookup');
  if (!cInput || !sendBtn) return;
  function syncSendState() {
    const has = !!cInput.value.trim();
    sendBtn.disabled = !has;
    if (!has) {
      // reset list state
      lastMessageIdLookup = 0;
      const win = document.getElementById('chatWindowLookup');
      if (win) win.innerHTML = '<div id="chatEmptyLookup" style="text-align:center; color:#666; padding: 1rem;">Enter your complaint number to view messages.</div>';
      setLookupStatus('idle');
    } else {
      // kick a refresh
      const win = document.getElementById('chatWindowLookup');
      if (win) win.innerHTML = '';
      setLookupStatus('connected');
      fetchMessagesLookup();
    }
  }
  cInput.addEventListener('input', function() {
    // Debounced-ish immediate sync
    syncSendState();
  });
  // Enter to send, Shift+Enter for newline
  if (msgBox) {
    msgBox.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('chatFormLookup').dispatchEvent(new Event('submit'));
      }
      // Auto-resize
      setTimeout(() => {
        msgBox.style.height = 'auto';
        msgBox.style.height = Math.min(msgBox.scrollHeight, 120) + 'px';
      }, 0);
    });
  }
  syncSendState();
});

// Track focus for notification badge
window.addEventListener('focus', function(){ wasWindowFocused = true; setLookupStatus('connected'); });
window.addEventListener('blur', function(){ wasWindowFocused = false; });
</script>


</script>

<?php include 'includes/footer.php'; ?>
