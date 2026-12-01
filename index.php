<?php
$page_title = 'Trang chủ';
require 'includes/header.php';

$q   = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$base = 'SELECT p.*, c.icon FROM products p JOIN categories c ON c.id = p.category_id';
?>
<?php if ($q !== '' || $cat > 0):
    if ($cat > 0 && $q !== '') {
        $rows = db_all($conn, "$base WHERE p.category_id = ? AND p.name LIKE ? ORDER BY p.id DESC", 'is', [$cat, "%$q%"]);
    } elseif ($cat > 0) {
        $rows = db_all($conn, "$base WHERE p.category_id = ? ORDER BY p.id DESC", 'i', [$cat]);
    } else {
        $rows = db_all($conn, "$base WHERE p.name LIKE ? ORDER BY p.id DESC", 's', ["%$q%"]);
    }
    $catName = '';
    foreach ($cats as $c) if ((int)$c['id'] === $cat) $catName = $c['name'];
?>
  <h1 class="h1"><?= $q !== '' ? 'Kết quả cho “' . e($q) . '”' : 'Danh mục: ' . e($catName) ?></h1>
  <?php if (!$rows): ?>
    <p class="empty">Chưa có sản phẩm phù hợp. Thử từ khóa khác hoặc chọn một danh mục.</p>
  <?php else: ?>
    <div class="grid"><?php foreach ($rows as $p) echo product_card($p); ?></div>
  <?php endif; ?>

<?php else:
    $featured = db_all($conn, "$base WHERE p.is_featured = 1 ORDER BY p.id DESC LIMIT 8");
    $newest   = db_all($conn, "$base ORDER BY p.created_at DESC, p.id DESC LIMIT 8");
?>
  <section class="hero">
    <h1>Mặc đẹp không cần cầu kỳ.</h1>
    <p>Áo, quần, váy, giày dép và phụ kiện, chọn nhanh, mặc là ưng.</p>
  </section>

  <section>
    <h2 class="h2">Danh mục</h2>
    <div class="catgrid">
      <?php foreach ($cats as $c): ?>
        <a href="index.php?cat=<?= (int)$c['id'] ?>"><span><?= e($c['icon']) ?></span><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2 class="h2">Sản phẩm nổi bật</h2>
    <div class="grid"><?php foreach ($featured as $p) echo product_card($p); ?></div>
  </section>

  <section>
    <h2 class="h2">Sản phẩm mới</h2>
    <div class="grid"><?php foreach ($newest as $p) echo product_card($p); ?></div>
  </section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
