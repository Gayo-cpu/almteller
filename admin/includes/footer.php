<?php
/**
 * Admin Layout Footer
 * Include this at the bottom of every admin page
 */
?>
    </div> <!-- end main-content -->
    </div> <!-- end wrapper -->

    <!-- Scripts -->
    <script src="/admin/js/admin.js"></script>
    
    <?php if (isset($customJS)): ?>
        <script src="<?php echo esc($customJS); ?>"></script>
    <?php endif; ?>

    <!-- Toast container ready -->
    <div id="toast-container"></div>

    <!-- Global error handler -->
    <script>
        window.addEventListener('error', function(event) {
            console.error('Error:', event.error);
            Toast.error('An unexpected error occurred. Please check the console.');
        });

        window.addEventListener('unhandledrejection', function(event) {
            console.error('Promise rejected:', event.reason);
            Toast.error('An error occurred. Please try again.');
        });
    </script>
</body>
</html>
