<?php
// Thông tin nhận hàng + chọn phương thức thanh toán
require_once __DIR__ . '/includes/cart_helpers.php';
require_login();

$items = cart_items($conn);
if (!$items) {
    redirect(BASE_URL . '/cart.php');
}
$total  = cart_total($items);
$hasOver = false;
foreach ($items as $it) {
    if ($it['over']) { $hasOver = true; }
}

$page_title = 'Đặt hàng';
require __DIR__ . '/includes/header.php';
?>

<h1 class="h1">📦 Đặt hàng</h1>

<form id="checkout-form" class="cart-layout" novalidate>
  <div class="co-main">

    <section class="co-card">
      <h2><span class="step">1</span> Thông tin nhận hàng</h2>

      <label class="co-field">
        <span>Họ tên người nhận <b class="req">*</b></span>
        <input type="text" name="full_name" maxlength="100" value="<?= e(current_user()['full_name']) ?>" placeholder="vd: Nguyễn Văn A">
        <small class="field-err" data-err="full_name"></small>
      </label>

      <label class="co-field">
        <span>Số điện thoại <b class="req">*</b></span>
        <input type="tel" name="phone" maxlength="15" placeholder="vd: 0901234567">
        <small class="field-err" data-err="phone"></small>
      </label>

      <label class="co-field">
        <span>Địa chỉ giao hàng <b class="req">*</b></span>
        <input type="text" name="address" maxlength="255" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành phố">
        <small class="field-err" data-err="address"></small>
      </label>

      <label class="co-field">
        <span>Ghi chú (không bắt buộc)</span>
        <textarea name="note" rows="3" maxlength="500" placeholder="vd: Giao giờ hành chính"></textarea>
        <small class="field-err" data-err="note"></small>
      </label>
    </section>

    <section class="co-card">
      <h2><span class="step">2</span> Phương thức thanh toán</h2>

      <label class="pay-opt">
        <input type="radio" name="payment_method" value="cod" checked>
        <span class="pay-body">
          <b>💵 Thanh toán khi nhận hàng (COD)</b>
          <small>Trả tiền mặt cho shipper khi nhận hàng.</small>
        </span>
      </label>

      <label class="pay-opt">
        <input type="radio" name="payment_method" value="bank">
        <span class="pay-body">
          <b>🏦 Chuyển khoản ngân hàng</b>
          <small>Cửa hàng sẽ liên hệ hướng dẫn chuyển khoản sau khi nhận đơn.</small>
        </span>
      </label>
      <small class="field-err" data-err="payment_method"></small>
    </section>
  </div>

  <aside class="cart-sum">
    <h2>Đơn hàng của bạn</h2>

    <?php foreach ($items as $it): ?>
      <div class="mini-row">
        <div>
          <div class="mini-name"><?= e($it['name']) ?></div>
          <small>
            <?= $it['size'] !== '' ? 'Size ' . e($it['size']) : '' ?>
            <?= $it['color'] !== '' ? ' · ' . e($it['color']) : '' ?>
            · SL <?= $it['qty'] ?> × <?= format_price($it['price']) ?>
          </small>
        </div>
        <strong><?= format_price($it['line_total']) ?></strong>
      </div>
    <?php endforeach; ?>

    <div class="sum-row"><span>Tổng giá trị đơn hàng</span><strong><?= format_price($total) ?></strong></div>

    <?php if ($hasOver): ?>
      <div class="msg err">Có sản phẩm vượt số lượng trong kho. Vui lòng quay lại giỏ hàng để điều chỉnh.</div>
    <?php endif; ?>
    <div id="checkout-msg" class="msg err" hidden></div>

    <button type="submit" id="place-btn" class="btn-cart block" <?= $hasOver ? 'disabled' : '' ?>>✔ Xác nhận đặt hàng</button>
    <a class="sum-back" href="<?= BASE_URL ?>/cart.php">← Quay lại giỏ hàng</a>
  </aside>
</form>

<script src="<?= BASE_URL ?>/assets/js/checkout.js" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>