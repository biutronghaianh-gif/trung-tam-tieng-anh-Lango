<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect nếu chưa đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$current_user = $_SESSION['username'] ?? 'User';
$current_role = $_SESSION['role'] ?? 'teacher';

// Determine active navigation menu
$script_name = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Lý Trung Tâm Ngoại Ngữ Lango</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom Style -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex" id="wrapper">
    <!-- Sidebar -->
    <div id="sidebar-wrapper">
        <div class="sidebar-heading text-center">
            <i class="fa-solid fa-graduation-cap me-2"></i>LANGO CENTER
        </div>
        <div class="sidebar-nav nav flex-column">
            <?php if ($current_role === 'admin'): ?>
                <a class="nav-link <?= ($script_name === 'dashboard.php') ? 'active' : '' ?>" href="../admin/dashboard.php">
                    <i class="fa-solid fa-chart-line"></i> Dashboard Tổng Quan
                </a>
                <a class="nav-link <?= ($script_name === 'students.php') ? 'active' : '' ?>" href="../admin/students.php">
                    <i class="fa-solid fa-user-graduate"></i> Quản Lý Học Viên
                </a>
                <a class="nav-link <?= ($script_name === 'teachers.php') ? 'active' : '' ?>" href="../admin/teachers.php">
                    <i class="fa-solid fa-chalkboard-user"></i> Quản Lý Giáo Viên
                </a>
                <a class="nav-link <?= ($script_name === 'classes.php') ? 'active' : '' ?>" href="../admin/classes.php">
                    <i class="fa-solid fa-book-open"></i> Quản Lý Lớp Học
                </a>
                <a class="nav-link <?= ($script_name === 'fee_management.php') ? 'active' : '' ?>" href="../admin/fee_management.php">
                    <i class="fa-solid fa-file-invoice-dollar"></i> Quản Lý Học Phí
                </a>
            <?php else: ?>
                <a class="nav-link <?= ($script_name === 'classes.php') ? 'active' : '' ?>" href="../teacher/classes.php">
                    <i class="fa-solid fa-book-open"></i> Lớp Học Phụ Trách
                </a>
            <?php endif; ?>
            <hr class="mx-3 text-secondary my-3">
            <a class="nav-link text-danger" href="../logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Đăng Xuất
            </a>
        </div>
    </div>
    <!-- /#sidebar-wrapper -->

    <!-- Page Content -->
    <div id="page-content-wrapper">
        <!-- Topbar -->
        <nav class="navbar navbar-expand-lg top-navbar px-4 py-3">
            <div class="d-flex align-items-center justify-content-between w-100">
                <span class="fs-5 fw-bold text-dark">
                    <i class="fa-solid fa-shield-halved text-primary me-2"></i>
                    Phân hệ <?= ($current_role === 'admin') ? 'Quản Trị Viên (Admin)' : 'Giáo Viên (Teacher)' ?>
                </span>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end me-2">
                        <div class="fw-bold text-dark"><?= htmlspecialchars($current_user) ?></div>
                        <small class="text-muted text-capitalize"><?= htmlspecialchars($current_role) ?></small>
                    </div>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                        <?= strtoupper(substr($current_user, 0, 1)) ?>
                    </div>
                </div>
            </div>
        </nav>
        <div class="container-fluid p-4">
