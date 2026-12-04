<?php
// Khách hàng tra cứu / theo dõi đơn hàng của mình (chỉ xem được đơn của chính mình)
require_once __DIR__ . '/includes/order_helpers.php';
require_login();

$user  = current_user();
$code  = strtoupper(trim((string)($_GET['code'] ?? '')));
$order = null;
$items = [];
$notFound = false;

if ($code !== '') {
    $r = db_all($conn, 'SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1', 'si', [$code, (int)$user['id']]);
    if ($r) {
        $order = $r[0];
        $items = db_all($conn, 'SELECT * FROM order_items WHERE order_id = ? ORDER BY id', 'i', [(int)$order['id']]);
    } else {
        $notFound = true;
    }
}

$mine = db_all(
    $conn,
    'SELECT order_code, total_amount, status, payment_status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50',
    'i',
    [(int)$user['id']]
);

$page_title = 'Đơn hàng của tôi';
require __DIR__ . '/includes/header.php';
?>

<h1 class="h1">📋 Theo dõi đơn hàng</h1>

<form class="track-form" method="get">
  <input type="text" name="code" value="<?= e($code) ?>" placeholder="Nhập mã đơn hàng, vd: DH261204A1B2C3" aria-label="Mã đơn hàng">
  <button class="btn-cart" type="submit">Tra cứu</button>
</form>

<?php if ($notFound): ?>
  <div class="msg err">Không tìm thấy đơn hàng có mã <b><?= e($code) ?></b> trong tài khoản của bạn.</div>
<?php endif; ?>

<?php if ($order): ?>
  <section class="co-card">
    <div class="track-head">
      <div>
        <small>Mã đơn hàng</small>
        <h2><?= e($order['order_code']) ?></h2>
        <small>Đặt lúc <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></small>
      </div>
      <span class="st st-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
    </div>

    <div class="success-info">
      <div><span>Người nhận</span><b><?= e($order['receiver_name']) ?></b></div>
      <div><span>Số điện thoại</span><b><?= e($order['receiver_phone']) ?></b></div>
      <div><span>Địa chỉ</span><b><?= e($order['receiver_address']) ?></b></div>
      <?php if ($order['note'] !== ''): ?>
        <div><span>Ghi chú</span><b><?= e($order['note']) ?></b></div>
      <?php endif; ?>
      <div><span>Thanh toán</span><b><?= e(payment_method_label($order['payment_method'])) ?></b></div>
      <div><span>Trạng thái thanh toán</span><b><?= e(payment_status_label($order['payment_status'])) ?></b></div>
    </div>

    <table class="order-table">
      <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td>
            <?= e($it['product_name']) ?>
            <small>
              <?= $it['size'] !== '' ? 'Size ' . e($it['size']) : '' ?>
              <?= $it['color'] !== '' ? ' · ' . e($it['color']) : '' ?>
            </small>
          </td>
          <td><?= format_price($it['price']) ?></td>
          <td><?= (int)$it['quantity'] ?></td>
          <td><?= format_price($it['line_total']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="3">Tổng tiền</td><td><b><?= format_price($order['total_amount']) ?></b></td></tr></tfoot>
    </table>
  </section>
<?php endif; ?>

<h2 class="sub-h">Tất cả đơn hàng của tôi</h2>
<?php if (!$mine): ?>
  <p class="note">Bạn chưa có đơn hàng nào.</p>
<?php else: ?>
  <table class="order-table">
    <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th></tr></thead>
    <tbody>
    <?php foreach ($mine as $m): ?>
      <tr>
        <td><a href="?code=<?= urlencode($m['order_code']) ?>"><b><?= e($m['order_code']) ?></b></a></td>
        <td><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></td>
        <td><?= format_price($m['total_amount']) ?></td>
        <td><?= e(payment_status_label($m['payment_status'])) ?></td>
        <td><span class="st st-<?= e($m['status']) ?>"><?= e(order_status_label($m['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>