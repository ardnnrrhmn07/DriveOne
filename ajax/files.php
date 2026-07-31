<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = currentUser();
$userId = $user['id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$userStorageDir = STORAGE_PATH . $userId . DIRECTORY_SEPARATOR;

if ($action === 'list' || $action === 'search') {
    header('Content-Type: application/json');
    $folderId = $_GET['folder_id'] ?? null;
    $query = $_GET['query'] ?? '';
    
    if (empty($folderId)) $folderId = null;

    if ($action === 'search' && !empty($query)) {
        // Search across all folders
        $searchParam = "%{$query}%";
        $folders = dbFetchAll($pdo, "SELECT * FROM folders WHERE user_id = ? AND nama LIKE ? ORDER BY nama ASC", [$userId, $searchParam]);
        $files = dbFetchAll($pdo, "SELECT * FROM files WHERE user_id = ? AND nama_asli LIKE ? ORDER BY nama_asli ASC", [$userId, $searchParam]);
        $breadcrumb = [];
    } else {
        // List specific folder
        $folders = dbFetchAll($pdo, "SELECT * FROM folders WHERE user_id = ? AND (parent_id = ? OR (? IS NULL AND parent_id IS NULL)) ORDER BY nama ASC", [$userId, $folderId, $folderId]);
        $files = dbFetchAll($pdo, "SELECT * FROM files WHERE user_id = ? AND (folder_id = ? OR (? IS NULL AND folder_id IS NULL)) ORDER BY nama_asli ASC", [$userId, $folderId, $folderId]);
        
        // Build breadcrumb
        $breadcrumb = [];
        $currentParent = $folderId;
        while ($currentParent) {
            $f = dbFetchOne($pdo, "SELECT id, nama, parent_id FROM folders WHERE id = ?", [$currentParent]);
            if ($f) {
                array_unshift($breadcrumb, ['id' => $f['id'], 'nama' => $f['nama']]);
                $currentParent = $f['parent_id'];
            } else {
                break;
            }
        }
    }
    
    echo json_encode([
        'status' => true, 
        'data' => [
            'folders' => $folders,
            'files' => $files,
            'breadcrumb' => $breadcrumb
        ]
    ]);

} elseif ($action === 'upload') {
    header('Content-Type: application/json');
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['status' => false, 'message' => 'Invalid token']);
        exit;
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => false, 'message' => 'Upload failed']);
        exit;
    }

    $file = $_FILES['file'];
    $folderId = $_POST['folder_id'] ?? null;
    $folderPath = $_POST['folder_path'] ?? ''; // from folder upload
    if (empty($folderId)) $folderId = null;

    $namaAsli = sanitizeFilename($file['name']);
    $ukuran = $file['size'];
    $mime = mime_content_type($file['tmp_name']) ?: $file['type'];
    $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

    // Validations
    if ($ukuran > MAX_FILE_SIZE) {
        echo json_encode(['status' => false, 'message' => 'File melebihi batas ' . formatFileSize(MAX_FILE_SIZE)]);
        exit;
    }

    if (!in_array($ekstensi, ALLOWED_EXTENSIONS)) {
        echo json_encode(['status' => false, 'message' => 'Tipe file tidak diizinkan']);
        exit;
    }

    // Check Storage Quota
    $newUsage = $user['storage_used'] + $ukuran;
    if ($newUsage > $user['storage_limit']) {
        echo json_encode(['status' => false, 'message' => 'Storage limit exceeded']);
        exit;
    }

    // Handle Folder Path creation if this was a folder upload
    if (!empty($folderPath)) {
        $parts = explode('/', trim($folderPath, '/'));
        $currentParentId = $folderId;
        foreach ($parts as $part) {
            $part = sanitizeFilename($part);
            if (empty($part)) continue;
            
            // Check if folder exists
            $existingFolder = dbFetchOne($pdo, 
                "SELECT id FROM folders WHERE user_id = ? AND nama = ? AND (parent_id = ? OR (? IS NULL AND parent_id IS NULL))", 
                [$userId, $part, $currentParentId, $currentParentId]
            );
            
            if ($existingFolder) {
                $currentParentId = $existingFolder['id'];
            } else {
                $newFolderId = dbInsert($pdo, 
                    "INSERT INTO folders (user_id, parent_id, nama) VALUES (?, ?, ?)", 
                    [$userId, $currentParentId, $part]
                );
                $currentParentId = $newFolderId;
            }
        }
        $folderId = $currentParentId; // Final folder id where file goes
    }

    // Move file
    $namaStorage = uniqid() . '_' . time() . '.' . $ekstensi;
    $targetPath = $userStorageDir . $namaStorage;

    // Ensure user directory exists before moving file
    if (!is_dir($userStorageDir)) {
        mkdir($userStorageDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        try {
            $pdo->beginTransaction();

            $sql = "INSERT INTO files (user_id, folder_id, nama_asli, nama_storage, mime_type, ukuran, ekstensi, path_storage) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $fileId = dbInsert($pdo, $sql, [$userId, $folderId, $namaAsli, $namaStorage, $mime, $ukuran, $ekstensi, $namaStorage]);

            // Update user storage
            dbQuery($pdo, "UPDATE users SET storage_used = storage_used + ? WHERE id = ?", [$ukuran, $userId]);
            refreshStorageUsed($pdo);
            
            logActivity($pdo, $userId, 'upload', 'file', $fileId, $namaAsli);

            $pdo->commit();
            echo json_encode(['status' => true, 'message' => 'File berhasil diupload']);
        } catch (Exception $e) {
            $pdo->rollBack();
            unlink($targetPath); // remove physical file if DB fails
            echo json_encode(['status' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['status' => false, 'message' => 'Gagal memindahkan file ke storage']);
    }

} elseif ($action === 'rename') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? null;
    $newName = sanitizeFilename($_POST['new_name'] ?? '');

    if (!$id || empty($newName)) {
        echo json_encode(['status' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $file = dbFetchOne($pdo, "SELECT id, nama_asli FROM files WHERE id = ? AND user_id = ?", [$id, $userId]);
    if ($file) {
        dbQuery($pdo, "UPDATE files SET nama_asli = ? WHERE id = ?", [$newName, $id]);
        logActivity($pdo, $userId, 'rename', 'file', $id, $file['nama_asli'], "Renamed to $newName");
        echo json_encode(['status' => true, 'message' => 'File direname']);
    } else {
        echo json_encode(['status' => false, 'message' => 'File tidak ditemukan']);
    }

} elseif ($action === 'delete') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? null;

    if (!$id) {
        echo json_encode(['status' => false, 'message' => 'Invalid ID']);
        exit;
    }

    $file = dbFetchOne($pdo, "SELECT id, nama_asli, nama_storage, ukuran FROM files WHERE id = ? AND user_id = ?", [$id, $userId]);
    if ($file) {
        try {
            $pdo->beginTransaction();
            
            // Delete physical file
            $physicalPath = $userStorageDir . $file['nama_storage'];
            if (file_exists($physicalPath)) {
                unlink($physicalPath);
            }

            // Remove from DB
            dbQuery($pdo, "DELETE FROM files WHERE id = ?", [$id]);
            
            // Update storage
            dbQuery($pdo, "UPDATE users SET storage_used = storage_used - ? WHERE id = ?", [$file['ukuran'], $userId]);
            refreshStorageUsed($pdo);

            logActivity($pdo, $userId, 'delete', 'file', $id, $file['nama_asli']);

            $pdo->commit();
            echo json_encode(['status' => true, 'message' => 'File dihapus']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['status' => false, 'message' => 'File tidak ditemukan']);
    }

} elseif ($action === 'download') {
    $id = $_GET['id'] ?? null;
    if (!$id) die("Invalid ID");

    $file = dbFetchOne($pdo, "SELECT * FROM files WHERE id = ? AND user_id = ?", [$id, $userId]);
    if (!$file) die("File not found");

    $physicalPath = $userStorageDir . $file['nama_storage'];
    if (!file_exists($physicalPath)) die("Physical file missing");

    logActivity($pdo, $userId, 'download', 'file', $id, $file['nama_asli']);

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename($file['nama_asli']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($physicalPath));
    readfile($physicalPath);
    exit;
}
?>
