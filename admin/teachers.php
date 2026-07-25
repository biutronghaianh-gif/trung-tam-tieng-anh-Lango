<?php
// admin/teachers.php - Quản lý Danh Mục Giáo Viên
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../teacher/classes.php');
    exit;
}

$message = '';
$error = '';

// Handle POST: Add, Edit, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($name) || empty($username) || empty($password)) {
            $error = 'Vui lòng nhập đầy đủ Tên giáo viên, Tên đăng nhập và Mật khẩu!';
        } else {
            try {
                $pdo->beginTransaction();
                // 1. Tạo tài khoản user
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt_u = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, 'teacher')");
                $stmt_u->execute([
                    'username' => $username,
                    'password' => $pass_hash
                ]);
                $user_id = $pdo->lastInsertId();

                // 2. Tạo hồ sơ teacher
                $stmt_t = $pdo->prepare("INSERT INTO teachers (user_id, name, phone, email) VALUES (:user_id, :name, :phone, :email)");
                $stmt_t->execute([
                    'user_id' => $user_id,
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email
                ]);

                $pdo->commit();
                $message = 'Thêm giáo viên và khởi tạo tài khoản thành công!';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Lỗi thêm giáo viên: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($id > 0 && !empty($name)) {
            try {
                $stmt = $pdo->prepare("UPDATE teachers SET name = :name, phone = :phone, email = :email WHERE id = :id");
                $stmt->execute([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'id' => $id
                ]);
                $message = 'Cập nhật hồ sơ giáo viên thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi cập nhật: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                // Lấy user_id để xóa tài khoản tương ứng
                $stmt_find = $pdo->prepare("SELECT user_id FROM teachers WHERE id = :id");
                $stmt_find->execute(['id' => $id]);
                $user_id = $stmt_find->fetchColumn();

                if ($user_id) {
                    $pdo->prepare("DELETE FROM users WHERE id = :user_id")->execute(['user_id' => $user_id]);
                }
                $message = 'Đã xóa hồ sơ giáo viên thành công!';
            } catch (PDOException $e) {
                $error = 'Lỗi xóa giáo viên: ' . $e->getMessage();
            }
        }
    }
}

// Fetch list of teachers
$stmt = $pdo->query("
    SELECT t.*, u.username,
    (SELECT COUNT(*) FROM classes c WHERE c.teacher_id = t.id) AS assigned_classes_count
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.id DESC
");
$teachers = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-chalkboard-user text-success me-2"></i>Quản Lý Danh Mục Giáo Viên
        </h4>
        <p class="text-muted small mb-0">Quản lý danh sách giáo viên và tài khoản truy cập hệ thống</p>
    </div>
    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
        <i class="fa-solid fa-plus me-2"></i>Thêm Giáo Viên Mới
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
                    <th style="width: 60px;">ID</th>
                    <th>Họ và Tên</th>
                    <th>Tài Khoản Đăng Nhập</th>
                    <th>Số Điện Thoại</th>
                    <th>Email</th>
                    <th>Số Lớp Phụ Trách</th>
                    <th class="text-end" style="width: 150px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($teachers)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có dữ liệu giáo viên</td></tr>
                <?php else: ?>
                    <?php foreach ($teachers as $tc): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $tc['id'] ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($tc['name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><i class="fa-solid fa-user me-1 text-muted"></i><?= htmlspecialchars($tc['username']) ?></span></td>
                            <td><?= htmlspecialchars($tc['phone'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($tc['email'] ?? '-') ?></td>
                            <td><span class="badge bg-info text-dark"><?= $tc['assigned_classes_count'] ?> lớp</span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal" data-bs-target="#editTeacherModal<?= $tc['id'] ?>">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" action="teachers.php" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa giáo viên này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $tc['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Edit Teacher Modal -->
                        <div class="modal fade" id="editTeacherModal<?= $tc['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="teachers.php">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $tc['id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Chỉnh Sửa Giáo Viên #<?= $tc['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Họ và Tên *</label>
                                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($tc['name']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Số Điện Thoại</label>
                                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($tc['phone']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-medium">Email Liên Hệ</label>
                                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($tc['email']) ?>">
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

<!-- Modal Add Teacher -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="teachers.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Hồ Sơ Giáo Viên Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 class="fw-bold text-primary mb-3">1. Thông tin cá nhân</h6>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Họ và Tên Giáo Viên *</label>
                        <input type="text" name="name" class="form-control" placeholder="Nhập họ và tên" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Số Điện Thoại</label>
                        <input type="text" name="phone" class="form-control" placeholder="Nhập số điện thoại">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Email Liên Hệ</label>
                        <input type="email" name="email" class="form-control" placeholder="Nhập email">
                    </div>
                    <hr>
                    <h6 class="fw-bold text-primary mb-3">2. Tài khoản đăng nhập hệ thống</h6>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Tên đăng nhập (Username) *</label>
                        <input type="text" name="username" class="form-control" placeholder="Ví dụ: teacher_nam" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Mật khẩu khởi tạo *</label>
                        <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary-custom">Thêm Giáo Viên</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
