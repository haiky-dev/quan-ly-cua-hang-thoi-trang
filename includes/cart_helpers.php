<?php
// Hàm dùng chung cho giỏ hàng (lưu trong $_SESSION['cart'])
// Cấu trúc: $_SESSION['cart'][key] = ['product_id'=>int, 'size'=>string, 'color'=>string, 'qty'=>int]
// key = "idSP|size|màu"  -> cùng sản phẩm nhưng khác size/màu là 2 dòng riêng
require_once __DIR__ . '/functions.php';

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// "S, M, L" -> ['S','M','L']
function parse_options(?string $s): array
{
    $parts = array_map('trim', explode(',', (string)$s));
    return array_values(array_filter($parts, fn($x) => $x !== ''));
}

function cart_key(int $pid, string $size, string $color): string
{
    return $pid . '|' . $size . '|' . $color;
}

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

// Tổng số lượng (hiện trên icon giỏ hàng)
function cart_count(): int
{
    $n = 0;
    foreach (cart_raw() as $it) {
        $n += (int)$it['qty'];
    }
    return $n;
}

// Tổng số lượng của 1 sản phẩm trong giỏ (cộng mọi size/màu) - tồn kho dùng chung theo sản phẩm
function cart_qty_of_product(int $pid): int
{
    $n = 0;
    foreach (cart_raw() as $it) {
        if ((int)$it['product_id'] === $pid) {
            $n += (int)$it['qty'];
        }
    }
    return $n;
}

function product_image_src(array $p): string
{
    $img = trim((string)($p['image'] ?? ''));
    if ($img === '') {
        return '';
    }
    return str_starts_with($img, 'assets/')
        ? rtrim(BASE_URL, '/') . '/' . ltrim($img, '/')
        : rtrim(BASE_URL, '/') . '/assets/images/products/' . ltrim($img, '/');
}

// Lấy các dòng giỏ hàng kèm thông tin sản phẩm mới nhất từ DB (giá lấy từ DB, không tin dữ liệu client)
function cart_items(mysqli $conn): array
{
    $raw = cart_raw();
    if (!$raw) {
        return [];
    }
    $ids = array_values(array_unique(array_map(fn($i) => (int)$i['product_id'], $raw)));
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(
        $conn,
        "SELECT p.id, p.name, p.price, p.image, p.stock, c.icon
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active' AND p.id IN ($ph)",
        str_repeat('i', count($ids)),
        $ids
    );
    $byId = [];
    foreach ($rows as $r) {
        $byId[(int)$r['id']] = $r;
    }

    $items = [];
    foreach ($raw as $key => $it) {
        $pid = (int)$it['product_id'];
        if (!isset($byId[$pid])) {          // sản phẩm đã bị xóa/ẩn -> bỏ khỏi giỏ
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $p   = $byId[$pid];
        $qty = (int)$it['qty'];
        $items[] = [
            'key'        => $key,
            'product_id' => $pid,
            'name'       => $p['name'],
            'size'       => $it['size'],
            'color'      => $it['color'],
            'price'      => (float)$p['price'],
            'qty'        => $qty,
            'line_total' => (float)$p['price'] * $qty,          // Thành tiền = Đơn giá × Số lượng
            'stock'      => (int)$p['stock'],
            'over'       => cart_qty_of_product($pid) > (int)$p['stock'],
            'img'        => product_image_src($p),
            'icon'       => $p['icon'] ?: '👕',
        ];
    }
    return $items;
}

// Tổng tiền hàng = tổng thành tiền các dòng
function cart_total(array $items): float
{
    $t = 0.0;
    foreach ($items as $it) {
        $t += $it['line_total'];
    }
    return $t;
}
