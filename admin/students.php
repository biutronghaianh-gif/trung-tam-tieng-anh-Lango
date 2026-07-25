<?php
// admin/students.php - Quản lý Học Viên (Thêm, Xóa, Sửa, Tìm kiếm)
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../teacher/classes.php');
    exit;
}

$message = '';
$error = '';

// Handle POST Actions: Add, Edit, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $class_id = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

        if (empty($name) || empty($phone)) {
            $error = 'Hệ thống báo lỗi yêu cầu nhập đầy đủ thông tin (Họ tên và Số điện thoại)!';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO students (name, phone, email, class_id) VALUES (:name, :phone, :email, :class_id)");
                $stmt->execute([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'class_id' => $class_id
                ]);
                $message = 'Thêm mới học viên thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi thêm học viên: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $class_id = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

        if ($id > 0 && !empty($name) && !empty($phone)) {
            try {
                $stmt = $pdo->prepare("UPDATE students SET name = :name, phone = :phone, email = :email, class_id = :class_id WHERE id = :id");
                $stmt->execute([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'class_id' => $class_id,
                    'id' => $id
                ]);
                $message = 'Cập nhật thông tin học viên thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi cập nhật: ' . $e->getMessage();
            }
        } else {
            $error = 'Vui lòng điền đầy đủ thông tin cần thiết!';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $message = 'Đã xóa học viên thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi xóa học viên: ' . $e->getMessage();
            }
        }
    }
}

// Search and Filter parameters
$search = trim($_GET['search'] ?? '');
$filter_class = (int)($_GET['filter_class'] ?? 0);

$query = "
    SELECT s.*, c.class_name, c.fee_per_session 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.name LIKE :search OR s.phone LIKE :search OR s.email LIKE :search)";
    $params['search'] = "%{$search}%";
}
if ($filter_class > 0) {
    $query .= " AND s.class_id = :filter_class";
    $params['filter_class'] = $filter_class;
}

$query .= " ORDER BY s.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Fetch all classes for select options
$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-user-graduate text-primary me-2"></i>Quản Lý Danh Mục Học Viên
        </h4>
        <p class="text-muted small mb-0">Thêm mới, tìm kiếm, chỉnh sửa và xếp lớp cho học viên</p>
    </div>
    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addStudentModal">
        <i class="fa-solid fa-user-plus me-2"></i>Thêm Học Viên Mới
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

<!-- Search & Filter Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="students.php" class="row g-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Tìm theo tên, số điện thoại, email..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="filter_class" class="form-select">
                    <option value="0">-- Tất cả lớp học --</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?= $cls['id'] ?>" <?= ($filter_class == $cls['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cls['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-medium">Lọc</button>
                <a href="students.php" class="btn btn-light border fw-medium"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table list -->
<div class="custom-table">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Họ và Tên</th>
                    <th>Số Điện Thoại</th>
                    <th>Email</th>
                    <th>Lớp Đang Học</th>
                    <th class="text-end" style="width: 150px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Không tìm thấy học viên nào phù hợp</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $st['id'] ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($st['name']) ?></td>
                            <td><?= htmlspecialchars($st['phone'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($st['email'] ?? '-') ?></td>
                            <td>
                                <?php if (!empty($st['class_name'])): ?>
                                    <span class="badge bg-primary text-white"><?= htmlspecialchars($st['class_name']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Chưa xếp lớp</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $st['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" action="students.php" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa học viên này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $st['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Edit Modal for Student #<?= $st['id'] ?> -->
                        <div class="modal fade" id="editModal<?= $st['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="students.php">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $st['id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Chỉnh Sửa Học Viên #<?= $st['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Họ và Tên *</label>
                                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($st['name']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Số Điện Thoại *</label>
                                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($st['phone']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Email</label>
                                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($st['email']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Lớp Học</label>
                                                <select name="class_id" class="form-select">
                                                    <option value="">-- Chưa xếp lớp --</option>
                                                    <?php foreach ($classes as $cls): ?>
                                                        <option value="<?= $cls['id'] ?>" <?= ($st['class_id'] == $cls['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($cls['class_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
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

<!-- Modal Add Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="students.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Học Viên Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Họ và Tên *</label>
                        <input type="text" name="name" class="form-control" placeholder="Nhập họ và tên học viên" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Số Điện Thoại *</label>
                        <input type="text" name="phone" class="form-control" placeholder="Nhập số điện thoại liên hệ" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Nhập email (nếu có)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Phân Lớp Ban Đầu</label>
                        <select name="class_id" class="form-select">
                            <option value="">-- Chọn lớp học --</option>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?= $cls['id'] ?>"><?= htmlspecialchars($cls['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary-custom">Thêm Học Viên</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
