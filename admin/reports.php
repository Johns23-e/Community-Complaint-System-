<?php
$ccs_require_admin = true;
$page_title = 'Reports & Analytics';
include 'header.php';

// Get date range for filtering
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get statistics for the date range
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_complaints,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$stats = $stmt->fetch();

// Get complaints by category
$stmt = $pdo->prepare("
    SELECT category, COUNT(*) as count 
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN ? AND ?
    GROUP BY category
");
$stmt->execute([$start_date, $end_date]);
$category_stats = $stmt->fetchAll();

// Get complaints by status over time (last 30 days)
$stmt = $pdo->prepare("
    SELECT 
        DATE(submitted_at) as date,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
    FROM complaints 
    WHERE DATE(submitted_at) BETWEEN DATE_SUB(?, INTERVAL 30 DAY) AND ?
    GROUP BY DATE(submitted_at)
    ORDER BY date
");
$stmt->execute([$end_date, $end_date]);
$trend_data = $stmt->fetchAll();

// Get average resolution time (using updated_at as resolution time for resolved complaints)
$stmt = $pdo->prepare("
    SELECT 
        AVG(TIMESTAMPDIFF(HOUR, submitted_at, updated_at)) as avg_hours
    FROM complaints 
    WHERE status IN ('resolved', 'closed') 
    AND DATE(submitted_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$avg_resolution = $stmt->fetch();
?>

<div class="page-header">
  <div class="header-content">
    <div class="header-title">
      <h1><i class="fas fa-chart-line"></i> Reports & Analytics</h1>
      <p class="header-subtitle">Comprehensive insights into complaint management performance</p>
    </div>
    <div class="header-actions">
      <div class="date-range-indicator">
        <i class="fas fa-calendar-alt"></i>
        <span><?php echo formatDate($start_date); ?> - <?php echo formatDate($end_date); ?></span>
      </div>
      <div class="export-dropdown">
        <button class="btn btn-primary dropdown-toggle" onclick="toggleExportDropdown()">
          <i class="fas fa-download"></i> Export Data
          <i class="fas fa-chevron-down"></i>
        </button>
        <div class="dropdown-menu" id="exportDropdown">
          <a href="#" onclick="exportToExcel()" class="dropdown-item">
            <i class="fas fa-file-excel"></i> Excel Format
          </a>
          <a href="#" onclick="exportToCSV()" class="dropdown-item">
            <i class="fas fa-file-csv"></i> CSV Format
          </a>
          <a href="#" onclick="exportReport()" class="dropdown-item">
            <i class="fas fa-chart-bar"></i> Summary Report
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Date Filter -->
<div class="filter-section">
  <form method="GET" class="date-filter">
    <div class="filter-group">
      <label>Start Date:</label>
      <input type="date" name="start_date" value="<?php echo $start_date; ?>">
    </div>
    <div class="filter-group">
      <label>End Date:</label>
      <input type="date" name="end_date" value="<?php echo $end_date; ?>">
    </div>
    <button type="submit" class="btn btn-primary">Apply Filter</button>
  </form>
</div>

<!-- Summary Cards -->
<div class="stats-grid">
  <div class="stat-card total">
    <div class="stat-icon">
      <i class="fas fa-exclamation-triangle"></i>
    </div>
    <div class="stat-content">
      <div class="stat-number"><?php echo $stats['total_complaints']; ?></div>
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

  <div class="stat-card pending">
    <div class="stat-icon">
      <i class="fas fa-clock"></i>
    </div>
    <div class="stat-content">
      <div class="stat-number"><?php echo $stats['pending']; ?></div>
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

  <div class="stat-card in-progress">
    <div class="stat-icon">
      <i class="fas fa-spinner fa-spin"></i>
    </div>
    <div class="stat-content">
      <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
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

  <div class="stat-card resolved">
    <div class="stat-icon">
      <i class="fas fa-check-circle"></i>
    </div>
    <div class="stat-content">
      <div class="stat-number"><?php echo $stats['resolved']; ?></div>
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

<!-- Charts Section -->
<div class="charts-grid">
  <!-- Status Distribution -->
  <div class="chart-card">
    <h3>Complaints by Status</h3>
    <div class="status-chart">
      <div class="status-item">
        <div class="status-bar pending" style="width: <?php echo $stats['total_complaints'] > 0 ? ($stats['pending'] / $stats['total_complaints']) * 100 : 0; ?>%"></div>
        <span>Pending: <?php echo $stats['pending']; ?></span>
      </div>
      <div class="status-item">
        <div class="status-bar in-progress" style="width: <?php echo $stats['total_complaints'] > 0 ? ($stats['in_progress'] / $stats['total_complaints']) * 100 : 0; ?>%"></div>
        <span>In Progress: <?php echo $stats['in_progress']; ?></span>
      </div>
      <div class="status-item">
        <div class="status-bar resolved" style="width: <?php echo $stats['total_complaints'] > 0 ? ($stats['resolved'] / $stats['total_complaints']) * 100 : 0; ?>%"></div>
        <span>Resolved: <?php echo $stats['resolved']; ?></span>
      </div>
      <div class="status-item">
        <div class="status-bar closed" style="width: <?php echo $stats['total_complaints'] > 0 ? ($stats['closed'] / $stats['total_complaints']) * 100 : 0; ?>%"></div>
        <span>Closed: <?php echo $stats['closed']; ?></span>
      </div>
    </div>
  </div>

  <!-- Category Distribution -->
  <div class="chart-card">
    <h3>Complaints by Category</h3>
    <div class="category-chart">
      <?php foreach ($category_stats as $category): ?>
        <div class="category-item">
          <div class="category-name"><?php echo ucfirst(str_replace('_', ' ', $category['category'])); ?></div>
          <div class="category-bar">
            <div class="category-fill" style="width: <?php echo $stats['total_complaints'] > 0 ? ($category['count'] / $stats['total_complaints']) * 100 : 0; ?>%"></div>
          </div>
          <div class="category-count"><?php echo $category['count']; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Performance Metrics -->
<div class="metrics-section">
  <h3>Performance Metrics</h3>
  <div class="metrics-grid">
    <div class="metric-card">
      <div class="metric-icon">
        <i class="fas fa-clock"></i>
      </div>
      <div class="metric-content">
        <h4><?php echo $avg_resolution['avg_hours'] ? round($avg_resolution['avg_hours']) : 0; ?> hours</h4>
        <p>Average Resolution Time</p>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-icon">
        <i class="fas fa-percentage"></i>
      </div>
      <div class="metric-content">
        <h4><?php echo $stats['total_complaints'] > 0 ? round(($stats['resolved'] / $stats['total_complaints']) * 100) : 0; ?>%</h4>
        <p>Resolution Rate</p>
      </div>
    </div>
  </div>
</div>

<!-- Recent Activity -->
<div class="activity-section">
  <h3>Recent Activity (Last 30 Days)</h3>
  <div class="activity-chart">
    <?php if (empty($trend_data)): ?>
      <div class="empty-state">
        <i class="fas fa-chart-line"></i>
        <p>No data available for the selected period</p>
      </div>
    <?php else: ?>
      <div class="trend-chart">
        <?php foreach ($trend_data as $day): ?>
          <div class="trend-item">
            <div class="trend-date"><?php echo formatDate($day['date'], 'M d'); ?></div>
            <div class="trend-bar">
              <div class="trend-fill" style="height: <?php echo max(10, ($day['total'] / max(array_column($trend_data, 'total'))) * 100); ?>%"></div>
            </div>
            <div class="trend-label"><?php echo $day['total']; ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<style>
.page-header {
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #2d5a3d 100%);
  color: white;
  padding: 2rem;
  border-radius: 15px;
  margin-bottom: 2rem;
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2rem;
}

.header-title h1 {
  font-size: 2.2rem;
  font-weight: 700;
  margin: 0 0 0.5rem 0;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-title h1 i {
  font-size: 2.5rem;
  opacity: 0.9;
}

.header-subtitle {
  font-size: 1.1rem;
  opacity: 0.9;
  margin: 0;
  font-weight: 400;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 1.5rem;
}

.date-range-indicator {
  background: rgba(255,255,255,0.1);
  padding: 0.75rem 1.25rem;
  border-radius: 25px;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.9rem;
  font-weight: 500;
}

.date-range-indicator i {
  opacity: 0.8;
}

.export-dropdown .btn {
  background: rgba(255,255,255,0.15);
  border: 1px solid rgba(255,255,255,0.2);
  color: white;
  padding: 0.75rem 1.5rem;
  border-radius: 25px;
  font-weight: 500;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.export-dropdown .btn:hover {
  background: rgba(255,255,255,0.25);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.filter-section {
  background: var(--white);
  padding: 1.5rem;
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  margin-bottom: 2rem;
}

.date-filter {
  display: flex;
  gap: 1rem;
  align-items: end;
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

.filter-group input {
  padding: 0.5rem;
  border: 2px solid #e0e0e0;
  border-radius: 5px;
  font-size: 0.9rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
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

.stat-card.total {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.stat-card.pending {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

.stat-card.in-progress {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
}

.stat-card.resolved {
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

.stat-number {
  font-size: 2.5rem;
  font-weight: 700;
  margin: 0 0 0.25rem 0;
  color: inherit;
}

.stat-label {
  font-size: 1rem;
  font-weight: 600;
  margin: 0 0 0.5rem 0;
  opacity: 0.9;
  color: inherit;
}

.stat-trend {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  opacity: 0.8;
  color: inherit;
}

.stat-trend i {
  font-size: 0.9rem;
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

.charts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 2rem;
  margin-bottom: 2rem;
}

.chart-card {
  background: var(--white);
  padding: 2rem;
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.chart-card h3 {
  color: var(--bamboo-green);
  margin-bottom: 1.5rem;
  font-size: 1.2rem;
}

.status-chart {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.status-item {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.status-bar {
  height: 20px;
  border-radius: 10px;
  min-width: 50px;
}

.status-bar.pending { background: #ffc107; }
.status-bar.in-progress { background: #17a2b8; }
.status-bar.resolved { background: #28a745; }
.status-bar.closed { background: #6c757d; }

.category-chart {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.category-item {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.category-name {
  min-width: 120px;
  font-weight: 600;
  color: var(--bamboo-green);
}

.category-bar {
  flex: 1;
  height: 20px;
  background: #e0e0e0;
  border-radius: 10px;
  overflow: hidden;
}

.category-fill {
  height: 100%;
  background: var(--bamboo-green);
  transition: width 0.3s ease;
}

.category-count {
  min-width: 30px;
  text-align: center;
  font-weight: bold;
  color: var(--bamboo-green);
}

.metrics-section {
  background: var(--white);
  padding: 2rem;
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  margin-bottom: 2rem;
}

.metrics-section h3 {
  color: var(--bamboo-green);
  margin-bottom: 1.5rem;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
}

.metric-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.5rem;
  background: #f8f9fa;
  border-radius: 10px;
}

.metric-icon {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  background: var(--bamboo-green);
}

.metric-content h4 {
  font-size: 1.5rem;
  font-weight: bold;
  color: var(--bamboo-green);
  margin: 0;
}

.metric-content p {
  color: #666;
  margin: 0;
  font-size: 0.9rem;
}

.activity-section {
  background: var(--white);
  padding: 2rem;
  border-radius: 10px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.activity-section h3 {
  color: var(--bamboo-green);
  margin-bottom: 1.5rem;
}

.trend-chart {
  display: flex;
  align-items: end;
  gap: 0.5rem;
  height: 200px;
  padding: 1rem 0;
}

.trend-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  flex: 1;
}

.trend-date {
  font-size: 0.8rem;
  color: #666;
  writing-mode: vertical-rl;
  text-orientation: mixed;
}

.trend-bar {
  width: 20px;
  height: 100px;
  background: #e0e0e0;
  border-radius: 10px;
  overflow: hidden;
  position: relative;
}

.trend-fill {
  position: absolute;
  bottom: 0;
  width: 100%;
  background: var(--bamboo-green);
  border-radius: 10px;
  transition: height 0.3s ease;
}

.trend-label {
  font-size: 0.8rem;
  font-weight: bold;
  color: var(--bamboo-green);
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

@media (max-width: 768px) {
  .date-filter {
    flex-direction: column;
    align-items: stretch;
  }
  
  .charts-grid {
    grid-template-columns: 1fr;
  }
  
  .trend-chart {
    height: 150px;
  }
  
  .trend-bar {
    width: 15px;
  }
}

/* Export Dropdown Styles */
.export-dropdown {
  position: relative;
  display: inline-block;
}

.dropdown-menu {
  display: none;
  position: absolute;
  top: 100%;
  right: 0;
  background: white;
  border: 1px solid #ddd;
  border-radius: 5px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.1);
  z-index: 1000;
  min-width: 200px;
}

.dropdown-menu.show {
  display: block;
}

.dropdown-item {
  display: block;
  padding: 10px 15px;
  color: #333;
  text-decoration: none;
  border-bottom: 1px solid #f0f0f0;
  transition: background-color 0.2s;
}

.dropdown-item:last-child {
  border-bottom: none;
}

.dropdown-item:hover {
  background-color: #f8f9fa;
  color: #3a5a40;
}

.dropdown-item i {
  margin-right: 8px;
  width: 16px;
}
</style>

<script>
function exportReport() {
  // Simple CSV export functionality
  const data = [
    ['Metric', 'Value'],
    ['Total Complaints', '<?php echo $stats['total_complaints']; ?>'],
    ['Pending', '<?php echo $stats['pending']; ?>'],
    ['In Progress', '<?php echo $stats['in_progress']; ?>'],
    ['Resolved', '<?php echo $stats['resolved']; ?>'],
    ['Closed', '<?php echo $stats['closed']; ?>'],
    ['Average Resolution Time', '<?php echo $avg_resolution['avg_hours'] ? round($avg_resolution['avg_hours']) : 0; ?> hours']
  ];
  
  const csv = data.map(row => row.join(',')).join('\n');
  const blob = new Blob([csv], { type: 'text/csv' });
  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = 'complaint_report_<?php echo date('Y-m-d'); ?>.csv';
  a.click();
  window.URL.revokeObjectURL(url);
}

function exportToExcel() {
  // Redirect to Excel export page
  const startDate = document.querySelector('input[name="start_date"]').value;
  const endDate = document.querySelector('input[name="end_date"]').value;
  
  const url = `export_excel.php?start_date=${startDate}&end_date=${endDate}`;
  window.open(url, '_blank');
}

function exportToCSV() {
  // Redirect to CSV export page
  const startDate = document.querySelector('input[name="start_date"]').value;
  const endDate = document.querySelector('input[name="end_date"]').value;
  
  const url = `export_csv.php?start_date=${startDate}&end_date=${endDate}`;
  window.open(url, '_blank');
}

function toggleExportDropdown() {
  const dropdown = document.getElementById('exportDropdown');
  dropdown.classList.toggle('show');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const dropdown = document.getElementById('exportDropdown');
  const button = document.querySelector('.dropdown-toggle');
  
  if (!button.contains(event.target) && !dropdown.contains(event.target)) {
    dropdown.classList.remove('show');
  }
});
</script>

<?php include 'footer.php'; ?>
