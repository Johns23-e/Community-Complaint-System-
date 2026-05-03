<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Community Complaint System</title>
  <!-- Favicon (tab logo) -->
  <link rel="icon" type="image/jpg" href="assets/images/DULAG.jpg" />

  <!-- CSS -->

  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@700&family=Open+Sans&display=swap" rel="stylesheet">
  <!-- Leaflet CSS for interactive map -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  
  <!-- PWA Meta Tags -->
  <meta name="application-name" content="Dulag CCS">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Dulag CCS">
  <meta name="description" content="Community Complaint System for Dulag, Leyte">
  <meta name="format-detection" content="telephone=no">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="msapplication-config" content="/browserconfig.xml">
  <meta name="msapplication-TileColor" content="#3a5a40">
  <meta name="msapplication-tap-highlight" content="no">
  <meta name="theme-color" content="#3a5a40">
  
  <!-- PWA Manifest -->
  <link rel="manifest" href="/manifest.json">
  
  <!-- Apple Touch Icons -->
  <link rel="apple-touch-icon" href="/assets/images/logos/dulag-ccs-logo-152.png">
  <link rel="apple-touch-icon" sizes="152x152" href="/assets/images/logos/dulag-ccs-logo-152.png">
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/logos/dulag-ccs-logo-192.png">
  
  <!-- Favicons -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/logos/dulag-ccs-logo-72.png">
  <link rel="icon" type="image/png" sizes="16x16" href="/assets/images/logos/dulag-ccs-logo-72.png">
  
  <!-- Microsoft Tiles -->
  <meta name="msapplication-TileImage" content="/assets/images/logos/dulag-ccs-logo-144.png">
  <meta name="msapplication-TileColor" content="#3a5a40">
</head>
<body>
  <header class="navbar">
    <div class="logo">
      <img src="assets/images/DULAG.jpg" alt="Dulag Community Complaint System" class="logo-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
      <span class="logo-emoji">🌿</span>
      <span class="logo-text">Dulag CCS</span>
    </div>
    <nav class="nav-links" id="navLinks">
      <a href="index.php">Home</a>
      <a href="announcements.php">Announcements</a>
      <a href="review.php" class="review-btn">Review</a>
      <a href="register.php" class="login-btn" style="margin-right:0.35rem;">Register</a>
      <a href="login.php" class="login-btn">Staff login</a>
    </nav>
    <div class="menu-toggle" onclick="toggleMenu()">☰</div>
  </header>

  <script>
    function toggleMenu() {
      document.getElementById('navLinks').classList.toggle('active');
    }
    
    // Register Service Worker for PWA functionality
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
          .then(function(registration) {
            console.log('Service Worker registered successfully:', registration.scope);
          })
          .catch(function(error) {
            console.log('Service Worker registration failed:', error);
          });
      });
    }
    
    // PWA Install Prompt
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', function(e) {
      e.preventDefault();
      deferredPrompt = e;
      
      // Show install button
      const installBtn = document.getElementById('install-btn');
      if (installBtn) {
        installBtn.style.display = 'block';
        installBtn.addEventListener('click', function() {
          deferredPrompt.prompt();
          deferredPrompt.userChoice.then(function(choiceResult) {
            if (choiceResult.outcome === 'accepted') {
              console.log('User accepted the install prompt');
            }
            deferredPrompt = null;
          });
        });
      }
    });
  </script>
  
  <!-- PWA Installation Script -->
  <script src="assets/js/pwa.js"></script>