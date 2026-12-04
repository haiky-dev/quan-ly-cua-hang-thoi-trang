<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['admin']);                       // chi Admin (SR-2.6)

$page_title = 'Khu vực quản trị';

$nUsers   = db_all($conn, 'SELECT COUNT(*) n FROM users')[0]['n'];
$nProd    = db_all($conn, 'SELECT COUNT(*) n FROM products')[0]['n'];
$nCat     = db_all($conn, 'SELECT COUNT(*) n FROM categories')[0]['n'];
$nOrders  = db_all($conn, 'SELECT COUNT(*) n FROM orders')[0]['n'];
$nPending = db_all($conn, "SELECT COUNT(*) n FROM orders WHERE status = 'pending'")[0]['n'];

require __DIR__ . '/../includes/header.php';
?>

<h1 class="h1">Khu vực quản trị</h1>

<div class="stats">
  <div><b><?= (int)$nUsers ?></b>Tài khoản</div>
  <div><b><?= (int)$nProd ?></b>Sản phẩm</div>
  <div><b><?= (int)$nCat ?></b>Danh mục</div>
  <div><b><?= (int)$nOrders ?></b>Đơn hàng</div>
  <div><b><?= (int)$nPending ?></b>Chờ xác nhận</div>
</div>

<p class="note">Các chức năng quản lý và thống kê đã sẵn sàng.</p>

<!-- Các nút quản lý -->
<p>
  <a class="btn" href="products.php">Quản lý sản phẩm</a>
  <a class="btn" href="categories.php">Quản lý danh mục</a>
  <a class="btn" href="stock.php">Quản lý tồn kho</a>
  <a class="btn" href="orders.php">Quản lý đơn hàng</a>
  <a class="btn" href="statistics.php">Thống kê doanh thu</a>
</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>