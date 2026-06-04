<?php
// admin/index.php

// Check session and timeout
require_once '../includes/check-session.php';

// Dashboard và Tra cứu vi phạm cho Admin
require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../includes/navbar.php';

// Lấy thống kê cơ bản
try {
    // 1. Tổng số hồ sơ vi phạm
    $stmt1 = $conn->query("SELECT COUNT(MaHoSo) as Total FROM HoSoViPham");
    $totalRecords = $stmt1->fetch()['Total'] ?? 0;

    // 2. Số hồ sơ đã nộp phạt
    $stmt2 = $conn->query("SELECT COUNT(MaHoSo) as Total FROM HoSoViPham WHERE TrangThai = 'Đã nộp phạt'");
    $paidRecords = $stmt2->fetch()['Total'] ?? 0;

    // 3. Số hồ sơ chưa nộp phạt
    $stmt3 = $conn->query("SELECT COUNT(MaHoSo) as Total FROM HoSoViPham WHERE TrangThai = 'Chưa nộp phạt'");
    $unpaidRecords = $stmt3->fetch()['Total'] ?? 0;

    // 4. Tổng số phương tiện đăng ký
    $stmt4 = $conn->query("SELECT COUNT(BienSoXe) as Total FROM PhuongTien");
    $totalVehicles = $stmt4->fetch()['Total'] ?? 0;

    // 5. Tổng số tiền đã thu (TrangThai = 'Đã nộp phạt')
    $stmt5 = $conn->query("SELECT SUM(lvp.MucPhatTien) as Paid FROM HoSoViPham hs JOIN LoiViPham lvp ON hs.MaLoi = lvp.MaLoi WHERE hs.TrangThai = 'Đã nộp phạt'");
    $collectedFines = $stmt5->fetch()['Paid'] ?? 0;

    // 6. Tổng số tiền chưa nộp (TrangThai = 'Chưa nộp phạt')
    $stmt6 = $conn->query("SELECT SUM(lvp.MucPhatTien) as Unpaid FROM HoSoViPham hs JOIN LoiViPham lvp ON hs.MaLoi = lvp.MaLoi WHERE hs.TrangThai = 'Chưa nộp phạt'");
    $unpaidFines = $stmt6->fetch()['Unpaid'] ?? 0;
} catch (PDOException $e) {
    $totalRecords = 0;
    $paidRecords = 0;
    $unpaidRecords = 0;
    $totalVehicles = 0;
    $collectedFines = 0;
    $unpaidFines = 0;
}
?>

<div class="container main-content mt-5 mb-5" style="min-height: calc(100vh - 200px);">
    <!-- Tra cứu phương tiện (Centered) -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-8">
            <h3 class="fw-bold mb-4 text-white text-center"><i class="fa-solid fa-magnifying-glass me-2"></i>Tra Cứu Phương Tiện</h3>
            <div class="card glass-card border-0 rounded-4 mb-4">
                <div class="card-body p-4 p-md-5">
                    <form id="searchForm">
                        <div class="mb-4 position-relative">
                            <label for="plateNumber" class="form-label fw-semibold text-muted"><i class="fa-solid fa-id-card me-2"></i>Nhập Biển Số Xe Tình Nghi</label>
                            <input type="text" class="form-control form-control-lg border-2" id="plateNumber" placeholder="VD: 51F-123.45" required autocomplete="off" style="background-color: rgba(15,23,41,0.5);">
                            <div id="plateSuggest" class="autocomplete-list d-none position-absolute w-100 border rounded shadow-sm z-3"></div>
                        </div>
                        <button type="button" id="btnSearch" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm">
                            <i class="fa-solid fa-search me-2"></i>Tìm Kiếm
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Kết quả AJAX -->
            <div id="resultArea" class="row justify-content-center mt-3">
                <div class="col-md-10">
                    <div class="alert alert-secondary border-0 shadow-sm d-flex align-items-center p-3">
                        <i class="fa-solid fa-circle-info fa-2x me-3 text-info"></i>
                        <div class="text-white fs-6">Nhập biển kiểm soát ở trên để xem ngay lịch sử vi phạm, mức phạt quy định và trích xuất bằng chứng.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <hr class="my-5 border-secondary opacity-25">

    <!-- Dashboard Cards - Beautiful 6-card Grid -->
    <h4 class="fw-bold mb-4 text-white text-center"><i class="fa-solid fa-chart-simple me-2"></i>Thống Kê Tổng Quan Hệ Thống</h4>
    <div class="row g-4 justify-content-center">
        <!-- 1. Tổng số hồ sơ khởi tạo -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(14,165,233,0.8) 0%, rgba(59,130,246,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-file-signature fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Tổng Số Hồ Sơ Hệ Thống</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($totalRecords, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- 2. Hồ sơ đã nộp phạt -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(16,185,129,0.8) 0%, rgba(5,150,105,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-file-circle-check fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Hồ Sơ Đã Nộp Phạt</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($paidRecords, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- 3. Hồ sơ chưa nộp phạt -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(245,158,11,0.8) 0%, rgba(217,119,6,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-file-circle-exclamation fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Hồ Sơ Chưa Nộp Phạt</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($unpaidRecords, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- 4. Tổng số phương tiện đăng ký -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(168,85,247,0.8) 0%, rgba(139,92,246,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-car fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Phương Tiện Đăng Ký</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($totalVehicles, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- 5. Tổng tiền đã thu -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(20,184,166,0.8) 0%, rgba(13,148,136,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-circle-dollar-to-slot fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Tổng Tiền Đã Thu</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($collectedFines, 0, ',', '.') ?> ₫</h3>
                    </div>
                </div>
            </div>
        </div>
        <!-- 6. Phạt tiền chưa thu (Dự Kiến) -->
        <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card glass-card text-white border-0 h-100 rounded-4 shadow-sm" style="background: linear-gradient(135deg, rgba(239,68,68,0.8) 0%, rgba(220,38,38,0.6) 100%); transition: transform 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="me-4"><i class="fa-solid fa-sack-dollar fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-2" style="opacity: 0.9;">Tiền Chưa Thu (Dự Kiến)</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($unpaidFines, 0, ',', '.') ?> ₫</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
