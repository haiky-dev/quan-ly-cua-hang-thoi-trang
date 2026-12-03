<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Quản lý tồn kho';

// ----- Xử lý cập nhật tồn kho -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = preg_replace('/[^A-Za-z0-9_=&%.+\-]/', '', $_POST['back'] ?? '');
    $to = 'stock.php' . ($back !== '' ? '?' . $back : '');

    if (!csrf_ok()) { flash_error_set('Yêu cầu không hợp lệ.'); redirect($to); }

    $id = (int)($_POST['id'] ?? 0);
    $mode = $_POST['mode'] ?? '';
    $qtyRaw = trim($_POST['qty'] ?? '');
    $reason = mb_substr(trim($_POST['reason'] ?? ''), 0, 255);

    if (!preg_match('/^\d{1,6}$/', $qtyRaw)) {
        flash_error_set('Số lượng không hợp lệ (nhập số nguyên từ 0 trở lên).');
    } elseif ($mode !== 'set' && (int)$qtyRaw === 0) {
        flash_error_set('Số lượng nhập thêm hoặc trừ phải lớn hơn 0.');
    } else {
        [$ok, $res] = adjust_stock($conn, $id, $mode, (int)$qtyRaw, $reason, current_user()['id']);
        if ($ok) flash_set('Đã cập nhật tồn kho, số lượng hiện tại: ' . $res . '.');
        else flash_error_set($res);
    }
    redirect($to);
}

// ----- Hiển thị -----
$f = read_product_filters();
$filterErrors = validate_product_filters($f);
[$where, $types, $params] = product_filter_sql($f);

$rows = db_all(
    $conn,
    'SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id' . $where . ' ORDER BY p.stock ASC, p.id DESC',
    $types,
    $params
);
$logs = db_all($conn, 'SELECT l.*, p.name, u.full_name FROM stock_logs l JOIN products p ON p.id = l.product_id LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 15');

$cats = db_all($conn, 'SELECT * FROM categories ORDER BY name');
$sizes = distinct_values($conn, 'size');
$colors = distinct_values($conn, 'color');
$showStatus = true;

$flash = flash_get();
$flashErr = flash_error_get();
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <h1 class="h1">Quản lý tồn kho</h1>
  <div class="actions"><a href="products.php">← Sản phẩm</a></div>
</div>

<?php if ($flash): ?><div class="msg ok"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="msg err"><?= e($flashErr) ?></div><?php endif; ?>
<?php foreach ($filterErrors as $er): ?><div class="msg err"><?= e($er) ?></div><?php endforeach; ?>

<?php require __DIR__ . '/../includes/product_filter_form.php'; ?>

<?php if (!$rows): ?>
  <p class="empty">Không có sản phẩm phù hợp.</p>
<?php else: ?>
<div class="tablewrap">
  <table class="table">
    <thead><tr><th>Mã</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Tồn kho</th><th>Cập nhật tồn kho</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td><?= e(product_code($p['id'])) ?></td>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['cat_name']) ?></td>
        <td>
          <b><?= (int)$p['stock'] ?></b>
          <?php if ((int)$p['stock'] === 0): ?><span class="badge out">Hết hàng</span>
          <?php elseif ((int)$p['stock'] <= LOW_STOCK): ?><span class="badge warn">Sắp hết</span><?php endif; ?>
        </td>
        <td>
          <form class="stockform" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="back" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
            <select name="mode" aria-label="Kiểu cập nhật">
              <option value="add">Nhập thêm</option>
              <option value="sub">Trừ bớt</option>
              <option value="set">Đặt lại thành</option>
            </select>
            <input type="text" name="qty" inputmode="numeric" placeholder="SL" aria-label="Số lượng">
            <input type="text" name="reason" placeholder="Lý do (không bắt buộc)" aria-label="Lý do">
            <button class="btn" type="submit">Cập nhật</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<h2 class="h2">Lịch sử thay đổi gần đây</h2>
<?php if (!$logs): ?>
  <p class="empty">Chưa có thay đổi tồn kho nào.</p>
<?php else: ?>
<div class="tablewrap">
  <table class="table">
    <thead><tr><th>Thời gian</th><th>Sản phẩm</th><th>Thay đổi</th><th>Tồn sau đó</th><th>Lý do</th><th>Người thực hiện</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= e($l['created_at']) ?></td>
        <td><?= e($l['name']) ?></td>
        <td class="<?= (int)$l['change_qty'] >= 0 ? 'pos' : 'neg' ?>"><?= (int)$l['change_qty'] > 0 ? '+' : '' ?><?= (int)$l['change_qty'] ?></td>
        <td><?= (int)$l['stock_after'] ?></td>
        <td><?= e($l['reason']) ?></td>
        <td><?= e($l['full_name'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>