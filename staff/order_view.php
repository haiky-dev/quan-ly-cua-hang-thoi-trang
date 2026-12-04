<?php
require_once __DIR__ . '/../includes/order_helpers.php';
require_role(['staff', 'admin']);
$ordersBase = BASE_URL . '/staff';
require __DIR__ . '/../includes/order_manage_detail.php';