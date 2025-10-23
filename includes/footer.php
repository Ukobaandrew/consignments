<?php
/**
 * Common Footer Template
 * Included at the bottom of every page
 */
?>
    
    <!-- Common JavaScript -->
    <script>
        // Common utility functions
        function confirmAction(message) {
            return confirm(message || 'Are you sure you want to perform this action?');
        }
        
        function showLoading() {
            document.body.innerHTML += '<div id="loadingOverlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;display:flex;align-items:center;justify-content:center;color:white;font-size:20px;">Loading...</div>';
        }
        
        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if (overlay) overlay.remove();
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // CSRF token for AJAX requests
        const csrfToken = '<?php echo generateCSRFToken(); ?>';
    </script>
</body>
</html>