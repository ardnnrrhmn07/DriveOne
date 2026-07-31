import re
import os
import secrets
from flask import session, request
from werkzeug.security import generate_password_hash, check_password_hash
import bcrypt

from config import DEFAULT_STORAGE_LIMIT
from database import db_fetch_one, db_insert

# =====================================================
# Authentication & Utilities — DriveOne (Python)
# =====================================================

def hash_pass(password: str) -> str:
    """Hash password using Werkzeug generate_password_hash (scrypt/pbkdf2) or bcrypt."""
    return generate_password_hash(password)

def check_pass(password: str, hashed: str) -> bool:
    """Check password against hash, supporting both PHP bcrypt ($2y$/$2b$) and Werkzeug hashes."""
    if not hashed:
        return False
    # Check if hash is PHP bcrypt style ($2a$, $2b$, $2y$)
    if hashed.startswith('$2a$') or hashed.startswith('$2b$') or hashed.startswith('$2y$'):
        # Fix $2y$ prefix for Python bcrypt module if needed
        bcrypt_hash = '$2b$' + hashed[4:] if hashed.startswith('$2y$') else hashed
        try:
            return bcrypt.checkpw(password.encode('utf-8'), bcrypt_hash.encode('utf-8'))
        except Exception:
            return False
    # Fallback to Werkzeug check_password_hash
    try:
        return check_password_hash(hashed, password)
    except Exception:
        return False

def is_logged_in() -> bool:
    """Check if user is logged in via Flask session."""
    return 'user_id' in session and session['user_id'] is not None

def current_user():
    """Get current logged in user details from Flask session."""
    if not is_logged_in():
        return None
    return {
        'id': session.get('user_id'),
        'nama': session.get('user_nama', ''),
        'email': session.get('user_email', ''),
        'role': session.get('user_role', 'user'),
        'avatar': session.get('user_avatar', None),
        'storage_limit': session.get('storage_limit', DEFAULT_STORAGE_LIMIT),
        'storage_used': session.get('storage_used', 0)
    }

def set_user_session(user: dict):
    """Set Flask session values after successful authentication."""
    session['user_id'] = user['id']
    session['user_nama'] = user['nama']
    session['user_email'] = user['email']
    session['user_role'] = user['role']
    session['user_avatar'] = user.get('avatar')
    session['storage_limit'] = user.get('storage_limit', DEFAULT_STORAGE_LIMIT)
    session['storage_used'] = user.get('storage_used', 0)

def destroy_session():
    """Destroy session (logout)."""
    session.clear()

def generate_csrf_token() -> str:
    """Generate or retrieve CSRF token in session."""
    if 'csrf_token' not in session:
        session['csrf_token'] = secrets.token_hex(32)
    return session['csrf_token']

def verify_csrf_token(token: str) -> bool:
    """Verify CSRF token against session."""
    expected = session.get('csrf_token')
    if not expected or not token:
        return False
    return secrets.compare_digest(expected, token)

def format_file_size(bytes_val: int) -> str:
    """Format bytes into human-readable string (B, KB, MB, GB)."""
    if bytes_val is None:
        bytes_val = 0
    bytes_val = int(bytes_val)
    if bytes_val >= 1073741824:
        return f"{bytes_val / 1073741824:.2f} GB"
    elif bytes_val >= 1048576:
        return f"{bytes_val / 1048576:.2f} MB"
    elif bytes_val >= 1024:
        return f"{bytes_val / 1024:.2f} KB"
    else:
        return f"{bytes_val} B"

def get_file_icon(extension: str) -> str:
    """Get FontAwesome icon CSS class based on file extension."""
    ext = (extension or '').lower().lstrip('.')
    icons = {
        # Documents
        'pdf': 'fas fa-file-pdf text-danger',
        'doc': 'fas fa-file-word text-primary',
        'docx': 'fas fa-file-word text-primary',
        'xls': 'fas fa-file-excel text-success',
        'xlsx': 'fas fa-file-excel text-success',
        'ppt': 'fas fa-file-powerpoint text-warning',
        'pptx': 'fas fa-file-powerpoint text-warning',
        'txt': 'fas fa-file-alt text-secondary',
        'csv': 'fas fa-file-csv text-success',
        # Images
        'jpg': 'fas fa-file-image text-info',
        'jpeg': 'fas fa-file-image text-info',
        'png': 'fas fa-file-image text-info',
        'gif': 'fas fa-file-image text-info',
        'svg': 'fas fa-file-image text-info',
        'webp': 'fas fa-file-image text-info',
        # Videos
        'mp4': 'fas fa-file-video text-danger',
        'avi': 'fas fa-file-video text-danger',
        'mkv': 'fas fa-file-video text-danger',
        'mov': 'fas fa-file-video text-danger',
        # Audio
        'mp3': 'fas fa-file-audio text-purple',
        'wav': 'fas fa-file-audio text-purple',
        'ogg': 'fas fa-file-audio text-purple',
        # Archives
        'zip': 'fas fa-file-archive text-warning',
        'rar': 'fas fa-file-archive text-warning',
        '7z': 'fas fa-file-archive text-warning',
        # Code
        'html': 'fas fa-file-code text-info',
        'css': 'fas fa-file-code text-info',
        'js': 'fas fa-file-code text-warning',
        'php': 'fas fa-file-code text-primary',
        'py': 'fas fa-file-code text-success',
        'json': 'fas fa-file-code text-secondary',
    }
    return icons.get(ext, 'fas fa-file text-secondary')

def log_activity(user_id, action, target_type, target_id, target_name, detail=None, ip=None, conn=None):
    """Record user action into activity_logs table."""
    if not ip:
        ip = request.remote_addr if request else '127.0.0.1'
    sql = """INSERT INTO activity_logs (user_id, action, target_type, target_id, target_name, detail, ip_address)
             VALUES (%s, %s, %s, %s, %s, %s, %s)"""
    db_insert(sql, (user_id, action, target_type, target_id, target_name, detail, ip), conn=conn)

def sanitize_filename(filename: str) -> str:
    """Sanitize filename to prevent directory traversal or invalid characters."""
    if not filename:
        return 'unnamed_file'
    filename = os.path.basename(filename)
    filename = re.sub(r'[^\w\s\-\.\(\)]', '', filename)
    filename = re.sub(r'\.{2,}', '.', filename)
    filename = filename.strip()
    return filename if filename else 'unnamed_file'

def refresh_storage_used(user_id, conn=None):
    """Query MySQL database for storage_used and update active session."""
    if not is_logged_in():
        return
    res = db_fetch_one("SELECT storage_used FROM users WHERE id = %s", (user_id,), conn=conn)
    if res:
        session['storage_used'] = res['storage_used']
