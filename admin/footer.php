      </div>
    </main>
  </div>

  <script src="assets/js/admin.js"></script>
  <script>
    function toggleSidebar() {
      document.querySelector('.admin-sidebar').classList.toggle('collapsed');
      document.querySelector('.admin-main').classList.toggle('sidebar-collapsed');
    }

    // Auto-hide sidebar on mobile
    if (window.innerWidth <= 768) {
      document.querySelector('.admin-sidebar').classList.add('collapsed');
      document.querySelector('.admin-main').classList.add('sidebar-collapsed');
    }

    // Handle window resize
    window.addEventListener('resize', function() {
      if (window.innerWidth <= 768) {
        document.querySelector('.admin-sidebar').classList.add('collapsed');
        document.querySelector('.admin-main').classList.add('sidebar-collapsed');
      } else {
        document.querySelector('.admin-sidebar').classList.remove('collapsed');
        document.querySelector('.admin-main').classList.remove('sidebar-collapsed');
      }
    });
  </script>
</body>
</html>
