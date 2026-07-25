<?php
// calculate_fee.php - Tự động tính học phí theo số buổi điểm danh
session_start();
require_once '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Truy cập bị từ chối! Chỉ Admin mới có quyền thực hiện chức năng này.");
}

$class_id = $_GET['class_id'] ?? 0;

if ($class_id > 0) {
    try {
        // Truy vấn tính toán tổng số buổi có mặt và thành tiền học phí cho từng học viên
        $sql = "
        SELECT 
            s.id AS student_id,
            s.name AS student_name,
            c.id AS class_id,
            c.class_name,
            c.fee_per_session,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) AS attended_sessions,
            (COUNT(CASE WHEN a.status = 'present' THEN 1 END) * c.fee_per_session) AS total_calculated_fee
        FROM students s
        JOIN classes c ON s.class_id = c.id
        LEFT JOIN attendance a ON s.id = a.student_id AND a.class_id = c.id
        WHERE c.id = :class_id
        GROUP BY s.id, s.name, c.id, c.class_name, c.fee_per_session
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['class_id' => $class_id]);
        $fee_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Cập nhật hoặc chèn mới vào bảng payments
        foreach ($fee_reports as $report) {
            $checkStmt = $pdo->prepare("SELECT id FROM payments WHERE student_id = :sid AND class_id = :cid");
            $checkStmt->execute(['sid' => $report['student_id'], 'cid' => $report['class_id']]);
            $existingPayment = $checkStmt->fetch();

            if ($existingPayment) {
                // Cập nhật lại số tiền nếu đã có bản ghi
                $updateSql = "UPDATE payments 
                             SET total_sessions = :sessions, total_amount = :amount 
                             WHERE id = :pid";
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([
                    'sessions' => $report['attended_sessions'],
                    'amount'   => $report['total_calculated_fee'],
                    'pid'      => $existingPayment['id']
                ]);
            } else {
                // Thêm mới phiếu thu học phí
                $insertSql = "INSERT INTO payments (student_id, class_id, total_sessions, total_amount, status) 
                             VALUES (:sid, :cid, :sessions, :amount, 'pending')";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([
                    'sid'      => $report['student_id'],
                    'cid'      => $report['class_id'],
                    'sessions' => $report['attended_sessions'],
                    'amount'   => $report['total_calculated_fee']
                ]);
            }
        }

        $_SESSION['success_msg'] = "Đã tính toán và tổng hợp học phí thành công cho lớp!";
        header("Location: fee_management.php?class_id=" . $class_id);
        exit;

    } catch (PDOException $e) {
        die("Lỗi tính toán học phí: " . $e->getMessage());
    }
} else {
    header("Location: fee_management.php");
    exit;
}
?>
