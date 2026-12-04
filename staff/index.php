<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['staff', 'admin']);
$page_title = 'Giao diện nhân viên';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h1">Giao diện làm việc của nhân viên</h1>
<p class="note">Xin chào <?= e(current_user()['full_name']) ?>. Bạn có thể tra cứu sản phẩm, giá bán và số lượng tồn kho để tư vấn cho khách.</p>
<p><a class="btn" href="products.php">Xem danh sách sản phẩm</a></p>
<p><a class="btn" href="orders.php">Quản lý đơn hàng</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>