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

// Các bước chuyển trạng thái hợp lệ (đi đúng từng bước, hủy được trước khi hoàn thành)
function order_next_statuses(string $s): array
{
    return [
        'pending'    => ['confirmed', 'cancelled'],
        'confirmed'  => ['processing', 'cancelled'],
        'processing' => ['shipping', 'cancelled'],
        'shipping'   => ['completed', 'cancelled'],
    ][$s] ?? [];   // completed / cancelled: trạng thái cuối, không đổi nữa
}

// Trạng thái mà từng vai trò được phép chuyển sang
function order_allowed_targets(string $role): array
{
    if ($role === 'admin') {
        return array_keys(order_statuses());
    }
    return ['confirmed', 'processing', 'shipping'];   // nhân viên
}