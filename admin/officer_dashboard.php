<?php
/**
 * Validate session and load user BEFORE header sends HTML (redirects must run first).
 */
$ccs_officer_only = true;
$page_title = 'My Dashboard';
$ccs_extra_stylesheets = ['assets/css/officer-dashboard.css'];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}
if (isAdmin()) {
    header('Location: dashboard.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$userRow = getUserById($pdo, $userId);
if (!$userRow) {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    header('Location: ../login.php');
    exit();
}

$od_fn = trim((string) ($userRow['full_name'] ?? ''));
$od_parts = array_values(array_filter(preg_split('/\s+/', $od_fn)));
if (count($od_parts) >= 2) {
    $od_initials = strtoupper(substr($od_parts[0], 0, 1) . substr($od_parts[count($od_parts) - 1], 0, 1));
} else {
    $od_clean = preg_replace('/[^a-zA-Z]/', '', $od_fn);
    if (strlen($od_clean) >= 2) {
        $od_initials = strtoupper(substr($od_clean, 0, 2));
    } elseif (strlen($od_clean) === 1) {
        $od_initials = strtoupper(str_repeat(substr($od_clean, 0, 1), 2));
    } else {
        $od_initials = 'U';
    }
}

include 'header.php';

$stmt = $pdo->prepare('SELECT COUNT(*) FROM complaints WHERE assigned_officer_id = ?');
$stmt->execute([$userId]);
$total_assigned = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT status, COUNT(*) AS cnt FROM complaints
    WHERE assigned_officer_id = ?
    GROUP BY status
");
$stmt->execute([$userId]);
$by_status = [];
foreach ($stmt->fetchAll() as $row) {
    $by_status[$row['status']] = (int) $row['cnt'];
}

$pending = ($by_status['pending'] ?? 0) + ($by_status['in_progress'] ?? 0) + ($by_status['under_review'] ?? 0);
$resolved = ($by_status['resolved'] ?? 0) + ($by_status['closed'] ?? 0);

$stmt = $pdo->prepare("
    SELECT c.*, u.full_name AS assigned_officer
    FROM complaints c
    LEFT JOIN users u ON c.assigned_officer_id = u.id
    WHERE c.assigned_officer_id = ?
    ORDER BY c.submitted_at DESC
    LIMIT 12
");
$stmt->execute([$userId]);
$my_complaints = $stmt->fetchAll();

try {
    $stmt = $pdo->prepare("
        SELECT a.title, a.priority, a.created_at, COALESCE(u.full_name, 'Staff') AS author_name
        FROM announcements a
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.is_published = 1
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $announcements_preview = $stmt->fetchAll();
} catch (Exception $e) {
    $announcements_preview = [];
}
?>

<div class="od-page">
<?php if (!empty($_SESSION['success_message'])): ?>
  <div class="od-success" role="status">
    <i class="fas fa-circle-check" aria-hidden="true"></i>
    <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
  </div>
<?php endif; ?>

<section class="od-hero" aria-labelledby="od-welcome-title">
  <div class="od-avatar" aria-hidden="true"><?php echo htmlspecialchars($od_initials); ?></div>
  <div class="od-hero-body">
    <h1 id="od-welcome-title">Good <?php
      $od_h = (int) date('G');
echo $od_h < 12 ? 'morning' : ($od_h < 18 ? 'afternoon' : 'evening');
    ?>, <?php echo htmlspecialchars($userRow['full_name'] ?? $_SESSION['full_name']); ?></h1>
    <ul class="od-hero-meta">
      <li><i class="fas fa-user"></i><strong><?php echo htmlspecialchars($userRow['username'] ?? ''); ?></strong></li>
      <li><i class="fas fa-envelope"></i><span><?php echo htmlspecialchars($userRow['email'] ?? ''); ?></span></li>
      <?php if (!empty($userRow['department'])): ?>
        <li><i class="fas fa-building"></i><span><?php echo htmlspecialchars($userRow['department']); ?></span></li>
      <?php endif; ?>
      <?php if (!empty($userRow['phone'])): ?>
        <li><i class="fas fa-phone"></i><span><?php echo htmlspecialchars($userRow['phone']); ?></span></li>
      <?php endif; ?>
    </ul>
    <p class="od-hero-muted">
      Your workspace lists cases assigned to you, citizen chat tied to complaints, and quick links below. Ask an administrator to assign complaints if your queue is empty.
    </p>
  </div>
  <div class="od-hero-aside">
    <span class="od-badge"><i class="fas fa-shield-halved" style="font-size:0.7rem;"></i> Officer</span>
    <?php if (!empty($userRow['created_at'])): ?>
      <p class="od-member-since">Member since <?php echo formatDate($userRow['created_at']); ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="od-stats" aria-label="Assignment summary">
  <article class="od-stat">
    <div class="od-stat-icon od-stat-icon--total" aria-hidden="true"><i class="fas fa-clipboard-list"></i></div>
    <div>
      <div class="od-stat-value"><?php echo (int) $total_assigned; ?></div>
      <div class="od-stat-label">Assigned to you</div>
    </div>
  </article>
  <article class="od-stat">
    <div class="od-stat-icon od-stat-icon--pending" aria-hidden="true"><i class="fas fa-hourglass-half"></i></div>
    <div>
      <div class="od-stat-value"><?php echo (int) $pending; ?></div>
      <div class="od-stat-label">Needs action</div>
    </div>
  </article>
  <article class="od-stat">
    <div class="od-stat-icon od-stat-icon--done" aria-hidden="true"><i class="fas fa-circle-check"></i></div>
    <div>
      <div class="od-stat-value"><?php echo (int) $resolved; ?></div>
      <div class="od-stat-label">Resolved &amp; closed</div>
    </div>
  </article>
</section>

<section class="od-section" aria-labelledby="od-actions-title">
  <div class="od-section-head">
    <h2 id="od-actions-title"><i class="fas fa-bolt"></i> Quick actions</h2>
  </div>
  <div class="od-actions">
    <a class="od-action" href="complaints.php">
      <span class="od-action-icon"><i class="fas fa-list-check"></i></span>
      <span class="od-action-body">
        <strong>My complaint queue</strong>
        <span>Filter, update status, and add proof for assigned reports.</span>
      </span>
    </a>
    <a class="od-action" href="chat.php">
      <span class="od-action-icon"><i class="fas fa-comments"></i></span>
      <span class="od-action-body">
        <strong>Citizen chat</strong>
        <span>Reply to complainants by complaint thread.</span>
      </span>
    </a>
    <a class="od-action" href="settings.php">
      <span class="od-action-icon"><i class="fas fa-sliders"></i></span>
      <span class="od-action-body">
        <strong>Profile &amp; password</strong>
        <span>Update your contact info and secure your account.</span>
      </span>
    </a>
    <a class="od-action" href="../announcements.php">
      <span class="od-action-icon"><i class="fas fa-bullhorn"></i></span>
      <span class="od-action-body">
        <strong>Announcements</strong>
        <span>Read municipal updates published for the public.</span>
      </span>
    </a>
  </div>
</section>

<section class="od-section od-panel" aria-labelledby="od-complaints-title">
  <div class="od-section-head">
    <h2 id="od-complaints-title">Assigned complaints</h2>
    <a href="complaints.php" class="od-link-more">View all <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i></a>
  </div>
  <div class="od-panel-inner">
    <?php if (empty($my_complaints)): ?>
      <div class="od-empty">
        <i class="fas fa-inbox"></i>
        <p>No cases assigned yet</p>
        <small>Your queue will fill when an administrator assigns complaints to your account. You can still prepare your profile and read announcements.</small>
      </div>
    <?php else: ?>
      <div class="od-table-wrap">
        <table class="od-table">
          <thead>
            <tr>
              <th scope="col">Number</th>
              <th scope="col">Subject</th>
              <th scope="col">Status</th>
              <th scope="col">Submitted</th>
              <th scope="col"><span class="sr-only">Open</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($my_complaints as $c): ?>
              <tr>
                <td class="od-num" data-label="#"><?php echo htmlspecialchars($c['complaint_number']); ?></td>
                <td class="od-subject" data-label="Subject"><?php echo htmlspecialchars($c['subject']); ?></td>
                <td data-label="Status">
                  <span class="status-badge <?php echo htmlspecialchars(getStatusBadge($c['status'])); ?>">
                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $c['status']))); ?>
                  </span>
                </td>
                <td data-label="Submitted"><?php echo htmlspecialchars(formatDate($c['submitted_at'])); ?></td>
                <td data-label="Action">
                  <a href="complaint_details.php?id=<?php echo (int) $c['id']; ?>" class="od-btn-outline">Open <i class="fas fa-arrow-right" style="font-size:0.65rem;"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="od-section od-panel" aria-labelledby="od-announcements-title">
  <div class="od-section-head">
    <h2 id="od-announcements-title">Latest announcements</h2>
    <a href="../announcements.php" class="od-link-more">See all <i class="fas fa-arrow-right" style="font-size:0.75rem;"></i></a>
  </div>
  <div class="od-panel-inner">
    <?php if (empty($announcements_preview)): ?>
      <div class="od-empty">
        <i class="fas fa-bullhorn"></i>
        <p>No announcements yet</p>
        <small>Published updates from your team will appear here.</small>
      </div>
    <?php else: ?>
      <div class="od-announcements">
        <?php foreach ($announcements_preview as $ann): ?>
          <article class="od-ann">
            <div class="od-ann-title">
              <span><?php echo htmlspecialchars($ann['title']); ?></span>
              <?php if (($ann['priority'] ?? '') === 'high'): ?>
                <span class="od-prio">Priority</span>
              <?php endif; ?>
            </div>
            <p class="od-ann-meta">
              <?php echo htmlspecialchars($ann['author_name']); ?> · <?php echo htmlspecialchars(formatDate($ann['created_at'])); ?>
            </p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
</div><!-- .od-page -->

<style>
.sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0; }
</style>

<?php include 'footer.php'; ?>
