<?php
/**
 * Form tìm kiếm / lọc sản phẩm (GET).
 * @var array $f        bộ lọc hiện tại (từ read_product_filters)
 * @var array $cats     danh sách danh mục
 * @var array $sizes    các kích thước đang có
 * @var array $colors   các màu sắc đang có
 * @var bool  $showStatus có hiện ô lọc trạng thái không
 */
require_once __DIR__ . '/product_helpers.php';
$showStatus = $showStatus ?? true;
?>
<form method="get" class="filterbar">
  <label>Tên hoặc mã sản phẩm
    <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Ví dụ: áo thun hoặc SP0001">
  </label>

  <label>Danh mục
    <select name="cat">
      <option value="0">Tất cả</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $f['cat'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Giá từ (đ)
    <input type="text" name="min" inputmode="numeric" value="<?= e($f['min']) ?>" placeholder="100000">
  </label>

  <label>Giá đến (đ)
    <input type="text" name="max" inputmode="numeric" value="<?= e($f['max']) ?>" placeholder="200000">
  </label>

  <label>Kích thước
    <select name="size">
      <option value="">Tất cả</option>
      <?php foreach ($sizes as $s): ?>
        <option value="<?= e($s) ?>" <?= $f['size'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Màu sắc
    <select name="color">
      <option value="">Tất cả</option>
      <?php foreach ($colors as $s): ?>
        <option value="<?= e($s) ?>" <?= $f['color'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <?php if ($showStatus): ?>
  <label>Trạng thái
    <select name="status">
      <option value="">Tất cả</option>
      <option value="active" <?= $f['status'] === 'active' ? 'selected' : '' ?>>Đang bán</option>
      <option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng bán</option>
    </select>
  </label>
  <?php endif; ?>

  <label>Tồn kho
    <select name="stock">
      <option value="">Tất cả</option>
      <option value="in" <?= $f['stock'] === 'in' ? 'selected' : '' ?>>Còn hàng</option>
      <option value="low" <?= $f['stock'] === 'low' ? 'selected' : '' ?>>Sắp hết (≤ <?= (int)LOW_STOCK ?>)</option>
      <option value="out" <?= $f['stock'] === 'out' ? 'selected' : '' ?>>Hết hàng</option>
    </select>
  </label>

  <div class="actions">
    <button class="btn" type="submit">Lọc</button>
    <a href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Xóa lọc</a>
  </div>
</form>