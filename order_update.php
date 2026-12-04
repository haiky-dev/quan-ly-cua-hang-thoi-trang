<?php
// Cập nhật trạng thái đơn hàng (AJAX, trả JSON) - chỉ Admin / Nhân viên
require_once __DIR__ . '/includes/cart_helpers.php';     // có json_out()
require_once __DIR__ . '/includes/order_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
}
if (!is_logged_in()) {
    json_out(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.'], 401);
}

$user = current_user();
$role = $user['role'];
if (!in_array($role, ['admin', 'staff'], true)) {
    json_out(['ok' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
}

$id     = (int)($_POST['id'] ?? 0);
$target = (string)($_POST['status'] ?? '');
$labels = order_statuses();

if (!isset($labels[$target])) {
    json_out(['ok' => false, 'message' => 'Trạng thái không hợp lệ.']);
}
// Phân quyền theo vai trò (TC_53_07)
if (!in_array($target, order_allowed_targets($role), true)) {
    json_out(['ok' => false, 'message' => 'Tài khoản của bạn không có quyền chuyển đơn sang trạng thái "' . $labels[$target] . '". Vui lòng liên hệ Admin.'], 403);
}

$errMsg = '';
try {
    $conn->begin_transaction();

    $st = $conn->prepare('SELECT id, order_code, status FROM orders WHERE id = ? FOR UPDATE');
    $st->bind_param('i', $id);
    $st->execute();
    $o = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$o) {
        throw new RuntimeException('Không tìm thấy đơn hàng.');
    }

    $cur  = $o['status'];
    $next = order_next_statuses($cur);

    if ($cur === $target) {
        throw new RuntimeException('Đơn hàng đang ở trạng thái "' . $labels[$cur] . '" rồi.');
    }
    if (!$next) {
        throw new RuntimeException('Đơn hàng đã ở trạng thái cuối "' . $labels[$cur] . '", không thể thay đổi.');
    }
    if (!in_array($target, $next, true)) {
        if ($target === 'completed') {
            // TC_53_06: chưa đủ điều kiện hoàn tất
            throw new RuntimeException('Chưa đủ điều kiện hoàn tất: đơn phải qua bước "Đang giao hàng" trước khi chuyển sang "Đã hoàn thành".');
        }
        throw new RuntimeException('Không thể chuyển từ "' . $labels[$cur] . '" sang "' . $labels[$target]
            . '". Bước hợp lệ tiếp theo: ' . implode(' / ', array_map('order_status_label', $next)) . '.');
    }

    // Cập nhật trạng thái (hoàn thành -> đã thu tiền)
    if ($target === 'completed') {
        $st = $conn->prepare("UPDATE orders SET status = ?, payment_status = 'paid' WHERE id = ?");
    } else {
        $st = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
    }
    $st->bind_param('si', $target, $id);
    $st->execute();
    $st->close();

    // Hủy đơn -> hoàn lại tồn kho (SR-5.6)
    if ($target === 'cancelled') {
        $stI = $conn->prepare('SELECT product_id, SUM(quantity) AS qty FROM order_items WHERE order_id = ? GROUP BY product_id ORDER BY product_id');
        $stI->bind_param('i', $id);
        $stI->execute();
        $lines = $stI->get_result()->fetch_all(MYSQLI_ASSOC);
        $stI->close();

        $stGet = $conn->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
        $stUpd = $conn->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        $stLog = $conn->prepare('INSERT INTO stock_logs (product_id, change_qty, stock_after, reason, user_id) VALUES (?, ?, ?, ?, ?)');
        $uid   = (int)$user['id'];

        foreach ($lines as $ln) {
            $pid = (int)$ln['product_id'];
            $qty = (int)$ln['qty'];

            $stGet->bind_param('i', $pid);
            $stGet->execute();
            $row = $stGet->get_result()->fetch_assoc();
            if (!$row) {
                continue;   // sản phẩm đã bị xóa khỏi hệ thống
            }
            $after  = (int)$row['stock'] + $qty;
            $reason = 'Hủy đơn ' . $o['order_code'] . ' - hoàn kho';

            $stUpd->bind_param('ii', $qty, $pid);
            $stUpd->execute();
            $stLog->bind_param('iiisi', $pid, $qty, $after, $reason, $uid);
            $stLog->execute();
        }
        $stGet->close();
        $stUpd->close();
        $stLog->close();
    }

    $conn->commit();
} catch (RuntimeException $ex) {
    $conn->rollback();
    $errMsg = $ex->getMessage();
} catch (Throwable $ex) {
    $conn->rollback();
    error_log('order_update: ' . $ex->getMessage());
    $errMsg = 'Có lỗi hệ thống khi cập nhật đơn hàng, vui lòng thử lại.';
}

if ($errMsg !== '') {
    json_out(['ok' => false, 'message' => $errMsg]);
}

json_out(['ok' => true, 'message' => 'Đã cập nhật trạng thái đơn hàng thành "' . $labels[$target] . '".']);