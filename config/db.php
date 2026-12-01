<?php
// Ket noi MySQL (XAMPP mac dinh: user root, khong co mat khau)
define('BASE_URL', '/quan-ly-cua-hang-thoi-trang');  // doi neu ten thu muc trong htdocs khac

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'quanlythoitrang';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('Không kết nối được CSDL: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
