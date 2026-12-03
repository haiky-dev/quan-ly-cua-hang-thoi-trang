<?php
require_once __DIR__ . '/../includes/product_helpers.php';
require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$page_title = $editing ? 'Sửa danh mục' : 'Thêm danh mục';
$errors = [];
$data = ['name' => '', 'icon' => ''];

if ($editing) {
    $found = db_all($conn, 'SELECT * FROM categories WHERE id = ?', 'i', [$id]);
    if (!$found) {
        require __DIR__ . '/../includes/header.php';
        echo '<p class="empty">Không tìm thấy danh mục. <a href="categories.php">Về danh sách</a></p>';
        require __DIR__ . '/../includes/footer.php';
        exit;
    }
    $data = ['name' => $found[0]['name'], 'icon' => $found[0]['icon']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = ['name' => trim($_POST['name'] ?? ''), 'icon' => trim($_POST['icon'] ?? '')];

    if ($data['name'] === '') $errors[] = 'Vui lòng nhập tên danh mục.';
    elseif (mb_strlen($data['name']) > 50) $errors[] = 'Tên danh mục tối đa 50 ký tự.';
    elseif (db_all($conn, 'SELECT id FROM categories WHERE name = ? AND id <> ?', 'si', [$data['name'], $id]))
        $errors[] = 'Tên danh mục này đã tồn tại.';

    if (mb_strlen($data['icon']) > 4) $errors[] = 'Biểu tượng chỉ nên là 1 emoji (ví dụ 👕).';

    if (!$errors) {
        $icon = $data['icon'] !== '' ? $data['icon'] : '🏷️';
        if ($editing) {
            $st = $conn->prepare('UPDATE categories SET name = ?, icon = ? WHERE id = ?');
            $st->bind_param('ssi', $data['name'], $icon, $id);
            $st->execute();
            flash_set('Đã cập nhật danh mục “' . $data['name'] . '”.');
        } else {
            $st = $conn->prepare('INSERT INTO categories (name, icon) VALUES (?, ?)');
            $st->bind_param('ss', $data['name'], $icon);
            $st->execute();
            flash_set('Đã thêm danh mục “' . $data['name'] . '”.');
        }
        redirect('categories.php');
    }
}
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h1"><?= e($page_title) ?></h1>
<?php foreach ($errors as $er): ?><div class="msg err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" class="pform narrow" novalidate>
  <label>Tên danh mục *
    <input type="text" name="name" value="<?= e($data['name']) ?>" placeholder="Ví dụ: Áo khoác">
  </label>
  <label>Biểu tượng (emoji, không bắt buộc)
    <input type="text" name="icon" value="<?= e($data['icon']) ?>" placeholder="Ví dụ: 🧥">
  </label>
  <div class="actions">
    <button class="btn" type="submit">Lưu</button>
    <a href="categories.php">Hủy</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>