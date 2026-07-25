<?php
// login.php - Chức năng Đăng nhập hệ thống (Xử lý Session & Password Hash)
session_start();
require_once 'config/db.php'; // Kết nối PDO CSDL

// Nếu đã đăng nhập thì chuyển hướng
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: teacher/classes.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu!';
    } else {
        try {
            // Sử dụng PDO Prepared Statement để ngăn ngừa SQL Injection
            $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Đăng nhập thành công -> Lưu thông tin vào Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Chuyển hướng theo quyền hạn
                if ($user['role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    header('Location: teacher/classes.php');
                }
                exit;
            } else {
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
            }
        } catch (PDOException $e) {
            $error = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập | Trung Tâm Ngoại Ngữ Lango</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="brand-logo">
            <i class="fa-solid fa-graduation-cap"></i>
            <h3 class="fw-bold text-dark mt-2">LANGO CENTER</h3>
            <p class="text-muted small">Hệ Thống Quản Lý Trung Tâm Ngoại Ngữ</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="mb-3">
                <label for="username" class="form-label fw-medium text-secondary">Tên đăng nhập</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-user text-muted"></i></span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Nhập admin hoặc teacher1" required>
                </div>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-medium text-secondary">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Mật khẩu" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary-custom w-100 py-2.5">
                <i class="fa-solid fa-right-to-bracket me-2"></i>Đăng Nhập
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center text-muted small">
            <div class="fw-bold text-secondary mb-1">Tài khoản mặc định thử nghiệm:</div>
            <div>Admin: <code>admin</code> / <code>admin123</code></div>
            <div>Giáo viên: <code>teacher1</code> / <code>teacher123</code></div>
        </div>
    </div>
</body>
</html>
