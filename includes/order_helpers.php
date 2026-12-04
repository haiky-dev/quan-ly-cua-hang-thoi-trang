<?php
// Nhãn hiển thị cho đơn hàng (dùng chung cho khách, nhân viên, admin)
require_once __DIR__ . '/functions.php';

function order_statuses(): array
{
    return [
        'pending'    => 'Chờ xác nhận',
        'confirmed'  => 'Đã xác nhận',
        'processing' => 'Đang xử lý',
        'shipping'   => 'Đang giao hàng',
        'completed'  => 'Đã hoàn thành',
        'cancelled'  => 'Đã hủy',
    ];
}

function order_status_label(string $s): string
{
    return order_statuses()[$s] ?? $s;
}

function payment_method_label(string $m): string
{
    return ['cod' => 'Thanh toán khi nhận hàng (COD)', 'bank' => 'Chuyển khoản ngân hàng'][$m] ?? $m;
}

function payment_status_label(string $s): string
{
    return ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán'][$s] ?? $s;
}