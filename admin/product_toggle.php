<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
    flash_error_set('Yêu cầu không hợp lệ.');
    redirect('products.php');
}

$id = (int)($_POST['id'] ?? 0);
$rows = db_all($conn, 'SELECT id, name, status FROM products WHERE id = ?', 'i', [$id]);

if (!$rows) {
    flash_error_set('Không tìm thấy sản phẩm.');
} else {
    $new = $rows[0]['status'] === 'active' ? 'inactive' : 'active';
    $st = $conn->prepare('UPDATE products SET status = ? WHERE id = ?');
    $st->bind_param('si', $new, $id);
    $st->execute();
    flash_set('Đã chuyển “' . $rows[0]['name'] . '” sang trạng thái ' . ($new === 'active' ? 'Đang bán' : 'Ngừng bán') . '. Dữ liệu sản phẩm vẫn được giữ lại.');
}
redirect('products.php');