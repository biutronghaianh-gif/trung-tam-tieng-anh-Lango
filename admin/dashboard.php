<?php
// admin/dashboard.php - Admin Dashboard Overview
require_once '../config/db.php';
require_once '../includes/header.php';

// Kiểm tra quyền Admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../teacher/classes.php');
    exit;
}

// Fetch dashboard statistics
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$total_classes = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$pending_fee_sum = $pdo->query("SELECT SUM(total_amount) FROM payments WHERE status = 'pending'")->fetchColumn() ?? 0;

// Fetch recent students
$stmt_students = $pdo->query("
    SELECT s.id, s.name, s.phone, s.email, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    ORDER BY s.id DESC LIMIT 5
");
$recent_students = $stmt_students->fetchAll();

// Fetch recent classes
$stmt_classes = $pdo->query("
    SELECT c.id, c.class_name, c.fee_per_session, t.name AS teacher_name,
    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    ORDER BY c.id DESC LIMIT 5
");
$recent_classes = $stmt_classes->fetchAll();
?>

<div class="row g-4 mb-4">
    <!-- Stat 1: Total Students -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted fw-medium d-block mb-1">Tổng Học Viên</span>
                <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_students) ?></h3>
            </div>
            <div class="stat-icon icon-blue">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>
    </div>
    <!-- Stat 2: Total Teachers -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted fw-medium d-block mb-1">Giáo Viên</span>
                <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_teachers) ?></h3>
            </div>
            <div class="stat-icon icon-green">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
        </div>
    </div>
    <!-- Stat 3: Total Classes -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted fw-medium d-block mb-1">Số Lớp Học</span>
                <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_classes) ?></h3>
            </div>
            <div class="stat-icon icon-purple">
                <i class="fa-solid fa-book-open"></i>
            </div>
        </div>
    </div>
    <!-- Stat 4: Pending Fees -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted fw-medium d-block mb-1">Học Phí Chờ Thu</span>
                <h3 class="fw-bold mb-0 text-danger"><?= number_format($pending_fee_sum, 0, ',', '.') ?> VNĐ</h3>
            </div>
            <div class="stat-icon icon-amber">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Classes -->
    <div class="col-lg-6">
        <div class="custom-table">
            <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-book-bookmark text-primary me-2"></i>Danh Sách Lớp Học
                </h6>
                <a href="classes.php" class="btn btn-sm btn-outline-primary fw-medium">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Tên Lớp</th>
                            <th>Giáo Viên</th>
                            <th>Đơn Giá / Buổi</th>
                            <th>Sĩ Số</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_classes)): ?>
                            <tr><td colspan="4" class="text-center text-muted">Chưa có dữ liệu lớp học</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_classes as $c): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($c['class_name']) ?></td>
                                    <td><?= htmlspecialchars($c['teacher_name'] ?? 'Chưa phân công') ?></td>
                                    <td class="fw-medium text-success"><?= number_format($c['fee_per_session'], 0, ',', '.') ?> đ</td>
                                    <td><span class="badge bg-secondary"><?= $c['student_count'] ?> học viên</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Students -->
    <div class="col-lg-6">
        <div class="custom-table">
            <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-users-line text-success me-2"></i>Học Viên Mới Nhập Học
                </h6>
                <a href="students.php" class="btn btn-sm btn-outline-primary fw-medium">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Họ và Tên</th>
                            <th>Số Điện Thoại</th>
                            <th>Lớp Đang Học</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_students)): ?>
                            <tr><td colspan="3" class="text-center text-muted">Chưa có dữ liệu học viên</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_students as $s): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($s['name']) ?></td>
                                    <td><?= htmlspecialchars($s['phone'] ?? '-') ?></td>
                                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($s['class_name'] ?? 'Chưa xếp lớp') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
