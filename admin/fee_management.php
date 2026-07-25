<?php
// admin/fee_management.php - Quản lý Thu Học Phí & Tính Toán Tự Động
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../teacher/classes.php');
    exit;
}

$message = $_SESSION['success_msg'] ?? '';
unset($_SESSION['success_msg']);
$error = '';

// Handle Status Update (Toggle Pending <-> Paid)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $new_status = $_POST['status'] ?? 'pending';

    if ($payment_id > 0 && in_array($new_status, ['pending', 'paid'])) {
        try {
            $stmt = $pdo->prepare("UPDATE payments SET status = :status WHERE id = :id");
            $stmt->execute(['status' => $new_status, 'id' => $payment_id]);
            $message = 'Cập nhật trạng thái thanh toán học phí thành công!';
        } catch (PDOException $e) {
            $error = 'Lỗi cập nhật trạng thái: ' . $e->getMessage();
        }
    }
}

// Select class filter
$class_id = (int)($_GET['class_id'] ?? 0);

// Fetch classes dropdown
$classes = $pdo->query("SELECT id, class_name, fee_per_session FROM classes ORDER BY class_name ASC")->fetchAll();

// If no class selected but classes exist, default to first class
if ($class_id == 0 && !empty($classes)) {
    $class_id = $classes[0]['id'];
}

$selected_class = null;
$payments = [];

if ($class_id > 0) {
    // Get class info
    $stmt_c = $pdo->prepare("SELECT * FROM classes WHERE id = :id");
    $stmt_c->execute(['id' => $class_id]);
    $selected_class = $stmt_c->fetch();

    // Get payment details
    $stmt_p = $pdo->prepare("
        SELECT p.*, s.name AS student_name, s.phone AS student_phone
        FROM payments p
        JOIN students s ON p.student_id = s.id
        WHERE p.class_id = :class_id
        ORDER BY s.name ASC
    ");
    $stmt_p->execute(['class_id' => $class_id]);
    $payments = $stmt_p->fetchAll();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-file-invoice-dollar text-warning me-2"></i>Quản Lý & Tự Động Tính Học Phí
        </h4>
        <p class="text-muted small mb-0">Tự động tổng hợp số buổi điểm danh 'Có mặt' và tính tổng tiền học phí</p>
    </div>
    <?php if ($selected_class): ?>
        <a href="calculate_fee.php?class_id=<?= $selected_class['id'] ?>" class="btn btn-primary-custom">
            <i class="fa-solid fa-calculator me-2"></i>Tự Động Tính Học Phí Lớp Này
        </a>
    <?php endif; ?>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Class Selector Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="fee_management.php" class="row align-items-center g-3">
            <div class="col-md-3">
                <label class="fw-bold text-dark mb-0"><i class="fa-solid fa-filter me-1 text-primary"></i>Chọn Lớp Học:</label>
            </div>
            <div class="col-md-6">
                <select name="class_id" class="form-select fw-medium" onchange="this.form.submit()">
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= ($class_id == $cls['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cls['class_name']) ?> (Đơn giá: <?= number_format($cls['fee_per_session'], 0, ',', '.') ?> đ/buổi)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <?php if ($selected_class): ?>
                    <div class="text-end text-muted small">
                        Đơn giá: <strong class="text-success"><?= number_format($selected_class['fee_per_session'], 0, ',', '.') ?> đ/buổi</strong>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_class): ?>
    <div class="custom-table">
        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                Bảng Tổng Hợp Học Phí Lớp: <span class="text-primary"><?= htmlspecialchars($selected_class['class_name']) ?></span>
            </h6>
            <span class="badge bg-secondary">Tổng số học viên: <?= count($payments) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">STT</th>
                        <th>Họ và Tên Học Viên</th>
                        <th>Số Điện Thoại</th>
                        <th>Số Buổi Tham Gia</th>
                        <th>Đơn Giá / Buổi</th>
                        <th>Tổng Số Tiền Học Phí</th>
                        <th>Trạng Thái Thanh Toán</th>
                        <th class="text-end">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Chưa có bản ghi học phí cho lớp này. Hãy bấm nút <strong>"Tự Động Tính Học Phí Lớp Này"</strong> ở trên để cập nhật dữ liệu điểm danh!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $stt = 1;
                        foreach ($payments as $pm): 
                        ?>
                            <tr>
                                <td class="fw-bold text-muted"><?= $stt++ ?></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($pm['student_name']) ?></td>
                                <td><?= htmlspecialchars($pm['student_phone'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-info text-dark fs-6 px-3"><?= $pm['total_sessions'] ?> buổi</span>
                                </td>
                                <td><?= number_format($selected_class['fee_per_session'], 0, ',', '.') ?> đ</td>
                                <td class="fw-bold text-danger fs-6">
                                    <?= number_format($pm['total_amount'], 0, ',', '.') ?> VNĐ
                                </td>
                                <td>
                                    <?php if ($pm['status'] === 'paid'): ?>
                                        <span class="badge-status badge-paid"><i class="fa-solid fa-check-circle me-1"></i>Đã Đóng Học Phí</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-pending"><i class="fa-solid fa-clock me-1"></i>Chưa Đóng Học Phí</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="fee_management.php?class_id=<?= $class_id ?>" class="d-inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="payment_id" value="<?= $pm['id'] ?>">
                                        <?php if ($pm['status'] === 'pending'): ?>
                                            <input type="hidden" name="status" value="paid">
                                            <button type="submit" class="btn btn-sm btn-success fw-medium">
                                                <i class="fa-solid fa-check me-1"></i>Xác Nhận Đã Thu
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="pending">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa-solid fa-rotate-left me-1"></i>Đổi Thành Chưa Thu
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
