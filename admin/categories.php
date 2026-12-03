<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);
$page_title = 'Quản lý danh mục';

$rows = db_all($conn, 'SELECT c.*, COUNT(p.id) AS n FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.id');
$flash = flash_get();
$flashErr = flash_error_get();
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <h1 class="h1">Quản lý danh mục</h1>
  <div class="actions">
    <a href="products.php">← Sản phẩm</a>
    <a class="btn" href="category_form.php">+ Thêm danh mục</a>
  </div>
</div>

<?php if ($flash): ?><div class="msg ok"><?= e($flash) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="msg err"><?= e($flashErr) ?></div><?php endif; ?>

<?php if (!$rows): ?>
  <p class="empty">Chưa có danh mục nào. Bấm “Thêm danh mục” để tạo danh mục đầu tiên.</p>
<?php else: ?>
<div class="tablewrap">
  <table class="table">
    <thead><tr><th>ID</th><th>Biểu tượng</th><th>Tên danh mục</th><th>Số sản phẩm</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><?= (int)$c['id'] ?></td>
        <td><?= e($c['icon']) ?></td>
        <td><?= e($c['name']) ?></td>
        <td><?= (int)$c['n'] ?></td>
        <td class="rowact">
          <a href="category_form.php?id=<?= (int)$c['id'] ?>">Sửa</a>
          <form class="inl" method="post" action="category_delete.php" onsubmit="return confirm('Xóa danh mục này? Thao tác không thể hoàn tác.');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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