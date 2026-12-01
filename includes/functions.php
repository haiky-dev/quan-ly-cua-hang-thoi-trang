<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }
function format_price($p) { return number_format((float)$p, 0, ',', '.') . 'đ'; }

// Truy van co prepared statement, tra ve mang cac dong
function db_all(mysqli $c, string $sql, string $types = '', array $params = []): array {
    $st = $c->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

function is_logged_in() { return isset($_SESSION['user']); }
function current_user() { return $_SESSION['user'] ?? null; }

// Chan trinh duyet luu cache trang can dang nhap (nut Back sau khi dang xuat)
function no_cache() {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function home_by_role($role) {
    if ($role === 'admin') return BASE_URL . '/admin/index.php';
    if ($role === 'staff') return BASE_URL . '/staff/index.php';
    return BASE_URL . '/index.php';           // khach hang -> khu vuc mua sam
}

function require_login() {
    no_cache();
    if (!is_logged_in()) redirect(BASE_URL . '/login.php');
}

function require_role(array $roles) {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        die('403 - Bạn không có quyền truy cập trang này. <a href="' . BASE_URL . '/index.php">Về trang chủ</a>');
    }
}

function product_card(array $p) {
    $thumb = $p['image'] !== ''
        ? '<img src="' . BASE_URL . '/assets/img/' . e($p['image']) . '" alt="' . e($p['name']) . '">'
        : '<span class="ph">' . e($p['icon'] ?? '👕') . '</span>';
    return '<a class="card" href="' . BASE_URL . '/product.php?id=' . (int)$p['id'] . '">'
         . '<div class="thumb">' . $thumb . '</div>'
         . '<h3>' . e($p['name']) . '</h3>'
         . '<p class="price">' . format_price($p['price']) . '</p></a>';
}
