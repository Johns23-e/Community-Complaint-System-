<?php 
session_start();
include 'includes/db_connect.php';
include 'includes/functions.php';
include 'includes/header.php'; 
?>

<section class="complaint-form-section">
  <div class="container">
    <div class="form-header">
      <h1>File a Complaint</h1>
      <p>Help us improve our community by reporting issues and concerns in Dulag, Leyte</p>
    </div>

   <!-- Quick Complaint Templates -->
<div class="quick-templates">
  <h3>Quick Report Templates</h3>
  <div class="template-grid">
    <button type="button" data-template="waste" class="template-btn">
      <div class="template-icon">
        <i data-lucide="trash-2"></i>
      </div>
      <span class="template-text">Waste Collection Issue</span>
    </button>
    <button type="button" data-template="road" class="template-btn">
      <div class="template-icon">
        <i data-lucide="road"></i>
      </div>
      <span class="template-text">Road/Street Problem</span>
    </button>
    <button type="button" data-template="water" class="template-btn">
      <div class="template-icon">
        <i data-lucide="droplets"></i>
      </div>
      <span class="template-text">Water Supply Issue</span>
    </button>
    <button type="button" data-template="safety" class="template-btn">
      <div class="template-icon">
        <i data-lucide="alert-triangle"></i>
      </div>
      <span class="template-text">Safety Concern</span>
    </button>
    <button type="button" data-template="noise" class="template-btn">
      <div class="template-icon">
        <i data-lucide="volume-2"></i>
      </div>
      <span class="template-text">Noise Complaint</span>
    </button>
    <button type="button" data-template="custom" class="template-btn">
      <div class="template-icon">
        <i data-lucide="file-text"></i>
      </div>
      <span class="template-text">Custom Complaint</span>
    </button>
  </div>
</div>

<!-- Include Lucide icons -->
<script src="https://unpkg.com/lucide@latest"></script>
<script>
  lucide.createIcons();
</script>


    <form action="submit_complaint.php" method="POST" enctype="multipart/form-data" class="complaint-form" id="complaintForm">
      <!-- Personal Information Section -->
      <div class="form-section">
        <h3><i data-lucide="user"></i> Personal Information</h3>
        <div class="form-row">
          <div class="form-group">
            <label for="complainant_name">Full Name *</label>
            <input type="text" id="complainant_name" name="complainant_name" required>
          </div>
          <div class="form-group">
            <label for="complainant_phone">Phone Number *</label>
            <input type="tel" id="complainant_phone" name="complainant_phone" placeholder="09XX XXX XXXX" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="complainant_email">Email Address</label>
            <input type="email" id="complainant_email" name="complainant_email" placeholder="your.email@example.com">
          </div>
          <div class="form-group">
            <label for="complainant_address">Your Address</label>
            <input type="text" id="complainant_address" name="complainant_address" placeholder="Your complete address in Dulag">
          </div>
        </div>
      </div>

        <!-- Complaint Details Section -->
        <div class="form-section">
          <h3><i data-lucide="clipboard-list"></i> Complaint Details</h3>
          <div class="form-group">
            <label for="category">Category *</label>
            <select id="category" name="category" required>
              <option value="">Select a category</option>
              <option value="waste_management">Waste Management</option>
              <option value="road_infrastructure">Road & Infrastructure</option>
              <option value="water_supply">Water Supply</option>
              <option value="electricity">Electricity</option>
              <option value="safety_concerns">Safety & Security</option>
              <option value="noise_pollution">Noise Pollution</option>
              <option value="public_services">Public Services</option>
              <option value="environment">Environment</option>
              <option value="health">Health & Sanitation</option>
              <option value="other">Other</option>
            </select>
          </div>

        <div class="form-group">
          <label for="subject">Subject *</label>
          <input type="text" id="subject" name="subject" required placeholder="Brief description of your complaint">
        </div>

        <div class="form-group">
          <label for="description">Detailed Description *</label>
          <textarea id="description" name="description" rows="5" required placeholder="Please provide detailed information about your complaint. Include specific details like time, date, and any relevant information."></textarea>
        </div>
      </div>

      <!-- Location Section -->
      <div class="form-section">
        <h3><i data-lucide="map-pin"></i> Location Details</h3>
        <div class="form-group">
          <label for="barangay">Barangay *</label>
          <select id="barangay" name="barangay" required>
            <option value="">Select the barangay</option>
            <option value="Alegre">Alegre</option>
            <option value="Arado">Arado</option>
            <option value="Batug">Batug</option>
            <option value="Bolongtohan">Bolongtohan</option>
            <option value="Bulod">Bulod</option>
            <option value="Cabacungan">Cabacungan</option>
            <option value="Cabarasan">Cabarasan</option>
            <option value="Cabato-an">Cabato-an</option>
            <option value="Calipayan">Calipayan</option>
            <option value="Calubian">Calubian</option>
            <option value="Camitoc">Camitoc</option>
            <option value="Camote">Camote</option>
            <option value="Dacay">Dacay</option>
            <option value="Del Carmen">Del Carmen</option>
            <option value="Del Pilar">Del Pilar</option>
            <option value="Fatima">Fatima</option>
            <option value="General Roxas">General Roxas</option>
            <option value="Luan">Luan</option>
            <option value="Magsaysay">Magsaysay</option>
            <option value="Maricum">Maricum</option>
            <option value="Barbo (Pob.)">Barbo (Pob.)</option>
            <option value="Buntay (Pob.)">Buntay (Pob.)</option>
            <option value="Cambula District (Pob.)">Cambula District (Pob.)</option>
            <option value="Candao (Pob.)">Candao (Pob.)</option>
            <option value="Catmonan (Pob.)">Catmonan (Pob.)</option>
            <option value="Combis (Pob.)">Combis (Pob.)</option>
            <option value="Highway (Pob.)">Highway (Pob.)</option>
            <option value="Market Site (Pob.)">Market Site (Pob.)</option>
            <option value="San Miguel (Pob.)">San Miguel (Pob.)</option>
            <option value="Serrano (Pob.)">Serrano (Pob.)</option>
            <option value="Sungi (Pob.)">Sungi (Pob.)</option>
            <option value="Rawis">Rawis</option>
            <option value="Rizal">Rizal</option>
            <option value="Romualdez">Romualdez</option>
            <option value="Sabang Daguitan">Sabang Daguitan</option>
            <option value="Salvacion">Salvacion</option>
            <option value="San Agustin">San Agustin</option>
            <option value="San Antonio">San Antonio</option>
            <option value="San Isidro">San Isidro</option>
            <option value="San Jose">San Jose</option>
            <option value="San Rafael">San Rafael</option>
            <option value="San Vicente">San Vicente</option>
            <option value="Tabu">Tabu</option>
            <option value="Tigbao">Tigbao</option>
            <option value="Victory">Victory</option>
            <option value="Other">Other (specify in address field)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="location">Specific Location *</label>
          <input type="text" id="location" name="location" required placeholder="Street name, landmark, or specific area where the issue occurred">
          <small>💡 Tip: Be as specific as possible. Include nearby landmarks, house numbers, or street names.</small>
        </div>

        <div class="form-group">
          <label>Location Helper (Optional)</label>
          <div class="location-helper">
            <button type="button" id="getLocationBtn" class="btn btn-outline">
              <i class="icon">📍</i> Use My Current Location
            </button>
            <button type="button" id="showMapBtn" class="btn btn-outline">
              <i class="icon">🗺️</i> Open Map
            </button>
          </div>
          <div id="mapContainer" class="map-container" style="display: none;">
            <div id="map" style="height: 300px; width: 100%; border-radius: 8px;"></div>
            <small>Click on the map to select the exact location of your complaint.</small>
          </div>
        </div>

        <div class="form-group">
          <label for="priority">Priority Level</label>
          <div class="priority-options">
            <label class="priority-option">
              <input type="radio" name="priority" value="low">
              <span class="priority-label low">Low - Can wait</span>
            </label>
            <label class="priority-option">
              <input type="radio" name="priority" value="medium" checked>
              <span class="priority-label medium">Medium - Normal</span>
            </label>
            <label class="priority-option">
              <input type="radio" name="priority" value="high">
              <span class="priority-label high">High - Important</span>
            </label>
            <label class="priority-option">
              <input type="radio" name="priority" value="urgent">
              <span class="priority-label urgent">Urgent - Emergency</span>
            </label>
          </div>
        </div>
      </div>

      <!-- Evidence Section -->
      <div class="form-section">
        <h3><i data-lucide="paperclip"></i> Evidence & Attachments</h3>
        <div class="form-group">
          <label for="attachments">Upload Photos or Documents</label>
          <div class="file-upload-area" id="fileUploadArea">
            <input type="file" id="attachments" name="attachments[]" multiple accept="image/*,.pdf,.doc,.docx" style="display: none;">
            <div class="upload-content">
              <i class="upload-icon">📁</i>
              <p>Click to upload or drag and drop files here</p>
              <small>Images, PDFs, or documents. Maximum 5MB per file.</small>
            </div>
          </div>
          <div class="file-preview" id="filePreview"></div>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary" id="submitBtn">
          <i class="icon"></i> Submit Complaint
        </button>
        <a href="index.php" class="btn btn-secondary">
          <i class="icon"></i> Cancel
        </a>
      </div>

      <!-- Success/Error Messages -->
      <div id="formMessage" class="form-message" style="display: none;"></div>
    </form>
  </div>
</section>

<style>
.complaint-form-section {
  padding: 2rem 0;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  min-height: 100vh;
}

.container {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 2rem;
}

.form-header {
  text-align: center;
  margin-bottom: 2rem;
}

.form-header h1 {
  font-family: 'Kalam', cursive;
  color: var(--bamboo-green);
  font-size: 2.8rem;
  margin-bottom: 1rem;
  text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
}

.form-header p {
  color: #666;
  font-size: 1.2rem;
  font-weight: 500;
}

/* Quick Templates */
.quick-templates {
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  padding: 2.5rem;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.08), 0 1px 8px rgba(0,0,0,0.04);
  margin-bottom: 2.5rem;
  border: 1px solid rgba(58, 90, 64, 0.1);
  position: relative;
  overflow: hidden;
}

.quick-templates::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--bamboo-green) 0%, #4a7c59 50%, var(--bamboo-green) 100%);
}

.quick-templates h3 {
  color: var(--bamboo-green);
  font-family: 'Kalam', cursive;
  font-size: 1.6rem;
  margin-bottom: 2rem;
  text-align: center;
  position: relative;
  z-index: 1;
}

.template-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 1.25rem;
}

.template-btn {
  background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
  border: 2px solid rgba(58, 90, 64, 0.15);
  border-radius: 16px;
  padding: 1.75rem 1.25rem;
  cursor: pointer;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  font-weight: 600;
  color: var(--bamboo-green);
  position: relative;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.template-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(58, 90, 64, 0.05), transparent);
  transition: left 0.5s;
}

.template-btn:hover::before {
  left: 100%;
}

.template-btn:hover {
  background: linear-gradient(135deg, var(--light-green) 0%, rgba(207, 233, 185, 0.8) 100%);
  border-color: var(--bamboo-green);
  transform: translateY(-4px) scale(1.02);
  box-shadow: 0 8px 25px rgba(58, 90, 64, 0.15), 0 4px 12px rgba(0,0,0,0.08);
  color: #2d4a32;
}

.template-btn:active {
  transform: translateY(-2px) scale(1.01);
  transition: all 0.1s ease;
}

.template-icon {
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(58, 90, 64, 0.1) 0%, rgba(58, 90, 64, 0.05) 100%);
  border-radius: 12px;
  transition: all 0.3s ease;
}

.template-btn:hover .template-icon {
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #4a7c59 100%);
  transform: scale(1.1);
}

.template-btn:hover .template-icon i {
  color: white;
  transform: scale(1.1);
}

.template-icon i {
  font-size: 1.75rem;
  color: var(--bamboo-green);
  transition: all 0.3s ease;
}

.template-text {
  font-size: 0.9rem;
  text-align: center;
  font-weight: 600;
  line-height: 1.3;
  color: #2d4a32;
}

/* Form Sections */
.complaint-form {
  background: var(--white);
  padding: 2.5rem;
  border-radius: 15px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.form-section {
  margin-bottom: 2.5rem;
  padding-bottom: 2rem;
  border-bottom: 2px solid #f0f0f0;
}

.form-section:last-of-type {
  border-bottom: none;
  margin-bottom: 0;
}

.form-section h3 {
  color: var(--bamboo-green);
  font-family: 'Kalam', cursive;
  font-size: 1.4rem;
  margin-bottom: 1.5rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.form-section h3 .icon {
  font-size: 1.2rem;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
  margin-bottom: 1.5rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: var(--bamboo-green);
  font-size: 1rem;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 0.875rem;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.3s ease;
  background-color: #fafafa;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: var(--bamboo-green);
  background-color: var(--white);
  box-shadow: 0 0 0 3px rgba(58, 90, 64, 0.15), 0 4px 12px rgba(58, 90, 64, 0.08);
  transform: translateY(-1px);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.form-group small {
  display: block;
  margin-top: 0.5rem;
  color: #666;
  font-size: 0.9rem;
}

/* Priority Options */
.priority-options {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 1rem;
  margin-top: 0.5rem;
}

.priority-option {
  display: flex;
  align-items: center;
  cursor: pointer;
  padding: 0.75rem;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  transition: all 0.3s ease;
  background-color: #fafafa;
}

.priority-option:hover {
  background-color: #f0f0f0;
}

.priority-option input[type="radio"] {
  margin-right: 0.5rem;
  width: auto;
}

.priority-label {
  font-weight: 600;
  font-size: 0.9rem;
}

.priority-label.low { color: #28a745; }
.priority-label.medium { color: #ffc107; }
.priority-label.high { color: #fd7e14; }
.priority-label.urgent { color: #dc3545; }

.priority-option:has(input:checked) {
  border-color: var(--bamboo-green);
  background-color: var(--light-green);
}

/* Location Helper */
.location-helper {
  display: flex;
  gap: 1rem;
  margin-bottom: 1rem;
  flex-wrap: wrap;
}

.btn-outline {
  background: transparent;
  border: 2px solid var(--bamboo-green);
  color: var(--bamboo-green);
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-outline:hover {
  background-color: var(--bamboo-green);
  color: white;
}

.map-container {
  margin-top: 1rem;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  padding: 1rem;
  background-color: #fafafa;
  position: relative;
}

#map {
  height: 300px !important;
  width: 100% !important;
  border-radius: 8px;
  z-index: 1;
}

.map-container small {
  display: block;
  margin-top: 0.5rem;
  color: #666;
  font-style: italic;
}

/* File Upload */
.file-upload-area {
  border: 2px dashed #ccc;
  border-radius: 8px;
  padding: 2rem;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  background-color: #fafafa;
}

.file-upload-area:hover {
  border-color: var(--bamboo-green);
  background-color: #f0f8f0;
}

.upload-content .upload-icon {
  font-size: 3rem;
  color: var(--bamboo-green);
  margin-bottom: 1rem;
}

.upload-content p {
  font-weight: 600;
  color: var(--bamboo-green);
  margin-bottom: 0.5rem;
}

.file-preview {
  margin-top: 1rem;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
  gap: 1rem;
}

.file-preview-item {
  background: #f8f9fa;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  padding: 0.5rem;
  text-align: center;
  font-size: 0.8rem;
}

/* Form Actions */
.form-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  margin-top: 3rem;
  padding-top: 2rem;
  border-top: 2px solid #f0f0f0;
}

.btn {
  padding: 1rem 2rem;
  border: none;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  min-width: 150px;
  justify-content: center;
}

.btn-primary {
  background: linear-gradient(135deg, var(--bamboo-green) 0%, #2d4a32 50%, #1a2e1f 100%);
  color: white;
  box-shadow: 0 6px 20px rgba(58, 90, 64, 0.4), 0 2px 8px rgba(0,0,0,0.1);
  border: 1px solid rgba(255,255,255,0.1);
  position: relative;
  overflow: hidden;
}

.btn-primary::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
  transition: left 0.6s;
}

.btn-primary:hover::before {
  left: 100%;
}

.btn-primary:hover {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 10px 30px rgba(58, 90, 64, 0.5), 0 4px 12px rgba(0,0,0,0.15);
  background: linear-gradient(135deg, #4a7c59 0%, var(--bamboo-green) 50%, #2d4a32 100%);
}

.btn-primary:active {
  transform: translateY(-1px) scale(1.01);
  transition: all 0.1s ease;
}

.btn-secondary {
  background: linear-gradient(135deg, #6c757d 0%, #5a6268 50%, #495057 100%);
  color: white;
  box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4), 0 2px 8px rgba(0,0,0,0.1);
  border: 1px solid rgba(255,255,255,0.1);
  position: relative;
  overflow: hidden;
}

.btn-secondary::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
  transition: left 0.6s;
}

.btn-secondary:hover::before {
  left: 100%;
}

.btn-secondary:hover {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 10px 30px rgba(108, 117, 125, 0.5), 0 4px 12px rgba(0,0,0,0.15);
  background: linear-gradient(135deg, #868e96 0%, #6c757d 50%, #5a6268 100%);
}

.btn-secondary:active {
  transform: translateY(-1px) scale(1.01);
  transition: all 0.1s ease;
}

/* Form Messages */
.form-message {
  padding: 1rem;
  border-radius: 8px;
  margin-top: 1rem;
  font-weight: 600;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.form-message.success {
  background-color: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.form-message.error {
  background-color: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

/* Animations */
@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes slideOut {
  from {
    opacity: 1;
    transform: translateY(0);
  }
  to {
    opacity: 0;
    transform: translateY(-20px);
  }
}

@keyframes pulse {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .container {
    padding: 0 1rem;
  }

  .form-header h1 {
    font-size: 2.2rem;
  }

  .template-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .form-row {
    grid-template-columns: 1fr;
  }

  .priority-options {
    grid-template-columns: 1fr;
  }

  .form-actions {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }

  .complaint-form {
    padding: 1.5rem;
  }
}

@media (max-width: 480px) {
  .template-grid {
    grid-template-columns: 1fr;
  }

  .form-header h1 {
    font-size: 1.8rem;
  }
}
</style>

<script>
// Quick template functionality
document.addEventListener('DOMContentLoaded', function() {
  const templateButtons = document.querySelectorAll('.template-btn');
  const form = document.getElementById('complaintForm');
  const categorySelect = document.getElementById('category');
  const subjectInput = document.getElementById('subject');
  const descriptionTextarea = document.getElementById('description');
  
  const templates = {
    waste: {
      category: 'waste_management',
      subject: 'Waste Collection Issue',
      description: 'Please describe the waste collection problem you are experiencing. Include details about the location, type of waste, and how long the issue has been ongoing.'
    },
    road: {
      category: 'road_infrastructure',
      subject: 'Road/Street Problem',
      description: 'Please describe the road or street issue. Include details about the location, type of problem (potholes, flooding, etc.), and any safety concerns.'
    },
    water: {
      category: 'water_supply',
      subject: 'Water Supply Issue',
      description: 'Please describe the water supply problem. Include details about the location, type of issue (no water, low pressure, dirty water, etc.), and duration of the problem.'
    },
    safety: {
      category: 'safety_concerns',
      subject: 'Safety Concern',
      description: 'Please describe the safety concern. Include details about the location, type of safety issue, and any immediate risks to the community.'
    },
    noise: {
      category: 'noise_pollution',
      subject: 'Noise Complaint',
      description: 'Please describe the noise issue. Include details about the source of noise, time of day, duration, and how it affects you or the community.'
    },
    custom: {
      category: '',
      subject: '',
      description: ''
    }
  };
  
  templateButtons.forEach(button => {
    button.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      
      const template = this.dataset.template;
      const data = templates[template];
      
      if (template !== 'custom') {
        categorySelect.value = data.category;
        subjectInput.value = data.subject;
        // Show guidance as placeholder only; do not insert into the user's input
        descriptionTextarea.value = '';
        descriptionTextarea.placeholder = data.description || '';
      } else {
        // Clear form for custom
        categorySelect.value = '';
        subjectInput.value = '';
        descriptionTextarea.value = '';
        descriptionTextarea.placeholder = 'Please provide detailed information about your complaint. Include specific details like time, date, and any relevant information.';
      }
      
      // Scroll to form
      form.scrollIntoView({ behavior: 'smooth' });
    });
  });
  
  // File upload functionality
  const fileUploadArea = document.getElementById('fileUploadArea');
  const fileInput = document.getElementById('attachments');
  const filePreview = document.getElementById('filePreview');
  
  fileUploadArea.addEventListener('click', () => fileInput.click());
  
  fileUploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = 'var(--bamboo-green)';
    fileUploadArea.style.backgroundColor = '#f0f8f0';
  });
  
  fileUploadArea.addEventListener('dragleave', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = '#ccc';
    fileUploadArea.style.backgroundColor = '#fafafa';
  });
  
  fileUploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    fileUploadArea.style.borderColor = '#ccc';
    fileUploadArea.style.backgroundColor = '#fafafa';
    
    const files = e.dataTransfer.files;
    fileInput.files = files;
    handleFilePreview(files);
  });
  
  fileInput.addEventListener('change', (e) => {
    handleFilePreview(e.target.files);
  });
  
  function handleFilePreview(files) {
    filePreview.innerHTML = '';
    
    Array.from(files).forEach((file, index) => {
      const fileItem = document.createElement('div');
      fileItem.className = 'file-preview-item';
      fileItem.innerHTML = `
        <div>📄</div>
        <div>${file.name}</div>
        <div>${(file.size / 1024 / 1024).toFixed(2)} MB</div>
      `;
      filePreview.appendChild(fileItem);
    });
  }
  
  // Location helper functionality
  const getLocationBtn = document.getElementById('getLocationBtn');
  const showMapBtn = document.getElementById('showMapBtn');
  const mapContainer = document.getElementById('mapContainer');
  const locationInput = document.getElementById('location');
  
  getLocationBtn.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    if (navigator.geolocation) {
      getLocationBtn.innerHTML = '<i class="icon">⏳</i> Getting Location...';
      getLocationBtn.disabled = true;
      
      navigator.geolocation.getCurrentPosition(
        function(position) {
          const lat = position.coords.latitude;
          const lng = position.coords.longitude;
          
          // Use a simple reverse geocoding approach
          fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=en`)
            .then(response => response.json())
            .then(data => {
              if (data.locality) {
                locationInput.value = `${data.locality}, ${data.principalSubdivision || 'Leyte'}`;
              } else {
                locationInput.value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
              }
              
              // Update map if it's open
              if (map && marker) {
                marker.setLatLng([lat, lng]);
                map.setView([lat, lng], 15);
              }
              
              getLocationBtn.innerHTML = '<i class="icon">✅</i> Location Found';
              setTimeout(() => {
                getLocationBtn.innerHTML = '<i class="icon">📍</i> Use My Current Location';
                getLocationBtn.disabled = false;
              }, 2000);
            })
            .catch(() => {
              locationInput.value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
              
              // Update map if it's open
              if (map && marker) {
                marker.setLatLng([lat, lng]);
                map.setView([lat, lng], 15);
              }
              
              getLocationBtn.innerHTML = '<i class="icon">✅</i> Location Found';
              setTimeout(() => {
                getLocationBtn.innerHTML = '<i class="icon">📍</i> Use My Current Location';
                getLocationBtn.disabled = false;
              }, 2000);
            });
        },
        function(error) {
          alert('Unable to get your location. Please enter it manually.');
          getLocationBtn.innerHTML = '<i class="icon">📍</i> Use My Current Location';
          getLocationBtn.disabled = false;
        }
      );
    } else {
      alert('Geolocation is not supported by this browser.');
    }
  });
  
  let map = null;
  let marker = null;
  
  showMapBtn.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    if (mapContainer.style.display === 'none') {
      mapContainer.style.display = 'block';
      showMapBtn.innerHTML = '<i class="icon">🗺️</i> Hide Map';
      
      // Initialize interactive map
      setTimeout(() => {
        initMap();
      }, 100);
    } else {
      mapContainer.style.display = 'none';
      showMapBtn.innerHTML = '<i class="icon">🗺️</i> Open Map';
      if (map) {
        map.remove();
        map = null;
        marker = null;
      }
    }
  });
  
  function initMap() {
    const mapDiv = document.getElementById('map');
    
    // Center on Dulag, Leyte coordinates
    const dulagCoords = [10.9542, 125.0331];
    
    // Initialize map
    map = L.map('map').setView(dulagCoords, 13);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    // Add marker for Dulag
    marker = L.marker(dulagCoords, {
      draggable: true
    }).addTo(map);
    
    marker.bindPopup('<b>Dulag, Leyte</b><br>Click and drag to select exact location');
    
    // Update location input when marker is moved
    marker.on('dragend', function(e) {
      const lat = e.target.getLatLng().lat.toFixed(6);
      const lng = e.target.getLatLng().lng.toFixed(6);
      locationInput.value = `Lat: ${lat}, Lng: ${lng}`;
    });
    
    // Add click event to map
    map.on('click', function(e) {
      const lat = e.latlng.lat.toFixed(6);
      const lng = e.latlng.lng.toFixed(6);
      
      // Move marker to clicked location
      marker.setLatLng([lat, lng]);
      locationInput.value = `Lat: ${lat}, Lng: ${lng}`;
    });
    
    // Add control buttons
    const controlDiv = document.createElement('div');
    controlDiv.style.cssText = 'position: absolute; top: 10px; right: 10px; z-index: 1000; display: flex; flex-direction: column; gap: 5px;';
    
    const centerBtn = document.createElement('button');
    centerBtn.innerHTML = '📍 Center on Dulag';
    centerBtn.type = 'button'; // Prevent form submission
    centerBtn.style.cssText = 'background: var(--bamboo-green); color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;';
    centerBtn.onclick = (e) => {
      e.preventDefault();
      e.stopPropagation();
      map.setView(dulagCoords, 13);
    };
    
    const clearBtn = document.createElement('button');
    clearBtn.innerHTML = '🗑️ Clear Location';
    clearBtn.type = 'button'; // Prevent form submission
    clearBtn.style.cssText = 'background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;';
    clearBtn.onclick = (e) => {
      e.preventDefault();
      e.stopPropagation();
      locationInput.value = '';
      marker.setLatLng(dulagCoords);
      map.setView(dulagCoords, 13);
    };
    
    controlDiv.appendChild(centerBtn);
    controlDiv.appendChild(clearBtn);
    mapDiv.appendChild(controlDiv);
  }
  
  // Form validation and submission handling
  form.addEventListener('submit', function(e) {
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    requiredFields.forEach(field => {
      if (!field.value.trim()) {
        field.style.borderColor = '#dc3545';
        isValid = false;
      } else {
        field.style.borderColor = '#e0e0e0';
      }
    });

    if (!isValid) {
      e.preventDefault();
      showFormMessage('Please fill in all required fields.', 'error');
      return;
    }

    // Show loading state
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="icon">⏳</i> Submitting...';
    submitBtn.disabled = true;
    submitBtn.style.opacity = '0.7';

    // Add loading animation to button
    submitBtn.style.animation = 'pulse 1.5s infinite';

    // Simulate form submission (replace with actual AJAX if needed)
    setTimeout(() => {
      // Reset button state
      submitBtn.innerHTML = originalText;
      submitBtn.disabled = false;
      submitBtn.style.opacity = '1';
      submitBtn.style.animation = '';

      // Show success message
      showFormMessage('Your complaint has been submitted successfully! You will receive a confirmation email shortly.', 'success');

      // Optional: Reset form after success
      // form.reset();
    }, 2000); // Simulate 2-second submission time
  });

  function showFormMessage(message, type) {
    const messageDiv = document.getElementById('formMessage');
    messageDiv.textContent = message;
    messageDiv.className = `form-message ${type}`;
    messageDiv.style.display = 'block';

    // Add animation
    messageDiv.style.animation = 'slideIn 0.5s ease-out';

    // Auto-hide after 5 seconds
    setTimeout(() => {
      messageDiv.style.animation = 'slideOut 0.5s ease-out';
      setTimeout(() => {
        messageDiv.style.display = 'none';
      }, 500);
    }, 5000);

    // Scroll to message
    messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
});
</script>

<!-- Leaflet JavaScript for interactive map -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<?php include 'includes/footer.php'; ?>
