<?php 
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . appUrl(isAdmin() ? 'admin/dashboard.php' : 'admin/officer_dashboard.php'));
    exit();
}

$error_message = '';
$registered_notice = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['username'] ?? '');
    $identifierLegacy = sanitizeInput($identifier);
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("
            SELECT * FROM users WHERE is_active = 1
            AND (
                username = ? OR username = ? OR email = ? OR email = ?
            )
            LIMIT 1
        ");
        $stmt->execute([
            $identifier,
            $identifierLegacy,
            $identifier,
            $identifierLegacy,
        ]);
        $user = $stmt->fetch();

        if ($user && ccs_password_verify($password, $user['password'])) {
            if (ccs_password_is_legacy_bcrypt($user['password'])) {
                $upgrade = ccs_password_hash($password);
                $up = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $up->execute([$upgrade, $user['id']]);
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = normalizeUserRole($user['role']);
            $_SESSION['full_name'] = $user['full_name'];

            $gotoAdmin = normalizeUserRole($user['role']) === 'admin';
            header('Location: ' . appUrl($gotoAdmin ? 'admin/dashboard.php' : 'admin/officer_dashboard.php'));
            exit();
        } else {
            $error_message = 'Invalid username or password. Please try again.';
        }
    } catch (Exception $e) {
        $error_message = 'Login failed. Please try again later.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Secure Admin Login Portal for the Dulag Community Complaint System." />
  <title>Admin Login | Dulag Community Complaint System</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #1B4332;
      --accent-color: #40916C;
      --light-bg: #f8f9fa;
      --text-dark: #2d2d2d;
      --error-color: #dc3545;
      --success-bg: #d4edda;
      --success-text: #155724;
      --white: #fff;
    }

    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
      margin: 0;
      padding: 0;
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
      max-width: 420px;
      padding: 2.5rem 2rem;
      animation: fadeIn 0.6s ease-in-out;
    }

    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(30px);}
      to {opacity: 1; transform: translateY(0);}
    }

    .logo-area {
      text-align: center;
      margin-bottom: 1rem;
    }

    .logo-area img {
      width: 60px;
      height: 60px;
    }

    .logo-text {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary-color);
      margin-top: 0.5rem;
    }

    .login-header {
      text-align: center;
      margin-bottom: 2rem;
    }

    .login-header h1 {
      font-size: 1.6rem;
      color: var(--primary-color);
      margin: 0;
    }

    .login-header p {
      font-size: 0.9rem;
      color: #555;
    }

    .error-message {
      background: #f8d7da;
      color: #721c24;
      border-left: 4px solid var(--error-color);
      padding: 0.9rem;
      border-radius: 5px;
      margin-bottom: 1.2rem;
      font-size: 0.95rem;
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }

    .success-message {
      background: var(--success-bg);
      color: var(--success-text);
      border-left: 4px solid var(--accent-color);
      padding: 0.9rem;
      border-radius: 5px;
      margin-bottom: 1.2rem;
      font-size: 0.95rem;
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }

    form .form-group {
      margin-bottom: 1.4rem;
      position: relative;
    }

    label {
      display: block;
      margin-bottom: 0.4rem;
      font-weight: 600;
      color: var(--primary-color);
      font-size: 0.9rem;
    }

    input {
      width: 100%;
      padding: 0.75rem 2.5rem 0.75rem 0.75rem;
      border: 2px solid #e0e0e0;
      border-radius: 6px;
      font-size: 1rem;
      transition: all 0.3s ease;
    }

    input:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 6px rgba(64, 145, 108, 0.3);
    }

    .toggle-password {
      position: absolute;
      right: 0.8rem;
      top: 2.5rem;
      cursor: pointer;
      color: #888;
      font-size: 1.1rem;
      transition: color 0.3s ease;
    }

    .toggle-password:hover {
      color: var(--accent-color);
    }

    .btn {
      width: 100%;
      padding: 0.9rem;
      border: none;
      border-radius: 6px;
      font-size: 1rem;
      font-weight: 600;
      color: var(--white);
      background-color: var(--primary-color);
      transition: background-color 0.3s ease, transform 0.2s ease;
      cursor: pointer;
    }

    .btn:hover {
      background-color: #0f291f;
      transform: translateY(-2px);
    }

    .login-footer {
      text-align: center;
      margin-top: 1.8rem;
    }

    .back-link {
      color: var(--accent-color);
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }

    .back-link:hover {
      color: var(--primary-color);
    }

    footer {
      text-align: center;
      font-size: 0.8rem;
      color: #888;
      margin-top: 2rem;
    }

    @media (max-width: 480px) {
      .login-wrapper {
        margin: 1rem;
        padding: 2rem 1.5rem;
      }
    }
  </style>
</head>
<body>
  <div class="login-wrapper">
    <div class="logo-area">
      <img src="assets/images/DULAG.jpg" alt="Dulag Logo" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">
      <div class="logo-text">Dulag CCS</div>
    </div>

    <div class="login-header">
      <h1>Staff login</h1>
      <p>Secure access to the Community Complaint System dashboard (administrators &amp; officers)</p>
    </div>

    <?php if ($registered_notice): ?>
      <div class="success-message">
        <i class="fa-solid fa-circle-check"></i>
        <span>Registration successful. Sign in with your new username and password.</span>
      </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
      <div class="error-message">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><?php echo htmlspecialchars($error_message); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label for="username">Username or email</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          placeholder="Username or email"
          required
          value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
          autocomplete="username">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          placeholder="Enter your password"
          required>
        <i class="fa-solid fa-eye toggle-password" id="togglePassword"></i>
      </div>

      <button type="submit" class="btn">Login</button>
    </form>

    <div class="login-footer">
      <p style="margin:0 0 0.75rem;">
        <a href="register.php" class="back-link">Create an account</a>
      </p>
      <a href="index.php" class="back-link">← Back to Homepage</a>
    </div>

    <footer>
      © 2025 Municipality of Dulag, Leyte | Community Complaint System
    </footer>
  </div>

  <script>
    const togglePassword = document.querySelector('#togglePassword');
    const passwordInput = document.querySelector('#password');

    togglePassword.addEventListener('click', () => {
      const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
      passwordInput.setAttribute('type', type);
      togglePassword.classList.toggle('fa-eye');
      togglePassword.classList.toggle('fa-eye-slash');
    });
  </script>
</body>
</html>
