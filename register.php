<?php
$page_title = 'Đăng ký';
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect(home_by_role(current_user()['role']));
}

$errors = [];
$ok = false;
$name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Vui lòng nhập họ và tên.';
    }

    if ($email === '') {
        $errors[] = 'Vui lòng nhập email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }

    if ($pass === '') {
        $errors[] = 'Vui lòng nhập mật khẩu.';
    } elseif (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
        $errors[] = 'Mật khẩu cần tối thiểu 8 ký tự, gồm cả chữ và số.';
    }

    if ($pass !== '' && $pass !== $confirm) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    if (!$errors) {
        $dup = db_all($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1', 's', [$email]);
        if ($dup) {
            $errors[] = 'Email này đã được đăng ký. Hãy đăng nhập hoặc dùng email khác.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT); // Băm mật khẩu trước khi lưu (SR-2.5)
            $st = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'customer')");
            if ($st) {
                $st->bind_param('sss', $name, $email, $hash);
                if ($st->execute()) {
                    $ok = true;
                } else {
                    $errors[] = 'Không thể tạo tài khoản lúc này. Vui lòng thử lại.';
                }
                $st->close();
            } else {
                $errors[] = 'Lỗi hệ thống khi chuẩn bị lưu tài khoản.';
            }
        }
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
  <h1 class="h1">Tạo tài khoản</h1>

  <?php if ($ok): ?>
    <div class="msg ok">
      Đăng ký tài khoản thành công! <a href="login.php">Đăng nhập ngay</a>
    </div>
  <?php else: ?>
    <?php foreach ($errors as $er): ?>
      <div class="msg err"><?= e($er) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <label>
        Họ và tên
        <input type="text" name="full_name" autocomplete="name" value="<?= e($name) ?>" placeholder="vd: Nguyễn Văn A">
      </label>

      <label>
        Email
        <input type="email" name="email" autocomplete="email" value="<?= e($email) ?>" placeholder="vd: vana@gmail.com">
      </label>

      <label>
        Mật khẩu
        <span class="pass-wrap">
          <input type="password" id="reg_password" name="password" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự, gồm chữ và số">
          <button type="button" class="toggle-pass" data-target="reg_password" aria-label="Hiện hoặc ẩn mật khẩu" title="Hiện/ẩn mật khẩu">👁️</button>
        </span>
      </label>

      <label>
        Xác nhận mật khẩu
        <span class="pass-wrap">
          <input type="password" id="reg_confirm" name="confirm" autocomplete="new-password" placeholder="Nhập lại mật khẩu">
          <button type="button" class="toggle-pass" data-target="reg_confirm" aria-label="Hiện hoặc ẩn xác nhận mật khẩu" title="Hiện/ẩn mật khẩu">👁️</button>
        </span>
      </label>

      <button class="btn" type="submit">Đăng ký</button>
    </form>

    <p class="note">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
  <?php endif; ?>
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