<?php
// =====================================================
// Konfigurasi Database — DriveOne
// Menggunakan PDO untuk keamanan dan fleksibilitas
// =====================================================

$db_host = 'localhost';
$db_name = 'db_driveone';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die(json_encode([
        'status' => false,
        'message' => 'Koneksi database gagal. Pastikan MySQL berjalan dan database db_driveone sudah di-import.'
    ]));
}

/**
 * Helper: Execute query with parameters
 */
function dbQuery($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Helper: Fetch all rows
 */
function dbFetchAll($pdo, $sql, $params = []) {
    $stmt = dbQuery($pdo, $sql, $params);
    return $stmt->fetchAll();
}

/**
 * Helper: Fetch single row
 */
function dbFetchOne($pdo, $sql, $params = []) {
    $stmt = dbQuery($pdo, $sql, $params);
    return $stmt->fetch();
}

/**
 * Helper: Insert and return last insert ID
 */
function dbInsert($pdo, $sql, $params = []) {
    dbQuery($pdo, $sql, $params);
    return $pdo->lastInsertId();
}
?>
