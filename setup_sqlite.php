<?php
// setup_sqlite.php
// Chạy file này trên trình duyệt để khởi tạo CSDL SQLite từ database.sqlite.sql
date_default_timezone_set('Asia/Ho_Chi_Minh');

$db_file = __DIR__ . '/config/database.db';
$sql_file = __DIR__ . '/config/database.sqlite.sql';

echo "<h2>Tiến trình khởi tạo CSDL SQLite</h2>";

if (!file_exists($sql_file)) {
    die("<p style='color:red;'>Lỗi: Không tìm thấy file cấu trúc database.sqlite.sql.</p>");
}

try {
    // Kết nối đến file db mới (tự động tạo nếu chưa có)
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Đọc nội dung file SQL
    $sql = file_get_contents($sql_file);
    
    // Tách các lệnh theo dấu ;
    $statements = explode(';', $sql);
    
    // Bật khóa ngoại
    $pdo->exec('PRAGMA foreign_keys = ON;');
    
    // Thực thi từng câu lệnh
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement) {
            $pdo->exec($statement);
        }
    }
    
    echo "<p style='color:green;'>Thành công! Đã tạo và nạp dữ liệu vào $db_file.</p>";
    echo "<p>Bây giờ bạn có thể truy cập hệ thống: <a href='/bai3/admin/login.php'>Đăng nhập</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color:red;'>Lỗi thực thi: " . $e->getMessage() . "</p>";
}
?>
