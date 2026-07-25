<?php
// teacher/attendance.php - Thực hiện Điểm danh học viên theo từng buổi học
require_once '../config/db.php';
require_once '../includes/header.php';

if ($_SESSION['role'] !== 'teacher') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$class_id = (int)($_GET['class_id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');

if ($class_id <= 0) {
    header('Location: classes.php');
    exit;
}

// Get class details
$stmt_c = $pdo->prepare("SELECT * FROM classes WHERE id = :id");
$stmt_c->execute(['id' => $class_id]);
$class = $stmt_c->fetch();

if (!$class) {
    header('Location: classes.php');
    exit;
}

$message = '';
$error = '';

// Handle POST: Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
    $attendance_data = $_POST['status'] ?? []; // array [student_id => status]

    if (!empty($attendance_data)) {
        try {
            $pdo->beginTransaction();

            $stmt_upsert = $pdo->prepare("
                INSERT INTO attendance (student_id, class_id, attendance_date, status) 
                VALUES (:student_id, :class_id, :attendance_date, :status)
                ON DUPLICATE KEY UPDATE status = VALUES(status)
            ");

            // For SQLite fallback compatibility in case ON DUPLICATE KEY UPDATE syntax differs
            $is_sqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');

            foreach ($attendance_data as $student_id => $status) {
                if ($is_sqlite) {
                    // SQLite upsert
                    $stmt_sqlite = $pdo->prepare("
                        INSERT INTO attendance (student_id, class_id, attendance_date, status) 
                        VALUES (:student_id, :class_id, :attendance_date, :status)
                        ON CONFLICT(student_id, class_id, attendance_date) DO UPDATE SET status = excluded.status
                    ");
                    $stmt_sqlite->execute([
                        'student_id' => (int)$student_id,
                        'class_id' => $class_id,
                        'attendance_date' => $attendance_date,
                        'status' => $status
                    ]);
                } else {
                    // MySQL upsert
                    $stmt_upsert->execute([
                        'student_id' => (int)$student_id,
                        'class_id' => $class_id,
                        'attendance_date' => $attendance_date,
                        'status' => $status
                    ]);
                }
            }

            $pdo->commit();
            $message = 'Lưu dữ liệu điểm danh ngày ' . date('d/m/Y', strtotime($attendance_date)) . ' thành công!';
            $date = $attendance_date; // Update displayed date
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Lỗi lưu điểm danh: ' . $e->getMessage();
        }
    }
}

// Get students in this class
$stmt_st = $pdo->prepare("SELECT id, name, phone, email FROM students WHERE class_id = :class_id ORDER BY name ASC");
$stmt_st->execute(['class_id' => $class_id]);
$students = $stmt_st->fetchAll();

// Get existing attendance for selected date
$stmt_att = $pdo->prepare("SELECT student_id, status FROM attendance WHERE class_id = :class_id AND attendance_date = :date");
$stmt_att->execute(['class_id' => $class_id, 'date' => $date]);
$existing_att = $stmt_att->fetchAll(PDO::FETCH_KEY_PAIR); // [student_id => status]
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-clipboard-user text-primary me-2"></i>Điểm Danh Lớp: <?= htmlspecialchars($class['class_name']) ?>
        </h4>
        <p class="text-muted small mb-0">Thực hiện điểm danh học viên cho từng buổi học</p>
    </div>
    <a href="classes.php" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i>Quay lại Danh sách lớp
    </a>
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

<!-- Date Picker Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="attendance.php" class="row align-items-center g-3">
            <input type="hidden" name="class_id" value="<?= $class_id ?>">
            <div class="col-md-3">
                <label class="fw-bold text-dark mb-0"><i class="fa-regular fa-calendar-days text-primary me-1"></i>Chọn Ngày Điểm Danh:</label>
            </div>
            <div class="col-md-4">
                <input type="date" name="date" class="form-control fw-medium" value="<?= htmlspecialchars($date) ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-5 text-end text-muted small">
                Tự động tải dữ liệu điểm danh theo ngày được chọn
            </div>
        </form>
    </div>
</div>

<form method="POST" action="attendance.php?class_id=<?= $class_id ?>&date=<?= $date ?>">
    <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($date) ?>">

    <div class="custom-table mb-4">
        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                Danh Sách Học Viên (Ngày: <span class="text-primary"><?= date('d/m/Y', strtotime($date)) ?></span>)
            </h6>
            <span class="badge bg-primary">Sĩ số: <?= count($students) ?> học viên</span>
        </div>
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">STT</th>
                        <th>Họ và Tên Học Viên</th>
                        <th>Số Điện Thoại</th>
                        <th class="text-center" style="width: 250px;">Trạng Thái Điểm Danh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Lớp học này hiện chưa có học viên nào</td></tr>
                    <?php else: ?>
                        <?php 
                        $stt = 1;
                        foreach ($students as $st): 
                            $current_status = $existing_att[$st['id']] ?? 'present';
                        ?>
                            <tr>
                                <td class="fw-bold text-muted"><?= $stt++ ?></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($st['name']) ?></td>
                                <td><?= htmlspecialchars($st['phone'] ?? '-') ?></td>
                                <td class="text-center">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="present_<?= $st['id'] ?>" value="present" <?= ($current_status === 'present') ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-success fw-medium" for="present_<?= $st['id'] ?>">
                                            <i class="fa-solid fa-user-check me-1"></i>Có Mặt
                                        </label>

                                        <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="absent_<?= $st['id'] ?>" value="absent" <?= ($current_status === 'absent') ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-danger fw-medium" for="absent_<?= $st['id'] ?>">
                                            <i class="fa-solid fa-user-xmark me-1"></i>Vắng
                                        </label>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($students)): ?>
        <div class="text-end">
            <button type="submit" class="btn btn-primary-custom px-5 py-2.5 fs-6 shadow">
                <i class="fa-solid fa-floppy-disk me-2"></i>Lưu Dữ Liệu Điểm Danh
            </button>
        </div>
    <?php endif; ?>
</form>

<?php require_once '../includes/footer.php'; ?>
