<?php
// config/db.php - Kết nối Cơ sở dữ liệu PDO (MySQL với SQLite Fallback)

// Cấu hình kết nối MySQL
$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'lango_center';
$db_user = 'root';
$db_pass = '';

$pdo = null;

try {
    // Thử kết nối MySQL trước
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Nếu MySQL chưa được bật hoặc chưa tạo DB, tự động khởi tạo SQLite database cục bộ để ứng dụng vẫn chạy mượt mà!
    try {
        $sqlite_file = __DIR__ . '/../lango_center.sqlite';
        $pdo = new PDO("sqlite:" . $sqlite_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Tạo bảng trong SQLite nếu chưa tồn tại
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'teacher',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS teachers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                phone TEXT,
                email TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
            CREATE TABLE IF NOT EXISTS classes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                class_name TEXT NOT NULL,
                teacher_id INTEGER,
                fee_per_session REAL NOT NULL DEFAULT 150000.00,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
            );
            CREATE TABLE IF NOT EXISTS students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                phone TEXT,
                email TEXT,
                class_id INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
            );
            CREATE TABLE IF NOT EXISTS attendance (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                class_id INTEGER NOT NULL,
                attendance_date TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'present',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(student_id, class_id, attendance_date)
            );
            CREATE TABLE IF NOT EXISTS payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                class_id INTEGER NOT NULL,
                total_sessions INTEGER NOT NULL DEFAULT 0,
                total_amount REAL NOT NULL DEFAULT 0.00,
                status TEXT NOT NULL DEFAULT 'pending',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(student_id, class_id)
            );
        ");

        // Seed data mặc định nếu bảng users còn trống
        $check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($check == 0) {
            $pass_admin = password_hash('admin123', PASSWORD_BCRYPT);
            $pass_teacher = password_hash('teacher123', PASSWORD_BCRYPT);

            $pdo->exec("
                INSERT INTO users (id, username, password, role) VALUES 
                (1, 'admin', '{$pass_admin}', 'admin'),
                (2, 'teacher1', '{$pass_teacher}', 'teacher'),
                (3, 'teacher2', '{$pass_teacher}', 'teacher');

                INSERT INTO teachers (id, user_id, name, phone, email) VALUES
                (1, 2, 'Nguyễn Văn Minh', '0901234567', 'minh.nguyen@lango.edu.vn'),
                (2, 3, 'Trần Thị Hương', '0912345678', 'huong.tran@lango.edu.vn');

                INSERT INTO classes (id, class_name, teacher_id, fee_per_session) VALUES
                (1, 'Tiếng Anh Giao Tiếp K12', 1, 150000.00),
                (2, 'Luyện Thi IELTS 6.5+', 2, 250000.00),
                (3, 'Tiếng Anh Phổ Thông K10', 1, 120000.00);

                INSERT INTO students (id, name, phone, email, class_id) VALUES
                (1, 'Lê Hoàng Nam', '0987654321', 'nam.le@gmail.com', 1),
                (2, 'Phạm Thu Thảo', '0978123456', 'thao.pham@gmail.com', 1),
                (3, 'Nguyễn Anh Dũng', '0934567890', 'dung.nguyen@gmail.com', 1),
                (4, 'Đỗ Mỹ Linh', '0965432109', 'linh.do@gmail.com', 2),
                (5, 'Vũ Hoàng Đức', '0954321098', 'duc.vu@gmail.com', 2);

                INSERT INTO attendance (student_id, class_id, attendance_date, status) VALUES
                (1, 1, '2026-07-01', 'present'),
                (2, 1, '2026-07-01', 'present'),
                (3, 1, '2026-07-01', 'absent'),
                (1, 1, '2026-07-03', 'present'),
                (2, 1, '2026-07-03', 'present'),
                (3, 1, '2026-07-03', 'present'),
                (4, 2, '2026-07-02', 'present'),
                (5, 2, '2026-07-02', 'present');

                INSERT INTO payments (student_id, class_id, total_sessions, total_amount, status) VALUES
                (1, 1, 2, 300000.00, 'pending'),
                (2, 1, 2, 300000.00, 'paid'),
                (3, 1, 1, 150000.00, 'pending'),
                (4, 2, 1, 250000.00, 'pending'),
                (5, 2, 1, 250000.00, 'paid');
            ");
        }
    } catch (PDOException $ex) {
        die("Lỗi kết nối CSDL: " . $ex->getMessage());
    }
}
?>
