<?php
// admin/classes.php - Quản lý Danh Mục Lớp Học (Phân công giảng dạy & đơn giá)
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../teacher/classes.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $class_name = trim($_POST['class_name'] ?? '');
        $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        $fee_per_session = (float)($_POST['fee_per_session'] ?? 150000);

        if (empty($class_name)) {
            $error = 'Vui lòng nhập tên lớp học!';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO classes (class_name, teacher_id, fee_per_session) VALUES (:class_name, :teacher_id, :fee_per_session)");
                $stmt->execute([
                    'class_name' => $class_name,
                    'teacher_id' => $teacher_id,
                    'fee_per_session' => $fee_per_session
                ]);
                $message = 'Tạo mới lớp học thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi tạo lớp học: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $class_name = trim($_POST['class_name'] ?? '');
        $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        $fee_per_session = (float)($_POST['fee_per_session'] ?? 150000);

        if ($id > 0 && !empty($class_name)) {
            try {
                $stmt = $pdo->prepare("UPDATE classes SET class_name = :class_name, teacher_id = :teacher_id, fee_per_session = :fee_per_session WHERE id = :id");
                $stmt->execute([
                    'class_name' => $class_name,
                    'teacher_id' => $teacher_id,
                    'fee_per_session' => $fee_per_session,
                    'id' => $id
                ]);
                $message = 'Cập nhật thông tin lớp học thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi cập nhật: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM classes WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $message = 'Đã xóa lớp học thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi xóa lớp học: ' . $e->getMessage();
            }
        }
    }
}

// Fetch classes with teacher name & student counts
$query = "
    SELECT c.*, t.name AS teacher_name,
    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    ORDER BY c.id DESC
";
$classes = $pdo->query($query)->fetchAll();

// Fetch teachers list for select dropdown
$teachers = $pdo->query("SELECT id, name FROM teachers ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-book-open text-purple me-2"></i>Quản Lý Danh Mục Lớp Học
        </h4>
        <p class="text-muted small mb-0">Tạo lớp học mới, phân công giáo viên giảng dạy và thiết lập đơn giá học phí/buổi</p>
    </div>
    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addClassModal">
        <i class="fa-solid fa-folder-plus me-2"></i>Tạo Lớp Học Mới
    </button>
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

<div class="custom-table">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 60px;">Mã Lớp</th>
                    <th>Tên Lớp Học</th>
                    <th>Giáo Viên Phụ Trách</th>
                    <th>Đơn Giá / Buổi Học</th>
                    <th>Sĩ Số Học Viên</th>
                    <th class="text-end" style="width: 220px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($classes)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có lớp học nào được khởi tạo</td></tr>
                <?php else: ?>
                    <?php foreach ($classes as $cls): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $cls['id'] ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($cls['class_name']) ?></td>
                            <td>
                                <?php if (!empty($cls['teacher_name'])): ?>
                                    <span class="badge bg-light text-dark border">
                                        <i class="fa-solid fa-user-tie text-primary me-1"></i><?= htmlspecialchars($cls['teacher_name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Chưa phân công</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-success">
                                <?= number_format($cls['fee_per_session'], 0, ',', '.') ?> VNĐ
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= $cls['student_count'] ?> học viên</span>
                            </td>
                            <td class="text-end">
                                <a href="fee_management.php?class_id=<?= $cls['id'] ?>" class="btn btn-sm btn-outline-info me-1" title="Quản lý học phí">
                                    <i class="fa-solid fa-file-invoice-dollar"></i> Học Phí
                                </a>
                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal" data-bs-target="#editClassModal<?= $cls['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" action="classes.php" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa lớp này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cls['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Edit Class Modal -->
                        <div class="modal fade" id="editClassModal<?= $cls['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="classes.php">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $cls['id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Chỉnh Sửa Lớp Học #<?= $cls['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Tên Lớp Học *</label>
                                                <input type="text" name="class_name" class="form-control" value="<?= htmlspecialchars($cls['class_name']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Giáo Viên Phụ Trách</label>
                                                <select name="teacher_id" class="form-select">
                                                    <option value="">-- Chưa phân công --</option>
                                                    <?php foreach ($teachers as $tc): ?>
                                                        <option value="<?= $tc['id'] ?>" <?= ($cls['teacher_id'] == $tc['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($tc['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Đơn Giá / Buổi Học (VNĐ) *</label>
                                                <input type="number" step="1000" name="fee_per_session" class="form-control" value="<?= $cls['fee_per_session'] ?>" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-primary">Lưu Thay Đổi</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add Class -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="classes.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tạo Lớp Học Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Tên Lớp Học *</label>
                        <input type="text" name="class_name" class="form-control" placeholder="Ví dụ: Tiếng Anh Giao Tiếp K15" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Phân Công Giáo Viên</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Chọn giáo viên phụ trách --</option>
                            <?php foreach ($teachers as $tc): ?>
                                <option value="<?= $tc['id'] ?>"><?= htmlspecialchars($tc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Đơn Giá / Buổi Học (VNĐ) *</label>
                        <input type="number" step="1000" name="fee_per_session" class="form-control" value="150000" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary-custom">Tạo Lớp Học</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
