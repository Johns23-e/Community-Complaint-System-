<?php
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . appUrl(isAdmin() ? 'admin/dashboard.php' : 'admin/officer_dashboard.php'));
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = normalizeUsernameInput($_POST['username'] ?? '');
    $email = trim(stripslashes($_POST['email'] ?? ''));
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    try {
        if (strlen($username) < 3 || strlen($username) > 50) {
            throw new Exception('Username must be between 3 and 50 characters.');
        }

        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
            throw new Exception('Username may only contain letters, numbers, dots, underscores, and hyphens.');
        }

        if (!validateEmail($email)) {
            throw new Exception('Please enter a valid email address.');
        }
        $email = sanitizeInput($email);

        if (strlen($full_name) < 2 || strlen($full_name) > 100) {
            throw new Exception('Please enter your full name (2–100 characters).');
        }

        if ($phone !== '' && !validatePhone($phone)) {
            throw new Exception('Please enter a valid Philippine phone number, or leave it blank.');
        }

        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters long.');
        }

        if ($password !== $confirm_password) {
            throw new Exception('Passwords do not match.');
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            throw new Exception('That username or email is already registered.');
        }

        $hash = ccs_password_hash($password);
        $phoneVal = $phone === '' ? null : $phone;
        $deptVal = $department === '' ? null : $department;

        $stmt = $pdo->prepare('
            INSERT INTO users (username, email, password, full_name, role, department, phone, is_active)
            VALUES (?, ?, ?, ?, \'officer\', ?, ?, 1)
        ');
        $stmt->execute([$username, $email, $hash, $full_name, $deptVal, $phoneVal]);

        $newId = (int) $pdo->lastInsertId();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $newId;
        $_SESSION['username'] = $username;
        $_SESSION['user_role'] = 'officer';
        $_SESSION['full_name'] = $full_name;
        $_SESSION['success_message'] = 'Welcome! Your staff account is active — you are signed in. Use the sidebar to open My complaints, Chat, or your profile.';

        header('Location: ' . appUrl('admin/officer_dashboard.php'));
        exit();
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), '1406') !== false || stripos($e->getMessage(), 'too long') !== false) {
            $error_message = 'Database rejected the saved password hash. In phpMyAdmin run: ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL;';
        } else {
            $error_message = 'Registration could not be saved. Please try again or contact the administrator.';
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Register for staff access to the Dulag Community Complaint System." />
  <title>Register | Dulag Community Complaint System</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #1B4332;
      --accent-color: #40916C;
      --light-bg: #f8f9fa;
      --text-dark: #2d2d2d;
      --error-color: #dc3545;
      --success-color: #155724;
      --white: #fff;
    }

    * { box-sizing: border-box; }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
      margin: 0;
      padding: 1.5rem 0;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      color: var(--text-dark);
    }

    .login-wrapper {
      background: var(--white);
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 460px;
      padding: 2.5rem 2rem;
      animation: fadeIn 0.6s ease-in-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .logo-area { text-align: center; margin-bottom: 1rem; }

    .logo-text {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary-color);
      margin-top: 0.5rem;
    }

    .login-header { text-align: center; margin-bottom: 1.5rem; }

    .login-header h1 {
      font-size: 1.5rem;
      color: var(--primary-color);
      margin: 0;
    }

    .login-header p { font-size: 0.85rem; color: #555; margin-top: 0.5rem; }

    .error-message {
      background: #f8d7da;
      color: #721c24;
      border-left: 4px solid var(--error-color);
      padding: 0.9rem;
      border-radius: 5px;
      margin-bottom: 1.2rem;
      font-size: 0.95rem;
      display: flex;
      align-items: flex-start;
      gap: 0.6rem;
    }

    form .form-group {
      margin-bottom: 1.15rem;
      position: relative;
    }

    label {
      display: block;
      margin-bottom: 0.35rem;
      font-weight: 600;
      color: var(--primary-color);
      font-size: 0.85rem;
    }

    .hint { font-weight: 400; color: #777; font-size: 0.75rem; }

    input {
      width: 100%;
      padding: 0.65rem 2.4rem 0.65rem 0.65rem;
      border: 2px solid #e0e0e0;
      border-radius: 6px;
      font-size: 0.95rem;
      transition: all 0.3s ease;
    }

    input:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 6px rgba(64, 145, 108, 0.3);
    }

    .toggle-password {
      position: absolute;
      right: 0.75rem;
      top: 2.15rem;
      cursor: pointer;
      color: #888;
      font-size: 1rem;
    }

    .toggle-password:hover { color: var(--accent-color); }

    .btn {
      width: 100%;
      padding: 0.85rem;
      border: none;
      border-radius: 6px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--white);
      background-color: var(--primary-color);
      transition: background-color 0.3s ease, transform 0.2s ease;
      cursor: pointer;
      margin-top: 0.25rem;
    }

    .btn:hover {
      background-color: #0f291f;
      transform: translateY(-2px);
    }

    .login-footer {
      text-align: center;
      margin-top: 1.5rem;
      font-size: 0.9rem;
    }

    .back-link {
      color: var(--accent-color);
      text-decoration: none;
      font-weight: 600;
    }

    .back-link:hover { color: var(--primary-color); }

    footer {
      text-align: center;
      font-size: 0.75rem;
      color: #888;
      margin-top: 1.25rem;
    }

    @media (max-width: 480px) {
      .login-wrapper { margin: 0 1rem; padding: 2rem 1.5rem; }
    }
  </style>
</head>
<body>
  <div class="login-wrapper">
    <div class="logo-area">
      <img src="assets/images/DULAG.jpg" alt="Dulag Logo" style="width:56px;height:56px;border-radius:50%;object-fit:cover;">
      <div class="logo-text">Dulag CCS</div>
    </div>

    <div class="login-header">
      <h1>Create staff account</h1>
      <p>Register as an <strong>officer</strong>. Administrators are created by the system owner only. Passwords are hashed (SHA-256–based PBKDF2) before storage.</p>
    </div>

    <?php if ($error_message): ?>
      <div class="error-message">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><?php echo htmlspecialchars($error_message); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off" id="registerForm">
      <div class="form-group">
        <label for="full_name">Full name <span class="hint">*</span></label>
        <input type="text" id="full_name" name="full_name" required maxlength="100"
          value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="email">Email <span class="hint">*</span></label>
        <input type="email" id="email" name="email" required maxlength="100"
          value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="username">Username <span class="hint">*</span></label>
        <input type="text" id="username" name="username" required minlength="3" maxlength="50"
          pattern="[a-zA-Z0-9._\-]+"
          title="Letters, numbers, dots, underscores, hyphens only"
          value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="phone">Phone <span class="hint">(optional)</span></label>
        <input type="tel" id="phone" name="phone" placeholder="+639XXXXXXXXX or 09XXXXXXXXX"
          value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="department">Department <span class="hint">(optional)</span></label>
        <input type="text" id="department" name="department" maxlength="100"
          value="<?php echo isset($_POST['department']) ? htmlspecialchars($_POST['department']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="password">Password <span class="hint">*</span> <span class="hint">(min. 6 characters)</span></label>
        <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
        <i class="fa-solid fa-eye toggle-password" id="togglePassword1" role="button" aria-label="Show password"></i>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm password <span class="hint">*</span></label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password">
        <i class="fa-solid fa-eye toggle-password" id="togglePassword2" role="button" aria-label="Show confirm password"></i>
      </div>

      <button type="submit" class="btn">Register</button>
    </form>

    <div class="login-footer">
      <a href="login.php" class="back-link">Already have an account? Sign in</a>
      <br><br>
      <a href="index.php" class="back-link">← Back to Homepage</a>
    </div>

    <footer>
      © 2025 Municipality of Dulag, Leyte | Community Complaint System
    </footer>
  </div>

  <script>
    function bindToggle(btnId, inputId) {
      const btn = document.querySelector(btnId);
      const input = document.querySelector(inputId);
      if (!btn || !input) return;
      btn.addEventListener('click', () => {
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        btn.classList.toggle('fa-eye');
        btn.classList.toggle('fa-eye-slash');
      });
    }
    bindToggle('#togglePassword1', '#password');
    bindToggle('#togglePassword2', '#confirm_password');

    document.getElementById('registerForm').addEventListener('submit', function (e) {
      const p = document.getElementById('password').value;
      const c = document.getElementById('confirm_password').value;
      if (p !== c) {
        e.preventDefault();
        alert('Passwords do not match.');
      }
    });
  </script>
</body>
</html>
