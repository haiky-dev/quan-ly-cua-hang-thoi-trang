<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
    flash_error_set('Yêu cầu không hợp lệ.');
    redirect('categories.php');
}

$id = (int)($_POST['id'] ?? 0);
$rows = db_all($conn, 'SELECT id, name FROM categories WHERE id = ?', 'i', [$id]);

if (!$rows) {
    flash_error_set('Không tìm thấy danh mục cần xóa.');
} else {
    $n = (int)db_all($conn, 'SELECT COUNT(*) AS n FROM products WHERE category_id = ?', 'i', [$id])[0]['n'];
    if ($n > 0) {
        flash_error_set('Danh mục “' . $rows[0]['name'] . '” đang có ' . $n . ' sản phẩm. Hãy chuyển hoặc xóa các sản phẩm đó trước khi xóa danh mục.');
    } else {
        try {
            $st = $conn->prepare('DELETE FROM categories WHERE id = ?');
            $st->bind_param('i', $id);
            $st->execute();
            flash_set('Đã xóa danh mục “' . $rows[0]['name'] . '”.');
        } catch (mysqli_sql_exception $ex) {
            flash_error_set('Không xóa được danh mục này vì đang được dữ liệu khác sử dụng.');
        }
    }
}
redirect('categories.php');