<?php
$ccs_require_admin = true;
$page_title = 'Dashboard';
include 'header.php';

// Get statistics
$stats = getComplaintStats($pdo);

// Get recent complaints
$stmt = $pdo->query("
    SELECT c.*, u.full_name as assigned_officer 
    FROM complaints c 
    LEFT JOIN users u ON c.assigned_officer_id = u.id 
    ORDER BY c.submitted_at DESC 
    LIMIT 10
");
$recent_complaints = $stmt->fetchAll();

// Get recent announcements
$stmt = $pdo->query("
    SELECT a.*, u.full_name as author_name 
    FROM announcements a 
    LEFT JOIN users u ON a.author_id = u.id 
    WHERE a.is_published = 1 
    ORDER BY a.created_at DESC 
    LIMIT 5
");
$recent_announcements = $stmt->fetchAll();
?>

<div class="dashboard-grid">
  <!-- Statistics Cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <div class="stat-content">
        <div class="stat-number"><?php echo $stats['total']; ?></div>
        <div class="stat-label">Total Complaints</div>
        <div class="stat-trend">
          <i class="fas fa-arrow-up"></i>
          <span>This Month</span>
        </div>
      </div>
      <div class="stat-decoration">
        <div class="decoration-circle"></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-clock"></i>
      </div>
      <div class="stat-content">
        <div class="stat-number"><?php echo $stats['by_status']['pending'] ?? 0; ?></div>
        <div class="stat-label">Pending</div>
        <div class="stat-trend">
          <i class="fas fa-exclamation-circle"></i>
          <span>Requires Attention</span>
        </div>
      </div>
      <div class="stat-decoration">
        <div class="decoration-circle"></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-spinner fa-spin"></i>
      </div>
      <div class="stat-content">
        <div class="stat-number"><?php echo $stats['by_status']['in_progress'] ?? 0; ?></div>
        <div class="stat-label">In Progress</div>
        <div class="stat-trend">
          <i class="fas fa-cog"></i>
          <span>Being Processed</span>
        </div>
      </div>
      <div class="stat-decoration">
        <div class="decoration-circle"></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-check-circle"></i>
      </div>
      <div class="stat-content">
        <div class="stat-number"><?php echo $stats['by_status']['resolved'] ?? 0; ?></div>
        <div class="stat-label">Resolved</div>
        <div class="stat-trend">
          <i class="fas fa-thumbs-up"></i>
          <span>Successfully Handled</span>
        </div>
      </div>
      <div class="stat-decoration">
        <div class="decoration-circle"></div>
      </div>
    </div>
  </div>

  <!-- Recent Complaints -->
  <div class="dashboard-section">
    <div class="section-header">
      <h2>Recent Complaints</h2>
      <a href="complaints.php" class="btn btn-primary">View All</a>
    </div>

    <?php if (empty($recent_complaints)): ?>
      <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <p>No complaints yet</p>
      </div>
    <?php else: ?>
      <div class="table-container">
        <table class="data-table">
          <thead>
            <tr>
              <th>Complaint Number</th>
              <th>Subject</th>
              <th>Status</th>
              <th>Date Submitted</th>
              <th>Assigned Officer</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_complaints as $complaint): ?>
              <tr>
                <td><?php echo htmlspecialchars($complaint['complaint_number']); ?></td>
                <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                <td>
                  <span class="status-badge <?php echo getStatusBadge($complaint['status']); ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $complaint['status'])); ?>
                  </span>
                </td>
                <td><?php echo formatDate($complaint['submitted_at']); ?></td>
                <td><?php echo $complaint['assigned_officer'] ? 'Assigned to: ' . htmlspecialchars($complaint['assigned_officer']) : 'Unassigned'; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Recent Announcements -->
  <div class="dashboard-section">
    <div class="section-header">
      <h2>Recent Announcements</h2>
      <a href="announcements.php" class="btn btn-primary">Manage</a>
    </div>
    
    <div class="announcements-list">
      <?php if (empty($recent_announcements)): ?>
        <div class="empty-state">
          <i class="fas fa-bullhorn"></i>
          <p>No announcements yet</p>
        </div>
      <?php else: ?>
        <?php foreach ($recent_announcements as $announcement): ?>
          <div class="announcement-item">
            <div class="announcement-header">
              <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
              <?php if ($announcement['priority'] === 'high'): ?>
                <span class="priority-badge">High Priority</span>
              <?php endif; ?>
            </div>
            <p class="announcement-meta">
              By <?php echo htmlspecialchars($announcement['author_name']); ?> •
              <?php echo formatDate($announcement['created_at']); ?>
            </p>
            <div class="announcement-decoration"></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Emergency Contacts Section -->
  <div class="dashboard-section">
    <div class="section-header">
      <h2>Emergency Contact Numbers</h2>
    </div>

    <div class="emergency-list">
      <div class="emergency-item">
        <h4>RHU Dulag</h4>
        <p><i class="fas fa-phone"></i> 0921-123-4567</p>
      </div>

      <div class="emergency-item">
        <h4>Dulag Police Station</h4>
        <p><i class="fas fa-phone"></i> 0908-765-4321</p>
      </div>

      <div class="emergency-item">
        <h4>Bureau of Fire Protection (BFP) Dulag</h4>
        <p><i class="fas fa-phone"></i> 0917-555-7890</p>
      </div>

      <div class="emergency-item">
        <h4>Municipality of Dulag - Disaster Response</h4>
        <p><i class="fas fa-phone"></i> 0956-987-1234</p>
      </div>
    </div>
  </div>

<style>
.dashboard-grid {
  display: grid;
  gap: 2rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
}

.stat-card {
  background: var(--white);
  padding: 2rem;
  border-radius: 15px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  display: flex;
  align-items: center;
  gap: 1.5rem;
  position: relative;
  overflow: hidden;
  transition: all 0.3s ease;
  border: 1px solid rgba(0,0,0,0.05);
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stat-card:nth-child(1) {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.stat-card:nth-child(2) {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

.stat-card:nth-child(3) {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
}

.stat-card:nth-child(4) {
  background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
  color: white;
}

.stat-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.8rem;
  color: white;
  background: rgba(255,255,255,0.2);
  backdrop-filter: blur(10px);
  border: 2px solid rgba(255,255,255,0.3);
  position: relative;
  z-index: 2;
}

.stat-content {
  flex: 1;
  position: relative;
  z-index: 2;
}

.stat-content h3 {
  font-size: 2.5rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: inherit;
}

.stat-content p {
  font-size: 1rem;
  font-weight: 600;
  margin: 0 0 0.5rem 0;
  opacity: 0.9;
  color: inherit;
}

.stat-decoration {
  position: absolute;
  top: -20px;
  right: -20px;
  width: 80px;
  height: 80px;
  opacity: 0.1;
}

.decoration-circle {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: currentColor;
}

.dashboard-section {
  background: var(--white);
  border-radius: 10px;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  overflow: hidden;
  margin-bottom: 1rem; /* Added margin */
}

.section-header {
  padding: 2rem; /* Increased padding */
  border-bottom: 1px solid #e0e0e0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.section-header h2 {
  color: var(--bamboo-green);
  margin: 0;
  font-size: 1.8rem; /* Increased font size */
}

.announcements-list {
  max-height: 400px;
  overflow-y: auto;
  padding: 1rem;
}

.complaint-item, .announcement-item {
  padding: 1.5rem;
  border-bottom: 1px solid #f0f0f0;
  transition: all 0.3s ease;
  border-radius: 10px;
  margin-bottom: 0.5rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
  position: relative;
  overflow: hidden;
}

.complaint-item:hover, .announcement-item:hover {
  background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
  transform: translateX(5px);
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.complaint-item:hover {
  background-color: #f8f9fa;
  transform: scale(1.02);
}

.complaint-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem; /* Increased margin */
}

.complaint-number {
  font-weight: bold;
  color: var(--bamboo-green);
}

.status-badge {
  padding: 0.5rem 1.5rem; /* Increased padding */
  border-radius: 15px;
  font-size: 1rem; /* Increased font size */
  font-weight: bold;
}

.badge-warning { background: #fff3cd; color: #856404; }
.badge-info { background: #d1ecf1; color: #0c5460; }
.badge-success { background: #d4edda; color: #155724; }
.badge-primary { background: #cce5ff; color: #004085; }
.badge-secondary { background: #e2e3e5; color: #383d41; }

.complaint-item h4 {
  margin: 1rem 0; /* Increased margin */
  color: #333;
  font-size: 1.2rem; /* Increased font size */
}

.complaint-meta {
  color: #666;
  font-size: 1.1rem; /* Increased font size */
  margin: 0;
}

.announcement-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.announcement-item h4 {
  margin: 0;
  color: #2c3e50;
  font-size: 1.3rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.announcement-item h4::before {
  content: '';
  width: 4px;
  height: 20px;
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #27ae60 100%);
  border-radius: 2px;
}

.priority-badge {
  background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: bold;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3); }
  50% { box-shadow: 0 2px 8px rgba(231, 76, 60, 0.6); }
  100% { box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3); }
}

.announcement-meta {
  color: #7f8c8d;
  font-size: 0.95rem;
  margin: 0.5rem 0 0 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.announcement-meta::before {
  content: '📅';
  font-size: 0.9rem;
}

.announcement-decoration {
  position: absolute;
  top: -10px;
  right: -10px;
  width: 40px;
  height: 40px;
  opacity: 0.1;
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #27ae60 100%);
  border-radius: 50%;
}

.empty-state {
  text-align: center;
  padding: 5rem 2rem; /* Increased padding */
  color: #666;
}

.empty-state i {
  font-size: 3rem;
  margin-bottom: 1rem;
  opacity: 0.5;
}

@media (max-width: 980px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
  }

  .stat-card {
    padding: 1.5rem;
    gap: 1rem;
  }

  .stat-icon {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
  }

  .stat-content h3 {
    font-size: 2rem;
  }

  .stat-content p {
    font-size: 0.9rem;
  }

  .section-header {
    padding: 1.5rem;
  }

  .section-header h2 {
    font-size: 1.6rem;
  }

  .emergency-list {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    padding: 1.5rem;
  }

  .emergency-item {
    padding: 1.5rem;
  }

  .emergency-item h4 {
    font-size: 1rem;
  }

  .emergency-item p {
    font-size: 1rem;
  }
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
    gap: 1rem;
  }

  .stat-card {
    padding: 1.25rem;
    gap: 0.75rem;
  }

  .stat-icon {
    width: 45px;
    height: 45px;
    font-size: 1.3rem;
  }

  .stat-content h3 {
    font-size: 1.8rem;
  }

  .stat-content p {
    font-size: 0.85rem;
  }

  .section-header {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
    padding: 1.25rem;
  }

  .section-header h2 {
    font-size: 1.4rem;
  }

  .btn {
    padding: 0.75rem 1.5rem;
    font-size: 0.9rem;
  }

  .table-container {
    overflow-x: auto;
  }

  .data-table {
    min-width: 600px;
  }

  .data-table th,
  .data-table td {
    padding: 0.75rem;
    font-size: 0.9rem;
  }

  .announcements-list {
    padding: 0.75rem;
  }

  .announcement-item {
    padding: 1rem;
  }

  .announcement-item h4 {
    font-size: 1.1rem;
  }

  .announcement-meta {
    font-size: 0.9rem;
  }

  .emergency-list {
    grid-template-columns: 1fr;
    gap: 1rem;
    padding: 1.25rem;
  }

  .emergency-item {
    padding: 1.25rem;
  }

  .emergency-item h4 {
    font-size: 1rem;
  }

  .emergency-item p {
    font-size: 1rem;
  }
}

@media (max-width: 560px) {
  .dashboard-grid {
    gap: 1.5rem;
  }

  .stat-card {
    padding: 1rem;
    gap: 0.5rem;
  }

  .stat-icon {
    width: 40px;
    height: 40px;
    font-size: 1.2rem;
  }

  .stat-content h3 {
    font-size: 1.6rem;
  }

  .stat-content p {
    font-size: 0.8rem;
  }

  .section-header {
    padding: 1rem;
  }

  .section-header h2 {
    font-size: 1.3rem;
  }

  .btn {
    padding: 0.7rem 1.2rem;
    font-size: 0.85rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.6rem;
    font-size: 0.85rem;
  }

  .announcement-item {
    padding: 0.75rem;
  }

  .announcement-item h4 {
    font-size: 1rem;
  }

  .announcement-meta {
    font-size: 0.85rem;
  }

  .emergency-list {
    padding: 1rem;
  }

  .emergency-item {
    padding: 1rem;
  }

  .emergency-item h4 {
    font-size: 0.95rem;
  }

  .emergency-item p {
    font-size: 0.95rem;
  }
}

@media (max-width: 480px) {
  .stat-card {
    padding: 0.75rem;
    gap: 0.4rem;
  }

  .stat-icon {
    width: 35px;
    height: 35px;
    font-size: 1.1rem;
  }

  .stat-content h3 {
    font-size: 1.4rem;
  }

  .stat-content p {
    font-size: 0.75rem;
  }

  .section-header {
    padding: 0.75rem;
  }

  .section-header h2 {
    font-size: 1.2rem;
  }

  .btn {
    padding: 0.6rem 1rem;
    font-size: 0.8rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem;
    font-size: 0.8rem;
  }

  .announcement-item {
    padding: 0.6rem;
  }

  .announcement-item h4 {
    font-size: 0.95rem;
  }

  .announcement-meta {
    font-size: 0.8rem;
  }

  .empty-state {
    padding: 3rem 1rem;
  }

  .empty-state i {
    font-size: 2.5rem;
  }

  .emergency-list {
    padding: 0.75rem;
  }

  .emergency-item {
    padding: 0.75rem;
  }

  .emergency-item h4 {
    font-size: 0.9rem;
  }

  .emergency-item p {
    font-size: 0.9rem;
  }
}

@media (max-width: 360px) {
  .dashboard-grid {
    gap: 1rem;
  }

  .stat-card {
    padding: 0.6rem;
    gap: 0.3rem;
  }

  .stat-icon {
    width: 30px;
    height: 30px;
    font-size: 1rem;
  }

  .stat-content h3 {
    font-size: 1.2rem;
  }

  .stat-content p {
    font-size: 0.7rem;
  }

  .section-header {
    padding: 0.6rem;
  }

  .section-header h2 {
    font-size: 1.1rem;
  }

  .btn {
    padding: 0.5rem 0.8rem;
    font-size: 0.75rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.4rem;
    font-size: 0.75rem;
  }

  .announcement-item {
    padding: 0.5rem;
  }

  .announcement-item h4 {
    font-size: 0.9rem;
  }

  .announcement-meta {
    font-size: 0.75rem;
  }

  .empty-state {
    padding: 2rem 0.75rem;
  }

  .empty-state i {
    font-size: 2rem;
  }

  .emergency-list {
    padding: 0.6rem;
  }

  .emergency-item {
    padding: 0.6rem;
  }

  .emergency-item h4 {
    font-size: 0.85rem;
  }

  .emergency-item p {
    font-size: 0.85rem;
  }
}

.emergency-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem; /* Increased gap */
  padding: 2rem; /* Increased padding */
}

.emergency-item {
  background: #f8f9fa;
  border-radius: 8px;
  padding: 2rem; /* Increased padding */
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: background-color 0.3s ease, transform 0.3s ease;
}

.emergency-item:hover {
  background-color: #e9f5ee;
  transform: scale(1.02);
}

.emergency-item h4 {
  margin: 0;
  color: var(--bamboo-green);
  font-weight: bold;
}

.emergency-item p {
  margin: 0.75rem 0 0; /* Increased margin */
  color: #333;
  font-size: 1.1rem; /* Increased font size */
}

.emergency-item i {
  color: var(--bamboo-green);
  margin-right: 10px; /* Increased margin */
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
</style>

<?php include 'footer.php'; ?>
