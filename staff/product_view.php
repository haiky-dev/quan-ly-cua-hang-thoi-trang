<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['staff', 'admin']);
$page_title = 'Chi tiết sản phẩm';

$id = (int)($_GET['id'] ?? 0);
$rows = db_all($conn, 'SELECT p.*, c.name AS cat_name, c.icon FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?', 'i', [$id]);
require __DIR__ . '/../includes/header.php';

if (!$rows) {
    echo '<p class="empty">Không tìm thấy sản phẩm. <a href="products.php">Về danh sách</a></p>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
$p = $rows[0];
?>
<div class="toolbar">
  <h1 class="h1"><?= e($p['name']) ?></h1>
  <div class="actions"><a href="products.php">← Danh sách</a></div>
</div>

<div class="detail">
  <div class="thumb big">
    <?php if ($p['image'] !== ''): ?>
      <img src="<?= PRODUCT_IMG_URL . e($p['image']) ?>" alt="<?= e($p['name']) ?>">
    <?php else: ?><span class="ph"><?= e($p['icon']) ?></span><?php endif; ?>
  </div>
  <dl class="info">
    <dt>Mã sản phẩm</dt><dd><?= e(product_code($p['id'])) ?></dd>
    <dt>Tên sản phẩm</dt><dd><?= e($p['name']) ?></dd>
    <dt>Danh mục</dt><dd><?= e($p['cat_name']) ?></dd>
    <dt>Giá bán</dt><dd><?= format_price($p['price']) ?></dd>
    <dt>Kích thước</dt><dd><?= e($p['size'] ?: 'Chưa có') ?></dd>
    <dt>Màu sắc</dt><dd><?= e($p['color'] ?: 'Chưa có') ?></dd>
    <dt>Tồn kho</dt>
    <dd>
      <?= (int)$p['stock'] ?>
      <?php if ((int)$p['stock'] === 0): ?><span class="badge out">Hết hàng</span>
      <?php elseif ((int)$p['stock'] <= LOW_STOCK): ?><span class="badge warn">Sắp hết</span><?php endif; ?>
    </dd>
    <dt>Trạng thái</dt><dd><span class="badge <?= $p['status'] === 'active' ? 'on' : 'off' ?>"><?= $p['status'] === 'active' ? 'Đang bán' : 'Ngừng bán' ?></span></dd>
    <dt>Mô tả</dt><dd><?= $p['description'] !== '' ? nl2br(e($p['description'])) : 'Chưa có' ?></dd>
  </dl>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>