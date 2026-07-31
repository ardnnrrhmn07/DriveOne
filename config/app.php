<?php
// =====================================================
// Konfigurasi Aplikasi — DriveOne
// =====================================================

// App Info
define('APP_NAME', 'DriveOne');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Your Personal Cloud Storage');

// Base URL — sesuaikan dengan lokasi project
define('BASE_URL', '/DriveOne/');

// Paths
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('STORAGE_PATH', 'D:' . DIRECTORY_SEPARATOR . 'DriveOne_Data' . DIRECTORY_SEPARATOR . 'users' . DIRECTORY_SEPARATOR);
define('TEMP_PATH', 'D:' . DIRECTORY_SEPARATOR . 'DriveOne_Data' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR);

// Upload Settings
define('MAX_FILE_SIZE', 104857600); // 100 MB max per file
define('MAX_UPLOAD_FILES', 20);     // Max files per upload batch
define('ALLOWED_EXTENSIONS', [
    // Documents
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf', 'odt', 'ods', 'odp',
    // Images
    'jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'ico',
    // Videos
    'mp4', 'avi', 'mkv', 'mov', 'wmv', 'flv', 'webm',
    // Audio
    'mp3', 'wav', 'ogg', 'flac', 'aac', 'wma',
    // Archives
    'zip', 'rar', '7z', 'tar', 'gz',
    // Code
    'html', 'css', 'js', 'php', 'py', 'java', 'json', 'xml', 'sql', 'md',
    // Other
    'psd', 'ai', 'sketch', 'fig'
]);

// Session Settings
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_NAME', 'driveone_session');

// Default Storage Limit (15 GB in bytes)
define('DEFAULT_STORAGE_LIMIT', 16106127360);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
