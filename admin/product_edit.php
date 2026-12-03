<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Sửa sản phẩm';

$id = (int)($_GET['id'] ?? 0);
$found = db_all($conn, 'SELECT * FROM products WHERE id = ?', 'i', [$id]);
if (!$found) {
    require __DIR__ . '/../includes/header.php';
    echo '<p class="empty">Không tìm thấy sản phẩm. <a href="products.php">Về danh sách</a></p>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
$product = $found[0];
$cats = db_all($conn, 'SELECT * FROM categories ORDER BY name');
$errors = [];
$data = [
    'name' => $product['name'], 'category_id' => (int)$product['category_id'], 'description' => (string)$product['description'],
    'price' => (string)$product['price'], 'stock' => (string)$product['stock'], 'size' => (string)$product['size'],
    'color' => (string)$product['color'], 'status' => $product['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = read_product_input();
    $errors = validate_product($data, $conn);
    $newImage = '';
    if (!$errors) $newImage = upload_product_image($_FILES['image'] ?? [], $errors);

    if (!$errors) {
        if ($newImage !== '' && $product['image'] !== '') {          // xóa ảnh cũ khi đã thay ảnh mới
            $old = PRODUCT_IMG_DIR . basename($product['image']);
            if (is_file($old)) @unlink($old);
        }
        $finalImage = $newImage !== '' ? $newImage : $product['image'];
        $cid = (int)$data['category_id'];
        $stock = (int)$data['stock'];
        $st = $conn->prepare('UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, size=?, color=?, status=?, image=? WHERE id=?');
        $st->bind_param('isssissssi', $cid, $data['name'], $data['description'], $data['price'], $stock, $data['size'], $data['color'], $data['status'], $finalImage, $id);
        $st->execute();
        flash_set('Cập nhật sản phẩm thành công.');
        redirect('product_view.php?id=' . $id);
    }
}
$current_image = $product['image'];
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h1">Sửa sản phẩm <?= e(product_code($id)) ?></h1>
<?php require __DIR__ . '/../includes/product_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>