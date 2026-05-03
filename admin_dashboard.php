<?php include 'includes/admin_header.php'; ?>

<div class="admin-container">

  <!-- Sidebar -->
  <aside class="sidebar">
    <h2 class="sidebar-title">Admin Panel</h2>
    <ul class="sidebar-menu">
      <li><a href="admin_dashboard.php" class="active">🏠 Dashboard</a></li>
      <li><a href="manage_complaints.php">📋 Manage Complaints</a></li>
      <li><a href="manage_users.php">👥 Users</a></li>
      <li><a href="announcements.php">📢 Announcements</a></li>
      <li><a href="reports.php">📊 Reports</a></li>
      <li><a href="logout.php" class="logout">🚪 Logout</a></li>
    </ul>
  </aside>

  <!-- Main Content -->
  <main class="main-content">

    <!-- Top Bar -->
    <div class="topbar">
      <h1>Welcome, Admin!</h1>
      <span class="topbar-date"><?php echo date("F j, Y"); ?></span>
    </div>

    <!-- Dashboard Cards -->
    <section class="dashboard-cards">
      <div class="card stat">
        <h3>Total Complaints</h3>
        <p class="number">124</p>
      </div>
      <div class="card stat">
        <h3>Pending Cases</h3>
        <p class="number">32</p>
      </div>
      <div class="card stat">
        <h3>Resolved</h3>
        <p class="number">92</p>
      </div>
      <div class="card stat">
        <h3>Registered Users</h3>
        <p class="number">210</p>
      </div>
    </section>

    <!-- Recent Complaints Table -->
    <section class="table-section">
      <h2>Recent Complaints</h2>
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Complainant</th>
            <th>Category</th>
            <th>Status</th>
            <th>Date Filed</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>00124</td>
            <td>Maria Cruz</td>
            <td>Garbage Collection</td>
            <td><span class="status pending">Pending</span></td>
            <td>Oct 17, 2025</td>
          </tr>
          <tr>
            <td>00123</td>
            <td>Juan Dela Cruz</td>
            <td>Street Light</td>
            <td><span class="status resolved">Resolved</span></td>
            <td>Oct 16, 2025</td>
          </tr>
          <tr>
            <td>00122</td>
            <td>Ana Reyes</td>
            <td>Road Damage</td>
            <td><span class="status ongoing">Ongoing</span></td>
            <td>Oct 15, 2025</td>
          </tr>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include 'includes/footer.php'; ?>
