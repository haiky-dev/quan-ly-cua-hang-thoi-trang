<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Thêm sản phẩm';

$cats = db_all($conn, 'SELECT * FROM categories ORDER BY name');
$errors = [];
$data = ['name' => '', 'category_id' => 0, 'description' => '', 'price' => '', 'stock' => '', 'size' => '', 'color' => '', 'status' => 'active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = read_product_input();
    $errors = validate_product($data, $conn);
    $image = '';
    if (!$errors) $image = upload_product_image($_FILES['image'] ?? [], $errors);

    if (!$errors) {
        $cid = (int)$data['category_id'];
        $stock = (int)$data['stock'];
        $st = $conn->prepare('INSERT INTO products (category_id, name, description, price, stock, size, color, status, image) VALUES (?,?,?,?,?,?,?,?,?)');
        $st->bind_param('isssissss', $cid, $data['name'], $data['description'], $data['price'], $stock, $data['size'], $data['color'], $data['status'], $image);
        $st->execute();
        flash_set('Thêm sản phẩm thành công (mã ' . product_code($conn->insert_id) . ').');
        redirect('products.php');
    }
}
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h1">Thêm sản phẩm</h1>
<?php $current_image = ''; require __DIR__ . '/../includes/product_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>