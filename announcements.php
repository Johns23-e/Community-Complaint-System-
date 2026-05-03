<?php

include 'includes/db_connect.php';

include 'includes/functions.php';

include 'includes/header.php';



// Get announcements

$announcement_images = [];

$total_announcements = 0;

$high_priority_count = 0;

$latest_update = null;

try {

    $stmt = $pdo->query("

        SELECT a.*, u.full_name as author_name

        FROM announcements a

        LEFT JOIN users u ON a.author_id = u.id

        WHERE a.is_published = 1

        ORDER BY a.priority DESC, a.created_at DESC

    ");

    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);



    if (!empty($announcements)) {

        $announcement_ids = array_column($announcements, 'id');



        if (!empty($announcement_ids)) {

            $placeholders = implode(',', array_fill(0, count($announcement_ids), '?'));

            $image_stmt = $pdo->prepare("

                SELECT id, announcement_id, file_name, file_path, created_at

                FROM announcement_images

                WHERE announcement_id IN ($placeholders)

                ORDER BY created_at ASC, id ASC

            ");

            $image_stmt->execute($announcement_ids);

            $images = $image_stmt->fetchAll(PDO::FETCH_ASSOC);



            foreach ($images as $image) {

                $announcement_images[$image['announcement_id']][] = $image;

            }

        }

    }



    $total_announcements = count($announcements);

    $high_priority_count = 0;

    $latest_update = null;



    if ($total_announcements > 0) {

        foreach ($announcements as $announcement) {

            if (($announcement['priority'] ?? '') === 'high') {

                $high_priority_count++;

            }

        }



        $latest_reference = $announcements[0]['updated_at'] ?? $announcements[0]['created_at'];

        $latest_update = $latest_reference ? formatDate($latest_reference, 'F j, Y') : null;

    }

   

    // Debug: Log the number of announcements found

    error_log("Found " . $total_announcements . " published announcements");

} catch (Exception $e) {

    error_log("Error fetching announcements: " . $e->getMessage());

    $announcements = [];

}

?>



<section class="announcements-section">

  <div class="container">

    <div class="announcement-hero">

      <div class="hero-content">

        <h1>Community Updates & Alerts</h1>

        <p>Stay informed about important programs, public advisories, and quick reminders from the Dulag Municipal Office.</p>

        <div class="hero-actions">

          <a href="complaint_form.php" class="hero-btn hero-btn-primary">Report a Concern</a>

          <a href="#announcements-list" class="hero-btn hero-btn-outline">View Latest Updates</a>

        </div>

      </div>

      <div class="hero-stats">

        <div class="stat-card">

          <span class="stat-label">Active Updates</span>

          <span class="stat-value"><?php echo $total_announcements; ?></span>

          <span class="stat-helper">Currently published</span>

        </div>

        <div class="stat-card">

          <span class="stat-label">High Priority</span>

          <span class="stat-value"><?php echo $high_priority_count; ?></span>

          <span class="stat-helper">Require urgent attention</span>

        </div>

        <div class="stat-card">

          <span class="stat-label">Last Updated</span>

          <span class="stat-value stat-date"><?php echo $latest_update ? $latest_update : '—'; ?></span>

          <span class="stat-helper">Most recent post</span>

        </div>

      </div>

    </div>



    <?php if (empty($announcements)): ?>

      <div class="no-announcements">

        <div class="no-content-icon">📭</div>

        <h3>No announcements at the moment</h3>

        <p>Check back later for updates from the municipal office.</p>

      </div>

    <?php else: ?>

      <div class="announcements-grid" id="announcements-list">

        <?php foreach ($announcements as $announcement): ?>

          <?php

            $images = $announcement_images[$announcement['id']] ?? [];

            $photo_count = count($images);

            $is_high_priority = ($announcement['priority'] === 'high');

            $created_at_timestamp = strtotime($announcement['created_at']);

            $is_recent = $created_at_timestamp ? (time() - $created_at_timestamp) <= (7 * 24 * 60 * 60) : false;

            $display_updated_at = formatDate($announcement['updated_at'] ?? $announcement['created_at']);

            $raw_content = $announcement['content'];

            $sanitized_content = htmlspecialchars($raw_content, ENT_QUOTES, 'UTF-8');

            $formatted_content = nl2br($sanitized_content);

            $content_length = function_exists('mb_strlen') ? mb_strlen($raw_content) : strlen($raw_content);

            $is_long_content = $content_length > 480 || substr_count($raw_content, "\n") >= 5;

          ?>

          <article class="announcement-card <?php echo $is_high_priority ? 'priority-high' : ''; ?>">

            <div class="announcement-header">

              <div class="announcement-badges">

                <?php if ($is_high_priority): ?>

                  <span class="badge badge-priority">High Priority</span>

                <?php endif; ?>

                <?php if ($is_recent): ?>

                  <span class="badge badge-new">New</span>

                <?php endif; ?>

              </div>

              <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>

            </div>



            <div class="announcement-meta">

              <span class="meta-item">

                <span class="meta-icon">👤</span>

                <span><?php echo htmlspecialchars($announcement['author_name']); ?></span>

              </span>

              <span class="meta-item">

                <span class="meta-icon">📅</span>

                <span><?php echo formatDate($announcement['created_at']); ?></span>

              </span>

              <span class="meta-item priority-label <?php echo $announcement['priority']; ?>">

                <span class="meta-icon">⚡</span>

                <span><?php echo ucfirst($announcement['priority']); ?> Priority</span>

              </span>

            </div>

           

            <div class="announcement-body">

              <div class="announcement-text<?php echo $is_long_content ? ' is-clamped' : ''; ?>">

                <?php echo $formatted_content; ?>

              </div>

              <?php if ($is_long_content): ?>

                <button type="button" class="toggle-text" aria-expanded="false">Show more</button>

              <?php endif; ?>

            </div>



            <?php if (!empty($images)): ?>

              <div class="announcement-gallery">

                <?php foreach ($images as $image): ?>

                  <?php $imageSrc = $image['file_path']; ?>

                  <a href="<?php echo htmlspecialchars($imageSrc); ?>" class="announcement-gallery-item" target="_blank" rel="noopener">

                    <img src="<?php echo htmlspecialchars($imageSrc); ?>" alt="<?php echo htmlspecialchars($announcement['title']); ?> photo">

                  </a>

                <?php endforeach; ?>

              </div>

            <?php endif; ?>



            <div class="announcement-footer">

              <span class="meta-item">

                <span class="meta-icon">🕒</span>

                <span>Updated <?php echo $display_updated_at; ?></span>

              </span>

              <?php if ($photo_count > 0): ?>

                <span class="meta-item">

                  <span class="meta-icon">🖼️</span>

                  <span><?php echo $photo_count; ?> <?php echo $photo_count === 1 ? 'photo' : 'photos'; ?></span>

                </span>

              <?php endif; ?>

            </div>

          </article>

        <?php endforeach; ?>

      </div>

    <?php endif; ?>



        <!-- Enhanced Emergency Contacts Section -->

    <section class="emergency-section">

      <div class="section-header">

      <h2>🚨 Emergency Contact Numbers</h2>

      <p>Reach out to your local responders for urgent help and support within Dulag Municipality.</p>

      </div>



      <div class="emergency-grid">

      <div class="emergency-card rhu" onclick="copyToClipboard('0921-123-4567')">

        <div class="icon"><i class="fas fa-hospital-symbol"></i></div>

        <h4>RHU Dulag</h4>

        <p>📞 0917-593-8524</p>

        <span>Rural Health Unit</span>

      </div>



      <div class="emergency-card police" onclick="copyToClipboard('0908-765-4321')">

        <div class="icon"><i class="fas fa-shield-alt"></i></div>

        <h4>Dulag Police Station</h4>

        <p>📞 0998-598-6493</p>

        <span>Philippine National Police</span>

      </div>



      <div class="emergency-card fire" onclick="copyToClipboard('0917-555-7890')">

        <div class="icon"><i class="fas fa-fire-extinguisher"></i></div>

        <h4>BFP Dulag</h4>

        <p>📞 0960-306-1905</p>

        <span>Bureau of Fire Protection</span>

      </div>



      <div class="emergency-card disaster" onclick="copyToClipboard('0956-987-1234')">

        <div class="icon"><i class="fas fa-life-ring"></i></div>

        <h4>Municipal Disaster Response</h4>

        <p>📞 0945-877-0556</p>

        <span>Dulag MDRRMO</span>

      </div>



      <div class="emergency-card electric" onclick="copyToClipboard('0919-069-5838')">

        <div class="icon"><i class="fas fa-bolt"></i></div>

        <h4>Dorelco of Dulag</h4>

        <p>📞 0919-069-5838</p>

        <span>Electricity Supply of Dulag</span>

      </div>

      </div>



      <script>

      function copyToClipboard(text) {

        navigator.clipboard.writeText(text)

          .then(() => alert('Phone number copied to clipboard!'))

          .catch(err => console.error('Failed to copy: ', err));

      }

      </script>

    </section>





    <div class="back-to-home">

      <a href="index.php" class="btn btn-primary">← Back to Home</a>

    </div>

  </div>

</section>



<script>

document.addEventListener('DOMContentLoaded', function() {

  const toggleButtons = document.querySelectorAll('.toggle-text');



  toggleButtons.forEach(button => {

    button.addEventListener('click', () => {

      const textBlock = button.previousElementSibling;

      if (!textBlock) {

        return;

      }



      const expanded = textBlock.classList.toggle('expanded');

      if (expanded) {

        button.textContent = 'Show less';

        button.setAttribute('aria-expanded', 'true');

      } else {

        button.textContent = 'Show more';

        button.setAttribute('aria-expanded', 'false');

      }

    });

  });

});

</script>



<style>

/* === Announcements Page Enhanced Modern Design === */

.announcements-section {

  padding: clamp(2.5rem, 5vw, 4rem) 0;

  background: linear-gradient(135deg, #f5f7f2 0%, #e8f5e8 25%, #f0f8f0 50%, #fbfcf9 100%);

  min-height: 85vh;

  position: relative;

}



.announcements-section::before {

  content: "";

  position: absolute;

  top: 0;

  left: 0;

  right: 0;

  bottom: 0;

  background:

    radial-gradient(circle at 20% 30%, rgba(76, 175, 80, 0.08) 0%, transparent 50%),

    radial-gradient(circle at 80% 70%, rgba(46, 125, 50, 0.06) 0%, transparent 50%);

  pointer-events: none;

}



.container {

  max-width: 1180px;

  margin: 0 auto;

  padding: 0 clamp(1.25rem, 4vw, 2.75rem);

}



.announcement-hero {

  display: grid;

  grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr);

  gap: clamp(2rem, 4vw, 3rem);

  margin-bottom: clamp(2.5rem, 5vw, 3.5rem);

  padding: clamp(2rem, 4vw, 3rem);

  border-radius: 22px;

  background: linear-gradient(135deg, rgba(58, 90, 64, 0.92), rgba(104, 159, 104, 0.9)), url('assets/images/DULAG.jpg') center/cover no-repeat;

  color: #fefefe;

  box-shadow: 0 20px 40px rgba(58, 90, 64, 0.22);

  position: relative;

  overflow: hidden;

}



.announcement-hero::after {

  content: "";

  position: absolute;

  inset: 0;

  background: linear-gradient(135deg, rgba(17, 43, 32, 0.15), rgba(17, 43, 32, 0.55));

}



.announcement-hero > * {

  position: relative;

  z-index: 2;

}



.hero-content h1 {

  font-size: clamp(2.2rem, 4vw, 3rem);

  margin-bottom: 1rem;

  font-weight: 700;

  letter-spacing: 0.5px;

}



.hero-content p {

  font-size: clamp(1rem, 2.4vw, 1.15rem);

  margin-bottom: clamp(1.5rem, 3vw, 2rem);

  max-width: 34rem;

  line-height: 1.7;

  color: rgba(255, 255, 255, 0.92);

}



.hero-actions {

  display: flex;

  flex-wrap: wrap;

  gap: 0.85rem;

}



.hero-btn {

  display: inline-flex;

  align-items: center;

  justify-content: center;

  gap: 0.5rem;

  padding: 0.85rem 1.7rem;

  border-radius: 999px;

  font-weight: 600;

  text-decoration: none;

  font-size: 0.95rem;

  transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;

}



.hero-btn-primary {

  background: #f9f9f5;

  color: #2f4f36;

  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.18);

}



.hero-btn-primary:hover {

  transform: translateY(-2px);

  box-shadow: 0 14px 25px rgba(0, 0, 0, 0.22);

}



.hero-btn-outline {

  border: 2px solid rgba(255, 255, 255, 0.65);

  color: #fefefe;

  background: transparent;

}



.hero-btn-outline:hover {

  background: rgba(255, 255, 255, 0.1);

  transform: translateY(-2px);

}



.hero-stats {

  display: grid;

  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));

  gap: 1rem;

}



.stat-card {

  background: rgba(255, 255, 255, 0.12);

  border-radius: 18px;

  padding: 1.25rem;

  display: flex;

  flex-direction: column;

  gap: 0.5rem;

  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.14);

  backdrop-filter: blur(4px);

}



.stat-label {

  font-size: 0.8rem;

  letter-spacing: 1.2px;

  text-transform: uppercase;

  color: rgba(255, 255, 255, 0.75);

}



.stat-value {

  font-size: clamp(1.6rem, 3vw, 2.2rem);

  font-weight: 700;

  color: #fff;

}



.stat-value.stat-date {

  font-size: clamp(1rem, 2.4vw, 1.25rem);

  font-weight: 600;

}



.stat-helper {

  font-size: 0.85rem;

  color: rgba(255, 255, 255, 0.7);

}



.no-announcements {

  text-align: center;

  padding: clamp(3rem, 6vw, 4rem) clamp(1.5rem, 4vw, 2.5rem);

  background: rgba(255, 255, 255, 0.9);

  border-radius: 22px;

  box-shadow: 0 18px 35px rgba(0, 0, 0, 0.08);

  animation: fadeUp 0.6s ease-in-out;

}



.no-content-icon {

  font-size: 3.5rem;

  margin-bottom: 1rem;

  color: var(--bamboo-green);

}



.no-announcements h3 {

  color: #2f4f36;

  margin-bottom: 0.75rem;

  font-size: 1.4rem;

}



.announcements-grid {

  display: grid;

  grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));

  gap: clamp(1.75rem, 4vw, 2.5rem);

  margin-bottom: clamp(2.5rem, 5vw, 3.5rem);

}



.announcement-card {

  background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);

  border-radius: 20px;

  padding: clamp(1.5rem, 3vw, 2rem);

  box-shadow: 0 16px 28px rgba(31, 58, 45, 0.08), 0 8px 16px rgba(0, 0, 0, 0.04);

  transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;

  border: 1px solid rgba(43, 82, 52, 0.08);

  display: flex;

  flex-direction: column;

  gap: 1.25rem;

  position: relative;

  overflow: hidden;

}



.announcement-card::before {

  content: "";

  position: absolute;

  top: 0;

  left: 0;

  right: 0;

  height: 4px;

  background: linear-gradient(90deg, var(--bamboo-green), #68a76a);

  opacity: 0;

  transition: opacity 0.3s ease;

}



.announcement-card:hover::before {

  opacity: 1;

}



.announcement-card.priority-high {

  border-left: 6px solid #dc3545;

  box-shadow: 0 18px 32px rgba(220, 53, 69, 0.12);

}



.announcement-card:hover {

  transform: translateY(-4px);

  box-shadow: 0 18px 34px rgba(31, 58, 45, 0.1);

}



.announcement-header {

  display: flex;

  flex-direction: column;

  gap: 0.75rem;

}



.announcement-badges {

  display: flex;

  flex-wrap: wrap;

  gap: 0.5rem;

}



.badge {

  display: inline-flex;

  align-items: center;

  gap: 0.4rem;

  padding: 0.35rem 0.75rem;

  border-radius: 999px;

  font-size: 0.78rem;

  font-weight: 600;

  letter-spacing: 0.4px;

  text-transform: uppercase;

}



.badge-priority {

  background: rgba(220, 53, 69, 0.12);

  color: #c82333;

  border: 1px solid rgba(220, 53, 69, 0.3);

}



.badge-new {

  background: rgba(255, 193, 7, 0.18);

  color: #b58102;

  border: 1px solid rgba(255, 193, 7, 0.3);

}



.announcement-header h3 {

  color: #23412d;

  font-size: clamp(1.45rem, 2.8vw, 1.75rem);

  font-weight: 700;

  line-height: 1.3;

}



.announcement-meta {

  display: flex;

  flex-wrap: wrap;

  gap: 0.75rem;

  border-bottom: 1px solid rgba(43, 82, 52, 0.1);

  padding-bottom: 0.9rem;

}



.meta-item {

  display: inline-flex;

  align-items: center;

  gap: 0.35rem;

  font-size: 0.9rem;

  color: #526556;

  background: rgba(43, 82, 52, 0.08);

  padding: 0.35rem 0.7rem;

  border-radius: 999px;

}



.meta-icon {

  font-size: 1rem;

  line-height: 1;

}



.priority-label {

  background: rgba(43, 82, 52, 0.08);

  border: 1px solid rgba(43, 82, 52, 0.15);

  color: #33523c;

}



.priority-label.high {

  background: rgba(220, 53, 69, 0.12);

  border-color: rgba(220, 53, 69, 0.25);

  color: #c82333;

}



.announcement-body {

  font-size: 1rem;

  color: #3f4b45;

  line-height: 1.75;

  display: flex;

  flex-direction: column;

  gap: 0.75rem;

}



.announcement-text {

  white-space: pre-wrap;

  position: relative;

}



.announcement-text.is-clamped:not(.expanded) {

  display: -webkit-box;

  -webkit-line-clamp: 6;

  -webkit-box-orient: vertical;

  overflow: hidden;

}



.announcement-text.is-clamped:not(.expanded)::after {

  content: "";

  position: absolute;

  left: 0;

  bottom: 0;

  width: 100%;

  height: 3.2rem;

  background: linear-gradient(to bottom, rgba(255, 255, 255, 0), #ffffff);

}



.announcement-card.priority-high .announcement-text.is-clamped:not(.expanded)::after {

  background: linear-gradient(to bottom, rgba(255, 255, 255, 0), rgba(255, 255, 255, 0.95));

}



.announcement-text.is-clamped.expanded::after {

  display: none;

}



.toggle-text {

  border: none;

  background: none;

  color: var(--bamboo-green);

  font-weight: 600;

  cursor: pointer;

  padding: 0;

  display: inline-flex;

  align-items: center;

  gap: 0.25rem;

  font-size: 0.95rem;

}



.toggle-text:hover {

  color: #244531;

  text-decoration: underline;

}



.toggle-text:focus-visible {

  outline: 2px solid #244531;

  outline-offset: 3px;

}



.announcement-gallery {

  display: grid;

  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));

  gap: 1rem;

  margin-top: 0.5rem;

}



.announcement-gallery-item {

  display: block;

  border-radius: 14px;

  overflow: hidden;

  border: 1px solid rgba(31, 58, 45, 0.12);

  box-shadow: 0 12px 20px rgba(31, 58, 45, 0.12);

  transition: transform 0.2s ease, box-shadow 0.2s ease;

}



.announcement-gallery-item img {

  width: 100%;

  height: 190px;

  object-fit: cover;

  display: block;

}



.announcement-gallery-item:hover {

  transform: translateY(-2px);

  box-shadow: 0 12px 24px rgba(31, 58, 45, 0.12);

}



.announcement-footer {

  display: flex;

  flex-wrap: wrap;

  gap: 0.6rem;

  margin-top: auto;

  padding-top: 0.75rem;

  border-top: 1px solid rgba(43, 82, 52, 0.12);

}



.announcement-footer .meta-item {

  background: rgba(43, 82, 52, 0.05);

  color: #445347;

}



.back-to-home {

  text-align: center;

  margin-top: clamp(2rem, 4vw, 3rem);

}



.btn {

  padding: 0.85rem 2.2rem;

  border: none;

  border-radius: 10px;

  font-size: 1rem;

  font-weight: 600;

  text-decoration: none;

  cursor: pointer;

  transition: transform 0.2s ease, box-shadow 0.2s ease;

  display: inline-flex;

  align-items: center;

  justify-content: center;

  gap: 0.5rem;

}



.btn-primary {

  background-color: var(--bamboo-green);

  color: #fff;

  box-shadow: 0 12px 18px rgba(46, 125, 50, 0.28);

}



.btn-primary:hover {

  transform: translateY(-2px);

  box-shadow: 0 16px 24px rgba(46, 125, 50, 0.32);

}



@keyframes fadeUp {

  from { opacity: 0; transform: translateY(20px); }

  to { opacity: 1; transform: translateY(0); }

}



@keyframes fadeIn {

  from { opacity: 0; }

  to { opacity: 1; }

}



.emergency-section {

  margin: clamp(3rem, 6vw, 4rem) 0;

  padding: clamp(2.25rem, 5vw, 3rem);

  background: linear-gradient(135deg, rgba(247, 249, 248, 0.9), rgba(255, 255, 255, 0.95));

  border-radius: 24px;

  box-shadow: 0 18px 35px rgba(0,0,0,0.08);

  position: relative;

  overflow: hidden;

}



.emergency-section::before {

  content: "";

  position: absolute;

  top: -60px;

  right: -40px;

  width: 280px;

  height: 280px;

  background: rgba(46, 125, 50, 0.12);

  border-radius: 50%;

  filter: blur(2px);

}



.emergency-section .section-header {

  text-align: center;

  margin-bottom: clamp(2rem, 5vw, 2.75rem);

  position: relative;

  z-index: 2;

}



.emergency-section .section-header h2 {

  color: #2f4f36;

  font-size: clamp(1.8rem, 3.5vw, 2.2rem);

  font-weight: 700;

  margin-bottom: 0.6rem;

}



.emergency-section .section-header p {

  color: #536056;

  font-size: 1rem;

  max-width: 36rem;

  margin: 0 auto;

  line-height: 1.6;

}



.emergency-grid {

  display: grid;

  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));

  gap: clamp(1.5rem, 4vw, 2rem);

  position: relative;

  z-index: 2;

}



.emergency-card {

  background: #fff;

  border-radius: 18px;

  padding: 1.9rem 1.5rem;

  text-align: center;

  box-shadow: 0 16px 26px rgba(0,0,0,0.08);

  transition: transform 0.25s ease, box-shadow 0.25s ease;

  border: 1px solid rgba(43, 82, 52, 0.1);

}



.emergency-card:hover {

  transform: translateY(-4px);

  box-shadow: 0 18px 28px rgba(0,0,0,0.1);

}



.emergency-card .icon {

  font-size: 2.4rem;

  margin-bottom: 0.75rem;

}



.emergency-card h4 {

  color: #2f4f36;

  font-size: 1.2rem;

  margin-bottom: 0.35rem;

  font-weight: 700;

}



.emergency-card p {

  font-size: 1.05rem;

  color: #1f1f1f;

  margin-bottom: 0.4rem;

}



.emergency-card span {

  font-size: 0.85rem;

  color: #58645a;

}



.emergency-card.rhu .icon { color: #0f766e; }

.emergency-card.police .icon { color: #1d4ed8; }

.emergency-card.fire .icon { color: #c62828; }

.emergency-card.disaster .icon { color: #f97316; }

.emergency-card.electric .icon { color: #b7791f; }



.emergency-card.rhu:hover { background: #e0f2f1; }

.emergency-card.police:hover { background: #e3f2fd; }

.emergency-card.fire:hover { background: #ffebee; }

.emergency-card.disaster:hover { background: #fff3e0; }

.emergency-card.electric:hover { background: #fff7e6; }



@media (max-width: 980px) {

  .announcement-hero {

    grid-template-columns: 1fr;

  }



  .hero-content p {

    max-width: 100%;

  }



  .hero-stats {

    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));

  }

}



@media (max-width: 768px) {

  .announcement-card {

    padding: 1.5rem;

  }



  .announcement-meta {

    flex-direction: column;

    align-items: flex-start;

  }



  .hero-actions {

    width: 100%;

  }



  .hero-btn {

    flex: 1;

    justify-content: center;

  }



  .announcement-gallery {

    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));

  }



  .announcement-gallery-item img {

    height: 150px;

  }

}



@media (max-width: 560px) {

  .announcement-hero {

    padding: 2rem 1.5rem;

  }



  .stat-card {

    padding: 1rem;

  }



  .announcements-grid {

    grid-template-columns: 1fr;

  }



  .announcement-footer {

    flex-direction: column;

    align-items: flex-start;

  }



  .announcement-gallery-item img {

    height: 220px;

  }



  .emergency-grid {

    grid-template-columns: 1fr;

  }



  .emergency-card {

    padding: 1.5rem 1rem;

  }



  .emergency-card .icon {

    font-size: 2rem;

  }



  .emergency-card h4 {

    font-size: 1.1rem;

  }



  .emergency-card p {

    font-size: 1rem;

  }



  .emergency-card span {

    font-size: 0.8rem;

  }

}



@media (max-width: 480px) {

  .hero-content h1 {

    font-size: 1.8rem;

  }



  .hero-content p {

    font-size: 1rem;

    margin-bottom: 1.5rem;

  }



  .hero-btn {

    padding: 0.75rem 1.5rem;

    font-size: 0.9rem;

  }



  .hero-stats {

    grid-template-columns: 1fr;

    gap: 0.75rem;

  }



  .stat-card {

    padding: 0.75rem;

  }



  .stat-value {

    font-size: 1.4rem;

  }



  .stat-value.stat-date {

    font-size: 1rem;

  }



  .announcement-card {

    padding: 1.25rem;

    gap: 1rem;

  }



  .announcement-header h3 {

    font-size: 1.3rem;

  }



  .announcement-meta {

    gap: 0.5rem;

    padding-bottom: 0.75rem;

  }



  .meta-item {

    font-size: 0.85rem;

    padding: 0.3rem 0.6rem;

  }



  .announcement-text {

    font-size: 0.95rem;

  }



  .toggle-text {

    font-size: 0.9rem;

  }



  .announcement-gallery {

    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));

    gap: 0.75rem;

  }



  .announcement-gallery-item img {

    height: 160px;

  }



  .announcement-footer {

    gap: 0.5rem;

    padding-top: 0.5rem;

  }



  .emergency-section {

    padding: 1.5rem 1rem;

  }



  .emergency-section .section-header h2 {

    font-size: 1.6rem;

  }



  .emergency-section .section-header p {

    font-size: 0.95rem;

  }



  .emergency-grid {

    gap: 1rem;

  }



  .emergency-card {

    padding: 1.25rem 0.75rem;

  }



  .emergency-card .icon {

    font-size: 1.8rem;

    margin-bottom: 0.5rem;

  }



  .emergency-card h4 {

    font-size: 1rem;

  }



  .emergency-card p {

    font-size: 0.95rem;

  }



  .emergency-card span {

    font-size: 0.75rem;

  }



  .back-to-home {

    margin-top: 1.5rem;

  }



  .btn {

    padding: 0.75rem 1.5rem;

    font-size: 0.95rem;

  }

}



@media (max-width: 360px) {

  .container {

    padding: 0 1rem;

  }



  .announcement-hero {

    padding: 1.5rem 1rem;

    gap: 1.5rem;

  }



  .hero-content h1 {

    font-size: 1.6rem;

  }



  .hero-content p {

    font-size: 0.9rem;

  }



  .hero-actions {

    gap: 0.5rem;

  }



  .hero-btn {

    padding: 0.7rem 1.2rem;

    font-size: 0.85rem;

  }



  .stat-card {

    padding: 0.6rem;

  }



  .stat-label {

    font-size: 0.75rem;

  }



  .stat-value {

    font-size: 1.2rem;

  }



  .stat-helper {

    font-size: 0.8rem;

  }



  .no-announcements {

    padding: 2rem 1rem;

  }



  .no-content-icon {

    font-size: 2.5rem;

  }



  .no-announcements h3 {

    font-size: 1.2rem;

  }



  .announcement-card {

    padding: 1rem;

    gap: 0.75rem;

  }



  .announcement-header h3 {

    font-size: 1.2rem;

  }



  .announcement-meta {

    gap: 0.4rem;

  }



  .meta-item {

    font-size: 0.8rem;

    padding: 0.25rem 0.5rem;

  }



  .announcement-text {

    font-size: 0.9rem;

  }



  .announcement-gallery {

    grid-template-columns: 1fr;

  }



  .announcement-gallery-item img {

    height: 140px;

  }



  .announcement-footer {

    gap: 0.4rem;

  }



  .emergency-section {

    padding: 1.25rem 0.75rem;

  }



  .emergency-section .section-header h2 {

    font-size: 1.4rem;

  }



  .emergency-section .section-header p {

    font-size: 0.9rem;

  }



  .emergency-grid {

    gap: 0.75rem;

  }



  .emergency-card {

    padding: 1rem 0.5rem;

  }



  .emergency-card .icon {

    font-size: 1.6rem;

  }



  .emergency-card h4 {

    font-size: 0.95rem;

  }



  .emergency-card p {

    font-size: 0.9rem;

  }



  .emergency-card span {

    font-size: 0.7rem;

  }



  .btn {

    padding: 0.7rem 1.2rem;

    font-size: 0.9rem;

  }

}

</style>



<?php include 'includes/footer.php'; ?>