<?php
$page_title = 'Đăng nhập';
require_once 'includes/functions.php';
if (is_logged_in()) redirect(home_by_role(current_user()['role']));

$error = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $rows = db_all($conn, 'SELECT * FROM users WHERE email = ?', 's', [$email]);
        if ($rows && password_verify($pass, $rows[0]['password'])) {
            session_regenerate_id(true);
            $u = $rows[0];
            $_SESSION['user'] = ['id' => (int)$u['id'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role']];
            redirect(home_by_role($u['role']));       // chuyen giao dien theo vai tro (SR-2.3)
        }
        $error = 'Email hoặc mật khẩu không đúng.';
    }
}
require 'includes/header.php';
?>
<div class="authbox">
  <h1 class="h1">Đăng nhập</h1>
  <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <label>Email<input type="email" name="email" value="<?= e($email) ?>"></label>
    <label>Mật khẩu<input type="password" name="password"></label>
    <button class="btn" type="submit">Đăng nhập</button>
  </form>
  <p class="note">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</div>
<?php require 'includes/footer.php'; ?>
