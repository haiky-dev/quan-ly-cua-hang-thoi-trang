<?php
// Cấu hình kết nối MySQL (XAMPP) & đường dẫn gốc dự án
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'quanlythoitrang');

// Đổi lại cho khớp đúng tên thư mục trong htdocs của fen
define('BASE_URL', '/quan-ly-cua-hang-thoi-trang');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Lỗi kết nối cơ sở dữ liệu: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');