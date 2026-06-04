<?php
// config/database.php
$db_file = __DIR__ . '/database.db';

try {
    // Kết nối đến file SQLite
    $conn = new PDO("sqlite:" . $db_file);
    
    // Mảng cấu hình PDO
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Bật khóa ngoại (Foreign Keys) cho SQLite
    $conn->exec('PRAGMA foreign_keys = ON;');
    
} catch(PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}
?>