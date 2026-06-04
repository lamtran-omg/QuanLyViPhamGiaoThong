<?php
require_once __DIR__ . '/config/database.php';
try {
    $query = "
        SELECT 
            cx.MaChuXe,
            cx.HoTen, 
            cx.CCCD, 
            cx.SoDienThoai,
            COUNT(DISTINCT pt.BienSoXe) as SoPhuongTien,
            COUNT(DISTINCT hs.MaHoSo) as TongViPham,
            SUM(CASE WHEN hs.TrangThai = 'Đã nộp phạt' THEN 1 ELSE 0 END) as ViPhamDaNop,
            SUM(CASE WHEN hs.TrangThai = 'Chưa nộp phạt' THEN 1 ELSE 0 END) as ViPhamChuaNop
        FROM ChuXe cx
        LEFT JOIN PhuongTien pt ON cx.MaChuXe = pt.MaChuXe
        LEFT JOIN HoSoViPham hs ON pt.BienSoXe = hs.BienSoXe
        GROUP BY cx.MaChuXe, cx.HoTen, cx.CCCD, cx.SoDienThoai
        ORDER BY cx.HoTen
    ";
    $stmt = $conn->query($query);
    $users = $stmt->fetchAll();
    echo "SUCCESS: " . count($users) . " rows\n";
    print_r($users);
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
