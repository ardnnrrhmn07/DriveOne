<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$user = currentUser();
$userId = $user['id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create') {
    $nama = trim($_POST['nama'] ?? '');
    $parentId = $_POST['parent_id'] ?? null;
    if (empty($parentId)) $parentId = null;

    if (empty($nama)) {
        echo json_encode(['status' => false, 'message' => 'Nama folder harus diisi']);
        exit;
    }
    
    // Check duplicate
    $existing = dbFetchOne($pdo, "SELECT id FROM folders WHERE user_id = ? AND nama = ? AND (parent_id = ? OR (? IS NULL AND parent_id IS NULL))", [$userId, $nama, $parentId, $parentId]);
    if ($existing) {
        echo json_encode(['status' => false, 'message' => 'Folder dengan nama ini sudah ada']);
        exit;
    }

    try {
        $folderId = dbInsert($pdo, "INSERT INTO folders (user_id, parent_id, nama) VALUES (?, ?, ?)", [$userId, $parentId, $nama]);
        logActivity($pdo, $userId, 'create', 'folder', $folderId, $nama);
        echo json_encode(['status' => true, 'message' => 'Folder dibuat']);
    } catch (Exception $e) {
        echo json_encode(['status' => false, 'message' => 'Database error']);
    }

} elseif ($action === 'rename') {
    $id = $_POST['id'] ?? null;
    $newName = trim($_POST['new_name'] ?? '');

    if (!$id || empty($newName)) {
        echo json_encode(['status' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $folder = dbFetchOne($pdo, "SELECT id, nama, parent_id FROM folders WHERE id = ? AND user_id = ?", [$id, $userId]);
    if ($folder) {
        // Check duplicate
        $existing = dbFetchOne($pdo, "SELECT id FROM folders WHERE user_id = ? AND nama = ? AND (parent_id = ? OR (? IS NULL AND parent_id IS NULL)) AND id != ?", 
            [$userId, $newName, $folder['parent_id'], $folder['parent_id'], $id]);
        if ($existing) {
            echo json_encode(['status' => false, 'message' => 'Nama folder sudah digunakan']);
            exit;
        }

        dbQuery($pdo, "UPDATE folders SET nama = ? WHERE id = ?", [$newName, $id]);
        logActivity($pdo, $userId, 'rename', 'folder', $id, $folder['nama'], "Renamed to $newName");
        echo json_encode(['status' => true, 'message' => 'Folder direname']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Folder tidak ditemukan']);
    }

} elseif ($action === 'delete') {
    $id = $_POST['id'] ?? null;

    if (!$id) {
        echo json_encode(['status' => false, 'message' => 'Invalid ID']);
        exit;
    }

    $folder = dbFetchOne($pdo, "SELECT id, nama FROM folders WHERE id = ? AND user_id = ?", [$id, $userId]);
    if ($folder) {
        try {
            $pdo->beginTransaction();
            
            // Note: In a real robust system, deleting a folder should recursively delete all files 
            // from disk and update storage quota. 
            // Since this is Tahap 1, we rely on MySQL ON DELETE CASCADE for DB records.
            // We need to fetch all files recursively to delete them from physical disk and calc sizes.
            
            // Recursive function to get all file IDs and sizes under a folder
            $filesToDelete = [];
            $foldersToSearch = [$id];
            
            while (!empty($foldersToSearch)) {
                $currF = array_pop($foldersToSearch);
                // Get files in this folder
                $files = dbFetchAll($pdo, "SELECT id, nama_storage, ukuran FROM files WHERE folder_id = ?", [$currF]);
                foreach($files as $f) {
                    $filesToDelete[] = $f;
                }
                // Get subfolders
                $subF = dbFetchAll($pdo, "SELECT id FROM folders WHERE parent_id = ?", [$currF]);
                foreach($subF as $sf) {
                    $foldersToSearch[] = $sf['id'];
                }
            }

            $storageFreed = 0;
            $userStorageDir = STORAGE_PATH . $userId . DIRECTORY_SEPARATOR;
            
            foreach ($filesToDelete as $f) {
                $physicalPath = $userStorageDir . $f['nama_storage'];
                if (file_exists($physicalPath)) {
                    unlink($physicalPath);
                }
                $storageFreed += $f['ukuran'];
            }

            // DB Delete (Cascades down automatically via foreign keys)
            dbQuery($pdo, "DELETE FROM folders WHERE id = ?", [$id]);
            
            // Update storage
            if ($storageFreed > 0) {
                dbQuery($pdo, "UPDATE users SET storage_used = storage_used - ? WHERE id = ?", [$storageFreed, $userId]);
                refreshStorageUsed($pdo);
            }

            logActivity($pdo, $userId, 'delete', 'folder', $id, $folder['nama']);

            $pdo->commit();
            echo json_encode(['status' => true, 'message' => 'Folder dan isinya berhasil dihapus']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['status' => false, 'message' => 'Folder tidak ditemukan']);
    }
} else {
    echo json_encode(['status' => false, 'message' => 'Unknown action']);
}
?>
