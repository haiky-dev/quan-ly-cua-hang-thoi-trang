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

// ===== Đợt 3: tìm kiếm / lọc sản phẩm =====
const LOW_STOCK = 5;   // tồn kho <= 5 được coi là "sắp hết"

function read_product_filters(): array {
    $f = [
        'q'      => trim($_GET['q'] ?? ''),
        'cat'    => (int)($_GET['cat'] ?? 0),
        'min'    => trim($_GET['min'] ?? ''),
        'max'    => trim($_GET['max'] ?? ''),
        'size'   => trim($_GET['size'] ?? ''),
        'color'  => trim($_GET['color'] ?? ''),
        'status' => $_GET['status'] ?? '',
        'stock'  => $_GET['stock'] ?? '',
    ];
    if (!in_array($f['status'], ['active', 'inactive'], true)) $f['status'] = '';
    if (!in_array($f['stock'], ['in', 'low', 'out'], true)) $f['stock'] = '';
    return $f;
}

function validate_product_filters(array $f): array {
    $err = [];
    $minOk = $f['min'] === '' || preg_match('/^\d{1,10}$/', $f['min']);
    $maxOk = $f['max'] === '' || preg_match('/^\d{1,10}$/', $f['max']);
    if (!$minOk) $err[] = 'Giá tối thiểu không hợp lệ (chỉ nhập số, ví dụ 100000).';
    if (!$maxOk) $err[] = 'Giá tối đa không hợp lệ (chỉ nhập số, ví dụ 200000).';
    if ($minOk && $maxOk && $f['min'] !== '' && $f['max'] !== '' && (int)$f['min'] > (int)$f['max'])
        $err[] = 'Giá tối thiểu không được lớn hơn giá tối đa.';
    return $err;
}

// Trả về [chuỗi WHERE, kiểu tham số, mảng tham số]
function product_filter_sql(array $f): array {
    $w = []; $t = ''; $p = [];

    if ($f['q'] !== '') {
        if (preg_match('/^(?:sp)?0*(\d+)$/i', $f['q'], $m)) {      // nhập mã: SP0001 hoặc 1
            $w[] = '(p.name LIKE ? OR p.id = ?)';
            $t .= 'si'; $p[] = '%' . $f['q'] . '%'; $p[] = (int)$m[1];
        } else {
            $w[] = 'p.name LIKE ?';
            $t .= 's'; $p[] = '%' . $f['q'] . '%';
        }
    }
    if ($f['cat'] > 0)  { $w[] = 'p.category_id = ?'; $t .= 'i'; $p[] = $f['cat']; }
    if ($f['min'] !== '' && preg_match('/^\d{1,10}$/', $f['min'])) { $w[] = 'p.price >= ?'; $t .= 'i'; $p[] = (int)$f['min']; }
    if ($f['max'] !== '' && preg_match('/^\d{1,10}$/', $f['max'])) { $w[] = 'p.price <= ?'; $t .= 'i'; $p[] = (int)$f['max']; }
    if ($f['size'] !== '')  { $w[] = 'p.size = ?';  $t .= 's'; $p[] = $f['size']; }
    if ($f['color'] !== '') { $w[] = 'p.color = ?'; $t .= 's'; $p[] = $f['color']; }
    if ($f['status'] !== '') { $w[] = 'p.status = ?'; $t .= 's'; $p[] = $f['status']; }

    if ($f['stock'] === 'in')  $w[] = 'p.stock > 0';
    if ($f['stock'] === 'out') $w[] = 'p.stock = 0';
    if ($f['stock'] === 'low') $w[] = 'p.stock > 0 AND p.stock <= ' . (int)LOW_STOCK;

    return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $t, $p];
}

// Danh sách kích thước / màu sắc đang có trong CSDL để đổ vào ô chọn
function distinct_values(mysqli $conn, string $col): array {
    if (!in_array($col, ['size', 'color'], true)) return [];
    $rows = db_all($conn, "SELECT DISTINCT $col AS v FROM products WHERE $col <> '' ORDER BY $col");
    return array_column($rows, 'v');
}

// ===== Đợt 3: tồn kho =====

// Nhập thêm / trừ / đặt lại tồn kho (có khóa dòng + ghi lịch sử). Trả về [true, tồn mới] hoặc [false, lỗi]
function adjust_stock(mysqli $conn, int $productId, string $mode, int $qty, string $reason, ?int $userId): array {
    if (!in_array($mode, ['add', 'sub', 'set'], true) || $qty < 0) return [false, 'Dữ liệu không hợp lệ.'];
    if ($reason === '') {
        $reason = ['add' => 'Nhập thêm hàng', 'sub' => 'Trừ hàng thủ công', 'set' => 'Đặt lại số lượng'][$mode];
    }
    $conn->begin_transaction();
    try {
        $r = db_all($conn, 'SELECT stock FROM products WHERE id = ? FOR UPDATE', 'i', [$productId]);
        if (!$r) { $conn->rollback(); return [false, 'Không tìm thấy sản phẩm.']; }

        $old = (int)$r[0]['stock'];
        $new = $mode === 'add' ? $old + $qty : ($mode === 'sub' ? $old - $qty : $qty);
        if ($new < 0) { $conn->rollback(); return [false, "Không thể trừ $qty vì tồn kho hiện chỉ còn $old."]; }
        $delta = $new - $old;

        $st = $conn->prepare('UPDATE products SET stock = ? WHERE id = ?');
        $st->bind_param('ii', $new, $productId);
        $st->execute();

        $st = $conn->prepare('INSERT INTO stock_logs (product_id, change_qty, stock_after, reason, user_id) VALUES (?,?,?,?,?)');
        $st->bind_param('iiisi', $productId, $delta, $new, $reason, $userId);
        $st->execute();

        $conn->commit();
        return [true, $new];
    } catch (Throwable $ex) {
        $conn->rollback();
        return [false, 'Không cập nhật được tồn kho, vui lòng thử lại.'];
    }
}

// DÙNG CHO MODULE GIỎ HÀNG / ĐƠN HÀNG SAU NÀY.
// Kiểm tra số lượng mua. Trả về '' nếu hợp lệ, ngược lại là câu báo lỗi (TC_37_04, TC_37_05).
function stock_check(mysqli $conn, int $productId, int $qty): string {
    if ($qty <= 0) return 'Số lượng mua phải lớn hơn 0.';
    $r = db_all($conn, 'SELECT name, stock, status FROM products WHERE id = ?', 'i', [$productId]);
    if (!$r) return 'Sản phẩm không tồn tại.';
    if ($r[0]['status'] !== 'active') return 'Sản phẩm “' . $r[0]['name'] . '” đã ngừng bán.';
    if ((int)$r[0]['stock'] < $qty) return 'Không đủ số lượng cho “' . $r[0]['name'] . '” (còn ' . (int)$r[0]['stock'] . ').';
    return '';
}

// Trừ kho khi xác nhận đơn (TC_37_02, 37_03, 37_06). Câu UPDATE tự kiểm tra stock >= qty
// nên 2 khách mua cùng lúc thì chỉ 1 người trừ được, tồn kho không bao giờ âm.
// Gọi trong transaction của đơn hàng; false nghĩa là hết hàng -> rollback và từ chối đơn.
function deduct_stock_for_sale(mysqli $conn, int $productId, int $qty): bool {
    $st = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ? AND status = 'active'");
    $st->bind_param('iii', $qty, $productId, $qty);
    $st->execute();
    return $st->affected_rows === 1;
}