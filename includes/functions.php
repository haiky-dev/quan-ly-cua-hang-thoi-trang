<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function format_price($p): string
{
    return number_format((float)$p, 0, ',', '.') . 'đ';
}

// Truy vấn có prepared statement, trả về mảng các dòng
function db_all(mysqli $c, string $sql, string $types = '', array $params = []): array
{
    $st = $c->prepare($sql);
    if (!$st) {
        return [];
    }
    if ($types !== '' && !empty($params)) {
        $st->bind_param($types, ...$params);
    }
    if (!$st->execute()) {
        $st->close();
        return [];
    }
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Chặn trình duyệt lưu cache trang cần đăng nhập (nút Back sau khi đăng xuất)
function no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function home_by_role(string $role): string
{
    if ($role === 'admin') {
        return BASE_URL . '/admin/index.php';
    }
    if ($role === 'staff') {
        return BASE_URL . '/staff/index.php';
    }
    return BASE_URL . '/index.php'; // Khách hàng -> khu vực mua sắm
}

function require_login(): void
{
    no_cache();
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
}

function require_role(array $roles): void
{
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        die('403 - Bạn không có quyền truy cập trang này. <a href="' . BASE_URL . '/index.php">Về trang chủ</a>');
    }
}

function product_card(array $p): string
{
    $img = trim((string)($p['image'] ?? ''));
    if ($img !== '') {
        $src = str_starts_with($img, 'assets/')
            ? BASE_URL . '/' . ltrim($img, '/')
            : BASE_URL . '/assets/images/products/' . ltrim($img, '/');
        $thumb = '<img src="' . e($src) . '" alt="' . e($p['name']) . '">';
    } else {
        $thumb = '<span class="ph">' . e($p['icon'] ?? '👕') . '</span>';
    }

    return '<a class="card" href="' . BASE_URL . '/product.php?id=' . (int)$p['id'] . '">'
         . '<div class="thumb">' . $thumb . '</div>'
         . '<h3>' . e($p['name']) . '</h3>'
         . '<p class="price">' . format_price($p['price']) . '</p></a>';
}