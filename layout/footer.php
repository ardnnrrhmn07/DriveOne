<?php $base_url = BASE_URL; ?>

<!-- Upload Progress Panel -->
<div class="upload-panel" id="uploadPanel" style="display:none;">
    <div class="upload-panel-header" id="uploadPanelHeader">
        <span class="upload-panel-title">
            <i class="fas fa-cloud-upload-alt"></i>
            <span id="uploadPanelTitle">Uploading...</span>
        </span>
        <div class="upload-panel-actions">
            <button class="upload-panel-btn" id="uploadPanelToggle" title="Minimize">
                <i class="fas fa-chevron-down"></i>
            </button>
            <button class="upload-panel-btn" id="uploadPanelClose" title="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    <div class="upload-panel-body" id="uploadPanelBody">
        <!-- Upload items will be added dynamically -->
    </div>
</div>

<!-- Footer -->
<footer class="app-footer">
    <div class="footer-inner">
        <span>&copy; <?php echo date('Y'); ?> DriveOne v<?php echo APP_VERSION; ?></span>
        <span>Your Personal Cloud Storage</span>
    </div>
</footer>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Bootstrap 5 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- AOS Animation -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<!-- App Config (JS) -->
<script>
    const APP = {
        baseUrl: '<?php echo $base_url; ?>',
        userId: <?php echo $_SESSION['user_id'] ?? 0; ?>,
        csrfToken: '<?php echo generateCSRFToken(); ?>',
        maxFileSize: <?php echo MAX_FILE_SIZE; ?>,
        maxUploadFiles: <?php echo MAX_UPLOAD_FILES; ?>
    };
</script>

<!-- Custom JS -->
<script src="<?php echo $base_url; ?>assets/js/main.js"></script>

</body>
</html>
