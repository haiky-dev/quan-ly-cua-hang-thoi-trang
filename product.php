<?php
// Chi tiết sản phẩm (SR-4.1) + chọn size/màu/số lượng và Thêm vào giỏ (SR-4.2)
$page_title = 'Chi tiết sản phẩm';
require 'includes/header.php';
require_once __DIR__ . '/includes/cart_helpers.php';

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

$p      = $rows[0];
$imgSrc = product_image_src($p);
$stock  = (int)$p['stock'];
$sizes  = parse_options($p['size']);    // "S,M,L" -> chọn được; chỉ 1 giá trị -> mặc định chọn sẵn
$colors = parse_options($p['color']);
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

    <?php if ($stock > 0): ?>
      <p class="stock ok">Còn <?= $stock ?> sản phẩm</p>
    <?php else: ?>
      <p class="stock out">Hết hàng</p>
    <?php endif; ?>

    <p class="note">Danh mục: <strong><?= e($p['cat_name']) ?></strong></p>
    <p><?= nl2br(e($p['description'] ?: 'Đang cập nhật mô tả chi tiết cho sản phẩm.')) ?></p>

    <?php if ($stock > 0): ?>
      <form id="add-form" class="add-form" data-product="<?= (int)$p['id'] ?>" data-stock="<?= $stock ?>">

        <?php if ($sizes): ?>
          <div class="opt-group">
            <span class="opt-label">Kích thước</span>
            <div class="chips">
              <?php foreach ($sizes as $i => $s): ?>
                <label class="chip">
                  <input type="radio" name="size" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                  <span><?= e($s) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($colors): ?>
          <div class="opt-group">
            <span class="opt-label">Màu sắc</span>
            <div class="chips">
              <?php foreach ($colors as $i => $c): ?>
                <label class="chip">
                  <input type="radio" name="color" value="<?= e($c) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                  <span><?= e($c) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="opt-group">
          <span class="opt-label">Số lượng</span>
          <div class="qty-box">
            <button type="button" class="qty-btn" data-step="-1" aria-label="Giảm">−</button>
            <input type="number" id="add-qty" class="qty-input" name="qty" value="1" min="1" aria-label="Số lượng">
            <button type="button" class="qty-btn" data-step="1" aria-label="Tăng">+</button>
          </div>
        </div>

        <button class="btn-cart" type="submit" id="add-btn">🛒 Thêm vào giỏ hàng</button>
      </form>
    <?php else: ?>
      <button class="btn-cart" type="button" disabled>Hết hàng</button>
    <?php endif; ?>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
