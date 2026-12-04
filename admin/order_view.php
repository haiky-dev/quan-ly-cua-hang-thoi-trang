<?php
require_once __DIR__ . '/../includes/order_helpers.php';
require_role(['admin']);
$ordersBase = BASE_URL . '/admin';
require __DIR__ . '/../includes/order_manage_detail.php';