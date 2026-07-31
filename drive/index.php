<?php
$pageTitle = 'My Drive';
$currentPage = 'drive';
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

requireAuth();

// Setup Layout
require_once '../layout/header.php';
?>

<div class="app-container">
    <?php require_once '../layout/sidebar.php'; ?>
    
    <main class="main-content">
        <?php require_once '../layout/navbar.php'; ?>
        
        <div class="content-area position-relative">
            
            <!-- Breadcrumb & Toolbar -->
            <div class="breadcrumb-container">
                <div class="breadcrumb-list" id="breadcrumb">
                    <div class="breadcrumb-item active">
                        <span>My Drive</span>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div class="empty-state" id="emptyState" style="display: none;">
                <i class="fas fa-folder-open empty-icon"></i>
                <h3 class="empty-title">Tempat yang tepat untuk file Anda</h3>
                <p class="empty-text">Gunakan tombol Baru atau tarik file ke sini untuk menyimpan file pertama Anda.</p>
                <button class="btn btn-primary px-4 py-2 mt-2" onclick="$('#fileUploadInput').click();">
                    <i class="fas fa-cloud-upload-alt me-2"></i> Upload File
                </button>
            </div>

            <!-- Grid View Container -->
            <div class="file-grid" id="fileGrid" style="display: none;">
                <!-- Populated by JS -->
            </div>

            <!-- List View Container -->
            <div class="file-list" id="fileList" style="display: none;">
                <div class="list-header">
                    <div class="list-header-name">Nama</div>
                    <div class="list-header-date">Tanggal diubah</div>
                    <div class="list-header-size">Ukuran File</div>
                    <div></div>
                </div>
                <div class="list-body">
                    <!-- Populated by JS -->
                </div>
            </div>
            
            <!-- Dropzone Overlay (Triggered by drag over body/content area) -->
            <div class="dropzone-overlay" id="dropzoneOverlay">
                <i class="fas fa-cloud-upload-alt"></i>
                <h2>Lepaskan file untuk mengunggah</h2>
            </div>

        </div>
    </main>
</div>

<!-- Context Menu implementation can be done via SweetAlert logic in drive.js -->

<?php require_once '../layout/footer.php'; ?>
