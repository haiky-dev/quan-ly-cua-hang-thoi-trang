<?php
// Danh sách đơn hàng + tìm kiếm/lọc. Cần có biến $ordersBase (vd: BASE_URL . '/admin')
require_once __DIR__ . '/order_helpers.php';

$ordersBase = match(current_user()['role']) {
    'admin' => BASE_URL . '/admin',
    'staff' => BASE_URL . '/staff',
    default => BASE_URL,
};


$q       = trim((string)($_GET['q'] ?? ''));
$status  = (string)($_GET['status'] ?? '');
$date    = trim((string)($_GET['date'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where  = [];
$types  = '';
$params = [];

// SR-5.4: tìm theo mã đơn hoặc tên khách hàng
if ($q !== '') {
    $where[] = '(o.order_code LIKE ? OR u.full_name LIKE ? OR o.receiver_name LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}

// SR-5.4: lọc theo trạng thái xử lý
if ($status !== '' && isset(order_statuses()[$status])) {
    $where[] = 'o.status = ?';
    $types .= 's';
    $params[] = $status;
} else {
    $status = '';
}

// SR-5.4: lọc theo ngày đặt hàng
if ($date !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($d && $d->format('Y-m-d') === $date) {
        $where[] = 'o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $types .= 'ss';
        array_push($params, $date, $date);
    } else {
        $date = '';
    }
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt       = db_all($conn, "SELECT COUNT(*) AS n FROM orders o JOIN users u ON u.id = o.user_id $whereSql", $types, $params);
$totalRows = (int)($cnt[0]['n'] ?? 0);
$pages     = max(1, (int)ceil($totalRows / $perPage));
$page      = min($page, $pages);
$offset    = ($page - 1) * $perPage;

$rows = db_all(
    $conn,
    "SELECT o.id, o.order_code, o.receiver_name, o.total_amount, o.payment_method, o.payment_status,
            o.status, o.created_at, u.full_name
     FROM orders o JOIN users u ON u.id = o.user_id
     $whereSql
     ORDER BY o.id DESC
     LIMIT $perPage OFFSET $offset",
    $types,
    $params
);

$filterQs = http_build_query(array_filter(['q' => $q, 'status' => $status, 'date' => $date], fn($v) => $v !== ''));
$hasFilter = $filterQs !== '';

$page_title = 'Quản lý đơn hàng';
require __DIR__ . '/header.php';
?>

<h1 class="h1">📦 Quản lý đơn hàng</h1>

<form class="filter-bar" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã đơn hoặc tên khách hàng..." aria-label="Tìm kiếm đơn hàng">

  <select name="status" aria-label="Trạng thái xử lý">
    <option value="">Tất cả trạng thái</option>
    <?php foreach (order_statuses() as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>

  <input type="date" name="date" value="<?= e($date) ?>" aria-label="Ngày đặt hàng">

  <button class="btn-cart sm" type="submit">🔍 Tìm / Lọc</button>
  <?php if ($hasFilter): ?>
    <a class="btn-ghost sm" href="<?= e($ordersBase) ?>/orders.php">Xóa lọc</a>
  <?php endif; ?>
</form>

<p class="note">Tìm thấy <b><?= $totalRows ?></b> đơn hàng.</p>

<?php if (!$rows): ?>
  <div class="cart-empty">
    <div class="big">📭</div>
    <p><?= $hasFilter ? 'Không có đơn hàng nào khớp với điều kiện lọc.' : 'Chưa có đơn hàng nào.' ?></p>
  </div>
<?php else: ?>
  <div class="table-scroll">
    <table class="order-table">
      <thead>
        <tr>
          <th>Mã đơn</th>
          <th>Khách hàng</th>
          <th>Ngày đặt</th>
          <th>Tổng giá trị</th>
          <th>Phương thức TT</th>
          <th>Trạng thái TT</th>
          <th>Trạng thái xử lý</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $o): ?>
        <tr>
          <td><a href="<?= e($ordersBase) ?>/order_view.php?id=<?= (int)$o['id'] ?>"><b><?= e($o['order_code']) ?></b></a></td>
          <td>
            <?= e($o['full_name']) ?>
            <?php if (mb_strtolower($o['receiver_name']) !== mb_strtolower($o['full_name'])): ?>
              <small>Người nhận: <?= e($o['receiver_name']) ?></small>
            <?php endif; ?>
          </td>
          <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
          <td><b><?= format_price($o['total_amount']) ?></b></td>
          <td><?= e(payment_method_label($o['payment_method'])) ?></td>
          <td><span class="pay pay-<?= e($o['payment_status']) ?>"><?= e(payment_status_label($o['payment_status'])) ?></span></td>
          <td><span class="st st-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
          <td><a class="btn-ghost sm" href="<?= e($ordersBase) ?>/order_view.php?id=<?= (int)$o['id'] ?>">Chi tiết</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Phân trang">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'on' : '' ?>"
           href="?<?= e($filterQs . ($filterQs !== '' ? '&' : '') . 'page=' . $i) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>