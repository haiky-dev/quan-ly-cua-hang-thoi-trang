<?php
require_once __DIR__ . '/functions.php';

const PRODUCT_IMG_DIR = __DIR__ . '/../assets/images/products/';
const PRODUCT_IMG_URL = BASE_URL . '/assets/images/products/';

// Mã hiển thị: SP0001, SP0002...
function product_code($id) {
    return 'SP' . str_pad((int)$id, 4, '0', STR_PAD_LEFT);
}

// Thông báo 1 lần (flash) sau khi lưu xong
function flash_set($msg) { $_SESSION['flash'] = $msg; }
function flash_get() {
    $m = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $m;
}

function read_product_input(): array {
    $status = $_POST['status'] ?? 'active';
    return [
        'name'        => trim($_POST['name'] ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => trim($_POST['price'] ?? ''),
        'stock'       => trim($_POST['stock'] ?? ''),
        'size'        => trim($_POST['size'] ?? ''),
        'color'       => trim($_POST['color'] ?? ''),
        'status'      => in_array($status, ['active', 'inactive'], true) ? $status : 'active',
    ];
}

function validate_product(array $d, mysqli $conn): array {
    $err = [];

    if ($d['name'] === '') $err[] = 'Vui lòng nhập tên sản phẩm.';
    elseif (mb_strlen($d['name']) > 150) $err[] = 'Tên sản phẩm tối đa 150 ký tự.';

    if ($d['category_id'] <= 0) {
        $err[] = 'Vui lòng chọn danh mục.';
    } elseif (!db_all($conn, 'SELECT id FROM categories WHERE id = ?', 'i', [$d['category_id']])) {
        $err[] = 'Danh mục không tồn tại.';
    }

    if ($d['price'] === '') $err[] = 'Vui lòng nhập giá bán.';
    elseif (!preg_match('/^\d{1,10}$/', $d['price']) || (int)$d['price'] <= 0)
        $err[] = 'Giá bán không hợp lệ (nhập số nguyên dương, ví dụ 150000).';

    if ($d['stock'] === '') $err[] = 'Vui lòng nhập số lượng.';
    elseif (!preg_match('/^\d{1,9}$/', $d['stock']))
        $err[] = 'Số lượng không hợp lệ (nhập số nguyên từ 0 trở lên).';

    if (mb_strlen($d['size']) > 20)  $err[] = 'Kích thước tối đa 20 ký tự.';
    if (mb_strlen($d['color']) > 30) $err[] = 'Màu sắc tối đa 30 ký tự.';
    return $err;
}

// Trả về tên file đã lưu, '' nếu không upload ảnh. Lỗi thì thêm vào $errors.
function upload_product_image(array $f, array &$errors): string {
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK) { $errors[] = 'Tải ảnh thất bại, vui lòng thử lại.'; return ''; }
    if ($f['size'] > 2 * 1024 * 1024) { $errors[] = 'Ảnh tối đa 2MB.'; return ''; }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !isset($types[$info['mime']])) { $errors[] = 'Ảnh phải là JPG, PNG hoặc WEBP.'; return ''; }

    if (!is_dir(PRODUCT_IMG_DIR)) mkdir(PRODUCT_IMG_DIR, 0777, true);
    $name = 'p_' . bin2hex(random_bytes(8)) . '.' . $types[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], PRODUCT_IMG_DIR . $name)) {
        $errors[] = 'Không lưu được ảnh vào thư mục assets/images/products.';
        return '';
    }
    return $name;
}

// ===== Đợt 2: bảo mật thao tác xóa / đổi trạng thái =====
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_ok(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Thông báo lỗi 1 lần (màu đỏ)
function flash_error_set($msg) { $_SESSION['flash_err'] = $msg; }
function flash_error_get() {
    $m = $_SESSION['flash_err'] ?? '';
    unset($_SESSION['flash_err']);
    return $m;
}

// Sản phẩm đã nằm trong đơn hàng chưa?
// Hiện chưa có module đơn hàng nên bảng order_items chưa tồn tại -> trả về false.
// Khi làm đơn hàng, đặt tên bảng chi tiết đơn là order_items có cột product_id thì hàm này tự hoạt động.
function product_has_orders(mysqli $conn, int $id): bool {
    $t = db_all($conn, "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'order_items'");
    if ((int)$t[0]['n'] === 0) return false;
    $r = db_all($conn, 'SELECT COUNT(*) AS n FROM order_items WHERE product_id = ?', 'i', [$id]);
    return (int)$r[0]['n'] > 0;
}