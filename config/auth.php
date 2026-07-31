<?php
// =====================================================
// Authentication Middleware — DriveOne
// =====================================================

session_name('driveone_session');
session_start();

require_once __DIR__ . '/app.php';

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'            => $_SESSION['user_id'],
        'nama'          => $_SESSION['user_nama'] ?? '',
        'email'         => $_SESSION['user_email'] ?? '',
        'role'          => $_SESSION['user_role'] ?? 'user',
        'avatar'        => $_SESSION['user_avatar'] ?? null,
        'storage_limit' => $_SESSION['storage_limit'] ?? DEFAULT_STORAGE_LIMIT,
        'storage_used'  => $_SESSION['storage_used'] ?? 0,
    ];
}

/**
 * Require authentication — redirect to login if not logged in
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login/');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireAuth();
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        header('Location: ' . BASE_URL . 'dashboard/');
        exit;
    }
}

/**
 * Redirect if already logged in
 */
function redirectIfAuth() {
    if (isLoggedIn()) {
        header('Location: ' . BASE_URL . 'dashboard/');
        exit;
    }
}

/**
 * Set user session after login
 */
function setUserSession($user) {
    $_SESSION['user_id']      = $user['id'];
    $_SESSION['user_nama']    = $user['nama'];
    $_SESSION['user_email']   = $user['email'];
    $_SESSION['user_role']    = $user['role'];
    $_SESSION['user_avatar']  = $user['avatar'];
    $_SESSION['storage_limit'] = $user['storage_limit'];
    $_SESSION['storage_used']  = $user['storage_used'];
}

/**
 * Destroy user session (logout)
 */
function destroySession() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format file size to human readable
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Get file icon class based on extension
 */
function getFileIcon($extension) {
    $icons = [
        // Documents
        'pdf'  => 'fas fa-file-pdf text-danger',
        'doc'  => 'fas fa-file-word text-primary',
        'docx' => 'fas fa-file-word text-primary',
        'xls'  => 'fas fa-file-excel text-success',
        'xlsx' => 'fas fa-file-excel text-success',
        'ppt'  => 'fas fa-file-powerpoint text-warning',
        'pptx' => 'fas fa-file-powerpoint text-warning',
        'txt'  => 'fas fa-file-alt text-secondary',
        'csv'  => 'fas fa-file-csv text-success',
        // Images
        'jpg'  => 'fas fa-file-image text-info',
        'jpeg' => 'fas fa-file-image text-info',
        'png'  => 'fas fa-file-image text-info',
        'gif'  => 'fas fa-file-image text-info',
        'svg'  => 'fas fa-file-image text-info',
        'webp' => 'fas fa-file-image text-info',
        // Videos
        'mp4'  => 'fas fa-file-video text-danger',
        'avi'  => 'fas fa-file-video text-danger',
        'mkv'  => 'fas fa-file-video text-danger',
        'mov'  => 'fas fa-file-video text-danger',
        // Audio
        'mp3'  => 'fas fa-file-audio text-purple',
        'wav'  => 'fas fa-file-audio text-purple',
        'ogg'  => 'fas fa-file-audio text-purple',
        // Archives
        'zip'  => 'fas fa-file-archive text-warning',
        'rar'  => 'fas fa-file-archive text-warning',
        '7z'   => 'fas fa-file-archive text-warning',
        // Code
        'html' => 'fas fa-file-code text-info',
        'css'  => 'fas fa-file-code text-info',
        'js'   => 'fas fa-file-code text-warning',
        'php'  => 'fas fa-file-code text-primary',
        'py'   => 'fas fa-file-code text-success',
        'json' => 'fas fa-file-code text-secondary',
    ];
    return $icons[strtolower($extension)] ?? 'fas fa-file text-secondary';
}

/**
 * Log activity
 */
function logActivity($pdo, $userId, $action, $targetType, $targetId, $targetName, $detail = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $sql = "INSERT INTO activity_logs (user_id, action, target_type, target_id, target_name, detail, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    dbQuery($pdo, $sql, [$userId, $action, $targetType, $targetId, $targetName, $detail, $ip]);
}

/**
 * Sanitize filename
 */
function sanitizeFilename($filename) {
    // Remove any path components
    $filename = basename($filename);
    // Replace dangerous characters
    $filename = preg_replace('/[^\w\s\-\.\(\)]/', '', $filename);
    // Collapse multiple spaces/dots
    $filename = preg_replace('/\.{2,}/', '.', $filename);
    $filename = trim($filename);
    return $filename ?: 'unnamed_file';
}

/**
 * Update user storage used in session
 */
function refreshStorageUsed($pdo) {
    if (!isLoggedIn()) return;
    $userId = $_SESSION['user_id'];
    $result = dbFetchOne($pdo, "SELECT storage_used FROM users WHERE id = ?", [$userId]);
    if ($result) {
        $_SESSION['storage_used'] = $result['storage_used'];
    }
}
?>
