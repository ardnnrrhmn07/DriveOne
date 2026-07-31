import os
import time
import uuid
import datetime
from flask import (
    Flask, render_template, request, redirect, url_for, jsonify,
    session, send_from_directory, abort
)

from config import (
    APP_NAME, APP_VERSION, APP_TAGLINE, SECRET_KEY,
    STORAGE_PATH, MAX_FILE_SIZE, MAX_UPLOAD_FILES, ALLOWED_EXTENSIONS,
    DEFAULT_STORAGE_LIMIT, BASE_DIR
)
from database import get_db_connection, db_fetch_one, db_fetch_all, db_insert, db_query, run_migrations
from auth import (
    is_logged_in, current_user, set_user_session, destroy_session,
    generate_csrf_token, verify_csrf_token, format_file_size,
    get_file_icon, log_activity, sanitize_filename, refresh_storage_used,
    hash_pass, check_pass
)

app = Flask(
    __name__,
    static_folder='assets',
    static_url_path='/assets',
    template_folder='templates'
)
app.secret_key = SECRET_KEY
app.config['MAX_CONTENT_LENGTH'] = MAX_FILE_SIZE * 2  # Allow buffer for multipart headers

# Run database migrations on startup
try:
    run_migrations()
except Exception as e:
    print(f"Migration warning (non-fatal): {e}")

# =====================================================
# Context Processor for Templates
# =====================================================
@app.context_processor
def inject_global_context():
    user = current_user()
    used = user['storage_used'] if user else 0
    limit = user['storage_limit'] if user else DEFAULT_STORAGE_LIMIT
    percent = round((used / limit) * 100, 1) if limit > 0 else 0
    
    return {
        'app_name': APP_NAME,
        'app_version': APP_VERSION,
        'app_tagline': APP_TAGLINE,
        'user': user,
        'csrf_token': generate_csrf_token(),
        'max_file_size': MAX_FILE_SIZE,
        'max_upload_files': MAX_UPLOAD_FILES,
        'storage_used_formatted': format_file_size(used),
        'storage_limit_formatted': format_file_size(limit),
        'storage_percent': min(percent, 100)
    }

# Helper to serialize datetime fields in result dicts
def serialize_dates(rows, keys=('created_at', 'updated_at', 'trashed_at')):
    for row in rows:
        for k in keys:
            if isinstance(row.get(k), (datetime.datetime, datetime.date)):
                row[k] = row[k].isoformat()
    return rows

# =====================================================
# Page Routes
# =====================================================
@app.route('/')
@app.route('/index.php')
def index():
    if is_logged_in():
        return redirect('/dashboard')
    return redirect('/login')

@app.route('/login', methods=['GET'])
@app.route('/login/')
@app.route('/login/index.php')
def login_page():
    if is_logged_in():
        return redirect('/dashboard')
    return render_template('login.html', page_title='Login')

@app.route('/register', methods=['GET'])
@app.route('/register/')
@app.route('/register/index.php')
def register_page():
    if is_logged_in():
        return redirect('/dashboard')
    return render_template('register.html', page_title='Register')

@app.route('/logout')
@app.route('/logout.php')
def logout():
    destroy_session()
    return redirect('/login')

@app.route('/dashboard')
@app.route('/dashboard/')
@app.route('/dashboard/index.php')
def dashboard_page():
    if not is_logged_in():
        return redirect('/login')
    refresh_storage_used(session['user_id'])
    return render_template('dashboard.html', page_title='Dashboard', current_page='dashboard')

@app.route('/drive')
@app.route('/drive/')
@app.route('/drive/index.php')
def drive_page():
    if not is_logged_in():
        return redirect('/login')
    view = request.args.get('view', '')
    view_map = {
        'recent': 'recent',
        'starred': 'starred',
        'trash': 'trash',
        'shared': 'shared',
    }
    current_page = view_map.get(view, 'drive')
    title_map = {
        'recent': 'Recent',
        'starred': 'Starred',
        'trash': 'Trash',
        'shared': 'Shared with me',
        'drive': 'My Drive',
    }
    return render_template('drive.html', page_title=title_map.get(current_page, 'My Drive'), current_page=current_page, active_view=view or 'drive')

@app.route('/settings')
@app.route('/settings/')
def settings_page():
    if not is_logged_in():
        return redirect('/login')
    refresh_storage_used(session['user_id'])
    return render_template('settings.html', page_title='Settings', current_page='settings')

# =====================================================
# AJAX API: Auth
# =====================================================
@app.route('/ajax/auth', methods=['POST'])
@app.route('/ajax/auth.php', methods=['POST'])
def ajax_auth():
    action = request.form.get('action', '')
    
    if action == 'login':
        email = request.form.get('email', '').strip()
        password = request.form.get('password', '')
        
        if not email or not password:
            return jsonify({'status': False, 'message': 'Email dan password harus diisi'})
        
        user = db_fetch_one("SELECT * FROM users WHERE email = %s LIMIT 1", (email,))
        if user and check_pass(password, user['password']):
            set_user_session(user)
            user_dir = os.path.join(STORAGE_PATH, str(user['id']))
            os.makedirs(user_dir, exist_ok=True)
            return jsonify({'status': True, 'message': 'Login berhasil'})
        else:
            return jsonify({'status': False, 'message': 'Email atau password salah'})
            
    elif action == 'register':
        nama = request.form.get('nama', '').strip()
        email = request.form.get('email', '').strip()
        password = request.form.get('password', '')
        
        if not nama or not email or not password:
            return jsonify({'status': False, 'message': 'Semua field harus diisi'})
        if len(password) < 6:
            return jsonify({'status': False, 'message': 'Password minimal 6 karakter'})
            
        existing = db_fetch_one("SELECT id FROM users WHERE email = %s", (email,))
        if existing:
            return jsonify({'status': False, 'message': 'Email sudah terdaftar'})
            
        hashed_password = hash_pass(password)
        conn = get_db_connection()
        try:
            conn.begin()
            sql = "INSERT INTO users (nama, email, password, role, storage_limit) VALUES (%s, %s, %s, 'user', %s)"
            user_id = db_insert(sql, (nama, email, hashed_password, DEFAULT_STORAGE_LIMIT), conn=conn)
            user_dir = os.path.join(STORAGE_PATH, str(user_id))
            os.makedirs(user_dir, exist_ok=True)
            conn.commit()
            return jsonify({'status': True, 'message': 'Pendaftaran berhasil, silakan login'})
        except Exception as e:
            conn.rollback()
            return jsonify({'status': False, 'message': f'Gagal mendaftar: {str(e)}'})
        finally:
            conn.close()
            
    return jsonify({'status': False, 'message': 'Unknown action'})

# =====================================================
# AJAX API: User Settings
# =====================================================
@app.route('/ajax/user', methods=['POST'])
@app.route('/ajax/user.php', methods=['POST'])
def ajax_user():
    if not is_logged_in():
        return jsonify({'status': False, 'message': 'Unauthorized'}), 401

    user_id = session['user_id']
    action = request.form.get('action', '')

    if action == 'update_profile':
        nama = request.form.get('nama', '').strip()
        if not nama:
            return jsonify({'status': False, 'message': 'Nama tidak boleh kosong'})
        conn = get_db_connection()
        try:
            db_query(conn, "UPDATE users SET nama = %s WHERE id = %s", (nama, user_id))
            session['user_nama'] = nama
            return jsonify({'status': True, 'message': 'Profil berhasil diperbarui'})
        finally:
            conn.close()

    elif action == 'change_password':
        old_password = request.form.get('old_password', '')
        new_password = request.form.get('new_password', '')
        if len(new_password) < 6:
            return jsonify({'status': False, 'message': 'Password baru minimal 6 karakter'})
        user = db_fetch_one("SELECT password FROM users WHERE id = %s", (user_id,))
        if not user or not check_pass(old_password, user['password']):
            return jsonify({'status': False, 'message': 'Password lama salah'})
        hashed = hash_pass(new_password)
        conn = get_db_connection()
        try:
            db_query(conn, "UPDATE users SET password = %s WHERE id = %s", (hashed, user_id))
            return jsonify({'status': True, 'message': 'Password berhasil diubah'})
        finally:
            conn.close()

    elif action == 'upload_avatar':
        if 'avatar' not in request.files:
            return jsonify({'status': False, 'message': 'No file'})
        avatar = request.files['avatar']
        if avatar.filename == '':
            return jsonify({'status': False, 'message': 'No file selected'})
        ext = avatar.filename.rsplit('.', 1)[-1].lower() if '.' in avatar.filename else ''
        if ext not in ('jpg', 'jpeg', 'png', 'gif', 'webp'):
            return jsonify({'status': False, 'message': 'Format gambar tidak didukung'})
        avatar_name = f"avatar_{user_id}_{int(time.time())}.{ext}"
        avatar_dir = os.path.join(BASE_DIR, 'assets', 'avatars')
        os.makedirs(avatar_dir, exist_ok=True)
        avatar_path = os.path.join(avatar_dir, avatar_name)
        avatar.save(avatar_path)
        avatar_url = f"assets/avatars/{avatar_name}"
        conn = get_db_connection()
        try:
            db_query(conn, "UPDATE users SET avatar = %s WHERE id = %s", (avatar_url, user_id))
            session['user_avatar'] = avatar_url
            return jsonify({'status': True, 'message': 'Avatar berhasil diubah'})
        finally:
            conn.close()

    return jsonify({'status': False, 'message': 'Unknown action'})

# =====================================================
# AJAX API: Dashboard
# =====================================================
@app.route('/ajax/dashboard', methods=['GET'])
@app.route('/ajax/dashboard.php', methods=['GET'])
def ajax_dashboard():
    if not is_logged_in():
        return jsonify({'status': False, 'message': 'Unauthorized'}), 401
        
    action = request.args.get('action', '')
    user_id = session['user_id']
    
    if action == 'init':
        res_files = db_fetch_one("SELECT COUNT(id) as count FROM files WHERE user_id = %s AND is_trashed = 0", (user_id,))
        total_files = res_files['count'] if res_files else 0
        
        res_folders = db_fetch_one("SELECT COUNT(id) as count FROM folders WHERE user_id = %s AND is_trashed = 0", (user_id,))
        total_folders = res_folders['count'] if res_folders else 0
        
        recent_files = db_fetch_all(
            "SELECT id, nama_asli, ukuran, created_at FROM files WHERE user_id = %s AND is_trashed = 0 ORDER BY created_at DESC LIMIT 5",
            (user_id,)
        )
        serialize_dates(recent_files)
                
        activities = db_fetch_all(
            "SELECT action, target_type, target_name, created_at FROM activity_logs WHERE user_id = %s ORDER BY created_at DESC LIMIT 10",
            (user_id,)
        )
        serialize_dates(activities)
                
        return jsonify({
            'status': True,
            'data': {
                'total_files': total_files,
                'total_folders': total_folders,
                'recent_files': recent_files,
                'activities': activities
            }
        })
        
    return jsonify({'status': False, 'message': 'Unknown action'})

# =====================================================
# AJAX API: Folders
# =====================================================
@app.route('/ajax/folders', methods=['GET', 'POST'])
@app.route('/ajax/folders.php', methods=['GET', 'POST'])
def ajax_folders():
    if not is_logged_in():
        return jsonify({'status': False, 'message': 'Unauthorized'}), 401
        
    user_id = session['user_id']
    action = request.form.get('action') or request.args.get('action', '')
    
    if action == 'create':
        nama = request.form.get('nama', '').strip()
        parent_id = request.form.get('parent_id')
        if not parent_id:
            parent_id = None
        if not nama:
            return jsonify({'status': False, 'message': 'Nama folder harus diisi'})
        existing = db_fetch_one(
            "SELECT id FROM folders WHERE user_id = %s AND nama = %s AND (parent_id = %s OR (%s IS NULL AND parent_id IS NULL))",
            (user_id, nama, parent_id, parent_id)
        )
        if existing:
            return jsonify({'status': False, 'message': 'Folder dengan nama ini sudah ada'})
        try:
            folder_id = db_insert("INSERT INTO folders (user_id, parent_id, nama) VALUES (%s, %s, %s)", (user_id, parent_id, nama))
            log_activity(user_id, 'create', 'folder', folder_id, nama)
            return jsonify({'status': True, 'message': 'Folder dibuat'})
        except Exception:
            return jsonify({'status': False, 'message': 'Database error'})
            
    elif action == 'rename':
        folder_id = request.form.get('id')
        new_name = request.form.get('new_name', '').strip()
        if not folder_id or not new_name:
            return jsonify({'status': False, 'message': 'Invalid parameters'})
        folder = db_fetch_one("SELECT id, nama, parent_id FROM folders WHERE id = %s AND user_id = %s", (folder_id, user_id))
        if folder:
            existing = db_fetch_one(
                "SELECT id FROM folders WHERE user_id = %s AND nama = %s AND (parent_id = %s OR (%s IS NULL AND parent_id IS NULL)) AND id != %s",
                (user_id, new_name, folder['parent_id'], folder['parent_id'], folder_id)
            )
            if existing:
                return jsonify({'status': False, 'message': 'Nama folder sudah digunakan'})
            conn = get_db_connection()
            db_query(conn, "UPDATE folders SET nama = %s WHERE id = %s", (new_name, folder_id))
            conn.close()
            log_activity(user_id, 'rename', 'folder', folder_id, folder['nama'], f"Renamed to {new_name}")
            return jsonify({'status': True, 'message': 'Folder direname'})
        else:
            return jsonify({'status': False, 'message': 'Folder tidak ditemukan'})

    elif action == 'delete':
        # Soft delete: move to trash
        folder_id = request.form.get('id')
        if not folder_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        folder = db_fetch_one("SELECT id, nama FROM folders WHERE id = %s AND user_id = %s AND is_trashed = 0", (folder_id, user_id))
        if folder:
            conn = get_db_connection()
            try:
                now = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')
                db_query(conn, "UPDATE folders SET is_trashed = 1, trashed_at = %s WHERE id = %s", (now, folder_id))
                # Also trash all nested subfolders and files recursively
                folders_to_trash = [int(folder_id)]
                while folders_to_trash:
                    curr = folders_to_trash.pop()
                    db_query(conn, "UPDATE files SET is_trashed = 1, trashed_at = %s WHERE folder_id = %s AND user_id = %s", (now, curr, user_id))
                    sub_folders = db_fetch_all("SELECT id FROM folders WHERE parent_id = %s AND user_id = %s", (curr, user_id), conn=conn)
                    for sf in sub_folders:
                        db_query(conn, "UPDATE folders SET is_trashed = 1, trashed_at = %s WHERE id = %s", (now, sf['id']))
                        folders_to_trash.append(sf['id'])
                log_activity(user_id, 'trash', 'folder', folder_id, folder['nama'])
                return jsonify({'status': True, 'message': 'Folder dipindahkan ke Trash'})
            finally:
                conn.close()
        else:
            return jsonify({'status': False, 'message': 'Folder tidak ditemukan'})

    elif action == 'restore':
        folder_id = request.form.get('id')
        if not folder_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        folder = db_fetch_one("SELECT id, nama FROM folders WHERE id = %s AND user_id = %s AND is_trashed = 1", (folder_id, user_id))
        if folder:
            conn = get_db_connection()
            try:
                db_query(conn, "UPDATE folders SET is_trashed = 0, trashed_at = NULL WHERE id = %s", (folder_id,))
                # Restore nested items recursively
                folders_to_restore = [int(folder_id)]
                while folders_to_restore:
                    curr = folders_to_restore.pop()
                    db_query(conn, "UPDATE files SET is_trashed = 0, trashed_at = NULL WHERE folder_id = %s AND user_id = %s", (curr, user_id))
                    sub_folders = db_fetch_all("SELECT id FROM folders WHERE parent_id = %s AND user_id = %s", (curr, user_id), conn=conn)
                    for sf in sub_folders:
                        db_query(conn, "UPDATE folders SET is_trashed = 0, trashed_at = NULL WHERE id = %s", (sf['id'],))
                        folders_to_restore.append(sf['id'])
                log_activity(user_id, 'restore', 'folder', folder_id, folder['nama'])
                return jsonify({'status': True, 'message': 'Folder berhasil dipulihkan'})
            finally:
                conn.close()
        else:
            return jsonify({'status': False, 'message': 'Folder tidak ditemukan di Trash'})

    elif action == 'permanent_delete':
        folder_id = request.form.get('id')
        if not folder_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        folder = db_fetch_one("SELECT id, nama FROM folders WHERE id = %s AND user_id = %s AND is_trashed = 1", (folder_id, user_id))
        if folder:
            conn = get_db_connection()
            try:
                conn.begin()
                files_to_delete = []
                folders_to_search = [int(folder_id)]
                while folders_to_search:
                    curr_f = folders_to_search.pop()
                    files = db_fetch_all("SELECT id, nama_storage, ukuran FROM files WHERE folder_id = %s", (curr_f,), conn=conn)
                    files_to_delete.extend(files)
                    sub_f = db_fetch_all("SELECT id FROM folders WHERE parent_id = %s", (curr_f,), conn=conn)
                    for sf in sub_f:
                        folders_to_search.append(sf['id'])
                storage_freed = 0
                user_storage_dir = os.path.join(STORAGE_PATH, str(user_id))
                for f in files_to_delete:
                    physical_path = os.path.join(user_storage_dir, f['nama_storage'])
                    if os.path.exists(physical_path):
                        try: os.remove(physical_path)
                        except OSError: pass
                    storage_freed += f['ukuran']
                db_query(conn, "DELETE FROM folders WHERE id = %s", (folder_id,))
                if storage_freed > 0:
                    db_query(conn, "UPDATE users SET storage_used = storage_used - %s WHERE id = %s", (storage_freed, user_id))
                    refresh_storage_used(user_id, conn=conn)
                log_activity(user_id, 'permanent_delete', 'folder', folder_id, folder['nama'], conn=conn)
                conn.commit()
                return jsonify({'status': True, 'message': 'Folder dihapus permanen'})
            except Exception as e:
                conn.rollback()
                return jsonify({'status': False, 'message': f'Gagal menghapus: {str(e)}'})
            finally:
                conn.close()
        else:
            return jsonify({'status': False, 'message': 'Folder tidak ditemukan di Trash'})

    elif action == 'star':
        folder_id = request.form.get('id')
        if not folder_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        folder = db_fetch_one("SELECT id, is_starred FROM folders WHERE id = %s AND user_id = %s", (folder_id, user_id))
        if folder:
            new_val = 0 if folder.get('is_starred') else 1
            conn = get_db_connection()
            db_query(conn, "UPDATE folders SET is_starred = %s WHERE id = %s", (new_val, folder_id))
            conn.close()
            msg = 'Folder ditandai bintang' if new_val else 'Bintang dihapus'
            return jsonify({'status': True, 'message': msg, 'starred': bool(new_val)})
        return jsonify({'status': False, 'message': 'Folder tidak ditemukan'})

    elif action == 'share':
        folder_id = request.form.get('id')
        email = request.form.get('email', '').strip()
        if not folder_id or not email:
            return jsonify({'status': False, 'message': 'ID dan email harus diisi'})
        folder = db_fetch_one("SELECT id, nama FROM folders WHERE id = %s AND user_id = %s", (folder_id, user_id))
        if not folder:
            return jsonify({'status': False, 'message': 'Folder tidak ditemukan'})
        target_user = db_fetch_one("SELECT id, email FROM users WHERE email = %s", (email,))
        if not target_user:
            return jsonify({'status': False, 'message': 'Email pengguna tidak ditemukan'})
        if target_user['id'] == user_id:
            return jsonify({'status': False, 'message': 'Tidak bisa share ke diri sendiri'})
        existing = db_fetch_one("SELECT id FROM shares WHERE shared_by = %s AND target_type = 'folder' AND target_id = %s AND shared_with_email = %s", (user_id, folder_id, email))
        if existing:
            return jsonify({'status': False, 'message': 'Folder sudah dibagikan ke email ini'})
        db_insert("INSERT INTO shares (shared_by, shared_with_email, target_type, target_id) VALUES (%s, %s, 'folder', %s)", (user_id, email, folder_id))
        log_activity(user_id, 'share', 'folder', folder_id, folder['nama'], f"Shared with {email}")
        return jsonify({'status': True, 'message': f'Folder berhasil dibagikan ke {email}'})

    return jsonify({'status': False, 'message': 'Unknown action'})

# =====================================================
# AJAX API: Files
# =====================================================
@app.route('/ajax/files', methods=['GET', 'POST'])
@app.route('/ajax/files.php', methods=['GET', 'POST'])
def ajax_files():
    if not is_logged_in():
        return jsonify({'status': False, 'message': 'Unauthorized'}), 401
        
    user = current_user()
    user_id = user['id']
    action = request.args.get('action') or request.form.get('action', '')
    user_storage_dir = os.path.join(STORAGE_PATH, str(user_id))
    
    if action in ['list', 'search']:
        folder_id = request.args.get('folder_id')
        query = request.args.get('query', '').strip()
        view = request.args.get('view', '')
        if not folder_id:
            folder_id = None

        if view == 'trash':
            # Show trashed items
            folders = db_fetch_all("SELECT * FROM folders WHERE user_id = %s AND is_trashed = 1 ORDER BY trashed_at DESC", (user_id,))
            files = db_fetch_all("SELECT * FROM files WHERE user_id = %s AND is_trashed = 1 ORDER BY trashed_at DESC", (user_id,))
            breadcrumb = []
        elif view == 'starred':
            # Show starred items only (not trashed)
            folders = db_fetch_all("SELECT * FROM folders WHERE user_id = %s AND is_starred = 1 AND is_trashed = 0 ORDER BY nama ASC", (user_id,))
            files = db_fetch_all("SELECT * FROM files WHERE user_id = %s AND is_starred = 1 AND is_trashed = 0 ORDER BY nama_asli ASC", (user_id,))
            breadcrumb = []
        elif view == 'shared':
            # Show items shared WITH this user
            user_email = user['email']
            # Get shared files
            shared_file_rows = db_fetch_all(
                """SELECT f.*, u.nama as shared_by_name FROM shares s 
                   JOIN files f ON s.target_id = f.id AND s.target_type = 'file'
                   JOIN users u ON s.shared_by = u.id
                   WHERE s.shared_with_email = %s AND f.is_trashed = 0 ORDER BY s.created_at DESC""",
                (user_email,)
            )
            # Get shared folders
            shared_folder_rows = db_fetch_all(
                """SELECT fld.*, u.nama as shared_by_name FROM shares s 
                   JOIN folders fld ON s.target_id = fld.id AND s.target_type = 'folder'
                   JOIN users u ON s.shared_by = u.id
                   WHERE s.shared_with_email = %s AND fld.is_trashed = 0 ORDER BY s.created_at DESC""",
                (user_email,)
            )
            folders = shared_folder_rows
            files = shared_file_rows
            breadcrumb = []
        elif view == 'recent':
            folders = []
            files = db_fetch_all("SELECT * FROM files WHERE user_id = %s AND is_trashed = 0 ORDER BY updated_at DESC LIMIT 50", (user_id,))
            breadcrumb = []
        elif action == 'search' and query:
            search_param = f"%{query}%"
            folders = db_fetch_all("SELECT * FROM folders WHERE user_id = %s AND nama LIKE %s AND is_trashed = 0 ORDER BY nama ASC", (user_id, search_param))
            files = db_fetch_all("SELECT * FROM files WHERE user_id = %s AND nama_asli LIKE %s AND is_trashed = 0 ORDER BY nama_asli ASC", (user_id, search_param))
            breadcrumb = []
        else:
            # Normal folder listing — exclude trashed
            folders = db_fetch_all(
                "SELECT * FROM folders WHERE user_id = %s AND is_trashed = 0 AND (parent_id = %s OR (%s IS NULL AND parent_id IS NULL)) ORDER BY nama ASC",
                (user_id, folder_id, folder_id)
            )
            files = db_fetch_all(
                "SELECT * FROM files WHERE user_id = %s AND is_trashed = 0 AND (folder_id = %s OR (%s IS NULL AND folder_id IS NULL)) ORDER BY nama_asli ASC",
                (user_id, folder_id, folder_id)
            )
            breadcrumb = []
            curr_parent = folder_id
            while curr_parent:
                f = db_fetch_one("SELECT id, nama, parent_id FROM folders WHERE id = %s", (curr_parent,))
                if f:
                    breadcrumb.insert(0, {'id': f['id'], 'nama': f['nama']})
                    curr_parent = f['parent_id']
                else:
                    break
                    
        serialize_dates(folders)
        serialize_dates(files)
                    
        return jsonify({
            'status': True,
            'data': {
                'folders': folders,
                'files': files,
                'breadcrumb': breadcrumb,
                'view': view
            }
        })
        
    elif action == 'upload':
        if not verify_csrf_token(request.form.get('csrf_token', '')):
            return jsonify({'status': False, 'message': 'Invalid token'})
        if 'file' not in request.files:
            return jsonify({'status': False, 'message': 'Upload failed'})
        uploaded_file = request.files['file']
        if uploaded_file.filename == '':
            return jsonify({'status': False, 'message': 'No selected file'})
        folder_id = request.form.get('folder_id')
        folder_path = request.form.get('folder_path', '').strip()
        if not folder_id:
            folder_id = None
        nama_asli = sanitize_filename(uploaded_file.filename)
        uploaded_file.seek(0, os.SEEK_END)
        ukuran = uploaded_file.tell()
        uploaded_file.seek(0)
        mime = uploaded_file.content_type or 'application/octet-stream'
        ekstensi = nama_asli.rsplit('.', 1)[-1].lower() if '.' in nama_asli else ''
        if ukuran > MAX_FILE_SIZE:
            return jsonify({'status': False, 'message': f'File melebihi batas {format_file_size(MAX_FILE_SIZE)}'})
        if ekstensi not in ALLOWED_EXTENSIONS:
            return jsonify({'status': False, 'message': 'Tipe file tidak diizinkan'})
        new_usage = user['storage_used'] + ukuran
        if new_usage > user['storage_limit']:
            return jsonify({'status': False, 'message': 'Storage limit exceeded'})
        if folder_path:
            parts = [sanitize_filename(p) for p in folder_path.strip('/').split('/') if p.strip()]
            curr_parent_id = folder_id
            for part in parts:
                if not part: continue
                existing_f = db_fetch_one(
                    "SELECT id FROM folders WHERE user_id = %s AND nama = %s AND (parent_id = %s OR (%s IS NULL AND parent_id IS NULL))",
                    (user_id, part, curr_parent_id, curr_parent_id)
                )
                if existing_f:
                    curr_parent_id = existing_f['id']
                else:
                    new_f_id = db_insert("INSERT INTO folders (user_id, parent_id, nama) VALUES (%s, %s, %s)", (user_id, curr_parent_id, part))
                    curr_parent_id = new_f_id
            folder_id = curr_parent_id
        nama_storage = f"{uuid.uuid4().hex}_{int(time.time())}.{ekstensi}" if ekstensi else f"{uuid.uuid4().hex}_{int(time.time())}"
        target_path = os.path.join(user_storage_dir, nama_storage)
        os.makedirs(user_storage_dir, exist_ok=True)
        try:
            uploaded_file.save(target_path)
            conn = get_db_connection()
            try:
                conn.begin()
                sql = """INSERT INTO files (user_id, folder_id, nama_asli, nama_storage, mime_type, ukuran, ekstensi, path_storage)
                         VALUES (%s, %s, %s, %s, %s, %s, %s, %s)"""
                file_id = db_insert(sql, (user_id, folder_id, nama_asli, nama_storage, mime, ukuran, ekstensi, nama_storage), conn=conn)
                db_query(conn, "UPDATE users SET storage_used = storage_used + %s WHERE id = %s", (ukuran, user_id))
                refresh_storage_used(user_id, conn=conn)
                log_activity(user_id, 'upload', 'file', file_id, nama_asli, conn=conn)
                conn.commit()
                return jsonify({'status': True, 'message': 'File berhasil diupload'})
            except Exception as db_err:
                conn.rollback()
                if os.path.exists(target_path): os.remove(target_path)
                return jsonify({'status': False, 'message': f'Database error: {str(db_err)}'})
            finally:
                conn.close()
        except Exception as e:
            return jsonify({'status': False, 'message': f'Gagal memindahkan file ke storage: {str(e)}'})
            
    elif action == 'rename':
        file_id = request.form.get('id')
        new_name = sanitize_filename(request.form.get('new_name', ''))
        if not file_id or not new_name:
            return jsonify({'status': False, 'message': 'Invalid parameters'})
        file_rec = db_fetch_one("SELECT id, nama_asli FROM files WHERE id = %s AND user_id = %s", (file_id, user_id))
        if file_rec:
            conn = get_db_connection()
            db_query(conn, "UPDATE files SET nama_asli = %s WHERE id = %s", (new_name, file_id))
            conn.close()
            log_activity(user_id, 'rename', 'file', file_id, file_rec['nama_asli'], f"Renamed to {new_name}")
            return jsonify({'status': True, 'message': 'File direname'})
        else:
            return jsonify({'status': False, 'message': 'File tidak ditemukan'})

    elif action == 'delete':
        # Soft delete: move to trash
        file_id = request.form.get('id')
        if not file_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        file_rec = db_fetch_one("SELECT id, nama_asli FROM files WHERE id = %s AND user_id = %s AND is_trashed = 0", (file_id, user_id))
        if file_rec:
            now = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')
            conn = get_db_connection()
            db_query(conn, "UPDATE files SET is_trashed = 1, trashed_at = %s WHERE id = %s", (now, file_id))
            conn.close()
            log_activity(user_id, 'trash', 'file', file_id, file_rec['nama_asli'])
            return jsonify({'status': True, 'message': 'File dipindahkan ke Trash'})
        else:
            return jsonify({'status': False, 'message': 'File tidak ditemukan'})

    elif action == 'restore':
        file_id = request.form.get('id')
        if not file_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        file_rec = db_fetch_one("SELECT id, nama_asli FROM files WHERE id = %s AND user_id = %s AND is_trashed = 1", (file_id, user_id))
        if file_rec:
            conn = get_db_connection()
            db_query(conn, "UPDATE files SET is_trashed = 0, trashed_at = NULL WHERE id = %s", (file_id,))
            conn.close()
            log_activity(user_id, 'restore', 'file', file_id, file_rec['nama_asli'])
            return jsonify({'status': True, 'message': 'File berhasil dipulihkan'})
        else:
            return jsonify({'status': False, 'message': 'File tidak ditemukan di Trash'})

    elif action == 'permanent_delete':
        file_id = request.form.get('id')
        if not file_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        file_rec = db_fetch_one("SELECT id, nama_asli, nama_storage, ukuran FROM files WHERE id = %s AND user_id = %s AND is_trashed = 1", (file_id, user_id))
        if file_rec:
            conn = get_db_connection()
            try:
                conn.begin()
                physical_path = os.path.join(user_storage_dir, file_rec['nama_storage'])
                if os.path.exists(physical_path):
                    try: os.remove(physical_path)
                    except OSError: pass
                db_query(conn, "DELETE FROM files WHERE id = %s", (file_id,))
                db_query(conn, "UPDATE users SET storage_used = storage_used - %s WHERE id = %s", (file_rec['ukuran'], user_id))
                refresh_storage_used(user_id, conn=conn)
                log_activity(user_id, 'permanent_delete', 'file', file_id, file_rec['nama_asli'], conn=conn)
                conn.commit()
                return jsonify({'status': True, 'message': 'File dihapus permanen'})
            except Exception as e:
                conn.rollback()
                return jsonify({'status': False, 'message': f'Gagal menghapus: {str(e)}'})
            finally:
                conn.close()
        else:
            return jsonify({'status': False, 'message': 'File tidak ditemukan di Trash'})

    elif action == 'star':
        file_id = request.form.get('id')
        if not file_id:
            return jsonify({'status': False, 'message': 'Invalid ID'})
        file_rec = db_fetch_one("SELECT id, is_starred FROM files WHERE id = %s AND user_id = %s", (file_id, user_id))
        if file_rec:
            new_val = 0 if file_rec.get('is_starred') else 1
            conn = get_db_connection()
            db_query(conn, "UPDATE files SET is_starred = %s WHERE id = %s", (new_val, file_id))
            conn.close()
            msg = 'File ditandai bintang' if new_val else 'Bintang dihapus'
            return jsonify({'status': True, 'message': msg, 'starred': bool(new_val)})
        return jsonify({'status': False, 'message': 'File tidak ditemukan'})

    elif action == 'share':
        file_id = request.form.get('id')
        email = request.form.get('email', '').strip()
        if not file_id or not email:
            return jsonify({'status': False, 'message': 'ID dan email harus diisi'})
        file_rec = db_fetch_one("SELECT id, nama_asli FROM files WHERE id = %s AND user_id = %s", (file_id, user_id))
        if not file_rec:
            return jsonify({'status': False, 'message': 'File tidak ditemukan'})
        target_user = db_fetch_one("SELECT id, email FROM users WHERE email = %s", (email,))
        if not target_user:
            return jsonify({'status': False, 'message': 'Email pengguna tidak ditemukan'})
        if target_user['id'] == user_id:
            return jsonify({'status': False, 'message': 'Tidak bisa share ke diri sendiri'})
        existing = db_fetch_one("SELECT id FROM shares WHERE shared_by = %s AND target_type = 'file' AND target_id = %s AND shared_with_email = %s", (user_id, file_id, email))
        if existing:
            return jsonify({'status': False, 'message': 'File sudah dibagikan ke email ini'})
        db_insert("INSERT INTO shares (shared_by, shared_with_email, target_type, target_id) VALUES (%s, %s, 'file', %s)", (user_id, email, file_id))
        log_activity(user_id, 'share', 'file', file_id, file_rec['nama_asli'], f"Shared with {email}")
        return jsonify({'status': True, 'message': f'File berhasil dibagikan ke {email}'})

    elif action == 'download':
        file_id = request.args.get('id')
        if not file_id:
            return 'Invalid ID', 400
        # Allow downloading own files OR files shared with this user
        file_rec = db_fetch_one("SELECT * FROM files WHERE id = %s AND user_id = %s", (file_id, user_id))
        if not file_rec:
            # Check if shared with this user
            shared = db_fetch_one(
                "SELECT f.* FROM shares s JOIN files f ON s.target_id = f.id WHERE s.target_type = 'file' AND s.target_id = %s AND s.shared_with_email = %s",
                (file_id, user['email'])
            )
            file_rec = shared
        if not file_rec:
            return 'File not found', 404
        owner_storage_dir = os.path.join(STORAGE_PATH, str(file_rec['user_id']))
        physical_path = os.path.join(owner_storage_dir, file_rec['nama_storage'])
        if not os.path.exists(physical_path):
            return 'Physical file missing', 404
        log_activity(user_id, 'download', 'file', file_id, file_rec['nama_asli'])
        return send_from_directory(
            owner_storage_dir,
            file_rec['nama_storage'],
            download_name=file_rec['nama_asli'],
            as_attachment=True,
            mimetype=file_rec['mime_type']
        )

# =====================================================
# Main Application Launcher
# =====================================================
if __name__ == '__main__':
    print("Starting DriveOne Python Server...")
    print("Server running on http://127.0.0.1:5000")
    app.run(host='0.0.0.0', port=5000, debug=True)
