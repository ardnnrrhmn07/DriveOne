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
$action = $_GET['action'] ?? '';

if ($action === 'init') {
    // Get stats
    $totalFiles = dbFetchOne($pdo, "SELECT COUNT(id) as count FROM files WHERE user_id = ?", [$userId])['count'] ?? 0;
    $totalFolders = dbFetchOne($pdo, "SELECT COUNT(id) as count FROM folders WHERE user_id = ?", [$userId])['count'] ?? 0;
    
    // Recent files
    $recentFiles = dbFetchAll($pdo, "SELECT id, nama_asli, ukuran, created_at FROM files WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$userId]);
    
    // Recent activity
    $activities = dbFetchAll($pdo, "SELECT action, target_type, target_name, created_at FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10", [$userId]);
    
    echo json_encode([
        'status' => true,
        'data' => [
            'total_files' => $totalFiles,
            'total_folders' => $totalFolders,
            'recent_files' => $recentFiles,
            'activities' => $activities
        ]
    ]);
} else {
    echo json_encode(['status' => false, 'message' => 'Unknown action']);
}
?>
