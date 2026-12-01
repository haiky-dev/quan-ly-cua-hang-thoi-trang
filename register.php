<?php
$page_title = 'Đăng ký';
require_once 'includes/functions.php';
if (is_logged_in()) redirect(home_by_role(current_user()['role']));

$errors = []; $ok = false;
$name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '')  $errors[] = 'Vui lòng nhập họ và tên.';
    if ($email === '') $errors[] = 'Vui lòng nhập email.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không đúng định dạng.';
    if ($pass === '')  $errors[] = 'Vui lòng nhập mật khẩu.';
    elseif (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass))
        $errors[] = 'Mật khẩu cần tối thiểu 8 ký tự, gồm cả chữ và số.';
    if ($pass !== '' && $pass !== $confirm) $errors[] = 'Xác nhận mật khẩu không khớp.';

    if (!$errors) {
        $dup = db_all($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email]);
        if ($dup) {
            $errors[] = 'Email này đã được đăng ký. Hãy đăng nhập hoặc dùng email khác.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);   // bam mat khau (SR-2.5)
            $st = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'customer')");
            $st->bind_param('sss', $name, $email, $hash);
            $st->execute();
            $ok = true;
        }
    }
}
require 'includes/header.php';
?>
<div class="authbox">
  <h1 class="h1">Tạo tài khoản</h1>
  <?php if ($ok): ?>
    <div class="msg ok">Đăng ký thành công. <a href="login.php">Đăng nhập ngay</a></div>
  <?php else: ?>
    <?php foreach ($errors as $er): ?><div class="msg err"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
      <label>Họ và tên<input type="text" name="full_name" value="<?= e($name) ?>"></label>
      <label>Email<input type="email" name="email" value="<?= e($email) ?>"></label>
      <label>Mật khẩu<input type="password" name="password"></label>
      <label>Xác nhận mật khẩu<input type="password" name="confirm"></label>
      <button class="btn" type="submit">Đăng ký</button>
    </form>
    <p class="note">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
