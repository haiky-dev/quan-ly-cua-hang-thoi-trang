<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Quản lý sản phẩm';

$rows = db_all($conn, 'SELECT p.*, c.name AS cat_name, c.icon FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC');
$flash = flash_get();
$flashErr = flash_error_get();
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <h1 class="h1">Quản lý sản phẩm</h1>
  <div class="actions">
    <a href="categories.php">Quản lý danh mục</a>
    <a class="btn" href="product_add.php">+ Thêm sản phẩm</a>
  </div>
</div>

<?php if ($flash): ?><div class="msg ok"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="msg err"><?= e($flashErr) ?></div><?php endif; ?>

<?php if (!$rows): ?>
  <p class="empty">Chưa có sản phẩm nào. Bấm “Thêm sản phẩm” để tạo sản phẩm đầu tiên.</p>
<?php else: ?>
<div class="tablewrap">
  <table class="table">
    <thead>
      <tr><th>Mã</th><th>Hình</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái</th><th></th></tr>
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
        <td><?= (int)$p['stock'] ?></td>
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