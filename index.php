<?php
$page_title = 'Trang chủ';
require 'includes/header.php';

$q   = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);

// Đã thêm điều kiện p.status = 'active' để sản phẩm Ngừng bán không hiện ra cho khách
$base = 'SELECT p.*, c.name AS cat_name, c.icon
         FROM products p
         JOIN categories c ON c.id = p.category_id AND p.status = \'active\'';

function render_product_img(array $p, string $extraClass = ''): string
{
    $img = trim((string)($p['image'] ?? ''));
    $src = '';

    if ($img !== '') {
        if (str_starts_with($img, 'assets/')) {
            $src = rtrim(BASE_URL, '/') . '/' . ltrim($img, '/');
        } else {
            $src = rtrim(BASE_URL, '/') . '/assets/images/products/' . ltrim($img, '/');
        }
    }

    $classAttr = trim('thumb ' . $extraClass);
    if ($src !== '') {
        return '<div class="' . e($classAttr) . '"><img src="' . e($src) . '" alt="' . e($p['name']) . '"></div>';
    }
    return '<div class="' . e($classAttr) . '"><span class="ph">' . e($p['icon'] ?: '👕') . '</span></div>';
}
?>

<?php if ($q !== '' || $cat > 0):
    if ($cat > 0 && $q !== '') {
        $rows = db_all(
            $conn,
            "$base WHERE p.category_id = ? AND p.name LIKE ? ORDER BY p.id DESC",
            'is',
            [$cat, "%$q%"]
        );
    } elseif ($cat > 0) {
        $rows = db_all(
            $conn,
            "$base WHERE p.category_id = ? ORDER BY p.id DESC",
            'i',
            [$cat]
        );
    } else {
        $rows = db_all(
            $conn,
            "$base WHERE p.name LIKE ? ORDER BY p.id DESC",
            's',
            ["%$q%"]
        );
    }

    $catName = '';
    foreach ($cats as $c) {
        if ((int)$c['id'] === $cat) {
            $catName = $c['name'];
            break;
        }
    }
?>
  <h1 class="h1">
    <?php if ($q !== '' && $cat > 0): ?>
      Kết quả “<?= e($q) ?>” trong danh mục <?= e($catName) ?>
    <?php elseif ($q !== ''): ?>
      Kết quả tìm kiếm cho “<?= e($q) ?>”
    <?php else: ?>
      Danh mục: <?= e($catName) ?>
    <?php endif; ?>
  </h1>

  <?php if (!$rows): ?>
    <p class="empty">Chưa có sản phẩm phù hợp. Thử từ khóa khác hoặc <a href="index.php">quay lại trang chủ</a>.</p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $p): ?>
        <a class="card" href="product.php?id=<?= (int)$p['id'] ?>">
          <?= render_product_img($p) ?>
          <h3><?= e($p['name']) ?></h3>
          <p class="price"><?= format_price($p['price']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else:
    $featured = db_all($conn, "$base WHERE p.is_featured = 1 ORDER BY p.id DESC LIMIT 8");
    $newest   = db_all($conn, "$base ORDER BY p.created_at DESC, p.id DESC LIMIT 8");
?>
  <section class="hero">
    <h1>Mặc đẹp không cần cầu kỳ.</h1>
    <p>Áo, quần, váy, giày dép, túi xách và phụ kiện thời trang — chọn nhanh, mặc là ưng.</p>
  </section>

  <section>
    <h2 class="h2">Danh mục sản phẩm</h2>
    <div class="catgrid">
      <?php foreach ($cats as $c): ?>
        <a href="index.php?cat=<?= (int)$c['id'] ?>">
          <span><?= e($c['icon']) ?></span><?= e($c['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2 class="h2">Sản phẩm nổi bật</h2>
    <?php if (!$featured): ?>
      <p class="empty">Chưa có sản phẩm nổi bật trong cơ sở dữ liệu.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($featured as $p): ?>
          <a class="card" href="product.php?id=<?= (int)$p['id'] ?>">
            <?= render_product_img($p) ?>
            <h3><?= e($p['name']) ?></h3>
            <p class="price"><?= format_price($p['price']) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section>
    <h2 class="h2">Sản phẩm mới</h2>
    <?php if (!$newest): ?>
      <p class="empty">Chưa có sản phẩm mới trong cơ sở dữ liệu.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($newest as $p): ?>
          <a class="card" href="product.php?id=<?= (int)$p['id'] ?>">
            <?= render_product_img($p) ?>
            <h3><?= e($p['name']) ?></h3>
            <p class="price"><?= format_price($p['price']) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>