<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($pdo)) {
    require_once __DIR__ . '/../includes/db_connect.php';
}
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

if (!empty($ccs_require_admin) && $ccs_require_admin === true && !isAdmin()) {
    header('Location: officer_dashboard.php');
    exit();
}

if (!empty($ccs_officer_only) && $ccs_officer_only === true && isAdmin()) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Admin Dashboard - Community Complaint System</title>
  <link rel="stylesheet" href="../assets/css/style.css" />
  <link rel="stylesheet" href="assets/css/admin.css" />
  <?php if (!empty($ccs_extra_stylesheets) && is_array($ccs_extra_stylesheets)): ?>
    <?php foreach ($ccs_extra_stylesheets as $_ccs_css): ?>
      <link rel="stylesheet" href="<?php echo htmlspecialchars($_ccs_css); ?>" />
    <?php endforeach; ?>
  <?php endif; ?>
  <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@700&family=Open+Sans&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="admin-body">
  <div class="admin-container">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
      <div class="sidebar-header">
        <div class="logo">🌿 Dulag CCS</div>
        <div class="admin-info">
          <span class="admin-name"><?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Admin'; ?></span>
          <span class="admin-role"><?php echo isset($_SESSION['user_role']) ? ucfirst(htmlspecialchars($_SESSION['user_role'])) : 'User'; ?></span>
        </div>
      </div>
      
      <nav class="sidebar-nav">
        <?php if (isAdmin()): ?>
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
          <i class="fas fa-tachometer-alt"></i>
          <span>Admin dashboard</span>
        </a>
        <?php else: ?>
        <a href="officer_dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'officer_dashboard.php' ? 'active' : ''; ?>">
          <i class="fas fa-user-circle"></i>
          <span>My dashboard</span>
        </a>
        <?php endif; ?>
        <a href="complaints.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'complaints.php' ? 'active' : ''; ?>">
          <i class="fas fa-exclamation-triangle"></i>
          <span><?php echo isAdmin() ? 'Complaints' : 'My complaints'; ?></span>
        </a>
        <a href="chat.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'chat.php' ? 'active' : ''; ?>">
          <i class="fas fa-comments"></i>
          <span>Chat Box</span>
        </a>
        <?php if (isAdmin()): ?>
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
          <i class="fas fa-users"></i>
          <span>Users</span>
        </a>
        <a href="announcements.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : ''; ?>">
          <i class="fas fa-bullhorn"></i>
          <span>Announcements</span>
        </a>
        <a href="reports.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
          <i class="fas fa-chart-bar"></i>
          <span>Reports</span>
        </a>
        <?php else: ?>
        <a href="../announcements.php" class="nav-item">
          <i class="fas fa-bullhorn"></i>
          <span>Public announcements</span>
        </a>
        <?php endif; ?>
        <a href="settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
          <i class="fas fa-cog"></i>
          <span>My profile &amp; password</span>
        </a>
      </nav>
      
      <div class="sidebar-footer">
        <a href="../index.php" class="nav-item">
          <i class="fas fa-home"></i>
          <span>Public Site</span>
        </a>
        <a href="../logout.php" class="nav-item logout">
          <i class="fas fa-sign-out-alt"></i>
          <span>Logout</span>
        </a>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
      <header class="admin-topbar">
        <div class="topbar-left">
          <button class="sidebar-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
          </button>
          <h1 class="page-title"><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
        </div>
        <div class="topbar-right">
          <div class="user-menu">
            <span class="user-greeting">Welcome, <?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Guest'; ?></span>
          </div>
        </div>
      </header>

      <div class="admin-content">
