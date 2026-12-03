<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Quản lý sản phẩm';

$f = read_product_filters();
$filterErrors = validate_product_filters($f);
[$where, $types, $params] = product_filter_sql($f);

$rows = db_all(
    $conn,
    'SELECT p.*, c.name AS cat_name, c.icon FROM products p JOIN categories c ON c.id = p.category_id' . $where . ' ORDER BY p.id DESC',
    $types,
    $params
);

$cats = db_all($conn, 'SELECT * FROM categories ORDER BY name');
$sizes = distinct_values($conn, 'size');
$colors = distinct_values($conn, 'color');
$showStatus = true;

$flash = flash_get();
$flashErr = flash_error_get();
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <h1 class="h1">Quản lý sản phẩm</h1>
  <div class="actions">
    <a href="stock.php">Quản lý tồn kho</a>
    <a href="categories.php">Quản lý danh mục</a>
    <a class="btn" href="product_add.php">+ Thêm sản phẩm</a>
  </div>
</div>

<?php if ($flash): ?><div class="msg ok"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="msg err"><?= e($flashErr) ?></div><?php endif; ?>
<?php foreach ($filterErrors as $er): ?><div class="msg err"><?= e($er) ?></div><?php endforeach; ?>

<?php require __DIR__ . '/../includes/product_filter_form.php'; ?>

<p class="note">Tìm thấy <b><?= count($rows) ?></b> sản phẩm.</p>

<?php if (!$rows): ?>
  <p class="empty">Không có sản phẩm phù hợp. Thử đổi từ khóa hoặc bấm “Xóa lọc”.</p>
<?php else: ?>
<div class="tablewrap">
  <table class="table">
    <thead>
      <tr><th>Mã</th><th>Hình</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Size</th><th>Màu</th><th>Tồn kho</th><th>Trạng thái</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $p): ?>
      <tr>
        <td><?= e(product_code($p['id'])) ?></td>
        <td>
          <?php if ($p['image'] !== ''): ?>
            <img class="tiny" src="<?= PRODUCT_IMG_URL . e($p['image']) ?>" alt="">
          <?php else: ?><span class="tiny ph-s"><?= e($p['icon']) ?></span><?php endif; ?>
        </td>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['cat_name']) ?></td>
        <td><?= format_price($p['price']) ?></td>
        <td><?= e($p['size']) ?></td>
        <td><?= e($p['color']) ?></td>
        <td>
          <?= (int)$p['stock'] ?>
          <?php if ((int)$p['stock'] === 0): ?><span class="badge out">Hết hàng</span>
          <?php elseif ((int)$p['stock'] <= LOW_STOCK): ?><span class="badge warn">Sắp hết</span><?php endif; ?>
        </td>
        <td><span class="badge <?= $p['status'] === 'active' ? 'on' : 'off' ?>"><?= $p['status'] === 'active' ? 'Đang bán' : 'Ngừng bán' ?></span></td>
        <td class="rowact">
          <a href="product_view.php?id=<?= (int)$p['id'] ?>">Xem</a>
          <a href="product_edit.php?id=<?= (int)$p['id'] ?>">Sửa</a>

          <form class="inl" method="post" action="product_toggle.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="linkbtn" type="submit"><?= $p['status'] === 'active' ? 'Ngừng bán' : 'Bán lại' ?></button>
          </form>

          <form class="inl" method="post" action="product_delete.php" onsubmit="return confirm('Xóa sản phẩm này? Thao tác không thể hoàn tác.');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="linkbtn danger" type="submit">Xóa</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>