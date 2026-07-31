import pymysql
import pymysql.cursors
from config import DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT, DB_CHARSET

# =====================================================
# Database Helpers & Migrations — DriveOne (PyMySQL)
# =====================================================

def get_db_connection():
    """
    Get a PyMySQL connection with DictCursor (returns results as dictionaries).
    """
    return pymysql.connect(
        host=DB_HOST,
        user=DB_USER,
        password=DB_PASS,
        database=DB_NAME,
        port=DB_PORT,
        charset=DB_CHARSET,
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=True
    )

def db_query(conn, sql, params=None):
    """
    Execute a query with parameters using a provided connection.
    """
    cursor = conn.cursor()
    cursor.execute(sql, params or ())
    return cursor

def db_fetch_all(sql, params=None, conn=None):
    """
    Fetch all rows as a list of dicts.
    """
    close_conn = False
    if conn is None:
        conn = get_db_connection()
        close_conn = True
    try:
        with conn.cursor() as cursor:
            cursor.execute(sql, params or ())
            return cursor.fetchall()
    finally:
        if close_conn:
            conn.close()

def db_fetch_one(sql, params=None, conn=None):
    """
    Fetch a single row as a dict.
    """
    close_conn = False
    if conn is None:
        conn = get_db_connection()
        close_conn = True
    try:
        with conn.cursor() as cursor:
            cursor.execute(sql, params or ())
            return cursor.fetchone()
    finally:
        if close_conn:
            conn.close()

def db_insert(sql, params=None, conn=None):
    """
    Insert record and return last insert ID.
    """
    close_conn = False
    if conn is None:
        conn = get_db_connection()
        close_conn = True
    try:
        with conn.cursor() as cursor:
            cursor.execute(sql, params or ())
            return cursor.lastrowid
    finally:
        if close_conn:
            conn.close()

def run_migrations():
    """
    Automatically check and apply database migrations for new features (Starred, Sharing).
    """
    conn = get_db_connection()
    try:
        with conn.cursor() as cursor:
            # 1. Check & add is_starred to folders
            cursor.execute("SHOW COLUMNS FROM folders LIKE 'is_starred'")
            if not cursor.fetchone():
                cursor.execute("ALTER TABLE folders ADD COLUMN is_starred TINYINT(1) DEFAULT 0 AFTER color")
                cursor.execute("CREATE INDEX idx_folders_starred ON folders(is_starred)")
            
            # 2. Check & add is_starred to files
            cursor.execute("SHOW COLUMNS FROM files LIKE 'is_starred'")
            if not cursor.fetchone():
                cursor.execute("ALTER TABLE files ADD COLUMN is_starred TINYINT(1) DEFAULT 0 AFTER is_trashed")
                cursor.execute("CREATE INDEX idx_files_starred ON files(is_starred)")

            # 3. Create shares table if not exists
            sql_shares = """
            CREATE TABLE IF NOT EXISTS shares (
                id INT PRIMARY KEY AUTO_INCREMENT,
                shared_by INT NOT NULL,
                shared_with_email VARCHAR(150) NOT NULL,
                target_type ENUM('file', 'folder') NOT NULL,
                target_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (shared_by) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_shares_email (shared_with_email),
                INDEX idx_shares_target (target_type, target_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            """
            cursor.execute(sql_shares)
    except Exception as e:
        print(f"Migration notice: {e}")
    finally:
        conn.close()
