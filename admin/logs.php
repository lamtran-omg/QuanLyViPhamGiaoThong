<?php
// admin/logs.php - System Audit Log Viewer (Admin Only)

require_once '../includes/check-session.php';
require_once '../includes/helpers/audit_log.php';

// Check if user is admin
if (!isAdmin()) {
    http_response_code(403);
    die('Access denied. This page is for administrators only.');
}

// Get filter parameters
$filterAction = isset($_GET['action']) ? trim($_GET['action']) : '';
$filterUsername = isset($_GET['username']) ? trim($_GET['username']) : '';
$filterDate = isset($_GET['date']) ? trim($_GET['date']) : '';

// Get logs
$logs = getAllLogs(1000);

// Apply filters
if ($filterAction) {
    $logs = array_filter($logs, function($log) use ($filterAction) {
        return strtoupper($log['action']) === strtoupper($filterAction);
    });
}

if ($filterUsername) {
    $logs = array_filter($logs, function($log) use ($filterUsername) {
        return stripos($log['username'], $filterUsername) !== false;
    });
}

if ($filterDate) {
    $logs = array_filter($logs, function($log) use ($filterDate) {
        return strpos($log['timestamp'], $filterDate) === 0;
    });
}

// EXPORT CSV - Nếu có request export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="system_audit_log_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // Output CSV header
    echo "Thời gian,Tài khoản,Vai trò,Hành động,Mô tả\n";
    
    // Output each log entry
    foreach ($logs as $log) {
        echo sprintf(
            '"%s","%s","%s","%s","%s"' . "\n",
            str_replace('"', '""', $log['timestamp']),
            str_replace('"', '""', $log['username']),
            str_replace('"', '""', $log['role']),
            str_replace('"', '""', $log['action']),
            str_replace('"', '""', $log['description'])
        );
    }
    exit;
}

// Get unique values for filters
$allLogs = getAllLogs(5000);
$uniqueActions = [];
$uniqueUsernames = [];
$uniqueDates = [];

foreach ($allLogs as $log) {
    if (!in_array($log['action'], $uniqueActions)) {
        $uniqueActions[] = $log['action'];
    }
    if (!in_array($log['username'], $uniqueUsernames)) {
        $uniqueUsernames[] = $log['username'];
    }
    $date = substr($log['timestamp'], 0, 10);
    if (!in_array($date, $uniqueDates)) {
        $uniqueDates[] = $date;
    }
}

sort($uniqueActions);
sort($uniqueUsernames);
rsort($uniqueDates);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<style>
    .page-header {
        background: linear-gradient(135deg, rgba(14,165,233,0.3) 0%, rgba(59,130,246,0.1) 100%);
        color: var(--text-main);
        padding: 20px 0;
        margin-bottom: 30px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .filter-card { 
        background: var(--bg-surface);
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 8px 32px 0 rgba(0,0,0,0.3);
        color: var(--text-main);
    }
    .log-entry {
        border-left: 4px solid #3b82f6;
        padding: 12px 15px;
        margin-bottom: 10px;
        background: rgba(30, 41, 59, 0.5);
        border-radius: 5px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-left-width: 4px;
        color: var(--text-main);
    }
    .log-entry.delete { border-left-color: #ef4444; }
    .log-entry.create { border-left-color: #10b981; }
    .log-entry.update { border-left-color: #f59e0b; }
    .log-entry.login { border-left-color: #0ea5e9; }
    
    .action-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }
    .action-badge.delete { background-color: rgba(239, 68, 68, 0.2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.5); }
    .action-badge.create { background-color: rgba(16, 185, 129, 0.2); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.5); }
    .action-badge.update { background-color: rgba(245, 158, 11, 0.2); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.5); }
    .action-badge.login { background-color: rgba(14, 165, 233, 0.2); color: #7dd3fc; border: 1px solid rgba(14, 165, 233, 0.5); }
    .action-badge.logout { background-color: rgba(148, 163, 184, 0.2); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.5); }
    
    .log-timestamp { color: #60a5fa; font-weight: bold; }
    .log-user { color: #c084fc; }
    .log-description { color: #e2e8f0; margin: 5px 0; }
    .log-id { color: #94a3b8; font-size: 12px; font-style: italic; }
    
    .stats-box {
        background: var(--bg-surface);
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 10px;
        box-shadow: 0 8px 32px 0 rgba(0,0,0,0.3);
        text-align: center;
    }
    .stats-number {
        font-size: 24px;
        font-weight: bold;
        color: #60a5fa;
    }
    .stats-label {
        font-size: 12px;
        color: #94a3b8;
        margin-top: 5px;
    }
</style>

<div class="page-header">
    <div class="container">
        <h2><i class="fa-solid fa-history me-2"></i>System Audit Log</h2>
        <p>Xem lịch sử thao tác của toàn bộ cán bộ trong hệ thống</p>
    </div>
</div>

<div class="container">
    <!-- Filter Section -->
    <div class="filter-card">
        <h5 class="mb-4"><i class="fa-solid fa-filter me-2"></i>Lọc theo</h5>
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Hành động</label>
                <select name="action" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($uniqueActions as $act): ?>
                        <option value="<?= $act ?>" <?= $filterAction === $act ? 'selected' : '' ?>>
                            <?= htmlspecialchars($act) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tài khoản</label>
                <select name="username" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($uniqueUsernames as $user): ?>
                        <option value="<?= $user ?>" <?= $filterUsername === $user ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ngày</label>
                <select name="date" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($uniqueDates as $d): ?>
                        <option value="<?= $d ?>" <?= $filterDate === $d ? 'selected' : '' ?>>
                            <?= date('d/m/Y', strtotime($d)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa-solid fa-search me-2"></i>Tìm kiếm
                </button>
            </div>
        </form>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="stats-box">
                <div class="stats-number"><?= count($logs) ?></div>
                <div class="stats-label">Tổng bản ghi</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-box">
                <div class="stats-number"><?= count(array_filter($logs, fn($l) => $l['action'] === 'CREATE')) ?></div>
                <div class="stats-label">Thêm mới</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-box">
                <div class="stats-number"><?= count(array_filter($logs, fn($l) => $l['action'] === 'UPDATE')) ?></div>
                <div class="stats-label">Cập nhật</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-box">
                <div class="stats-number" style="color: #dc3545;"><?= count(array_filter($logs, fn($l) => $l['action'] === 'DELETE')) ?></div>
                <div class="stats-label">Xóa</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-box">
                <div class="stats-number"><?= count($uniqueUsernames) ?></div>
                <div class="stats-label">Tài khoản</div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stats-box">
                <a href="logs.php" class="btn btn-sm btn-outline-primary">
                    <i class="fa-solid fa-rotate-left me-1"></i>Reset
                </a>
            </div>
        </div>
    </div>

    <!-- Logs List -->
    <div class="card glass-card" style="box-shadow: 0 8px 32px rgba(0,0,0,0.3);">
        <div class="card-header border-bottom border-secondary">
            <h5 class="mb-0 text-white"><i class="fa-solid fa-list me-2"></i>Danh sách hoạt động (<?= count($logs) ?> bản ghi)</h5>
        </div>
        <div class="card-body" style="max-height: 600px; overflow-y: auto;">
            <?php if (empty($logs)): ?>
                <div class="alert alert-info">
                    <i class="fa-solid fa-info-circle me-2"></i>
                    Không có bản ghi nào
                </div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="log-entry <?= strtolower($log['action']) ?>">
                        <div class="row">
                            <div class="col-md-2">
                                <span class="log-timestamp">
                                    <i class="fa-solid fa-clock me-1"></i>
                                    <?= $log['timestamp'] ?>
                                </span>
                            </div>
                            <div class="col-md-2">
                                <span class="log-user">
                                    <i class="fa-solid fa-user me-1"></i>
                                    <?= htmlspecialchars($log['username']) ?>
                                </span>
                                <br>
                                <small style="color: #999;"><?= htmlspecialchars($log['role']) ?></small>
                            </div>
                            <div class="col-md-8">
                                <span class="action-badge <?= strtolower($log['action']) ?>">
                                    <?= htmlspecialchars($log['action']) ?>
                                </span>
                                <div class="log-description">
                                    <?= htmlspecialchars($log['description']) ?>
                                </div>
                                <?php if (strpos($log['description'], 'ID:') === false && preg_match('/ID:\s*(.+?)$/', $log['description'], $matches)): ?>
                                    <span class="log-id"><?= htmlspecialchars($matches[1]) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin: 20px 0; text-align: right;">
        <a href="?export=csv" class="btn btn-success me-2" title="Export logs to CSV">
            <i class="fa-solid fa-download me-2"></i>Export CSV
        </a>
        <a href="logs.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i>Quay lại
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>


