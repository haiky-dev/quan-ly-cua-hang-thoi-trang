<?php
// Trang giỏ hàng (SR-4.3): xem, đổi số lượng, xóa, tính tiền
require_once __DIR__ . '/includes/cart_helpers.php';
require_login();

$page_title = 'Giỏ hàng';
require __DIR__ . '/includes/header.php';

$items = cart_items($conn);
$total = cart_total($items);
?>

<h1 class="h1">🛒 Giỏ hàng của bạn</h1>

<?php if (!$items): ?>
  <div class="cart-empty">
    <div class="big">🛍️</div>
    <p>Giỏ hàng đang trống.</p>
    <a class="btn-cart" href="<?= BASE_URL ?>/index.php">Tiếp tục mua sắm</a>
  </div>
<?php else: ?>
  <div class="cart-layout">
    <div class="cart-list" id="cart-list">
      <?php foreach ($items as $it): ?>
        <div class="cart-row" data-key="<?= e($it['key']) ?>">
          <a class="cart-thumb" href="<?= BASE_URL ?>/product.php?id=<?= $it['product_id'] ?>">
            <?php if ($it['img'] !== ''): ?>
              <img src="<?= e($it['img']) ?>" alt="<?= e($it['name']) ?>">
            <?php else: ?>
              <span><?= e($it['icon']) ?></span>
            <?php endif; ?>
          </a>

          <div class="cart-info">
            <a class="cart-name" href="<?= BASE_URL ?>/product.php?id=<?= $it['product_id'] ?>"><?= e($it['name']) ?></a>
            <div class="cart-meta">
              <?php if ($it['size'] !== ''): ?><span class="tag">Size: <?= e($it['size']) ?></span><?php endif; ?>
              <?php if ($it['color'] !== ''): ?><span class="tag">Màu: <?= e($it['color']) ?></span><?php endif; ?>
            </div>
            <div class="cart-price">Đơn giá: <?= format_price($it['price']) ?></div>
            <?php if ($it['over']): ?>
              <div class="cart-warn">⚠ Kho chỉ còn <?= $it['stock'] ?> sản phẩm, vui lòng giảm số lượng.</div>
            <?php endif; ?>
          </div>

          <div class="qty-box" data-max="<?= $it['stock'] ?>">
            <button type="button" class="qty-btn" data-step="-1" aria-label="Giảm">−</button>
            <input type="number" class="qty-input" value="<?= $it['qty'] ?>" min="1" max="<?= $it['stock'] ?>" aria-label="Số lượng">
            <button type="button" class="qty-btn" data-step="1" aria-label="Tăng">+</button>
          </div>

          <div class="cart-line">
            <small>Thành tiền</small>
            <strong class="line-total"><?= format_price($it['line_total']) ?></strong>
          </div>

          <button type="button" class="cart-remove" title="Xóa khỏi giỏ">🗑 Xóa</button>
        </div>
      <?php endforeach; ?>
    </div>

    <aside class="cart-sum">
      <h2>Tóm tắt đơn hàng</h2>
      <div class="sum-row"><span>Tổng tiền hàng</span><strong id="cart-total"><?= format_price($total) ?></strong></div>
      
      <!-- Đã mở khóa nút Đặt hàng -->
      <a class="btn-cart block" href="<?= BASE_URL ?>/checkout.php">Đặt hàng</a>
      
      <a class="sum-back" href="<?= BASE_URL ?>/index.php">← Tiếp tục mua sắm</a>
    </aside>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>