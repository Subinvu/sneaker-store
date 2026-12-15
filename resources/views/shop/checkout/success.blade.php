@extends('shop.layouts.app')

@section('title', "Đặt hàng thành công #{$order->order_code} — SneakerHub")

@section('content')
    <section class="container py-5" style="max-width: 820px;">
        <div class="bg-white border rounded-4 p-4 p-md-5 text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border mb-3"
                 style="width: 64px; height: 64px;">
                <i class="bi bi-check2-circle fs-2 text-success"></i>
            </div>
            <div class="sh-eyebrow mb-1">Order Confirmed</div>
            <h1 class="h4 fw-bold mb-2">Cảm ơn bạn đã đặt hàng!</h1>
            <p class="text-muted small mb-3">
                Mã đơn hàng của bạn là <strong class="text-dark font-monospace">{{ $order->order_code }}</strong>.
                Chúng tôi sẽ sớm liên hệ xác nhận và bàn giao vận chuyển.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <x-status-badge :status="$order->order_status" />
                <x-status-badge :status="$order->payment_status" />
            </div>
        </div>

        @if($order->payment_method === 'bank_transfer' && $vietQrUrl)
            <div class="bg-white border rounded-4 p-4 mb-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5 text-center">
                        <img src="{{ $vietQrUrl }}"
                             alt="Mã VietQR thanh toán {{ $order->order_code }}"
                             class="img-fluid rounded-3 border p-2 bg-white"
                             style="max-width: 240px;">
                    </div>
                    <div class="col-md-7">
                        <div class="sh-eyebrow mb-1">Chuyển khoản VietQR</div>
                        <h2 class="h6 fw-bold mb-2">Quét mã để thanh toán nhanh</h2>
                        <ul class="list-unstyled small d-flex flex-column gap-1 mb-3">
                            <li><span class="text-muted">Ngân hàng:</span> <strong>{{ $bankInfo['bank_name'] ?? 'MB Bank (Ngân hàng Quân đội)' }}</strong></li>
                            <li><span class="text-muted">Số tài khoản:</span> <strong class="font-monospace">{{ $bankInfo['account_no'] ?? '0901234567' }}</strong></li>
                            <li><span class="text-muted">Chủ tài khoản:</span> <strong>{{ $bankInfo['account_name'] ?? 'SNEAKERHUB VN' }}</strong></li>
                            <li><span class="text-muted">Số tiền:</span> <strong class="sh-price">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</strong></li>
                            <li><span class="text-muted">Nội dung CK:</span> <strong class="font-monospace">Thanh toan {{ $order->order_code }}</strong></li>
                        </ul>
                        <div class="small text-muted">
                            Hệ thống sẽ xác nhận thanh toán trong ít phút sau khi nhận được giao dịch. Bạn luôn có thể mở lại mã QR này tại mục <strong>Đơn hàng của tôi</strong>.
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white border rounded-4 p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Chi tiết đơn hàng</h2>
            <div class="small text-muted mb-3">
                <div><strong class="text-dark">{{ $order->customer_name }}</strong> · {{ $order->customer_phone }}</div>
                <div>{{ $order->full_address }}</div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-3">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Sản phẩm</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-medium small">{{ $item->sneaker_name_snapshot }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        {{ $item->color_snapshot }} · EU {{ $item->size_snapshot }} · {{ $item->sku_snapshot }}
                                    </div>
                                </td>
                                <td class="text-center small">{{ $item->quantity }}</td>
                                <td class="text-end sh-price small">{{ number_format((int) $item->line_total, 0, ',', '.') }} ₫</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Tạm tính</span>
                <span class="sh-price">{{ number_format((int) $order->subtotal, 0, ',', '.') }} ₫</span>
            </div>
            @if((int) $order->discount_amount > 0)
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Giảm giá ({{ $order->coupon_code_snapshot }})</span>
                    <span class="sh-price text-success">-{{ number_format((int) $order->discount_amount, 0, ',', '.') }} ₫</span>
                </div>
            @endif
            <div class="d-flex justify-content-between small mb-2">
                <span class="text-muted">Phí vận chuyển</span>
                <span class="sh-price">{{ (int) $order->shipping_fee === 0 ? 'Miễn phí' : number_format((int) $order->shipping_fee, 0, ',', '.') . ' ₫' }}</span>
            </div>
            <div class="d-flex justify-content-between border-top pt-2">
                <span class="fw-semibold">Tổng thanh toán</span>
                <span class="fw-bold sh-price">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</span>
            </div>
        </div>

        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="{{ route('shop.orders.show', $order) }}" class="btn btn-sh-primary">
                Xem chi tiết đơn hàng
            </a>
            <a href="{{ route('shop.orders.index') }}" class="btn btn-sh-outline">
                Danh sách đơn của tôi
            </a>
            <a href="{{ route('shop.home') }}" class="btn btn-sh-outline">
                Tiếp tục mua sắm
            </a>
        </div>
    </section>
@endsection
