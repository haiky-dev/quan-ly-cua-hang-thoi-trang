<?php
// Tạo đơn hàng (AJAX, trả JSON). Kiểm tra lại dữ liệu + tồn kho trong 1 transaction.
require_once __DIR__ . '/includes/cart_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
}
if (!is_logged_in()) {
    json_out(['ok' => false, 'need_login' => true, 'message' => 'Vui lòng đăng nhập để đặt hàng.'], 401);
}

$user    = current_user();
$name    = trim((string)($_POST['full_name'] ?? ''));
$phone   = preg_replace('/[\s.\-]/', '', trim((string)($_POST['phone'] ?? '')));
$address = trim((string)($_POST['address'] ?? ''));
$note    = trim((string)($_POST['note'] ?? ''));
$payment = (string)($_POST['payment_method'] ?? '');

/* ---------- SR-4.4: kiểm tra thông tin nhận hàng ---------- */
$errors = [];
if ($name === '') {
    $errors['full_name'] = 'Vui lòng nhập họ tên người nhận.';
} elseif (mb_strlen($name) > 100) {
    $errors['full_name'] = 'Họ tên tối đa 100 ký tự.';
}

if ($phone === '') {
    $errors['phone'] = 'Vui lòng nhập số điện thoại.';
} elseif (!preg_match('/^(0|\+84)[0-9]{9}$/', $phone)) {
    $errors['phone'] = 'Số điện thoại không hợp lệ (vd: 0901234567).';
}

if ($address === '') {
    $errors['address'] = 'Vui lòng nhập địa chỉ giao hàng.';
} elseif (mb_strlen($address) > 255) {
    $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
}

if (mb_strlen($note) > 500) {
    $errors['note'] = 'Ghi chú tối đa 500 ký tự.';
}
if (!in_array($payment, ['cod', 'bank'], true)) {
    $errors['payment_method'] = 'Vui lòng chọn phương thức thanh toán.';
}
if ($errors) {
    json_out(['ok' => false, 'errors' => $errors, 'message' => 'Vui lòng kiểm tra lại thông tin.']);
}

$cart = cart_raw();
if (!$cart) {
    json_out(['ok' => false, 'message' => 'Giỏ hàng đang trống.', 'redirect' => BASE_URL . '/cart.php']);
}

// Gom số lượng theo sản phẩm (nhiều size/màu cùng 1 sản phẩm dùng chung tồn kho)
$need = [];
foreach ($cart as $it) {
    $pid = (int)$it['product_id'];
    $need[$pid] = ($need[$pid] ?? 0) + (int)$it['qty'];
}
ksort($need);   // luôn khóa theo thứ tự id tăng dần để tránh deadlock

$userId    = (int)$user['id'];
$orderCode = '';
$errMsg    = '';

try {
    $conn->begin_transaction();

    /* ---------- SR-4.5: kiểm tra lại tồn kho (khóa dòng) ---------- */
    $prod = [];
    $st = $conn->prepare("SELECT id, name, price, stock, status FROM products WHERE id = ? FOR UPDATE");
    foreach ($need as $pid => $qty) {
        $st->bind_param('i', $pid);
        $st->execute();
        $r = $st->get_result()->fetch_assoc();
        if (!$r || $r['status'] !== 'active') {
            throw new RuntimeException('Có sản phẩm trong giỏ đã ngừng bán. Vui lòng kiểm tra lại giỏ hàng.');
        }
        if ((int)$r['stock'] < $qty) {
            throw new RuntimeException('Không đủ số lượng: "' . $r['name'] . '" chỉ còn ' . (int)$r['stock']
                . ' sản phẩm (trong giỏ có ' . $qty . '). Vui lòng quay lại giỏ hàng để điều chỉnh.');
        }
        $prod[$pid] = $r;
    }
    $st->close();

    // Tổng tiền tính từ giá trong DB
    $total = 0.0;
    foreach ($cart as $it) {
        $total += (float)$prod[(int)$it['product_id']]['price'] * (int)$it['qty'];
    }

    /* ---------- Tạo đơn, mỗi đơn có mã riêng (UNIQUE) ---------- */
    $orderId = 0;
    for ($try = 0; $try < 5 && !$orderId; $try++) {
        $orderCode = 'DH' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        try {
            $st = $conn->prepare(
                "INSERT INTO orders (order_code, user_id, receiver_name, receiver_phone, receiver_address, note,
                                     total_amount, payment_method, payment_status, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending')"
            );
            $st->bind_param('sissssds', $orderCode, $userId, $name, $phone, $address, $note, $total, $payment);
            $st->execute();
            $orderId = (int)$conn->insert_id;
            $st->close();
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {   // 1062 = trùng mã -> thử mã khác
                throw $ex;
            }
        }
    }
    if (!$orderId) {
        throw new RuntimeException('Không thể tạo mã đơn hàng, vui lòng thử lại.');
    }

    /* ---------- Lưu chi tiết đơn ---------- */
    $stItem = $conn->prepare(
        "INSERT INTO order_items (order_id, product_id, product_name, size, color, price, quantity, line_total)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    foreach ($cart as $it) {
        $pid   = (int)$it['product_id'];
        $pname = $prod[$pid]['name'];
        $size  = (string)$it['size'];
        $color = (string)$it['color'];
        $price = (float)$prod[$pid]['price'];
        $qty   = (int)$it['qty'];
        $line  = $price * $qty;
        $stItem->bind_param('iisssdid', $orderId, $pid, $pname, $size, $color, $price, $qty, $line);
        $stItem->execute();
    }
    $stItem->close();

    /* ---------- Trừ tồn kho + ghi lịch sử kho ---------- */
    $stStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
    $stLog   = $conn->prepare("INSERT INTO stock_logs (product_id, change_qty, stock_after, reason, user_id) VALUES (?, ?, ?, ?, ?)");
    foreach ($need as $pid => $qty) {
        $after  = (int)$prod[$pid]['stock'] - $qty;
        $change = -$qty;
        $reason = 'Bán hàng - đơn ' . $orderCode;
                $stStock->bind_param('iii', $qty, $pid, $qty);
        $stStock->execute();
        if ($stStock->affected_rows !== 1) {   // kho vừa bị đổi, không đủ nữa -> hủy cả đơn
            throw new RuntimeException('Không đủ số lượng cho "' . $prod[$pid]['name'] . '". Vui lòng quay lại giỏ hàng để điều chỉnh.');
        }
        $stLog->bind_param('iiisi', $pid, $change, $after, $reason, $userId);
        $stLog->execute();
    }
    $stStock->close();
    $stLog->close();

    $conn->commit();
} catch (RuntimeException $ex) {
    $conn->rollback();
    $errMsg = $ex->getMessage();
} catch (Throwable $ex) {
    $conn->rollback();
    error_log('place_order: ' . $ex->getMessage());
    $errMsg = 'Có lỗi hệ thống khi tạo đơn hàng, vui lòng thử lại.';
}

if ($errMsg !== '') {
    json_out(['ok' => false, 'message' => $errMsg]);   // không tạo đơn, giỏ hàng giữ nguyên
}

unset($_SESSION['cart']);   // đặt xong -> làm trống giỏ
json_out([
    'ok'       => true,
    'code'     => $orderCode,
    'redirect' => BASE_URL . '/order_success.php?code=' . urlencode($orderCode),
]);