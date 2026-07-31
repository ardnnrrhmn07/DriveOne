<?php
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

requireAuth();
refreshStorageUsed($pdo);
$user = currentUser();

// Setup Layout
require_once '../layout/header.php';
?>

<div class="app-container">
    <?php require_once '../layout/sidebar.php'; ?>
    
    <main class="main-content">
        <?php require_once '../layout/navbar.php'; ?>
        
        <div class="content-area">
            <div class="breadcrumb-container">
                <div class="breadcrumb-list">
                    <div class="breadcrumb-item active">
                        <span>Dashboard</span>
                    </div>
                </div>
            </div>

            <!-- Stat Cards -->
            <div class="dashboard-grid">
                <!-- Storage Stat -->
                <div class="stat-card" data-aos="fade-up" data-aos-delay="0">
                    <div class="stat-icon primary">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo formatFileSize($user['storage_used']); ?></div>
                        <div class="stat-label">Terpakai dari <?php echo formatFileSize($user['storage_limit']); ?></div>
                    </div>
                </div>

                <!-- Total Files -->
                <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-icon info">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value" id="statFiles">0</div>
                        <div class="stat-label">Total File</div>
                    </div>
                </div>

                <!-- Total Folders -->
                <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-icon warning">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value" id="statFolders">0</div>
                        <div class="stat-label">Total Folder</div>
                    </div>
                </div>
                
                <!-- Quick Access -->
                <a href="<?php echo BASE_URL; ?>drive/" class="stat-card" style="text-decoration: none;" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-icon success">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value">Buka Drive</div>
                        <div class="stat-label">Ke file manager</div>
                    </div>
                </a>
            </div>

            <div class="row">
                <!-- Recent Files -->
                <div class="col-lg-8 mb-4">
                    <div class="section-header">
                        File Terbaru
                    </div>
                    <div class="bg-surface rounded border p-3">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="text-secondary" style="font-size: 0.9rem;">
                                    <tr>
                                        <th>Nama File</th>
                                        <th>Ukuran</th>
                                        <th>Tanggal Upload</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="recentFilesTable">
                                    <tr>
                                        <td colspan="4" class="text-center py-4">
                                            <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Timeline -->
                <div class="col-lg-4 mb-4">
                    <div class="section-header">
                        Aktivitas Terakhir
                    </div>
                    <div class="bg-surface rounded border p-3" style="max-height: 400px; overflow-y: auto;">
                        <ul class="list-unstyled mb-0" id="activityTimeline">
                            <li class="text-center py-4">
                                <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- Load Dashboard Data -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Load Stats & Data via AJAX after page loads
    setTimeout(() => {
        if(typeof $ !== 'undefined') {
            $.ajax({
                url: APP.baseUrl + 'ajax/dashboard.php',
                type: 'GET',
                data: { action: 'init' },
                dataType: 'json',
                success: function(res) {
                    if(res.status) {
                        $('#statFiles').text(res.data.total_files);
                        $('#statFolders').text(res.data.total_folders);
                        
                        // Render Recent Files
                        let recentHtml = '';
                        if(res.data.recent_files.length > 0) {
                            res.data.recent_files.forEach(f => {
                                const iconClass = getFileIconClass(f.nama_asli);
                                recentHtml += `
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="${iconClass} fs-5"></i>
                                                <span class="text-truncate" style="max-width: 200px;" title="${f.nama_asli}">${f.nama_asli}</span>
                                            </div>
                                        </td>
                                        <td>${formatBytes(f.ukuran)}</td>
                                        <td>${new Date(f.created_at).toLocaleDateString('id-ID', {day:'numeric', month:'short'})}</td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-light" onclick="window.location.href='${APP.baseUrl}ajax/files.php?action=download&id=${f.id}'">
                                                <i class="fas fa-download text-secondary"></i>
                                            </button>
                                        </td>
                                    </tr>
                                `;
                            });
                        } else {
                            recentHtml = `<tr><td colspan="4" class="text-center text-muted py-3">Belum ada file.</td></tr>`;
                        }
                        $('#recentFilesTable').html(recentHtml);
                        
                        // Render Activity
                        let activityHtml = '';
                        if(res.data.activities.length > 0) {
                            res.data.activities.forEach(a => {
                                let icon = 'fa-info-circle text-primary';
                                if(a.action === 'upload') icon = 'fa-upload text-success';
                                else if(a.action === 'create') icon = 'fa-folder-plus text-info';
                                else if(a.action === 'delete') icon = 'fa-trash text-danger';
                                else if(a.action === 'rename') icon = 'fa-edit text-warning';
                                
                                activityHtml += `
                                    <li class="d-flex mb-3">
                                        <div class="me-3 mt-1">
                                            <i class="fas ${icon}"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-primary" style="font-size: 0.95rem;">${a.action.toUpperCase()}</div>
                                            <div class="text-secondary" style="font-size: 0.85rem;">${a.target_name}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">${new Date(a.created_at).toLocaleString('id-ID')}</div>
                                        </div>
                                    </li>
                                `;
                            });
                        } else {
                            activityHtml = `<li class="text-center text-muted py-3">Belum ada aktivitas.</li>`;
                        }
                        $('#activityTimeline').html(activityHtml);
                    }
                }
            });
        }
    }, 100);
});
</script>

<?php require_once '../layout/footer.php'; ?>
