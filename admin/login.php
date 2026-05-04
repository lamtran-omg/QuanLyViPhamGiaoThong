<?php
// admin/login.php

// Set timezone cho Vietnam
date_default_timezone_set('Asia/Ho_Chi_Minh');

session_start();

require_once '../includes/helpers/auth.php';

// Redirect nếu đã login
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Kiểm tra xem có logout từ timeout hay click logout
if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    $error = 'Phiên đăng nhập hết hạn! Vui lòng đăng nhập lại.';
}

if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    $error = 'Đã đăng xuất thành công.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    // Authenticate using config file (password is hashed)
    $user = authenticateUser($username, $password);
    
    if ($user !== null) {
        // Destroy old session để tránh session fixation
        session_destroy();
        session_start();
        
        // Regenerate session ID
        session_regenerate_id(true);
        
        // Login successful - set session variables MỚI
        $_SESSION['admin_id'] = $username;
        $_SESSION['admin_name'] = $user['full_name'];
        $_SESSION['admin_role'] = $user['role'];  // Store user role
        $_SESSION['admin_email'] = $user['email'];
        
        // Set login time - KHÔNG được update lại sau này (bắt buộc)
        $_SESSION['login_time'] = time();
        
        // Log đăng nhập
        require_once '../includes/helpers/audit_log.php';
        logAction('LOGIN', "User {$username} đã đăng nhập", $_SESSION['admin_id']);
        
        // Redirect based on role (optional)
        header('Location: index.php');
        exit;
    } else {
        $error = 'Tên tài khoản hoặc mật khẩu không đúng!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Admin - Tra Cứu Vi Phạm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0f1729; /* Dark theme background */
            min-height: 100vh;
            color: #f8fafc;
        }
        
        /* Animated gradient circle background */
        .bg-shape {
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(59,130,246,0.3) 0%, rgba(15,23,41,0) 70%);
            top: -100px;
            right: -100px;
            z-index: -1;
            animation: float 6s ease-in-out infinite;
        }
        
        .bg-shape-2 {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(14,165,233,0.2) 0%, rgba(15,23,41,0) 70%);
            bottom: -50px;
            left: -50px;
            z-index: -1;
            animation: float 8s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(20px) scale(1.05); }
            100% { transform: translateY(0px) scale(1); }
        }

        .login-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            color: #f8fafc;
        }
        .login-card h3 {
            color: #60a5fa;
            font-weight: 700;
        }
        .form-control {
            background-color: #0f1729;
            border: 1px solid #334155;
            color: #f8fafc;
        }
        .form-control:focus {
            background-color: #0f1729;
            border-color: #3b82f6;
            color: #f8fafc;
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25);
        }
        .input-group-text {
            background-color: #1e293b;
            border: 1px solid #334155;
            color: #94a3b8;
        }
        .btn-primary {
            background-color: #3b82f6;
            border-color: #3b82f6;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        .text-muted {
            color: #94a3b8 !important;
        }
    </style>
</head>
<body class="position-relative overflow-hidden">
<div class="bg-shape"></div>
<div class="bg-shape-2"></div>
<div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card login-card p-5" style="width: 100%; max-width: 400px;">
        <h3 class="text-center mb-4"><i class="fa-solid fa-shield me-2"></i>Đăng Nhập Admin</h3>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-bold">Tài Khoản</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Nhập tên tài khoản" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Mật Khẩu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                <i class="fa-solid fa-sign-in-alt me-2"></i>Đăng Nhập
            </button>
        </form>
        
        <hr>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>