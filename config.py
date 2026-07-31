import os

# =====================================================
# Konfigurasi Aplikasi — DriveOne (Python / Flask)
# =====================================================

APP_NAME = 'DriveOne'
APP_VERSION = '1.0.0'
APP_TAGLINE = 'Your Personal Cloud Storage'

# Secret Key for session signing
SECRET_KEY = os.environ.get('SECRET_KEY', 'driveone_secret_key_super_secure_change_me')

# Database Configuration
DB_HOST = os.environ.get('DB_HOST', 'localhost')
DB_NAME = os.environ.get('DB_NAME', 'db_driveone')
DB_USER = os.environ.get('DB_USER', 'root')
DB_PASS = os.environ.get('DB_PASS', '')
DB_PORT = int(os.environ.get('DB_PORT', 3306))
DB_CHARSET = 'utf8mb4'

# Paths
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
# Storage paths as per PHP config, with automatic fallback if D: drive is unavailable
if os.path.exists('D:\\'):
    STORAGE_PATH = os.path.join('D:', os.sep, 'DriveOne_Data', 'users')
    TEMP_PATH = os.path.join('D:', os.sep, 'DriveOne_Data', 'temp')
else:
    STORAGE_PATH = os.path.join(BASE_DIR, 'storage', 'users')
    TEMP_PATH = os.path.join(BASE_DIR, 'storage', 'temp')

# Upload Settings
MAX_FILE_SIZE = 104857600  # 100 MB max per file
MAX_UPLOAD_FILES = 20      # Max files per upload batch
ALLOWED_EXTENSIONS = {
    # Documents
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf', 'odt', 'ods', 'odp',
    # Images
    'jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'ico',
    # Videos
    'mp4', 'avi', 'mkv', 'mov', 'wmv', 'flv', 'webm',
    # Audio
    'mp3', 'wav', 'ogg', 'flac', 'aac', 'wma',
    # Archives
    'zip', 'rar', '7z', 'tar', 'gz',
    # Code
    'html', 'css', 'js', 'php', 'py', 'java', 'json', 'xml', 'sql', 'md',
    # Other
    'psd', 'ai', 'sketch', 'fig'
}

# Default Storage Limit (15 GB in bytes)
DEFAULT_STORAGE_LIMIT = 16106127360
