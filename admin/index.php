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
    // Tổng số hồ sơ vi phạm
    $stmt1 = $conn->query("SELECT COUNT(MaHoSo) as Total FROM HoSoViPham");
    $totalRecords = $stmt1->fetch()['Total'];

    // Tổng số tiền chưa nộp (TrangThai = 'Chưa nộp phạt')
    $stmt2 = $conn->query("SELECT SUM(lvp.MucPhatTien) as Unpaid FROM HoSoViPham hs JOIN LoiViPham lvp ON hs.MaLoi = lvp.MaLoi WHERE hs.TrangThai = N'Chưa nộp phạt'");
    $unpaidFines = $stmt2->fetch()['Unpaid'] ?? 0;
} catch (PDOException $e) {
    $totalRecords = 0;
    $unpaidFines = 0;
}
?>

<div class="container main-content mt-5 mb-5" style="min-height: calc(100vh - 200px);">
    <!-- Tra cứu phương tiện (Centered) -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-8">
            <h3 class="fw-bold mb-4 text-white text-center"><i class="fa-solid fa-magnifying-glass me-2"></i>Tra Cứu Khẩn Phương Tiện</h3>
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

    <!-- Dashboard Cards (Moved to bottom and smaller) -->
    <div class="row justify-content-center">
        <div class="col-md-5 mb-3">
            <div class="card glass-card text-white border-0 h-100 rounded-4" style="background: linear-gradient(135deg, rgba(14,165,233,0.8) 0%, rgba(59,130,246,0.6) 100%);">
                <div class="card-body p-3 d-flex align-items-center justify-content-center">
                    <div class="me-3"><i class="fa-solid fa-file-signature fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-1">Tổng Số Hồ Sơ Khởi Tạo</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($totalRecords, 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div class="card glass-card text-white border-0 h-100 rounded-4" style="background: linear-gradient(135deg, rgba(239,68,68,0.8) 0%, rgba(245,158,11,0.6) 100%);">
                <div class="card-body p-3 d-flex align-items-center justify-content-center">
                    <div class="me-3"><i class="fa-solid fa-sack-dollar fa-3x opacity-50"></i></div>
                    <div>
                        <h6 class="card-title fw-semibold text-white mb-1">Phạt Tiền Chưa Thu (Dự Kiến)</h6>
                        <h3 class="fw-bold mb-0 text-white"><?= number_format($unpaidFines, 0, ',', '.') ?> ₫</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
