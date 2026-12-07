@props(['status'])

@php
    $map = [
        // Trạng thái sản phẩm
        'active'       => ['label' => 'Đang bán',     'class' => 'sh-badge-success'],
        'draft'        => ['label' => 'Bản nháp',     'class' => 'sh-badge-neutral'],
        'out_of_stock' => ['label' => 'Hết hàng',     'class' => 'sh-badge-danger'],

        // Trạng thái đơn hàng
        'pending'      => ['label' => 'Chờ xác nhận', 'class' => 'sh-badge-warning'],
        'confirmed'    => ['label' => 'Đã xác nhận',  'class' => 'sh-badge-info'],
        'shipping'     => ['label' => 'Đang giao',    'class' => 'sh-badge-info'],
        'completed'    => ['label' => 'Hoàn thành',   'class' => 'sh-badge-success'],
        'cancelled'    => ['label' => 'Đã hủy',       'class' => 'sh-badge-danger'],

        // Trạng thái thanh toán
        'unpaid'       => ['label' => 'Chưa thanh toán', 'class' => 'sh-badge-warning'],
        'paid'         => ['label' => 'Đã thanh toán',   'class' => 'sh-badge-success'],
        'refunded'     => ['label' => 'Đã hoàn tiền',    'class' => 'sh-badge-neutral'],

        // Vai trò
        'admin'        => ['label' => 'Admin',        'class' => 'sh-badge-neutral'],
        'customer'     => ['label' => 'Khách hàng',   'class' => 'sh-badge-info'],
    ];

    $item = $map[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'sh-badge-neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'sh-badge ' . $item['class']]) }}>
    {{ $item['label'] }}
</span>
