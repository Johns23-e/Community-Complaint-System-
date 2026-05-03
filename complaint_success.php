<?php include 'includes/header.php'; ?>

<section class="success-section">
  <div class="container">
    <div class="success-content">
      <div class="success-icon">✅</div>
      <h1>Complaint Submitted Successfully!</h1>
      <p>Your complaint has been received and will be reviewed by our team.</p>
      
      <?php if (isset($_GET['complaint_number'])): ?>
        <div class="complaint-info">
          <h3>Complaint Number: <span class="complaint-number"><?php echo htmlspecialchars($_GET['complaint_number']); ?></span></h3>
          <p>Please keep this number for your reference. You can use it to track the status of your complaint.</p>
        </div>
      <?php endif; ?>

      <div class="next-steps">
        <h3>What happens next?</h3>
        <ul>
          <li>Your complaint will be reviewed by our team</li>
          <li>You will receive updates via email (if provided)</li>
          <li>An officer may be assigned to investigate</li>
          <li>You will be notified when the issue is resolved</li>
        </ul>
      </div>

      <div class="action-buttons">
        <a href="index.php" class="btn btn-primary">Return to Home</a>
        <a href="complaint_form.php" class="btn btn-secondary">Submit Another Complaint</a>
      </div>
    </div>
  </div>
</section>

<style>
.success-section {
  padding: 4rem 0;
  background-color: var(--white);
  min-height: 80vh;
  display: flex;
  align-items: center;
}

.container {
  max-width: 600px;
  margin: 0 auto;
  padding: 0 2rem;
}

.success-content {
  text-align: center;
  background: #f8f9fa;
  padding: 3rem 2rem;
  border-radius: 15px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.success-icon {
  font-size: 4rem;
  margin-bottom: 1rem;
}

.success-content h1 {
  font-family: 'Kalam', cursive;
  color: var(--bamboo-green);
  font-size: 2.5rem;
  margin-bottom: 1rem;
}

.success-content p {
  color: #666;
  font-size: 1.1rem;
  margin-bottom: 2rem;
}

.complaint-info {
  background: var(--white);
  padding: 1.5rem;
  border-radius: 10px;
  margin: 2rem 0;
  border-left: 4px solid var(--bamboo-green);
}

.complaint-number {
  color: var(--bamboo-green);
  font-weight: bold;
  font-size: 1.2rem;
}

.next-steps {
  text-align: left;
  background: var(--white);
  padding: 1.5rem;
  border-radius: 10px;
  margin: 2rem 0;
}

.next-steps h3 {
  color: var(--bamboo-green);
  margin-bottom: 1rem;
}

.next-steps ul {
  list-style: none;
  padding: 0;
}

.next-steps li {
  padding: 0.5rem 0;
  padding-left: 1.5rem;
  position: relative;
}

.next-steps li:before {
  content: "→";
  color: var(--bamboo-green);
  font-weight: bold;
  position: absolute;
  left: 0;
}

.action-buttons {
  display: flex;
  gap: 1rem;
  justify-content: center;
  margin-top: 2rem;
}

.btn {
  padding: 0.75rem 2rem;
  border: none;
  border-radius: 5px;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-block;
}

.btn-primary {
  background-color: var(--bamboo-green);
  color: white;
}

.btn-primary:hover {
  background-color: #2d4a32;
}

.btn-secondary {
  background-color: #6c757d;
  color: white;
}

.btn-secondary:hover {
  background-color: #5a6268;
}

@media (max-width: 768px) {
  .action-buttons {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
  }
  
  .success-content h1 {
    font-size: 2rem;
  }
}
</style>

<?php include 'includes/footer.php'; ?>
