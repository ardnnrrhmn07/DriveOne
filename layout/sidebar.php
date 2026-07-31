<?php
$user = currentUser();
$base_url = BASE_URL;
$storageUsed = $user['storage_used'] ?? 0;
$storageLimit = $user['storage_limit'] ?? DEFAULT_STORAGE_LIMIT;
$storagePercent = $storageLimit > 0 ? round(($storageUsed / $storageLimit) * 100, 1) : 0;
$currentPage = $currentPage ?? '';
?>

<!-- =====================================================
     SIDEBAR — DriveOne (Google Drive Inspired)
     ===================================================== -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-inner">
        <!-- Logo -->
        <div class="sidebar-logo">
            <a href="<?php echo $base_url; ?>dashboard/" class="logo-link">
                <div class="logo-icon">
                    <i class="fas fa-cloud"></i>
                </div>
                <span class="logo-text">DriveOne</span>
            </a>
            <button class="sidebar-close d-lg-none" id="sidebarClose" title="Close Sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- New Button -->
        <div class="sidebar-new-btn">
            <button class="btn-new" id="btnNew" title="Buat Baru">
                <i class="fas fa-plus"></i>
                <span>Baru</span>
            </button>
            <!-- New Dropdown -->
            <div class="new-dropdown" id="newDropdown">
                <button class="new-dropdown-item" id="btnNewFolder">
                    <i class="fas fa-folder-plus"></i>
                    <span>Folder Baru</span>
                </button>
                <div class="new-dropdown-divider"></div>
                <button class="new-dropdown-item" id="btnUploadFile">
                    <i class="fas fa-file-upload"></i>
                    <span>Upload File</span>
                </button>
                <button class="new-dropdown-item" id="btnUploadFolder">
                    <i class="fas fa-folder-open"></i>
                    <span>Upload Folder</span>
                </button>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="sidebar-nav">
            <ul class="nav-list">
                <li>
                    <a href="<?php echo $base_url; ?>dashboard/" class="nav-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo $base_url; ?>drive/" class="nav-item <?php echo $currentPage === 'drive' ? 'active' : ''; ?>">
                        <i class="fas fa-hard-drive"></i>
                        <span>My Drive</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="nav-item disabled" title="Coming Soon — Tahap 2">
                        <i class="fas fa-users"></i>
                        <span>Shared with me</span>
                        <span class="nav-badge">Soon</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo $base_url; ?>drive/?view=recent" class="nav-item <?php echo $currentPage === 'recent' ? 'active' : ''; ?>">
                        <i class="fas fa-clock"></i>
                        <span>Recent</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="nav-item disabled" title="Coming Soon — Tahap 2">
                        <i class="fas fa-star"></i>
                        <span>Starred</span>
                        <span class="nav-badge">Soon</span>
                    </a>
                </li>
                <li>
                    <a href="#" class="nav-item disabled" title="Coming Soon — Tahap 2">
                        <i class="fas fa-trash"></i>
                        <span>Trash</span>
                        <span class="nav-badge">Soon</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Storage Indicator -->
        <div class="sidebar-storage">
            <div class="storage-header">
                <i class="fas fa-cloud"></i>
                <span>Storage</span>
            </div>
            <div class="storage-bar">
                <div class="storage-bar-fill" style="width: <?php echo min($storagePercent, 100); ?>%;" data-percent="<?php echo $storagePercent; ?>"></div>
            </div>
            <div class="storage-text">
                <span><?php echo formatFileSize($storageUsed); ?></span>
                <span>dari <?php echo formatFileSize($storageLimit); ?></span>
            </div>
        </div>
    </div>
</aside>

<!-- Sidebar Backdrop (Mobile) -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Hidden File Inputs -->
<input type="file" id="fileUploadInput" multiple style="display:none;">
<input type="file" id="folderUploadInput" webkitdirectory directory multiple style="display:none;">
