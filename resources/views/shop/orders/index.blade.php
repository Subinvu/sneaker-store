@extends('shop.layouts.app')

@section('title', 'Đơn hàng của tôi — SneakerHub')

@section('content')
    <section class="container py-4 py-md-5" style="max-width: 980px;">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <div class="sh-eyebrow">My Orders</div>
                <h1 class="h4 fw-bold mb-0">Lịch sử đơn hàng</h1>
            </div>
            <a href="{{ route('shop.cart.index') }}" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-bag me-1"></i> Mở giỏ hàng
            </a>
        </div>

        @php
            $tabs = [
                '' => 'Tất cả',
                'pending' => 'Chờ xác nhận',
                'confirmed' => 'Đã xác nhận',
                'shipping' => 'Đang giao',
                'completed' => 'Hoàn thành',
                'cancelled' => 'Đã hủy',
            ];
        @endphp

        <div class="d-flex flex-wrap gap-2 mb-4">
            @foreach($tabs as $key => $label)
                <a href="{{ route('shop.orders.index', $key !== '' ? ['status' => $key] : []) }}"
                   class="btn btn-sm {{ ($status ?? '') === $key ? 'btn-sh-primary' : 'btn-sh-outline' }} rounded-pill px-3">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="bg-white border rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase" style="font-size: 0.74rem; letter-spacing: 0.05em;">
                            <th class="ps-3 py-3">Mã đơn</th>
                            <th class="py-3">Ngày đặt</th>
                            <th class="py-3 text-center">Số món</th>
                            <th class="py-3 text-end">Tổng tiền</th>
                            <th class="py-3">Thanh toán</th>
                            <th class="py-3">Trạng thái</th>
                            <th class="py-3 pe-3 text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td class="ps-3 fw-semibold font-monospace small">{{ $order->order_code }}</td>
                                <td class="text-muted small">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-center small sh-price">{{ $order->items_count }}</td>
                                <td class="text-end sh-price small">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</td>
                                <td><x-status-badge :status="$order->payment_status" /></td>
                                <td><x-status-badge :status="$order->order_status" /></td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('shop.orders.show', $order) }}" class="btn btn-sm btn-sh-outline py-1 px-2">
                                        {{ $order->order_status === 'completed' ? 'Xem & Đánh giá' : 'Xem' }} <i class="bi bi-chevron-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-receipt fs-2 d-block mb-2"></i>
                                    Bạn chưa có đơn hàng nào trong mục này.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="px-3 py-3 border-top">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
