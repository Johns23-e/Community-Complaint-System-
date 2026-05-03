<?php
$ccs_require_admin = true;
$page_title = 'User Management';
include 'header.php';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    try {
        if ($action === 'add_user') {
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $password = $_POST['password'];
            $full_name = sanitizeInput($_POST['full_name']);
            $role = sanitizeInput($_POST['role']);
            $department = sanitizeInput($_POST['department']);
            $phone = sanitizeInput($_POST['phone']);
            
            // Validate email
            if (!validateEmail($email)) {
                throw new Exception('Please provide a valid email address.');
            }
            
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                throw new Exception('Username or email already exists.');
            }
            
            // Hash password (PBKDF2-HMAC-SHA256)
            $hashed_password = ccs_password_hash($password);
            
            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, full_name, role, department, phone)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$username, $email, $hashed_password, $full_name, $role, $department, $phone]);
            
            $_SESSION['success_message'] = 'User added successfully.';
            
        } elseif ($action === 'toggle_status') {
            $user_id = (int)$_POST['user_id'];
            $is_active = (int)$_POST['is_active'];

            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->execute([$is_active, $user_id]);

            $_SESSION['success_message'] = 'User status updated successfully.';
        } elseif ($action === 'edit_user') {
            $user_id = (int)$_POST['user_id'];
            $username = sanitizeInput($_POST['username']);
            $full_name = sanitizeInput($_POST['full_name']);
            $role = sanitizeInput($_POST['role']);
            $department = sanitizeInput($_POST['department']);
            $phone = sanitizeInput($_POST['phone']);

            // Check if username already exists for another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $user_id]);
            if ($stmt->fetch()) {
                throw new Exception('Username already exists.');
            }

            // Update user
            $stmt = $pdo->prepare("
                UPDATE users SET username = ?, full_name = ?, role = ?, department = ?, phone = ? WHERE id = ?
            ");
            $stmt->execute([$username, $full_name, $role, $department, $phone, $user_id]);

            $_SESSION['success_message'] = 'User updated successfully.';
        }
        
        header('Location: users.php');
        exit();
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Get users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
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
  <h1>User Management</h1>
  <button class="btn btn-primary" onclick="openAddUserModal()">
    <i class="fas fa-plus"></i> Add User
  </button>
</div>

<div class="table-container">
  <table class="data-table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Username</th>
        <th>Email</th>
        <th>Role</th>
        <th>Department</th>
        <th>Status</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td><?php echo htmlspecialchars($user['full_name']); ?></td>
          <td><?php echo htmlspecialchars($user['username']); ?></td>
          <td><?php echo htmlspecialchars($user['email']); ?></td>
          <td>
            <span class="role-badge <?php echo $user['role'] === 'admin' ? 'admin' : 'officer'; ?>">
              <?php echo ucfirst($user['role']); ?>
            </span>
          </td>
          <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
          <td>
            <span class="status-badge <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
              <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
            </span>
          </td>
          <td><?php echo formatDate($user['created_at']); ?></td>
          <td>
            <div class="action-buttons">
              <button type="button" class="btn btn-sm btn-primary" onclick="openEditUserModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>', '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['role']); ?>', '<?php echo htmlspecialchars($user['department'] ?? ''); ?>', '<?php echo htmlspecialchars($user['phone'] ?? ''); ?>')">
                <i class="fas fa-edit"></i> Edit
              </button>
              <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                <button type="submit" class="btn btn-sm <?php echo $user['is_active'] ? 'btn-warning' : 'btn-success'; ?>"
                        onclick="return confirm('Are you sure?')">
                  <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                  <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Add New User</h3>
      <span class="close" onclick="closeAddUserModal()">&times;</span>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_user">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="username">Full Name *</label>
            <input type="text" id="username" name="username" required>
          </div>
          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="full_name">Username *</label>
            <input type="text" id="full_name" name="full_name" required>
          </div>
          <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
              <option value="officer">Officer</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="department">Department</label>
            <input type="text" id="department" name="department">
          </div>
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone">
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password *</label>
          <input type="password" id="password" name="password" required>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Add User</button>
        <button type="button" class="btn btn-secondary" onclick="closeAddUserModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Edit User</h3>
      <span class="close" onclick="closeEditUserModal()">&times;</span>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit_user">
      <input type="hidden" id="edit_user_id" name="user_id">

      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="edit_full_name">Full Name *</label>
            <input type="text" id="edit_full_name" name="full_name" required>
          </div>
          <div class="form-group">
            <label for="edit_username">Username *</label>
            <input type="text" id="edit_username" name="username" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="edit_role">Role *</label>
            <select id="edit_role" name="role" required>
              <option value="officer">Officer</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="form-group">
            <label for="edit_department">Department</label>
            <input type="text" id="edit_department" name="department">
          </div>
        </div>

        <div class="form-group">
          <label for="edit_phone">Phone</label>
          <input type="tel" id="edit_phone" name="phone">
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Update User</button>
        <button type="button" class="btn btn-secondary" onclick="closeEditUserModal()">Cancel</button>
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

.status-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: bold;
}

.status-badge.active {
  background: #d4edda;
  color: #155724;
}

.status-badge.inactive {
  background: #f8d7da;
  color: #721c24;
}

.action-buttons {
  display: flex;
  gap: 0.5rem;
}

.btn-sm {
  padding: 0.5rem 0.75rem;
  font-size: 0.8rem;
}

.btn-warning {
  background-color: #ffc107;
  color: #212529;
}

.btn-success {
  background-color: #28a745;
  color: white;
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
  max-width: 600px;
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

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1rem;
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
.form-group select {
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

@media (max-width: 768px) {
  .form-row {
    grid-template-columns: 1fr;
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
function openAddUserModal() {
  document.getElementById('addUserModal').style.display = 'block';
}

function closeAddUserModal() {
  document.getElementById('addUserModal').style.display = 'none';
}

function openEditUserModal(userId, fullName, username, role, department, phone) {
  document.getElementById('edit_user_id').value = userId;
  document.getElementById('edit_full_name').value = fullName;
  document.getElementById('edit_username').value = username;
  document.getElementById('edit_role').value = role;
  document.getElementById('edit_department').value = department;
  document.getElementById('edit_phone').value = phone;
  document.getElementById('editUserModal').style.display = 'block';
}

function closeEditUserModal() {
  document.getElementById('editUserModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
  const addModal = document.getElementById('addUserModal');
  const editModal = document.getElementById('editUserModal');
  if (event.target === addModal) {
    closeAddUserModal();
  }
  if (event.target === editModal) {
    closeEditUserModal();
  }
}
</script>

<?php include 'footer.php'; ?>
