<?php
// teacher/classes.php - Danh Sách Lớp Học Được Phân Công Giảng Dạy
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get teacher record
$stmt_t = $pdo->prepare("SELECT id, name FROM teachers WHERE user_id = :user_id LIMIT 1");
$stmt_t->execute(['user_id' => $user_id]);
$teacher = $stmt_t->fetch();

$classes = [];
if ($teacher) {
    // Get assigned classes
    $stmt_c = $pdo->prepare("
        SELECT c.*, 
        (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
        FROM classes c
        WHERE c.teacher_id = :teacher_id
        ORDER BY c.id DESC
    ");
    $stmt_c->execute(['teacher_id' => $teacher['id']]);
    $classes = $stmt_c->fetchAll();
}
?>

<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">
        <i class="fa-solid fa-chalkboard-user text-primary me-2"></i>Danh Sách Lớp Phụ Trách Giảng Dạy
    </h4>
    <p class="text-muted small">Xin chào thầy/cô <strong><?= htmlspecialchars($teacher['name'] ?? $_SESSION['username']) ?></strong>. Vui lòng chọn lớp học để thực hiện điểm danh học viên.</p>
</div>

<div class="row g-4">
    <?php if (empty($classes)): ?>
        <div class="col-12">
            <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-info fs-4 me-3"></i>
                <div>Thầy/Cô hiện chưa được phân công phụ trách lớp học nào. Vui lòng liên hệ Quản trị viên!</div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($classes as $cls): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-3">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-primary text-white px-3 py-2 fs-6">Lớp #<?= $cls['id'] ?></span>
                                <span class="badge bg-secondary"><?= $cls['student_count'] ?> học viên</span>
                            </div>
                            <h5 class="fw-bold text-dark mb-2"><?= htmlspecialchars($cls['class_name']) ?></h5>
                            <p class="text-muted small mb-3">
                                <i class="fa-solid fa-money-bill-wave text-success me-1"></i>Đơn giá: <strong><?= number_format($cls['fee_per_session'], 0, ',', '.') ?> đ/buổi</strong>
                            </p>
                        </div>
                        <a href="attendance.php?class_id=<?= $cls['id'] ?>" class="btn btn-primary-custom w-100 text-center mt-3">
                            <i class="fa-solid fa-clipboard-user me-2"></i>Điểm Danh Học Viên
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
