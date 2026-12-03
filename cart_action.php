<?php
// Endpoint AJAX của giỏ hàng: action = add | update | remove  (POST, trả về JSON)
require_once __DIR__ . '/includes/cart_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
}
if (!is_logged_in()) {
    json_out(['ok' => false, 'need_login' => true, 'message' => 'Vui lòng đăng nhập để sử dụng giỏ hàng.'], 401);
}

$action = $_POST['action'] ?? '';

// Lấy sản phẩm đang bán
function get_active_product(mysqli $conn, int $pid): ?array
{
    $r = db_all($conn, "SELECT id, name, price, stock, size, color FROM products WHERE id = ? AND status = 'active' LIMIT 1", 'i', [$pid]);
    return $r[0] ?? null;
}

/* ---------- SR-4.2: THÊM VÀO GIỎ ---------- */
if ($action === 'add') {
    $pid   = (int)($_POST['product_id'] ?? 0);
    $qty   = (int)($_POST['qty'] ?? 0);
    $size  = trim((string)($_POST['size'] ?? ''));
    $color = trim((string)($_POST['color'] ?? ''));

    $p = get_active_product($conn, $pid);
    if (!$p) {
        json_out(['ok' => false, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.'], 404);
    }
    if ($qty < 1) {
        json_out(['ok' => false, 'message' => 'Số lượng phải từ 1 trở lên.']);
    }

    $stock = (int)$p['stock'];
    if ($stock <= 0) {
        json_out(['ok' => false, 'message' => 'Sản phẩm đã hết hàng.']);
    }

    // Kiểm tra size/màu hợp lệ theo dữ liệu sản phẩm
    $sizes  = parse_options($p['size']);
    $colors = parse_options($p['color']);
    if ($sizes) {
        if ($size === '' || !in_array($size, $sizes, true)) {
            json_out(['ok' => false, 'message' => 'Vui lòng chọn kích thước.']);
        }
    } else {
        $size = '';
    }
    if ($colors) {
        if ($color === '' || !in_array($color, $colors, true)) {
            json_out(['ok' => false, 'message' => 'Vui lòng chọn màu sắc.']);
        }
    } else {
        $color = '';
    }

    // Số lượng muốn thêm + số đã có trong giỏ không được vượt tồn kho
    $inCart = cart_qty_of_product($pid);
    if ($inCart + $qty > $stock) {
        $canAdd = max($stock - $inCart, 0);
        $msg = 'Không đủ số lượng! Kho chỉ còn ' . $stock . ' sản phẩm';
        if ($inCart > 0) {
            $msg .= ' (bạn đã có ' . $inCart . ' trong giỏ, chỉ có thể thêm tối đa ' . $canAdd . ')';
        }
        json_out(['ok' => false, 'message' => $msg . '.']);
    }

    $key = cart_key($pid, $size, $color);
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$key] = ['product_id' => $pid, 'size' => $size, 'color' => $color, 'qty' => $qty];
    }

    json_out(['ok' => true, 'message' => 'Đã thêm vào giỏ hàng!', 'count' => cart_count()]);
}

/* ---------- SR-4.3: CẬP NHẬT SỐ LƯỢNG ---------- */
if ($action === 'update') {
    $key = (string)($_POST['key'] ?? '');
    $qty = (int)($_POST['qty'] ?? 0);

    if (!isset($_SESSION['cart'][$key])) {
        json_out(['ok' => false, 'message' => 'Sản phẩm không còn trong giỏ hàng.'], 404);
    }
    if ($qty < 1) {
        json_out(['ok' => false, 'message' => 'Số lượng tối thiểu là 1. Muốn bỏ sản phẩm hãy bấm Xóa.', 'qty' => (int)$_SESSION['cart'][$key]['qty']]);
    }

    $pid = (int)$_SESSION['cart'][$key]['product_id'];
    $p   = get_active_product($conn, $pid);
    if (!$p) {
        unset($_SESSION['cart'][$key]);
        json_out(['ok' => false, 'message' => 'Sản phẩm đã ngừng bán, đã được gỡ khỏi giỏ.', 'reload' => true]);
    }

    $others = cart_qty_of_product($pid) - (int)$_SESSION['cart'][$key]['qty'];   // số lượng cùng SP ở dòng size/màu khác
    $maxQty = (int)$p['stock'] - $others;
    if ($qty > $maxQty) {
        json_out([
            'ok' => false,
            'message' => 'Không đủ số lượng! Bạn chỉ có thể mua tối đa ' . max($maxQty, 0) . ' sản phẩm này.',
            'qty' => (int)$_SESSION['cart'][$key]['qty'],
        ]);
    }

    $_SESSION['cart'][$key]['qty'] = $qty;

    $items = cart_items($conn);
    $line  = 0.0;
    foreach ($items as $it) {
        if ($it['key'] === $key) {
            $line = $it['line_total'];
        }
    }
    json_out([
        'ok'        => true,
        'qty'       => $qty,
        'line_fmt'  => format_price($line),
        'total_fmt' => format_price(cart_total($items)),
        'count'     => cart_count(),
    ]);
}

/* ---------- SR-4.3: XÓA KHỎI GIỎ ---------- */
if ($action === 'remove') {
    $key = (string)($_POST['key'] ?? '');
    unset($_SESSION['cart'][$key]);

    $items = cart_items($conn);
    json_out([
        'ok'        => true,
        'message'   => 'Đã xóa sản phẩm khỏi giỏ hàng.',
        'total_fmt' => format_price(cart_total($items)),
        'count'     => cart_count(),
        'empty'     => count($items) === 0,
    ]);
}

json_out(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
