<?php
$page_title = 'Chi tiết sản phẩm';
require 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$rows = db_all(
    $conn,
    'SELECT p.*, c.name AS cat_name, c.icon
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.status = \'active\' LIMIT 1',
    'i',
    [$id]
);

if (!$rows) {
    echo '<p class="empty">Không tìm thấy sản phẩm này. <a href="index.php">Về trang chủ</a></p>';
    require 'includes/footer.php';
    exit;
}

$p = $rows[0];
$img = trim((string)($p['image'] ?? ''));
$imgSrc = '';
if ($img !== '') {
    if (str_starts_with($img, 'assets/')) {
        $imgSrc = rtrim(BASE_URL, '/') . '/' . ltrim($img, '/');
    } else {
        $imgSrc = rtrim(BASE_URL, '/') . '/assets/images/products/' . ltrim($img, '/');
    }
}
?>

<div class="detail">
  <div class="thumb big">
    <?php if ($imgSrc !== ''): ?>
      <img src="<?= e($imgSrc) ?>" alt="<?= e($p['name']) ?>">
    <?php else: ?>
      <span class="ph"><?= e($p['icon'] ?: '👕') ?></span>
    <?php endif; ?>
  </div>

  <div>
    <p class="crumb">
      <a href="index.php">Trang chủ</a> /
      <a href="index.php?cat=<?= (int)$p['category_id'] ?>"><?= e($p['cat_name']) ?></a>
    </p>
    <h1 class="h1"><?= e($p['name']) ?></h1>
    <p class="price lg"><?= format_price($p['price']) ?></p>

    <!-- Hiển thị tồn kho -->
    <?php if ((int)$p['stock'] > 0): ?>
      <p class="stock ok">Còn <?= (int)$p['stock'] ?> sản phẩm</p>
    <?php else: ?>
      <p class="stock out">Hết hàng</p>
    <?php endif; ?>

    <p class="note">Danh mục: <strong><?= e($p['cat_name']) ?></strong></p>
    <p><?= nl2br(e($p['description'] ?: 'Đang cập nhật mô tả chi tiết cho sản phẩm.')) ?></p>
    <button class="btn" type="button" disabled title="Chức năng giỏ hàng sẽ có ở bản sau">Thêm vào giỏ</button>
  </div>
</div>

<?php require 'includes/footer.php'; ?>