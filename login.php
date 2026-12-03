<?php
$page_title = 'Đăng nhập';
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect(home_by_role(current_user()['role']));
}

$error = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        $rows = db_all($conn, 'SELECT id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1', 's', [$email]);
        if ($rows && password_verify($pass, $rows[0]['password'])) {
            session_regenerate_id(true);
            $u = $rows[0];
            $_SESSION['user'] = [
                'id'        => (int) $u['id'],
                'full_name' => $u['full_name'],
                'email'     => $u['email'],
                'role'      => $u['role'],
            ];
            redirect(home_by_role($u['role'])); // Chuyển giao diện theo vai trò (SR-2.3)
        }
        $error = 'Email hoặc mật khẩu không đúng.';
    }
}

require 'includes/header.php';
?>

<style>
.pass-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.pass-wrap input {
  padding-right: 44px;
}
.toggle-pass {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  margin-top: 3px;
  border: 0;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  padding: 4px 6px;
  font-size: 1rem;
  line-height: 1;
  border-radius: 6px;
}
.toggle-pass:hover {
  color: var(--ink);
  background: var(--surface-soft);
}
</style>

<div class="authbox">
  <h1 class="h1">Đăng nhập</h1>

  <?php if ($error !== ''): ?>
    <div class="msg err"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" novalidate>
    <label>
      Email
      <input type="email" name="email" autocomplete="email" value="<?= e($email) ?>" placeholder="vd: vana@gmail.com">
    </label>

    <label>
      Mật khẩu
      <span class="pass-wrap">
        <input type="password" id="login_password" name="password" autocomplete="current-password" placeholder="Nhập mật khẩu">
        <button type="button" class="toggle-pass" data-target="login_password" aria-label="Hiện hoặc ẩn mật khẩu" title="Hiện/ẩn mật khẩu">👁️</button>
      </span>
    </label>

    <button class="btn" type="submit">Đăng nhập</button>
  </form>

  <p class="note">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.textContent = isHidden ? '🙈' : '👁️';
  });
});
</script>

<?php require 'includes/footer.php'; ?>