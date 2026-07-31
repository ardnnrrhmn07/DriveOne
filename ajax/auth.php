<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$response = ['status' => false, 'message' => 'Unknown action'];

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['status' => false, 'message' => 'Email dan password harus diisi']);
        exit;
    }
    
    $user = dbFetchOne($pdo, "SELECT * FROM users WHERE email = ? LIMIT 1", [$email]);
    
    if ($user && password_verify($password, $user['password'])) {
        setUserSession($user);
        
        // Ensure storage directory exists
        $userDir = STORAGE_PATH . $user['id'];
        if (!is_dir($userDir)) {
            mkdir($userDir, 0755, true);
        }
        
        echo json_encode(['status' => true, 'message' => 'Login berhasil']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Email atau password salah']);
    }
    
} elseif ($action === 'register') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($nama) || empty($email) || empty($password)) {
        echo json_encode(['status' => false, 'message' => 'Semua field harus diisi']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['status' => false, 'message' => 'Password minimal 6 karakter']);
        exit;
    }
    
    // Check if email exists
    $existing = dbFetchOne($pdo, "SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing) {
        echo json_encode(['status' => false, 'message' => 'Email sudah terdaftar']);
        exit;
    }
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $defaultLimit = DEFAULT_STORAGE_LIMIT;
    
    try {
        $pdo->beginTransaction();
        
        $sql = "INSERT INTO users (nama, email, password, role, storage_limit) VALUES (?, ?, ?, 'user', ?)";
        $userId = dbInsert($pdo, $sql, [$nama, $email, $hashedPassword, $defaultLimit]);
        
        // Create user directory
        $userDir = STORAGE_PATH . $userId;
        if (!is_dir($userDir)) {
            mkdir($userDir, 0755, true);
        }
        
        $pdo->commit();
        echo json_encode(['status' => true, 'message' => 'Pendaftaran berhasil, silakan login']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => false, 'message' => 'Gagal mendaftar: ' . $e->getMessage()]);
    }
} else {
    echo json_encode($response);
}
?>
