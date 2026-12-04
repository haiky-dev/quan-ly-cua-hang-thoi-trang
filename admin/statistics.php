<?php
// Thống kê doanh thu (chỉ Admin) - SR-6.1 → SR-6.6
require_once __DIR__ . '/../includes/order_helpers.php';
require_role(['admin']);                         // SR-6.7: khách / nhân viên bị chặn 403
date_default_timezone_set('Asia/Ho_Chi_Minh');

$types = [
    'day'   => 'Theo ngày',
    'month' => 'Theo tháng',
    'year'  => 'Theo năm',
    'range' => 'Khoảng thời gian',
];

$type = (string)($_GET['type'] ?? 'month');
if (!isset($types[$type])) {
    $type = 'month';
}
$today   = new DateTime('today');
$inDate  = trim((string)($_GET['date']  ?? $today->format('Y-m-d')));
$inMonth = trim((string)($_GET['month'] ?? $today->format('Y-m')));
$inYear  = (int)($_GET['year'] ?? $today->format('Y'));
$inFrom  = trim((string)($_GET['from']  ?? $today->format('Y-m-01')));
$inTo    = trim((string)($_GET['to']    ?? $today->format('Y-m-d')));

function parse_date(string $s): ?DateTime
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $d : null;
}

/* ---------- Xác định kỳ thống kê [start, end) và kỳ trước để so sánh ---------- */
$error = '';
$start = $end = $prevStart = $prevEnd = null;
$gran = 'day';            // đơn vị nhóm trên biểu đồ: hour | day | month
$periodLabel = '';
$prevLabel = '';

switch ($type) {
    case 'day':
        $d = parse_date($inDate);
        if (!$d) { $error = 'Ngày không hợp lệ.'; break; }
        $start = $d;
        $end = (clone $d)->modify('+1 day');
        $prevStart = (clone $d)->modify('-1 day');
        $prevEnd = clone $d;
        $gran = 'hour';
        $periodLabel = 'Ngày ' . $d->format('d/m/Y');
        $prevLabel = 'hôm trước';
        break;

    case 'month':
        $d = parse_date($inMonth . '-01');
        if (!$d) { $error = 'Tháng không hợp lệ.'; break; }
        $start = $d;
        $end = (clone $d)->modify('+1 month');
        $prevStart = (clone $d)->modify('-1 month');
        $prevEnd = clone $d;
        $gran = 'day';
        $periodLabel = 'Tháng ' . $d->format('m/Y');
        $prevLabel = 'tháng trước';
        break;

    case 'year':
        if ($inYear < 2000 || $inYear > 2100) { $error = 'Năm không hợp lệ (2000 - 2100).'; break; }
        $d = parse_date(sprintf('%04d-01-01', $inYear));
        $start = $d;
        $end = (clone $d)->modify('+1 year');
        $prevStart = (clone $d)->modify('-1 year');
        $prevEnd = clone $d;
        $gran = 'month';
        $periodLabel = 'Năm ' . $inYear;
        $prevLabel = 'năm trước';
        break;

    case 'range':
        $a = parse_date($inFrom);
        $b = parse_date($inTo);
        if (!$a || !$b) { $error = 'Vui lòng chọn đầy đủ "Từ ngày" và "Đến ngày".'; break; }
        if ($a > $b) { $error = 'Ngày bắt đầu phải nhỏ hơn hoặc bằng ngày kết thúc.'; break; }
        $start = $a;
        $end = (clone $b)->modify('+1 day');
        $days = (int)$a->diff($end)->days;
        $prevEnd = clone $a;
        $prevStart = (clone $a)->modify("-{$days} days");
        $gran = $days <= 92 ? 'day' : 'month';
        $periodLabel = 'Từ ' . $a->format('d/m/Y') . ' đến ' . $b->format('d/m/Y');
        $prevLabel = 'kỳ trước';
        break;
}

/* ---------- Lấy dữ liệu ---------- */
$cnt = array_fill_keys(array_keys(order_statuses()), 0);
$revenue = $prevRevenue = 0.0;
$labels = $chartRev = $chartOrd = $tableRows = [];
$top = [];
$topMax = 1;
$deltaPct = null;

if ($error === '') {
    $s  = $start->format('Y-m-d H:i:s');
    $e  = $end->format('Y-m-d H:i:s');
    $ps = $prevStart->format('Y-m-d H:i:s');
    $pe = $prevEnd->format('Y-m-d H:i:s');

    // Số đơn theo trạng thái (SR-6.4)
    foreach (db_all($conn, 'SELECT status, COUNT(*) AS n FROM orders WHERE created_at >= ? AND created_at < ? GROUP BY status', 'ss', [$s, $e]) as $r) {
        $cnt[$r['status']] = (int)$r['n'];
    }

    // Doanh thu = tổng giá trị các đơn "Đã hoàn thành" (SR-6.6)
    $q = 'SELECT COALESCE(SUM(total_amount), 0) AS r FROM orders WHERE status = \'completed\' AND created_at >= ? AND created_at < ?';
    $revenue     = (float)db_all($conn, $q, 'ss', [$s, $e])[0]['r'];
    $prevRevenue = (float)db_all($conn, $q, 'ss', [$ps, $pe])[0]['r'];
    if ($prevRevenue > 0) {
        $deltaPct = round(($revenue - $prevRevenue) / $prevRevenue * 100, 1);
    }

    // Chuỗi theo giờ / ngày / tháng cho biểu đồ
    $expr = [
        'hour'  => 'HOUR(created_at)',
        'day'   => "DATE_FORMAT(created_at, '%Y-%m-%d')",
        'month' => "DATE_FORMAT(created_at, '%Y-%m')",
    ][$gran];

    $map = [];
    $rows = db_all(
        $conn,
        "SELECT $expr AS b, COUNT(*) AS orders,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0) AS revenue
         FROM orders WHERE created_at >= ? AND created_at < ? GROUP BY b",
        'ss',
        [$s, $e]
    );
    foreach ($rows as $r) {
        $map[(string)$r['b']] = $r;
    }

    $keys = [];
    if ($gran === 'hour') {
        for ($h = 0; $h < 24; $h++) {
            $keys[(string)$h] = sprintf('%02dh', $h);
        }
    } elseif ($gran === 'day') {
        for ($c = clone $start; $c < $end; $c->modify('+1 day')) {
            $keys[$c->format('Y-m-d')] = $c->format('d/m');
        }
    } else {
        for ($c = new DateTime($start->format('Y-m-01')); $c < $end; $c->modify('+1 month')) {
            $keys[$c->format('Y-m')] = $c->format('m/Y');
        }
    }
    foreach ($keys as $k => $label) {
        $labels[]   = $label;
        $chartRev[] = (float)($map[$k]['revenue'] ?? 0);
        $chartOrd[] = (int)($map[$k]['orders'] ?? 0);
    }

    // Sản phẩm bán chạy - chỉ tính đơn hoàn thành (SR-6.4)
    $top = db_all(
        $conn,
        "SELECT oi.product_id, oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS amt
         FROM order_items oi JOIN orders o ON o.id = oi.order_id
         WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < ?
         GROUP BY oi.product_id, oi.product_name
         ORDER BY qty DESC, amt DESC
         LIMIT 10",
        'ss',
        [$s, $e]
    );
    foreach ($top as $t) {
        $topMax = max($topMax, (int)$t['qty']);
    }
}

$totalOrders = array_sum($cnt);
$page_title  = 'Thống kê doanh thu';
require __DIR__ . '/../includes/header.php';
?>

<p class="crumb"><a href="index.php">← Khu vực quản trị</a></p>
<h1 class="h1">📊 Thống kê doanh thu</h1>

<form class="filter-bar" method="get" id="stat-form">
  <select name="type" id="stat-type" aria-label="Kiểu thống kê">
    <?php foreach ($types as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>

  <label class="fg" data-for="day">Ngày <input type="date" name="date" value="<?= e($inDate) ?>"></label>
  <label class="fg" data-for="month">Tháng <input type="month" name="month" value="<?= e($inMonth) ?>"></label>
  <label class="fg" data-for="year">Năm <input type="number" name="year" min="2000" max="2100" value="<?= (int)$inYear ?>" style="width:100px"></label>
  <label class="fg" data-for="range">Từ ngày <input type="date" name="from" value="<?= e($inFrom) ?>"></label>
  <label class="fg" data-for="range">Đến ngày <input type="date" name="to" value="<?= e($inTo) ?>"></label>

  <button class="btn-cart sm" type="submit">📈 Xem thống kê</button>
</form>

<?php if ($error !== ''): ?>
  <div class="msg err"><?= e($error) ?></div>
<?php else: ?>

  <h2 class="sub-h" style="margin-top:6px"><?= e($periodLabel) ?></h2>

  <div class="kpi-grid">
    <div class="kpi main">
      <small>Doanh thu</small>
      <strong><?= format_price($revenue) ?></strong>
      <?php if ($deltaPct !== null): ?>
        <span class="delta <?= $deltaPct >= 0 ? 'up' : 'down' ?>">
          <?= $deltaPct >= 0 ? '▲' : '▼' ?> <?= abs($deltaPct) ?>% so với <?= e($prevLabel) ?> (<?= format_price($prevRevenue) ?>)
        </span>
      <?php elseif ($revenue > 0): ?>
        <span class="delta up">Chưa có doanh thu <?= e($prevLabel) ?> để so sánh</span>
      <?php else: ?>
        <span class="delta">So với <?= e($prevLabel) ?>: <?= format_price($prevRevenue) ?></span>
      <?php endif; ?>
    </div>
    <div class="kpi"><small>Đơn đã hoàn thành</small><strong><?= $cnt['completed'] ?></strong></div>
    <div class="kpi"><small>Tổng số đơn đặt</small><strong><?= $totalOrders ?></strong></div>
    <div class="kpi"><small>Đơn đã hủy</small><strong><?= $cnt['cancelled'] ?></strong></div>
  </div>

  <p class="note">Quy tắc: <b>chỉ đơn "Đã hoàn thành"</b> được tính vào doanh thu. Đơn đã hủy và đơn chưa hoàn tất không được tính. Thời gian tính theo ngày đặt hàng.</p>

  <section class="co-card">
    <h2>Doanh thu và số đơn <?= $gran === 'hour' ? 'theo giờ' : ($gran === 'day' ? 'theo ngày' : 'theo tháng') ?></h2>
    <div class="chart-box"><canvas id="revChart"></canvas></div>
    <p class="note" id="chart-fallback" hidden>Không tải được thư viện biểu đồ (cần kết nối Internet). Bạn vẫn xem được bảng số liệu bên dưới.</p>

    <details class="data-detail">
      <summary>Xem bảng số liệu</summary>
      <div class="table-scroll">
        <table class="order-table">
          <thead><tr><th><?= $gran === 'hour' ? 'Giờ' : ($gran === 'day' ? 'Ngày' : 'Tháng') ?></th><th>Số đơn đặt</th><th>Doanh thu</th></tr></thead>
          <tbody>
          <?php foreach ($labels as $i => $lb): ?>
            <tr><td><?= e($lb) ?></td><td><?= $chartOrd[$i] ?></td><td><?= format_price($chartRev[$i]) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td>Tổng</td><td><?= array_sum($chartOrd) ?></td><td><b><?= format_price(array_sum($chartRev)) ?></b></td></tr></tfoot>
        </table>
      </div>
    </details>
  </section>

  <div class="two-col">
    <section class="co-card">
      <h2>Số đơn theo trạng thái</h2>
      <table class="order-table">
        <thead><tr><th>Trạng thái</th><th>Số đơn</th><th>Tính vào doanh thu</th></tr></thead>
        <tbody>
        <?php foreach (order_statuses() as $k => $label): ?>
          <tr>
            <td><span class="st st-<?= e($k) ?>"><?= e($label) ?></span></td>
            <td><b><?= $cnt[$k] ?></b></td>
            <td><?= $k === 'completed' ? '✔ Có' : '✘ Không' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Tổng</td><td colspan="2"><b><?= $totalOrders ?></b></td></tr></tfoot>
      </table>
    </section>

    <section class="co-card">
      <h2>Sản phẩm bán chạy</h2>
      <?php if (!$top): ?>
        <p class="note">Chưa có sản phẩm nào được bán (đơn đã hoàn thành) trong kỳ này.</p>
      <?php else: ?>
        <table class="order-table">
          <thead><tr><th>#</th><th>Sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
          <tbody>
          <?php foreach ($top as $i => $t): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td>
                <?= e($t['product_name']) ?>
                <div class="bar"><span style="width: <?= round((int)$t['qty'] / $topMax * 100) ?>%"></span></div>
              </td>
              <td><b><?= (int)$t['qty'] ?></b></td>
              <td><?= format_price($t['amt']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
  <script>
  (function () {
    var labels = <?= json_encode($labels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    var rev    = <?= json_encode($chartRev) ?>;
    var ord    = <?= json_encode($chartOrd) ?>;

    if (typeof Chart === 'undefined') {
      document.getElementById('chart-fallback').hidden = false;
      return;
    }
    new Chart(document.getElementById('revChart'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [
          { type: 'bar', label: 'Doanh thu (đ)', data: rev, backgroundColor: 'rgba(255, 77, 141, .75)', borderRadius: 6, yAxisID: 'y' },
          { type: 'line', label: 'Số đơn đặt', data: ord, borderColor: '#ff8a3d', backgroundColor: '#ff8a3d', tension: .3, yAxisID: 'y1' }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
          y:  { beginAtZero: true, ticks: { callback: function (v) { return v.toLocaleString('vi-VN'); } } },
          y1: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { precision: 0 } }
        },
        plugins: {
          tooltip: {
            callbacks: {
              label: function (c) {
                return c.dataset.yAxisID === 'y'
                  ? ' Doanh thu: ' + c.parsed.y.toLocaleString('vi-VN') + 'đ'
                  : ' Số đơn: ' + c.parsed.y;
              }
            }
          }
        }
      }
    });
  })();
  </script>
<?php endif; ?>

<script>
// Chỉ hiện các ô nhập phù hợp với kiểu thống kê đang chọn
(function () {
  var sel = document.getElementById('stat-type');
  var groups = document.querySelectorAll('#stat-form .fg');
  function sync() {
    groups.forEach(function (g) { g.style.display = (g.dataset.for === sel.value) ? '' : 'none'; });
  }
  sel.addEventListener('change', sync);
  sync();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>