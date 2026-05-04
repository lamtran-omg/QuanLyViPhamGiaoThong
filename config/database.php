<?php
// config/database.php
$serverName = "PC\SQLEXPRESS02"; 
$database = "ViPhamGiaoThong";

try {
    // Mảng cấu hình PDO
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
    ];

    // Truyền thẳng null cho tài khoản và mật khẩu
    $conn = new PDO("sqlsrv:Server=$serverName;Database=$database", null, null, $options);
    
} catch(PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}
?>