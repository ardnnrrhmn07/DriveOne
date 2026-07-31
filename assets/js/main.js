/**
 * DriveOne - Main Application Scripts
 * Handles global UI interactions, sidebar, theme toggle
 */

$(document).ready(function() {
    // ----------------------------------------------------------------------
    // 1. Sidebar Toggle (Mobile & Desktop)
    // ----------------------------------------------------------------------
    const $sidebar = $('#sidebar');
    const $sidebarBackdrop = $('#sidebarBackdrop');
    
    $('#sidebarToggle').on('click', function() {
        $sidebar.toggleClass('show');
        $sidebarBackdrop.toggleClass('show');
    });

    $('#sidebarClose, #sidebarBackdrop').on('click', function() {
        $sidebar.removeClass('show');
        $sidebarBackdrop.removeClass('show');
    });

    // ----------------------------------------------------------------------
    // 2. Dark Mode Toggle
    // ----------------------------------------------------------------------
    const $darkModeToggle = $('#darkModeToggle');
    const $html = $('html');
    
    // Check saved preference
    const savedTheme = localStorage.getItem('driveone_theme');
    if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        $html.attr('data-theme', 'dark');
        $darkModeToggle.find('i').removeClass('fa-moon').addClass('fa-sun');
    }

    $darkModeToggle.on('click', function() {
        const isDark = $html.attr('data-theme') === 'dark';
        
        if (isDark) {
            $html.attr('data-theme', 'light');
            localStorage.setItem('driveone_theme', 'light');
            $(this).find('i').removeClass('fa-sun').addClass('fa-moon');
        } else {
            $html.attr('data-theme', 'dark');
            localStorage.setItem('driveone_theme', 'dark');
            $(this).find('i').removeClass('fa-moon').addClass('fa-sun');
        }
    });

    // ----------------------------------------------------------------------
    // 3. Dropdowns (User Menu & New Button)
    // ----------------------------------------------------------------------
    const $userAvatarBtn = $('#userAvatarBtn');
    const $userDropdown = $('#userDropdown');
    const $btnNew = $('#btnNew');
    const $newDropdown = $('#newDropdown');

    $userAvatarBtn.on('click', function(e) {
        e.stopPropagation();
        $userDropdown.toggleClass('show');
        $newDropdown.removeClass('show'); // Close others
    });

    $btnNew.on('click', function(e) {
        e.stopPropagation();
        $newDropdown.toggleClass('show');
        $userDropdown.removeClass('show'); // Close others
    });

    // Close dropdowns when clicking outside
    $(document).on('click', function() {
        $userDropdown.removeClass('show');
        $newDropdown.removeClass('show');
    });

    // Prevent closing when clicking inside dropdown
    $userDropdown.on('click', function(e) {
        e.stopPropagation();
    });

    // ----------------------------------------------------------------------
    // 4. Upload Panel Minimize/Close
    // ----------------------------------------------------------------------
    const $uploadPanel = $('#uploadPanel');
    const $uploadPanelBody = $('#uploadPanelBody');
    const $uploadPanelToggle = $('#uploadPanelToggle');
    
    $('#uploadPanelClose').on('click', function() {
        $uploadPanel.hide();
        // Option to clear list here if desired
    });

    $uploadPanelToggle.on('click', function() {
        $uploadPanelBody.slideToggle(200);
        const $icon = $(this).find('i');
        if ($icon.hasClass('fa-chevron-down')) {
            $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
        } else {
            $icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
        }
    });

    // ----------------------------------------------------------------------
    // 5. Initialize AOS (Animate on Scroll)
    // ----------------------------------------------------------------------
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 600,
            once: true,
            offset: 50
        });
    }

    // ----------------------------------------------------------------------
    // 6. Global AJAX Error Handler
    // ----------------------------------------------------------------------
    $(document).ajaxError(function(event, jqxhr, settings, thrownError) {
        if (jqxhr.status === 401) {
            // Unauthorized - redirect to login
            window.location.href = (APP.baseUrl || '') + '/login/';
        }
    });
});

/**
 * Format bytes to human readable size
 */
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

/**
 * Get file icon based on extension (Client-side helper matching PHP)
 */
function getFileIconClass(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const icons = {
        // Documents
        'pdf':  'fas fa-file-pdf text-danger',
        'doc':  'fas fa-file-word text-primary',
        'docx': 'fas fa-file-word text-primary',
        'xls':  'fas fa-file-excel text-success',
        'xlsx': 'fas fa-file-excel text-success',
        'ppt':  'fas fa-file-powerpoint text-warning',
        'pptx': 'fas fa-file-powerpoint text-warning',
        'txt':  'fas fa-file-alt text-secondary',
        'csv':  'fas fa-file-csv text-success',
        // Images
        'jpg':  'fas fa-file-image text-info',
        'jpeg': 'fas fa-file-image text-info',
        'png':  'fas fa-file-image text-info',
        'gif':  'fas fa-file-image text-info',
        'svg':  'fas fa-file-image text-info',
        'webp': 'fas fa-file-image text-info',
        // Videos
        'mp4':  'fas fa-file-video text-danger',
        'avi':  'fas fa-file-video text-danger',
        'mkv':  'fas fa-file-video text-danger',
        'mov':  'fas fa-file-video text-danger',
        // Audio
        'mp3':  'fas fa-file-audio text-purple',
        'wav':  'fas fa-file-audio text-purple',
        'ogg':  'fas fa-file-audio text-purple',
        // Archives
        'zip':  'fas fa-file-archive text-warning',
        'rar':  'fas fa-file-archive text-warning',
        '7z':   'fas fa-file-archive text-warning',
        // Code
        'html': 'fas fa-file-code text-info',
        'css':  'fas fa-file-code text-info',
        'js':   'fas fa-file-code text-warning',
        'php':  'fas fa-file-code text-primary',
        'py':   'fas fa-file-code text-success',
        'json': 'fas fa-file-code text-secondary'
    };
    return icons[ext] || 'fas fa-file text-secondary';
}
