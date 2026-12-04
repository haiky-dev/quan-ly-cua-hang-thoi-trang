<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart_helpers.php';
$cats = db_all($conn, 'SELECT * FROM categories ORDER BY id');
$user = current_user();
$activeCat = (int)($_GET['cat'] ?? 0);
$cartCount = $user ? cart_count() : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Maison Mốt') ?> | Maison Mốt</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/cart.css">
<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= BASE_URL ?>/assets/js/cart.js" defer></script>
</head>
<body>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <span class="logo">M</span>
      <span>Maison Mốt</span>
    </a>

    <form class="search" action="<?= BASE_URL ?>/index.php" method="get">
      <?php if ($activeCat > 0): ?>
        <input type="hidden" name="cat" value="<?= $activeCat ?>">
      <?php endif; ?>
      <input type="search" name="q" placeholder="Tìm áo, váy, giày..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Từ khóa tìm kiếm">
      <button type="submit">Tìm kiếm</button>
    </form>

    <nav class="acct" aria-label="Tài khoản và giỏ hàng">
      <a href="<?= BASE_URL ?>/cart.php" class="cart" title="Giỏ hàng" aria-label="Giỏ hàng">
        🛒<span id="cart-badge" class="cart-badge" <?= $cartCount > 0 ? '' : 'hidden' ?>><?= $cartCount ?></span>
      </a>
      <?php if ($user): ?>
        <a href="<?= BASE_URL ?>/track_order.php">Đơn hàng của tôi</a>
        <span>Xin chào, <b><?= e($user['full_name']) ?></b></span>
        <?php if ($user['role'] !== 'customer'): ?>
          <a href="<?= home_by_role($user['role']) ?>">Khu làm việc</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/logout.php">Đăng xuất</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php">Đăng nhập</a>
        <a class="btn-sm" href="<?= BASE_URL ?>/register.php">Đăng ký</a>
      <?php endif; ?>
    </nav>
  </div>

  <nav class="wrap cats" aria-label="Danh mục sản phẩm">
    <a href="<?= BASE_URL ?>/index.php" class="<?= $activeCat === 0 && empty($_GET['q']) ? 'on' : '' ?>">Tất cả</a>
    <?php foreach ($cats as $c): ?>
      <a href="<?= BASE_URL ?>/index.php?cat=<?= (int)$c['id'] ?>" class="<?= $activeCat === (int)$c['id'] ? 'on' : '' ?>">
        <?= e($c['name']) ?>
      </a>
    <?php endforeach; ?>
  </nav>
</header>
<main class="wrap">
