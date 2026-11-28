<?php
// Cấu hình kết nối XAMPP MySQL & Tự động khởi tạo dữ liệu mẫu
// Hỗ trợ hoàn toàn tiếng Việt UTF-8 (utf8mb4_unicode_ci)
header_remove('X-Powered-By');
date_default_timezone_set('Asia/Ho_Chi_Minh');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_hrm_nhom14');
define('JSON_STORAGE_FILE', __DIR__ . '/data/storage.json');

mysqli_report(MYSQLI_REPORT_OFF);

function generate_deterministic_embedding($seedStr) {
    $hash = hash('sha256', $seedStr, true);
    $vec = [];
    $normSq = 0.0;
    for ($i = 0; $i < 128; $i++) {
        $byteVal = ord($hash[$i % 32]);
        $val = (($byteVal + ($i * 7)) % 200 - 100) / 100.0;
        $vec[] = $val;
        $normSq += $val * $val;
    }
    $norm = sqrt($normSq);
    if ($norm > 0) {
        foreach ($vec as $k => $v) {
            $vec[$k] = round($v / $norm, 5);
        }
    }
    return $vec;
}

function get_sample_employees() {
    $names = [
        ['EMP0001', 'Nguyễn Minh Khôi', 'Kỹ thuật phần mềm', 'BR-01', 'EMPLOYEE', '{"chung_chi":"GCP Cloud Associate","nhom":"AI Core"}'],
        ['EMP0002', 'Trần Thị Ngọc Hân', 'Nhân sự (HR)', 'BR-01', 'HR_ADMIN', '{"quyen_duyet":"Cap 2 - C&B"}'],
        ['EMP0003', 'Lê Hoàng Phúc', 'Kỹ thuật phần mềm', 'BR-01', 'MANAGER', '{"quyen_duyet":"Cap 1 - Truong nhom"}'],
        ['EMP0004', 'Phạm Quốc Bảo', 'Kinh doanh', 'BR-02', 'EMPLOYEE', '{"kpi_quy":"115%"}'],
        ['EMP0005', 'Võ Thị Thanh Trúc', 'Tài chính - Kế toán', 'BR-02', 'EMPLOYEE', '{"phan_mem":"MISA ERP"}'],
        ['EMP0006', 'Huỳnh Gia Huy', 'Vận hành hệ thống', 'BR-01', 'EMPLOYEE', '{"ca_truc":"24/7 Cloud"}'],
        ['EMP0007', 'Đặng Thùy Linh', 'Nhân sự (HR)', 'BR-03', 'EMPLOYEE', '{"chuyen_mon":"Tuyen dung"}'],
        ['EMP0008', 'Bùi Anh Tuấn', 'Kỹ thuật phần mềm', 'BR-01', 'EMPLOYEE', '{"ngon_ngu":"Python, PHP, MongoDB"}'],
        ['EMP0009', 'Ngô Bảo Ngọc', 'Kinh doanh', 'BR-03', 'EMPLOYEE', '{"khu_vuc":"ĐBSCL"}'],
        ['EMP0010', 'Đỗ Minh Nhật', 'Vận hành hệ thống', 'BR-02', 'EMPLOYEE', '{"thiet_bi":"Edge Kiosk"}']
    ];
    $list = [];
    foreach ($names as $row) {
        $list[] = [
            'employee_id' => $row[0],
            'full_name' => $row[1],
            'department' => $row[2],
            'branch_id' => $row[3],
            'role' => $row[4],
            'shift_start' => '08:00',
            'face_embedding' => json_encode(generate_deterministic_embedding($row[0])),
            'custom_attributes' => $row[5],
            'status' => 'ACTIVE'
        ];
    }
    return $list;
}

function get_sample_logs($employees) {
    $today = date('Y-m-d');
    $logs = [];
    $times = ['07:46:12', '07:51:04', '07:54:33', '07:58:19', '08:06:45', '07:49:28', '08:11:02', '07:55:41'];
    $lats  = [31.4, 36.2, 38.7, 42.1, 35.8, 29.5, 44.3, 37.9];
    $sims  = [0.9612, 0.9485, 0.9320, 0.9144, 0.8876, 0.9531, 0.9025, 0.9410];

    for ($i = 0; $i < count($times); $i++) {
        $emp = $employees[$i];
        $status = ($times[$i] <= '08:00:00') ? 'ON_TIME' : 'LATE';
        $logs[] = [
            'event_id' => 'EVT-INIT-' . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT),
            'employee_id' => $emp['employee_id'],
            'full_name' => $emp['full_name'],
            'branch_id' => $emp['branch_id'],
            'device_id' => 'EDGE-KIOSK-01',
            'check_type' => 'CHECK_IN',
            'similarity' => $sims[$i],
            'liveness_score' => 0.9850,
            'latency_ms' => $lats[$i],
            'status' => $status,
            'check_date' => $today,
            'checked_at' => $today . ' ' . $times[$i]
        ];
    }
    return $logs;
}

function get_db_connection() {
    static $conn = false;
    if ($conn !== false) {
        return $conn;
    }

    $mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($mysqli->connect_errno) {
        $conn = null;
        return null;
    }

    $mysqli->set_charset('utf8mb4');
    $mysqli->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$mysqli->select_db(DB_NAME)) {
        $conn = null;
        return null;
    }

    // Tự động tạo bảng nếu chưa có
    $mysqli->query("CREATE TABLE IF NOT EXISTS `employees` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` VARCHAR(20) NOT NULL UNIQUE,
        `full_name` VARCHAR(120) NOT NULL,
        `department` VARCHAR(80) NOT NULL,
        `branch_id` VARCHAR(20) NOT NULL DEFAULT 'BR-01',
        `role` VARCHAR(30) NOT NULL DEFAULT 'EMPLOYEE',
        `shift_start` VARCHAR(10) NOT NULL DEFAULT '08:00',
        `face_embedding` TEXT NOT NULL,
        `custom_attributes` TEXT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $mysqli->query("CREATE TABLE IF NOT EXISTS `attendance_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `event_id` VARCHAR(64) NOT NULL UNIQUE,
        `employee_id` VARCHAR(20) NOT NULL,
        `full_name` VARCHAR(120) NOT NULL,
        `branch_id` VARCHAR(20) NOT NULL DEFAULT 'BR-01',
        `device_id` VARCHAR(50) NOT NULL DEFAULT 'EDGE-KIOSK-01',
        `check_type` VARCHAR(20) NOT NULL DEFAULT 'CHECK_IN',
        `similarity` DECIMAL(5,4) NOT NULL,
        `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.9800,
        `latency_ms` DECIMAL(6,2) NOT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'ON_TIME',
        `check_date` DATE NOT NULL,
        `checked_at` DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $mysqli->query("CREATE TABLE IF NOT EXISTS `exception_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `employee_id` VARCHAR(20) NOT NULL,
        `full_name` VARCHAR(120) NOT NULL,
        `device_id` VARCHAR(50) NOT NULL DEFAULT 'EDGE-KIOSK-01',
        `reason` TEXT NOT NULL,
        `approval_stage` VARCHAR(30) NOT NULL DEFAULT 'PENDING_MANAGER',
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Nạp dữ liệu mẫu nếu bảng trống
    $res = $mysqli->query("SELECT COUNT(*) AS total FROM employees");
    $row = $res ? $res->fetch_assoc() : ['total' => 0];
    if ((int)$row['total'] === 0) {
        $emps = get_sample_employees();
        $stmt = $mysqli->prepare("INSERT IGNORE INTO employees (employee_id, full_name, department, branch_id, role, shift_start, face_embedding, custom_attributes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($emps as $e) {
            $stmt->bind_param("sssssssss", $e['employee_id'], $e['full_name'], $e['department'], $e['branch_id'], $e['role'], $e['shift_start'], $e['face_embedding'], $e['custom_attributes'], $e['status']);
            $stmt->execute();
        }
        $stmt->close();

        $logs = get_sample_logs($emps);
        $stmtL = $mysqli->prepare("INSERT IGNORE INTO attendance_logs (event_id, employee_id, full_name, branch_id, device_id, check_type, similarity, liveness_score, latency_ms, status, check_date, checked_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($logs as $l) {
            $stmtL->bind_param("ssssssdddsss", $l['event_id'], $l['employee_id'], $l['full_name'], $l['branch_id'], $l['device_id'], $l['check_type'], $l['similarity'], $l['liveness_score'], $l['latency_ms'], $l['status'], $l['check_date'], $l['checked_at']);
            $stmtL->execute();
        }
        $stmtL->close();

        $now = date('Y-m-d H:i:s');
        $mysqli->query("INSERT INTO exception_requests (employee_id, full_name, device_id, reason, approval_stage, created_at, updated_at) VALUES ('EMP0004', 'Phạm Quốc Bảo', 'EDGE-KIOSK-02', 'Ánh sáng ngược tại sảnh B lúc 07:55, đề nghị xác nhận công', 'PENDING_MANAGER', '$now', '$now')");
    }

    $conn = $mysqli;
    return $conn;
}

// Chế độ dự phòng JSON (khi người dùng chưa bấm Start MySQL trong XAMPP)
function load_json_storage() {
    $dir = dirname(JSON_STORAGE_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    if (!file_exists(JSON_STORAGE_FILE)) {
        $emps = get_sample_employees();
        $data = [
            'employees' => $emps,
            'attendance_logs' => get_sample_logs($emps),
            'exception_requests' => [
                [
                    'id' => 1,
                    'employee_id' => 'EMP0004',
                    'full_name' => 'Phạm Quốc Bảo',
                    'device_id' => 'EDGE-KIOSK-02',
                    'reason' => 'Ánh sáng ngược tại sảnh B lúc 07:55, đề nghị xác nhận công',
                    'approval_stage' => 'PENDING_MANAGER',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            ]
        ];
        file_put_contents(JSON_STORAGE_FILE, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $data;
    }
    $decoded = json_decode(file_get_contents(JSON_STORAGE_FILE), true);
    return is_array($decoded) ? $decoded : ['employees' => [], 'attendance_logs' => [], 'exception_requests' => []];
}

function save_json_storage($data) {
    $dir = dirname(JSON_STORAGE_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    file_put_contents(JSON_STORAGE_FILE, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
