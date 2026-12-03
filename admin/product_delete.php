<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
    flash_error_set('Yêu cầu không hợp lệ.');
    redirect('products.php');
}

$id = (int)($_POST['id'] ?? 0);
$rows = db_all($conn, 'SELECT id, name, image FROM products WHERE id = ?', 'i', [$id]);

if (!$rows) {
    flash_error_set('Không tìm thấy sản phẩm cần xóa.');
} elseif (product_has_orders($conn, $id)) {
    flash_error_set('Sản phẩm “' . $rows[0]['name'] . '” đã có trong đơn hàng nên không thể xóa. Hãy chuyển sang Ngừng bán để giữ lại dữ liệu.');
} else {
    try {
        $st = $conn->prepare('DELETE FROM products WHERE id = ?');
        $st->bind_param('i', $id);
        $st->execute();
        if ($rows[0]['image'] !== '') {
            $f = PRODUCT_IMG_DIR . basename($rows[0]['image']);
            if (is_file($f)) @unlink($f);
        }
        flash_set('Đã xóa sản phẩm “' . $rows[0]['name'] . '”.');
    } catch (mysqli_sql_exception $ex) {
        flash_error_set('Không xóa được vì sản phẩm đang được dữ liệu khác sử dụng. Hãy chuyển sang Ngừng bán.');
    }
}
redirect('products.php');