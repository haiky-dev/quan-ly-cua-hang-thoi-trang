<?php
// Chi tiết đơn hàng + cập nhật trạng thái. Cần có biến $ordersBase
require_once __DIR__ . '/order_helpers.php';

$id   = (int)($_GET['id'] ?? 0);
$role = current_user()['role'];

$ordersBase = match($role) {
    'admin' => BASE_URL . '/admin',
    'staff' => BASE_URL . '/staff',
    default => BASE_URL,
};

$r = db_all(
    $conn,
    'SELECT o.*, u.full_name AS customer_name, u.email AS customer_email
     FROM orders o JOIN users u ON u.id = o.user_id
     WHERE o.id = ? LIMIT 1',
    'i',
    [$id]
);

$page_title = 'Chi tiết đơn hàng';
require __DIR__ . '/header.php';

if (!$r) {
    echo '<p class="empty">Không tìm thấy đơn hàng. <a href="' . e($ordersBase) . '/orders.php">Về danh sách đơn hàng</a></p>';
    require __DIR__ . '/footer.php';
    exit;
}
$o = $r[0];

// SR-5.2: sản phẩm trong đơn + tồn kho hiện tại (SR-5.5 để đối chiếu)
$items = db_all(
    $conn,
    'SELECT oi.*, p.stock AS cur_stock, p.status AS p_status
     FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ? ORDER BY oi.id',
    'i',
    [$id]
);

$allowed = order_allowed_targets($role);
$next    = order_next_statuses($o['status']);
$isFinal = !$next;
$flow    = ['pending', 'confirmed', 'processing', 'shipping', 'completed'];
$idx     = array_search($o['status'], $flow, true);
?>

<p class="crumb"><a href="<?= e($ordersBase) ?>/orders.php">← Danh sách đơn hàng</a></p>

<div class="track-head">
  <div>
    <small>Mã đơn hàng</small>
    <h1 class="h1" style="margin:2px 0"><?= e($o['order_code']) ?></h1>
    <small>Đặt lúc <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></small>
  </div>
  <span class="st st-<?= e($o['status']) ?>" id="cur-status"><?= e(order_status_label($o['status'])) ?></span>
</div>

<?php if ($o['status'] === 'cancelled'): ?>
  <div class="msg err">Đơn hàng này đã bị hủy.</div>
<?php else: ?>
  <div class="stepper">
    <?php foreach ($flow as $i => $s): ?>
      <div class="s <?= ($idx !== false && $i <= $idx) ? 'done' : '' ?>"><?= e(order_status_label($s)) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="cart-layout">
  <div>

    <section class="co-card">
      <h2>Thông tin nhận hàng</h2>
      <div class="success-info">
        <div><span>Tài khoản đặt hàng</span><b><?= e($o['customer_name']) ?> (<?= e($o['customer_email']) ?>)</b></div>
        <div><span>Người nhận</span><b><?= e($o['receiver_name']) ?></b></div>
        <div><span>Số điện thoại</span><b><?= e($o['receiver_phone']) ?></b></div>
        <div><span>Địa chỉ giao hàng</span><b><?= e($o['receiver_address']) ?></b></div>
        <div><span>Ghi chú</span><b><?= $o['note'] !== '' ? e($o['note']) : '—' ?></b></div>
        <div><span>Phương thức thanh toán</span><b><?= e(payment_method_label($o['payment_method'])) ?></b></div>
        <div><span>Trạng thái thanh toán</span><b><span class="pay pay-<?= e($o['payment_status']) ?>"><?= e(payment_status_label($o['payment_status'])) ?></span></b></div>
      </div>
    </section>

    <section class="co-card">
      <h2>Sản phẩm trong đơn</h2>
      <div class="table-scroll">
        <table class="order-table">
          <thead>
            <tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th><th>Tồn kho hiện tại</th></tr>
          </thead>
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
              <td>
                <?php if ($it['cur_stock'] === null): ?>
                  <span class="stock-low">Sản phẩm đã bị xóa</span>
                <?php else: ?>
                  <?= (int)$it['cur_stock'] ?>
                  <?php if ($it['p_status'] !== 'active'): ?><small class="stock-low">Đang ngừng bán</small><?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td colspan="3">Tổng tiền</td><td colspan="2"><b><?= format_price($o['total_amount']) ?></b></td></tr></tfoot>
        </table>
      </div>
      <p class="note">Hàng của đơn này đã được giữ chỗ (trừ kho) từ lúc khách đặt. Nếu đơn bị hủy, số lượng sẽ được hoàn lại kho.</p>
    </section>
  </div>

  <aside class="cart-sum" id="status-panel">
    <h2>Xử lý đơn hàng</h2>

    <?php if ($isFinal): ?>
      <p class="note">Đơn hàng đã ở trạng thái cuối (<b><?= e(order_status_label($o['status'])) ?></b>), không thể thay đổi.</p>
    <?php else: ?>

      <?php if ($o['status'] === 'pending'): ?>
        <p class="note">Hãy kiểm tra thông tin người nhận, sản phẩm và số lượng ở bên trái, sau đó xác nhận đơn.</p>
        <button type="button" class="btn-cart block" id="quick-confirm" data-status="confirmed">✔ Xác nhận đơn hàng</button>
        <div class="or-line"><span>hoặc chọn trạng thái khác</span></div>
      <?php endif; ?>

      <label class="co-field">
        <span>Trạng thái mới</span>
        <select id="new-status" data-id="<?= (int)$o['id'] ?>">
          <?php foreach (order_statuses() as $k => $label):
              $denied = !in_array($k, $allowed, true) && $k !== $o['status']; ?>
            <option value="<?= e($k) ?>" <?= $k === $o['status'] ? 'selected' : '' ?> <?= $denied ? 'disabled' : '' ?>>
              <?= e($label) ?><?= $denied ? ' (chỉ Admin)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <p class="note">Bước hợp lệ tiếp theo: <b><?= e(implode(' / ', array_map('order_status_label', $next))) ?></b></p>

      <div id="upd-msg" class="msg" hidden></div>
      <button type="button" class="btn-cart block" id="upd-btn">Cập nhật trạng thái</button>
    <?php endif; ?>
  </aside>
</div>

<?php if (!$isFinal): ?>
<script>
(function () {
  var sel = document.getElementById('new-status');
  var btn = document.getElementById('upd-btn');
  var quick = document.getElementById('quick-confirm');
  var msg = document.getElementById('upd-msg');
  var id = sel.dataset.id;

  function show(text, ok) {
    msg.textContent = text;
    msg.className = 'msg ' + (ok ? 'ok' : 'err');
    msg.hidden = false;
  }

  function send(status) {
    if (status === 'cancelled' && !confirm('Hủy đơn hàng này? Số lượng sản phẩm sẽ được hoàn lại kho.')) return;
    var fd = new FormData();
    fd.append('id', id);
    fd.append('status', status);
    btn.disabled = true;
    if (quick) quick.disabled = true;

    fetch((window.BASE_URL || '') + '/order_update.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        show(json.message, json.ok);
        if (json.ok) {
          setTimeout(function () { location.reload(); }, 900);   // tải lại để cập nhật toàn trang
        } else {
          btn.disabled = false;
          if (quick) quick.disabled = false;
        }
      })
      .catch(function () {
        show('Có lỗi kết nối, vui lòng thử lại.', false);
        btn.disabled = false;
        if (quick) quick.disabled = false;
      });
  }

  btn.addEventListener('click', function () { send(sel.value); });
  if (quick) quick.addEventListener('click', function () { send(quick.dataset.status); });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>