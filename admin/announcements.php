<?php
$ccs_require_admin = true;
$page_title = 'Announcements Management';
include 'header.php';

// Debug: Check if we have the required session variables
if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-error'>Error: User not logged in. Please login first.</div>";
    exit();
}

$announcementUploadDir = __DIR__ . '/../assets/uploads/announcements';
$announcementPublicDir = 'assets/uploads/announcements';
$maxAnnouncementImages = 5;

function normalizeUploadedFiles($fileInput) {
    $normalized = [];

    if (empty($fileInput) || !isset($fileInput['name']) || !is_array($fileInput['name'])) {
        return $normalized;
    }

    foreach ($fileInput['name'] as $index => $name) {
        $error = $fileInput['error'][$index] ?? UPLOAD_ERR_OK;

        if ($error === UPLOAD_ERR_NO_FILE || empty($name)) {
            continue;
        }

        $normalized[] = [
            'name' => $name,
            'type' => $fileInput['type'][$index] ?? null,
            'tmp_name' => $fileInput['tmp_name'][$index] ?? null,
            'error' => $error,
            'size' => $fileInput['size'][$index] ?? null,
        ];
    }

    return $normalized;
}

function getPhysicalPathFromPublic($relativePath) {
    $baseDir = realpath(__DIR__ . '/..');

    if ($baseDir === false) {
        $baseDir = dirname(__DIR__);
    }

    $normalizedRelative = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relativePath, '/'));
    return $baseDir . DIRECTORY_SEPARATOR . $normalizedRelative;
}

// Handle announcement actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $newUploadPaths = [];
    $filesToDeleteAfterSuccess = [];
    $operationSuccessful = false;

    try {
        if ($action === 'add_announcement') {
            $title = sanitizeInput($_POST['title'] ?? '');
            $content = sanitizeInput($_POST['content'] ?? '');
            $priority = sanitizeInput($_POST['priority'] ?? 'normal');
            $is_published = isset($_POST['is_published']) ? 1 : 0;

            if (empty($title) || empty($content)) {
                throw new Exception('Title and content are required.');
            }

            $uploadedImages = normalizeUploadedFiles($_FILES['images'] ?? []);

            if (count($uploadedImages) > $maxAnnouncementImages) {
                throw new Exception("You can upload up to {$maxAnnouncementImages} photos per announcement.");
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO announcements (title, content, author_id, priority, is_published)
                VALUES (?, ?, ?, ?, ?)
            ");

            $result = $stmt->execute([$title, $content, $_SESSION['user_id'], $priority, $is_published]);

            if (!$result) {
                throw new Exception('Failed to add announcement.');
            }

            $announcementId = $pdo->lastInsertId();

            if (!empty($uploadedImages)) {
                $imageInsertStmt = $pdo->prepare("
                    INSERT INTO announcement_images (announcement_id, file_name, file_path)
                    VALUES (?, ?, ?)
                ");

                foreach ($uploadedImages as $file) {
                    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        throw new Exception('One or more photos could not be uploaded. Please try again.');
                    }

                    $uploadResult = uploadFile($file, $announcementUploadDir, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                    if (!$uploadResult['success']) {
                        throw new Exception('Image upload failed: ' . $uploadResult['message']);
                    }

                    $publicPath = $announcementPublicDir . '/' . $uploadResult['file_name'];
                    $imageInsertStmt->execute([$announcementId, $uploadResult['file_name'], $publicPath]);
                    $newUploadPaths[] = getPhysicalPathFromPublic($publicPath);
                }
            }

            $pdo->commit();
            $operationSuccessful = true;
            $_SESSION['success_message'] = 'Announcement added successfully.';

        } elseif ($action === 'update_announcement') {
            $id = (int)($_POST['announcement_id'] ?? 0);
            $title = sanitizeInput($_POST['title'] ?? '');
            $content = sanitizeInput($_POST['content'] ?? '');
            $priority = sanitizeInput($_POST['priority'] ?? 'normal');
            $is_published = isset($_POST['is_published']) ? 1 : 0;

            if ($id <= 0) {
                throw new Exception('Invalid announcement ID.');
            }

            if (empty($title) || empty($content)) {
                throw new Exception('Title and content are required.');
            }

            $uploadedImages = normalizeUploadedFiles($_FILES['images'] ?? []);
            $imagesToRemove = isset($_POST['remove_images']) ? (array)$_POST['remove_images'] : [];

            $existingStmt = $pdo->prepare("
                SELECT id, file_path FROM announcement_images WHERE announcement_id = ?
            ");
            $existingStmt->execute([$id]);
            $existingImages = $existingStmt->fetchAll(PDO::FETCH_ASSOC);

            $existingMap = [];
            foreach ($existingImages as $image) {
                $existingMap[(int)$image['id']] = $image;
            }

            $validRemoveIds = [];
            foreach ($imagesToRemove as $imageId) {
                if (is_numeric($imageId)) {
                    $intId = (int)$imageId;
                    if (isset($existingMap[$intId])) {
                        $validRemoveIds[] = $intId;
                    }
                }
            }

            $currentCount = max(0, count($existingImages) - count($validRemoveIds));

            if (($currentCount + count($uploadedImages)) > $maxAnnouncementImages) {
                throw new Exception("You can upload up to {$maxAnnouncementImages} photos per announcement.");
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE announcements 
                SET title = ?, content = ?, priority = ?, is_published = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");

            $result = $stmt->execute([$title, $content, $priority, $is_published, $id]);

            if (!$result) {
                throw new Exception('Failed to update announcement.');
            }

            if (!empty($validRemoveIds)) {
                $deleteStmt = $pdo->prepare("
                    DELETE FROM announcement_images WHERE id = ? AND announcement_id = ?
                ");

                foreach ($validRemoveIds as $imageId) {
                    $deleteStmt->execute([$imageId, $id]);
                    $filesToDeleteAfterSuccess[] = getPhysicalPathFromPublic($existingMap[$imageId]['file_path']);
                }
            }

            if (!empty($uploadedImages)) {
                $imageInsertStmt = $pdo->prepare("
                    INSERT INTO announcement_images (announcement_id, file_name, file_path)
                    VALUES (?, ?, ?)
                ");

                foreach ($uploadedImages as $file) {
                    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        throw new Exception('One or more photos could not be uploaded. Please try again.');
                    }

                    $uploadResult = uploadFile($file, $announcementUploadDir, ['jpg', 'jpeg', 'png', 'gif', 'webp']);

                    if (!$uploadResult['success']) {
                        throw new Exception('Image upload failed: ' . $uploadResult['message']);
                    }

                    $publicPath = $announcementPublicDir . '/' . $uploadResult['file_name'];
                    $imageInsertStmt->execute([$id, $uploadResult['file_name'], $publicPath]);
                    $newUploadPaths[] = getPhysicalPathFromPublic($publicPath);
                }
            }

            $pdo->commit();
            $operationSuccessful = true;
            $_SESSION['success_message'] = 'Announcement updated successfully.';

        } elseif ($action === 'delete_announcement') {
            $id = (int)($_POST['announcement_id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Invalid announcement ID.');
            }

            $imagePaths = [];
            $imageStmt = $pdo->prepare("SELECT file_path FROM announcement_images WHERE announcement_id = ?");
            $imageStmt->execute([$id]);
            $imagePaths = $imageStmt->fetchAll(PDO::FETCH_COLUMN);

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $result = $stmt->execute([$id]);

            if (!$result) {
                throw new Exception('Failed to delete announcement.');
            }

            $pdo->commit();
            $operationSuccessful = true;
            $_SESSION['success_message'] = 'Announcement deleted successfully.';

            foreach ($imagePaths as $path) {
                if (!empty($path)) {
                    $filesToDeleteAfterSuccess[] = getPhysicalPathFromPublic($path);
                }
            }
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        foreach ($newUploadPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $_SESSION['error_message'] = $e->getMessage();
    }

    if ($operationSuccessful && !empty($filesToDeleteAfterSuccess)) {
        foreach ($filesToDeleteAfterSuccess as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    header('Location: announcements.php');
    exit();
}

// Get announcements
$stmt = $pdo->query("
    SELECT a.*, u.full_name as author_name 
    FROM announcements a 
    LEFT JOIN users u ON a.author_id = u.id 
    ORDER BY a.created_at DESC
");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
$announcementImages = [];

if (!empty($announcements)) {
    $announcementIds = array_column($announcements, 'id');

    if (!empty($announcementIds)) {
        $placeholders = implode(',', array_fill(0, count($announcementIds), '?'));
        $imageStmt = $pdo->prepare("
            SELECT id, announcement_id, file_name, file_path, created_at
            FROM announcement_images
            WHERE announcement_id IN ($placeholders)
            ORDER BY created_at ASC, id ASC
        ");
        $imageStmt->execute($announcementIds);
        $images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($images as $image) {
            $announcementImages[$image['announcement_id']][] = $image;
        }
    }
}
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
  <h1></h1>
  <div class="header-actions">
    <div class="filter-buttons">
      <button class="btn btn-outline" data-filter="all" onclick="filterAnnouncements('all')">
        <i class="fas fa-list"></i> All
      </button>
      <button class="btn btn-outline btn-high" data-filter="high" onclick="filterAnnouncements('high')">
        <i class="fas fa-exclamation-triangle"></i> High Priority
      </button>
      <button class="btn btn-outline btn-normal" data-filter="normal" onclick="filterAnnouncements('normal')">
        <i class="fas fa-info-circle"></i> Normal Priority
      </button>
    </div>
    <button class="btn btn-primary btn-add-announcement" onclick="openAddAnnouncementModal()">
      <i class="fas fa-plus-circle"></i> Add Announcement
    </button>
  </div>
</div>

<?php if (empty($announcements)): ?>
  <div class="empty-state">
    <i class="fas fa-bullhorn"></i>
    <p>No announcements yet</p>
  </div>
<?php else: ?>
  <div class="table-container">
    <table class="data-table">
      <thead>
        <tr>
          <th>Title</th>
          <th>Content</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Author</th>
          <th>Date Created</th>
          <th>Images</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($announcements as $announcement): ?>
          <?php
            $announcementId = (int)$announcement['id'];
            $images = $announcementImages[$announcementId] ?? [];
            $imagesForData = [];

            foreach ($images as $img) {
                $imagesForData[] = [
                    'id' => (int)$img['id'],
                    'file_path' => $img['file_path'],
                    'file_name' => $img['file_name']
                ];
            }

            $imagesJson = json_encode($imagesForData);
            if ($imagesJson === false) {
                $imagesJson = '[]';
            }
            $imagesDataAttr = htmlspecialchars($imagesJson, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
          ?>
          <tr>
            <td><?php echo htmlspecialchars($announcement['title']); ?></td>
            <td><?php echo htmlspecialchars(substr($announcement['content'], 0, 100)); ?><?php echo strlen($announcement['content']) > 100 ? '...' : ''; ?></td>
            <td>
              <span class="priority-badge <?php echo $announcement['priority']; ?>">
                <?php echo ucfirst($announcement['priority']); ?>
              </span>
            </td>
            <td>
              <span class="status-badge <?php echo $announcement['is_published'] ? 'published' : 'draft'; ?>">
                <?php echo $announcement['is_published'] ? 'Published' : 'Draft'; ?>
              </span>
            </td>
            <td><?php echo htmlspecialchars($announcement['author_name']); ?></td>
            <td><?php echo formatDate($announcement['created_at']); ?></td>
            <td>
              <?php if (!empty($images)): ?>
                <div class="table-image-grid">
                  <?php foreach (array_slice($images, 0, 3) as $image): ?>
                    <?php
                      $imageSrc = $image['file_path'];
                      $displaySrc = preg_match('#^(?:https?:)?//#i', $imageSrc) ? $imageSrc : '../' . ltrim($imageSrc, '/');
                    ?>
                    <a href="<?php echo htmlspecialchars($displaySrc); ?>" target="_blank" rel="noopener" class="table-image-thumb">
                      <img src="<?php echo htmlspecialchars($displaySrc); ?>" alt="<?php echo htmlspecialchars($announcement['title']); ?> photo">
                    </a>
                  <?php endforeach; ?>
                  <?php if (count($images) > 3): ?>
                    <span class="more-images">+<?php echo count($images) - 3; ?> more</span>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <span class="no-images">No images</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="action-buttons">
                <button
                  class="btn btn-sm btn-primary"
                  data-id="<?php echo $announcementId; ?>"
                  data-title="<?php echo htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-content="<?php echo htmlspecialchars($announcement['content'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-priority="<?php echo htmlspecialchars($announcement['priority'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-published="<?php echo (int)$announcement['is_published']; ?>"
                  data-images="<?php echo $imagesDataAttr; ?>"
                  onclick="openEditModal(this)"
                  title="Edit"
                >
                  <i class="fas fa-edit"></i>
                </button>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this announcement?')">
                  <input type="hidden" name="action" value="delete_announcement">
                  <input type="hidden" name="announcement_id" value="<?php echo $announcementId; ?>">
                  <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<!-- Add/Edit Announcement Modal -->
<div id="announcementModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="modalTitle">Add Announcement</h3>
      <span class="close" onclick="closeAnnouncementModal()">&times;</span>
    </div>
    <form method="POST" id="announcementForm" enctype="multipart/form-data">
      <input type="hidden" name="action" id="modalAction" value="add_announcement">
      <input type="hidden" name="announcement_id" id="modalAnnouncementId">
      
      <div class="modal-body">
        <div class="form-group">
          <label for="title">Title *</label>
          <input type="text" id="title" name="title" required>
        </div>
        
        <div class="form-group">
          <label for="content">Content *</label>
          <textarea id="content" name="content" rows="6" required></textarea>
        </div>

        <div class="form-group">
          <label for="images">Photos</label>
          <input type="file" id="images" name="images[]" accept="image/*" multiple>
          <small class="field-hint">You can upload up to <?php echo $maxAnnouncementImages; ?> images (JPG, PNG, GIF, WEBP) up to 5MB each.</small>
          <div id="selectedImagesPreview" class="selected-images"></div>
        </div>

        <div class="form-group" id="existingImagesSection">
          <label>Existing Photos</label>
          <div id="existingImages" class="existing-images"></div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="priority">Priority</label>
            <select id="priority" name="priority">
              <option value="normal">Normal</option>
              <option value="high">High</option>
            </select>
          </div>
          <div class="form-group">
            <label class="checkbox-label">
              <input type="checkbox" id="is_published" name="is_published" value="1">
              Publish immediately
            </label>
          </div>
        </div>
      </div>
      
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Save Announcement</button>
        <button type="button" class="btn btn-secondary" onclick="closeAnnouncementModal()">Cancel</button>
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

.header-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.filter-buttons {
  display: flex;
  gap: 0.5rem;
}

.btn-outline {
  background: transparent;
  border: 2px solid var(--bamboo-green);
  color: var(--bamboo-green);
  padding: 0.5rem 1rem;
  border-radius: 25px;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-outline:hover {
  background: var(--bamboo-green);
  color: white;
}

.btn-outline.active {
  background: var(--bamboo-green);
  color: white;
}

.btn-high {
  border-color: #dc3545;
  color: #dc3545;
}

.btn-high:hover,
.btn-high.active {
  background: #dc3545;
  color: white;
}

.btn-normal {
  border-color: #6c757d;
  color: #6c757d;
}

.btn-normal:hover,
.btn-normal.active {
  background: #6c757d;
  color: white;
}

.empty-state {
  text-align: center;
  padding: 3rem;
  color: #666;
}

.empty-state i {
  font-size: 3rem;
  color: #ccc;
  margin-bottom: 1rem;
  display: block;
}

.table-container {
  background: var(--white);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9rem;
}

.data-table th {
  background: var(--bamboo-green);
  color: white;
  padding: 1rem 0.75rem;
  text-align: left;
  font-weight: 600;
  border-bottom: 2px solid #e0e0e0;
}

.data-table td {
  padding: 1rem 0.75rem;
  border-bottom: 1px solid #f0f0f0;
  vertical-align: top;
}

.data-table tbody tr:hover {
  background: #f8f9fa;
}

.priority-badge, .status-badge {
  padding: 0.25rem 0.75rem;
  border-radius: 15px;
  font-size: 0.8rem;
  font-weight: bold;
  display: inline-block;
}

.priority-badge.normal {
  background: #e2e3e5;
  color: #383d41;
}

.priority-badge.high {
  background: #dc3545;
  color: white;
}

.status-badge.published {
  background: #d4edda;
  color: #155724;
}

.status-badge.draft {
  background: #fff3cd;
  color: #856404;
}

.image-count {
  color: var(--bamboo-green);
  font-weight: 500;
}

.no-images {
  color: #999;
  font-style: italic;
}

.table-image-grid {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-wrap: wrap;
}

.table-image-thumb {
  display: inline-block;
  width: 40px;
  height: 40px;
  border-radius: 6px;
  overflow: hidden;
  border: 1px solid #e0e0e0;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  transition: transform 0.2s ease;
}

.table-image-thumb:hover {
  transform: scale(1.1);
}

.table-image-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.more-images {
  color: var(--bamboo-green);
  font-size: 0.8rem;
  font-weight: 500;
  margin-left: 0.25rem;
}

.action-buttons {
  display: flex;
  gap: 0.5rem;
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
  max-width: 700px;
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

.field-hint {
  display: block;
  margin-top: 0.35rem;
  color: #6c757d;
  font-size: 0.85rem;
}

.selected-images,
.existing-images {
  margin-top: 0.75rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.selected-image-item {
  background: #eef6ee;
  color: var(--bamboo-green);
  padding: 0.4rem 0.75rem;
  border-radius: 15px;
  font-size: 0.85rem;
  box-shadow: inset 0 0 0 1px rgba(46, 125, 50, 0.2);
}

.existing-image-card {
  width: 120px;
}

.existing-image-card img {
  width: 100%;
  height: 100px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid #e0e0e0;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.remove-checkbox {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 0.4rem;
  font-size: 0.8rem;
  color: #dc3545;
}

.remove-checkbox input[type="checkbox"] {
  accent-color: #dc3545;
}

#existingImagesSection {
  display: none;
}

#existingImagesSection.has-images {
  display: block;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 0.75rem;
  border: 2px solid #e0e0e0;
  border-radius: 5px;
  font-size: 1rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  cursor: pointer;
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
    font-size: 0.8rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem;
  }

  .action-buttons {
    flex-direction: column;
    gap: 0.25rem;
  }
}
</style>

<script>
const announcementModal = document.getElementById('announcementModal');
const announcementForm = document.getElementById('announcementForm');
const modalTitleEl = document.getElementById('modalTitle');
const modalActionInput = document.getElementById('modalAction');
const modalAnnouncementIdInput = document.getElementById('modalAnnouncementId');
const titleInput = document.getElementById('title');
const contentInput = document.getElementById('content');
const prioritySelect = document.getElementById('priority');
const isPublishedCheckbox = document.getElementById('is_published');
const imagesInput = document.getElementById('images');
const selectedImagesPreview = document.getElementById('selectedImagesPreview');
const existingImagesSection = document.getElementById('existingImagesSection');
const existingImagesContainer = document.getElementById('existingImages');
const maxAnnouncementImages = <?php echo (int)$maxAnnouncementImages; ?>;

function resetImageSelections() {
  if (imagesInput) {
    imagesInput.value = '';
  }
  if (selectedImagesPreview) {
    selectedImagesPreview.innerHTML = '';
  }
}

function resolveImagePath(path) {
  if (!path) {
    return '';
  }
  if (/^(https?:)?\/\//i.test(path)) {
    return path;
  }
  return '../' + path.replace(/^\/+/, '');
}

function renderExistingImages(images) {
  if (!existingImagesSection || !existingImagesContainer) {
    return;
  }

  existingImagesContainer.innerHTML = '';

  if (!images || images.length === 0) {
    existingImagesSection.classList.remove('has-images');
    return;
  }

  existingImagesSection.classList.add('has-images');

  images.forEach(image => {
    const card = document.createElement('div');
    card.className = 'existing-image-card';

    const img = document.createElement('img');
    img.src = resolveImagePath(image.file_path);
    img.alt = image.file_name || 'Announcement photo';
    card.appendChild(img);

    const label = document.createElement('label');
    label.className = 'remove-checkbox';

    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.name = 'remove_images[]';
    checkbox.value = image.id;
    label.appendChild(checkbox);

    const text = document.createElement('span');
    text.textContent = 'Remove photo';
    label.appendChild(text);

    card.appendChild(label);
    existingImagesContainer.appendChild(card);
  });
}

function openAddAnnouncementModal() {
  if (!announcementForm) {
    return;
  }

  announcementForm.reset();

  if (modalTitleEl) modalTitleEl.textContent = 'Add Announcement';
  if (modalActionInput) modalActionInput.value = 'add_announcement';
  if (modalAnnouncementIdInput) modalAnnouncementIdInput.value = '';

  resetImageSelections();
  renderExistingImages([]);

  if (announcementModal) {
    announcementModal.style.display = 'block';
  }

  document.body.style.overflow = 'hidden';
}

function openEditModal(trigger) {
  if (!announcementForm || !trigger) {
    return;
  }

  const dataset = trigger.dataset || {};
  const id = dataset.id || '';
  const title = dataset.title || '';
  const content = dataset.content || '';
  const priority = dataset.priority || 'normal';
  const isPublished = dataset.published === '1';

  let images = [];
  if (dataset.images) {
    try {
      images = JSON.parse(dataset.images);
    } catch (error) {
      images = [];
    }
  }

  announcementForm.reset();

  if (modalTitleEl) modalTitleEl.textContent = 'Edit Announcement';
  if (modalActionInput) modalActionInput.value = 'update_announcement';
  if (modalAnnouncementIdInput) modalAnnouncementIdInput.value = id;
  if (titleInput) titleInput.value = title;
  if (contentInput) {
    const normalizedContent = content.replace(/\\r\\n/g, '\n').replace(/\\n/g, '\n');
    contentInput.value = normalizedContent;
  }
  if (prioritySelect) prioritySelect.value = priority;
  if (isPublishedCheckbox) isPublishedCheckbox.checked = isPublished;

  resetImageSelections();
  renderExistingImages(Array.isArray(images) ? images : []);

  if (announcementModal) {
    announcementModal.style.display = 'block';
  }

  document.body.style.overflow = 'hidden';
}

function closeAnnouncementModal() {
  if (announcementModal) {
    announcementModal.style.display = 'none';
  }

  if (announcementForm) {
    announcementForm.reset();
  }

  resetImageSelections();
  renderExistingImages([]);

  document.body.style.overflow = 'auto';
}

if (imagesInput && selectedImagesPreview) {
  imagesInput.addEventListener('change', function () {
    const files = Array.from(this.files || []);

    if (files.length > maxAnnouncementImages) {
      if (window.adminJS && typeof window.adminJS.showNotification === 'function') {
        window.adminJS.showNotification(`You can upload up to ${maxAnnouncementImages} photos per announcement.`, 'warning');
      } else {
        alert(`You can upload up to ${maxAnnouncementImages} photos per announcement.`);
      }
    }

    selectedImagesPreview.innerHTML = '';

    files.forEach(file => {
      const item = document.createElement('div');
      item.className = 'selected-image-item';
      item.textContent = file.name;
      selectedImagesPreview.appendChild(item);
    });
  });
}

window.openAddAnnouncementModal = openAddAnnouncementModal;
window.openEditModal = openEditModal;
window.closeAnnouncementModal = closeAnnouncementModal;

function filterAnnouncements(filter) {
  const rows = document.querySelectorAll('.data-table tbody tr');
  const buttons = document.querySelectorAll('.filter-buttons button');

  // Update active button
  buttons.forEach(btn => {
    btn.classList.remove('active');
    if (btn.getAttribute('data-filter') === filter) {
      btn.classList.add('active');
    }
  });

  // Filter rows
  rows.forEach(row => {
    const priorityBadge = row.querySelector('.priority-badge');
    if (!priorityBadge) return;

    const priority = priorityBadge.classList.contains('high') ? 'high' : 'normal';

    if (filter === 'all' || priority === filter) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
}

window.onclick = function(event) {
  if (event.target === announcementModal) {
    closeAnnouncementModal();
  }
};
</script>

<?php include 'footer.php'; ?>
