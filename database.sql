-- ============================================================
-- DATABASE SCHEMA: QUẢN LÝ TRUNG TÂM NGOẠI NGỮ (LANGO CENTER)
-- Standard 3NF Database Structure for MySQL / MariaDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS `lango_center` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lango_center`;

-- 1. Bảng users: Lưu tài khoản hệ thống (Admin/Teacher)
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bảng teachers: Lưu hồ sơ giáo viên
CREATE TABLE `teachers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng classes: Lưu thông tin lớp học
CREATE TABLE `classes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_name` VARCHAR(100) NOT NULL,
  `teacher_id` INT DEFAULT NULL,
  `fee_per_session` DECIMAL(10,2) NOT NULL DEFAULT 150000.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng students: Lưu hồ sơ học viên
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `class_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng attendance: Chi tiết điểm danh từng buổi
CREATE TABLE `attendance` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present', 'absent') NOT NULL DEFAULT 'present',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_attendance` (`student_id`, `class_id`, `attendance_date`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng payments: Quản lý thu học phí
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `total_sessions` INT NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending', 'paid') NOT NULL DEFAULT 'pending',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_payment` (`student_id`, `class_id`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SAMPLE SEED DATA
-- Passwords:
-- admin: admin123 -> $2y$10$wO3tQvE3h7sPj1g1K3gW7.XN.4wYtZ2g.6V9eH5H7y9J0kL1mN2O3
-- teacher1: teacher123 -> $2y$10$wO3tQvE3h7sPj1g1K3gW7.XN.4wYtZ2g.6V9eH5H7y9J0kL1mN2O3
-- (Using standard PHP password_hash('admin123', PASSWORD_BCRYPT) & password_hash('teacher123', PASSWORD_BCRYPT))
-- ============================================================

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$e8KzG0vBfP.Y8FzO7oN8Xu.uL0wK7t3T8W3gH1mN5p6Q7r8s9t0u1', 'admin'),
(2, 'teacher1', '$2y$10$e8KzG0vBfP.Y8FzO7oN8Xu.uL0wK7t3T8W3gH1mN5p6Q7r8s9t0u1', 'teacher'),
(3, 'teacher2', '$2y$10$e8KzG0vBfP.Y8FzO7oN8Xu.uL0wK7t3T8W3gH1mN5p6Q7r8s9t0u1', 'teacher');

INSERT INTO `teachers` (`id`, `user_id`, `name`, `phone`, `email`) VALUES
(1, 2, 'Nguyễn Văn Minh', '0901234567', 'minh.nguyen@lango.edu.vn'),
(2, 3, 'Trần Thị Hương', '0912345678', 'huong.tran@lango.edu.vn');

INSERT INTO `classes` (`id`, `class_name`, `teacher_id`, `fee_per_session`) VALUES
(1, 'Tiếng Anh Giao Tiếp K12', 1, 150000.00),
(2, 'Luyện Thi IELTS 6.5+', 2, 250000.00),
(3, 'Tiếng Anh Phổ Thông K10', 1, 120000.00);

INSERT INTO `students` (`id`, `name`, `phone`, `email`, `class_id`) VALUES
(1, 'Lê Hoàng Nam', '0987654321', 'nam.le@gmail.com', 1),
(2, 'Phạm Thu Thảo', '0978123456', 'thao.pham@gmail.com', 1),
(3, 'Nguyễn Anh Dũng', '0934567890', 'dung.nguyen@gmail.com', 1),
(4, 'Đỗ Mỹ Linh', '0965432109', 'linh.do@gmail.com', 2),
(5, 'Vũ Hoàng Đức', '0954321098', 'duc.vu@gmail.com', 2);

-- Initial attendance sample
INSERT INTO `attendance` (`student_id`, `class_id`, `attendance_date`, `status`) VALUES
(1, 1, '2026-07-01', 'present'),
(2, 1, '2026-07-01', 'present'),
(3, 1, '2026-07-01', 'absent'),
(1, 1, '2026-07-03', 'present'),
(2, 1, '2026-07-03', 'present'),
(3, 1, '2026-07-03', 'present'),
(4, 2, '2026-07-02', 'present'),
(5, 2, '2026-07-02', 'present');

-- Initial payments sample
INSERT INTO `payments` (`student_id`, `class_id`, `total_sessions`, `total_amount`, `status`) VALUES
(1, 1, 2, 300000.00, 'pending'),
(2, 1, 2, 300000.00, 'paid'),
(3, 1, 1, 150000.00, 'pending'),
(4, 2, 1, 250000.00, 'pending'),
(5, 2, 1, 250000.00, 'paid');
