<?php
$page_title = 'System Settings';
include 'header.php';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    try {
        if ($action === 'update_profile') {
            $full_name = sanitizeInput($_POST['full_name']);
            $email = sanitizeInput($_POST['email']);
            $phone = sanitizeInput($_POST['phone']);
            $department = sanitizeInput($_POST['department']);
            
            // Validate email
            if (!validateEmail($email)) {
                throw new Exception('Please provide a valid email address.');
            }
            
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, email = ?, phone = ?, department = ?
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $email, $phone, $department, $_SESSION['user_id']]);
            
            $_SESSION['full_name'] = $full_name;
            $_SESSION['success_message'] = 'Profile updated successfully.';
            
        } elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if (!ccs_password_verify($current_password, $user['password'])) {
                throw new Exception('Current password is incorrect.');
            }
            
            if ($new_password !== $confirm_password) {
                throw new Exception('New passwords do not match.');
            }
            
            if (strlen($new_password) < 6) {
                throw new Exception('Password must be at least 6 characters long.');
            }
            
            $hashed_password = ccs_password_hash($new_password);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $_SESSION['user_id']]);
            
            $_SESSION['success_message'] = 'Password changed successfully.';
        }
        
        header('Location: settings.php');
        exit();
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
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
  <h1>System Settings</h1>
</div>

<div class="settings-grid">
  <!-- Profile Settings -->
  <div class="settings-card">
    <div class="card-header">
      <h3><i class="fas fa-user"></i> Profile Settings</h3>
    </div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        
        <div class="form-row">
          <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
          </div>
          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
          </div>
          <div class="form-group">
            <label for="department">Department</label>
            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
          </div>
        </div>
        
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Update Profile</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Password Change -->
  <div class="settings-card">
    <div class="card-header">
      <h3><i class="fas fa-lock"></i> Change Password</h3>
    </div>
    <div class="card-body">
      <form method="POST" id="passwordForm">
        <input type="hidden" name="action" value="change_password">
        
        <div class="form-group">
          <label for="current_password">Current Password *</label>
          <input type="password" id="current_password" name="current_password" required>
        </div>
        
        <div class="form-group">
          <label for="new_password">New Password *</label>
          <input type="password" id="new_password" name="new_password" required minlength="6">
        </div>
        
        <div class="form-group">
          <label for="confirm_password">Confirm New Password *</label>
          <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
        </div>
        
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Change Password</button>
        </div>
      </form>
    </div>
  </div>

  <!-- System Information -->
  <div class="settings-card">
    <div class="card-header">
      <h3><i class="fas fa-info-circle"></i> System Information</h3>
    </div>
    <div class="card-body">
      <div class="info-grid">
        <div class="info-item">
          <label>System Version:</label>
          <span>1.0.0</span>
        </div>
        <div class="info-item">
          <label>PHP Version:</label>
          <span><?php echo PHP_VERSION; ?></span>
        </div>
        <div class="info-item">
          <label>Database:</label>
          <span>MySQL</span>
        </div>
        <div class="info-item">
          <label>Server Time:</label>
          <span><?php echo date('Y-m-d H:i:s'); ?></span>
        </div>
        <div class="info-item">
          <label>Your Role:</label>
          <span class="role-badge <?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
        </div>
        <div class="info-item">
          <label>Account Created:</label>
          <span><?php echo formatDate($user['created_at']); ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="settings-card">
    <div class="card-header">
      <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
    </div>
    <div class="card-body">
      <div class="action-buttons">
        <a href="<?php echo isAdmin() ? 'dashboard.php' : 'officer_dashboard.php'; ?>" class="btn btn-primary">
          <i class="fas fa-tachometer-alt"></i> <?php echo isAdmin() ? 'Admin dashboard' : 'My dashboard'; ?>
        </a>
        <a href="reports.php" class="btn btn-secondary">
          <i class="fas fa-chart-bar"></i> Reports
        </a>
        <a href="../index.php" class="btn btn-secondary">
          <i class="fas fa-home"></i> Public Site
        </a>
        <a href="../logout.php" class="btn btn-danger">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </div>
  </div>
</div>

<style>
.page-header {
  margin-bottom: 2rem;
}

.page-header h1 {
  color: var(--bamboo-green);
  margin: 0;
}

.settings-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 2rem;
}

.settings-card {
  background: var(--white);
  border-radius: 15px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.1);
  overflow: hidden;
}

.card-header {
  background: var(--bamboo-green);
  color: white;
  padding: 1.5rem;
}

.card-header h3 {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.card-body {
  padding: 2rem;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: var(--bamboo-green);
}

.form-group input {
  width: 100%;
  padding: 0.75rem;
  border: 2px solid #e0e0e0;
  border-radius: 5px;
  font-size: 1rem;
  transition: border-color 0.3s ease;
}

.form-group input:focus {
  outline: none;
  border-color: var(--bamboo-green);
}

.form-actions {
  margin-top: 2rem;
}

.info-grid {
  display: grid;
  gap: 1rem;
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 0;
  border-bottom: 1px solid #f0f0f0;
}

.info-item:last-child {
  border-bottom: none;
}

.info-item label {
  font-weight: 600;
  color: var(--bamboo-green);
}

.info-item span {
  color: #666;
}

.role-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: bold;
}

.role-badge.admin {
  background: #dc3545;
  color: white;
}

.role-badge.officer {
  background: #17a2b8;
  color: white;
}

.action-buttons {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 1rem;
}

.btn {
  padding: 0.75rem 1rem;
  border: none;
  border-radius: 5px;
  font-size: 0.9rem;
  font-weight: 600;
  text-decoration: none;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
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

.btn-danger {
  background-color: #dc3545;
  color: white;
}

.btn-danger:hover {
  background-color: #c82333;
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

@media (max-width: 768px) {
  .settings-grid {
    grid-template-columns: 1fr;
  }
  
  .form-row {
    grid-template-columns: 1fr;
  }
  
  .action-buttons {
    grid-template-columns: 1fr;
  }
  
  .info-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
}
</style>

<script>
// Password confirmation validation
document.getElementById('passwordForm').addEventListener('submit', function(e) {
  const newPassword = document.getElementById('new_password').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  
  if (newPassword !== confirmPassword) {
    e.preventDefault();
    alert('New passwords do not match.');
    return false;
  }
});
</script>

<?php include 'footer.php'; ?>
