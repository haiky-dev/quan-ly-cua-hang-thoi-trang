<?php
/**
 * Form dùng chung cho thêm và sửa sản phẩm.
 *
 * @var array  $data          dữ liệu hiện tại của form
 * @var array  $errors        danh sách lỗi
 * @var array  $cats          danh sách danh mục
 * @var string $current_image tên file ảnh hiện tại (có thể rỗng)
 */
require_once __DIR__ . '/product_helpers.php';

$errors = $errors ?? [];
$cats = $cats ?? [];
$current_image = $current_image ?? '';
$data = $data ?? [
    'name' => '', 'category_id' => 0, 'description' => '', 'price' => '',
    'stock' => '', 'size' => '', 'color' => '', 'status' => 'active',
];
?>
<?php foreach ($errors as $er): ?><div class="msg err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="pform" novalidate>
  <label class="full">Tên sản phẩm *
    <input type="text" name="name" value="<?= e($data['name']) ?>">
  </label>

  <label>Danh mục *
    <select name="category_id">
      <option value="0">-- Chọn danh mục --</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (int)$data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Giá bán (đ) *
    <input type="text" name="price" inputmode="numeric" value="<?= e($data['price']) ?>">
  </label>

  <label>Số lượng tồn kho *
    <input type="text" name="stock" inputmode="numeric" value="<?= e($data['stock']) ?>">
  </label>

  <label>Trạng thái kinh doanh
    <select name="status">
      <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>>Đang bán</option>
      <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng bán</option>
    </select>
  </label>

  <label>Kích thước
    <input type="text" name="size" value="<?= e($data['size']) ?>" placeholder="Ví dụ: M">
  </label>

  <label>Màu sắc
    <input type="text" name="color" value="<?= e($data['color']) ?>" placeholder="Ví dụ: Đen">
  </label>

  <label class="full">Mô tả
    <textarea name="description" rows="4"><?= e($data['description']) ?></textarea>
  </label>

  <label class="full">Hình ảnh (JPG, PNG, WEBP, tối đa 2MB)
    <?php if ($current_image !== ''): ?>
      <img class="tiny big" src="<?= PRODUCT_IMG_URL . e($current_image) ?>" alt="Ảnh hiện tại">
    <?php endif; ?>
    <input type="file" name="image" accept="image/*">
  </label>

  <div class="full actions">
    <button class="btn" type="submit">Lưu</button>
    <a href="products.php">Hủy</a>
  </div>
</form>