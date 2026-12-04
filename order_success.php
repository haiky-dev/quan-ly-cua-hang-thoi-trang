<?php
// Thông báo kết quả đặt hàng + mã đơn hàng
require_once __DIR__ . '/includes/order_helpers.php';
require_login();

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$rows = db_all($conn, 'SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1', 'si', [$code, (int)current_user()['id']]);
if (!$rows) {
    redirect(BASE_URL . '/track_order.php');
}
$o = $rows[0];

$page_title = 'Đặt hàng thành công';
require __DIR__ . '/includes/header.php';
?>

<div class="success-box">
  <div class="success-icon">🎉</div>
  <h1 class="h1">Đặt hàng thành công!</h1>
  <p>Cảm ơn bạn đã mua sắm tại Maison Mốt. Đơn hàng của bạn đã được ghi nhận.</p>

  <div class="order-code">
    <small>Mã đơn hàng của bạn</small>
    <strong><?= e($o['order_code']) ?></strong>
  </div>

  <div class="success-info">
    <div><span>Người nhận</span><b><?= e($o['receiver_name']) ?></b></div>
    <div><span>Số điện thoại</span><b><?= e($o['receiver_phone']) ?></b></div>
    <div><span>Địa chỉ</span><b><?= e($o['receiver_address']) ?></b></div>
    <div><span>Tổng giá trị</span><b><?= format_price($o['total_amount']) ?></b></div>
    <div><span>Thanh toán</span><b><?= e(payment_method_label($o['payment_method'])) ?></b></div>
    <div><span>Trạng thái thanh toán</span><b><?= e(payment_status_label($o['payment_status'])) ?></b></div>
    <div><span>Trạng thái đơn</span><b><span class="st st-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></b></div>
  </div>

  <?php if ($o['payment_method'] === 'bank'): ?>
    <p class="note">Cửa hàng sẽ liên hệ qua số điện thoại để hướng dẫn chuyển khoản.</p>
  <?php endif; ?>

  <div class="success-actions">
    <a class="btn-cart" href="<?= BASE_URL ?>/track_order.php?code=<?= urlencode($o['order_code']) ?>">Xem chi tiết đơn hàng</a>
    <a class="btn-ghost" href="<?= BASE_URL ?>/index.php">Tiếp tục mua sắm</a>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>