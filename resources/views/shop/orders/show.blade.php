@extends('shop.layouts.app')

@section('title', "Đơn hàng {$order->order_code} — SneakerHub")

@section('content')
    <section class="container py-4 py-md-5" style="max-width: 920px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <div class="sh-eyebrow">Chi tiết đơn hàng</div>
                <h1 class="h4 fw-bold mb-0 font-monospace">{{ $order->order_code }}</h1>
                <div class="text-muted small">Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <x-status-badge :status="$order->order_status" />
                <x-status-badge :status="$order->payment_status" />
                <a href="{{ route('shop.orders.index') }}" class="btn btn-sm btn-sh-outline">
                    <i class="bi bi-arrow-left me-1"></i> Quay lại
                </a>
            </div>
        </div>

        @if($order->order_status !== 'cancelled')
            @php
                $timelineSteps = [
                    'pending'   => ['label' => 'Đặt hàng', 'time' => $order->created_at],
                    'confirmed' => ['label' => 'Đã xác nhận', 'time' => $order->confirmed_at],
                    'shipping'  => ['label' => 'Đang giao', 'time' => $order->shipped_at],
                    'completed' => ['label' => 'Hoàn thành', 'time' => $order->completed_at],
                ];
                $timelineOrder = ['pending' => 0, 'confirmed' => 1, 'shipping' => 2, 'completed' => 3];
                $curIdx = $timelineOrder[$order->order_status] ?? 0;
            @endphp
            <div class="bg-white border rounded-4 p-3 p-md-4 mb-4">
                <div class="row g-2 text-center">
                    @foreach($timelineSteps as $stepKey => $stepInfo)
                        @php
                            $sIdx = $timelineOrder[$stepKey];
                            $isDone = $sIdx <= $curIdx;
                            $isNow = $sIdx === $curIdx;
                        @endphp
                        <div class="col-6 col-md-3">
                            <div class="p-2 rounded-3 border h-100 {{ $isNow ? 'border-dark bg-dark text-white' : ($isDone ? 'border-dark-subtle bg-light text-dark' : 'border-light bg-white text-muted') }}">
                                <div class="small fw-semibold">
                                    <i class="bi {{ $isDone ? 'bi-check-circle-fill' : 'bi-circle' }} me-1"></i>
                                    {{ $stepInfo['label'] }}
                                </div>
                                <div class="mt-1 {{ $isNow ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.72rem;">
                                    {{ $stepInfo['time'] ? $stepInfo['time']->format('d/m/Y H:i') : '—' }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="bg-white border rounded-4 p-4 h-100">
                    <h2 class="h6 fw-bold mb-3">Thông tin giao hàng</h2>
                    <div class="small d-flex flex-column gap-1">
                        <div><strong>{{ $order->customer_name }}</strong></div>
                        <div class="text-muted"><i class="bi bi-telephone me-1"></i> {{ $order->customer_phone }}</div>
                        @if($order->customer_email)
                            <div class="text-muted"><i class="bi bi-envelope me-1"></i> {{ $order->customer_email }}</div>
                        @endif
                        <div class="text-muted"><i class="bi bi-geo-alt me-1"></i> {{ $order->full_address }}</div>
                        @if($order->note)
                            <div class="mt-2 p-2 bg-light rounded-2">Ghi chú: {{ $order->note }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="bg-white border rounded-4 p-4 h-100">
                    <h2 class="h6 fw-bold mb-3">Thanh toán &amp; Vận chuyển</h2>
                    <div class="small d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Phương thức:</span>
                            <span class="fw-medium">Thanh toán khi nhận hàng (COD)</span>
                        </div>
                        @if($order->shipping_carrier_label)
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Đơn vị vận chuyển:</span>
                                <span class="fw-medium">{{ $order->shipping_carrier_label }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Mã vận đơn:</span>
                            <span class="font-monospace fw-medium">{{ $order->tracking_code ?? 'Đang cập nhật' }}</span>
                        </div>
                        @if($order->coupon_code_snapshot)
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Mã giảm giá:</span>
                                <span class="font-monospace fw-medium">{{ $order->coupon_code_snapshot }}</span>
                            </div>
                        @endif
                        @if($order->cancelled_reason)
                            <div class="p-2 rounded-2 bg-light text-danger">
                                <strong>Lý do hủy:</strong> {{ $order->cancelled_reason }}
                            </div>
                        @endif
                    </div>

                    @can('cancel', $order)
                        <div class="mt-3 pt-3 border-top">
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                                <i class="bi bi-x-circle me-1"></i> Hủy đơn hàng này
                            </button>
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                Bạn có thể hủy khi đơn đang ở trạng thái <em>Chờ xác nhận</em>.
                            </div>
                        </div>
                    @endcan
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-4 overflow-hidden">
            <div class="px-4 py-3 border-bottom">
                <h2 class="h6 fw-bold mb-0">Sản phẩm đã đặt ({{ $order->items->sum('quantity') }} đôi)</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase" style="font-size: 0.74rem;">
                            <th class="ps-4 py-3">Sản phẩm</th>
                            <th class="py-3 text-end">Đơn giá</th>
                            <th class="py-3 text-center">SL</th>
                            <th class="py-3 pe-4 text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            @php
                                $linkedSneaker = ($item->sneaker && ! $item->sneaker->trashed() && $item->sneaker->status !== 'draft')
                                    ? $item->sneaker
                                    : null;
                                $productUrl = $linkedSneaker ? route('shop.products.show', $linkedSneaker->slug) : null;
                                $alreadyReviewed = $linkedSneaker && in_array($linkedSneaker->id, $reviewedSneakerIds ?? [], true);
                            @endphp
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        @if($productUrl)
                                            <a href="{{ $productUrl }}" class="flex-shrink-0">
                                                <img src="{{ $item->thumb_url }}"
                                                     alt="{{ $item->sneaker_name_snapshot }}"
                                                     class="rounded-3 bg-light border"
                                                     style="width: 64px; height: 50px; object-fit: cover;">
                                            </a>
                                        @else
                                            <img src="{{ $item->thumb_url }}"
                                                 alt="{{ $item->sneaker_name_snapshot }}"
                                                 class="rounded-3 bg-light border flex-shrink-0"
                                                 style="width: 64px; height: 50px; object-fit: cover;">
                                        @endif
                                        <div>
                                            @if($productUrl)
                                                <a href="{{ $productUrl }}" class="fw-semibold small text-dark text-decoration-none">
                                                    {{ $item->sneaker_name_snapshot }}
                                                </a>
                                            @else
                                                <div class="fw-semibold small">{{ $item->sneaker_name_snapshot }}</div>
                                            @endif
                                            <div class="text-muted" style="font-size: 0.76rem;">
                                                Màu: {{ $item->color_snapshot }} · Size EU {{ $item->size_snapshot }} · SKU: {{ $item->sku_snapshot }}
                                            </div>
                                            @if($productUrl)
                                                <div class="mt-2 d-flex flex-wrap gap-2">
                                                    @if($order->order_status === 'completed')
                                                        <a href="{{ $productUrl }}#reviews"
                                                           class="btn btn-sm {{ $alreadyReviewed ? 'btn-sh-outline' : 'btn-sh-primary' }} py-1 px-2"
                                                           style="font-size: 0.75rem;">
                                                            <i class="bi bi-star me-1"></i>
                                                            {{ $alreadyReviewed ? 'Xem / Sửa đánh giá' : 'Đánh giá sản phẩm' }}
                                                        </a>
                                                    @else
                                                        <a href="{{ $productUrl }}"
                                                           class="btn btn-sm btn-sh-outline py-1 px-2"
                                                           style="font-size: 0.75rem;">
                                                            <i class="bi bi-box-arrow-up-right me-1"></i> Xem sản phẩm
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end sh-price small">{{ number_format((int) $item->unit_price, 0, ',', '.') }} ₫</td>
                                <td class="text-center small">{{ $item->quantity }}</td>
                                <td class="pe-4 text-end sh-price small">{{ number_format((int) $item->line_total, 0, ',', '.') }} ₫</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-top bg-light">
                <div class="ms-auto d-flex flex-column gap-1 small" style="max-width: 320px;">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Tạm tính</span>
                        <span class="sh-price">{{ number_format((int) $order->subtotal, 0, ',', '.') }} ₫</span>
                    </div>
                    @if((int) $order->discount_amount > 0)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Giảm giá</span>
                            <span class="sh-price text-success">-{{ number_format((int) $order->discount_amount, 0, ',', '.') }} ₫</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Phí vận chuyển</span>
                        <span class="sh-price">{{ (int) $order->shipping_fee === 0 ? 'Miễn phí' : number_format((int) $order->shipping_fee, 0, ',', '.') . ' ₫' }}</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-1">
                        <span class="fw-bold">Tổng thanh toán</span>
                        <span class="fw-bold h6 mb-0 sh-price">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @can('cancel', $order)
        <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('shop.orders.cancel', $order) }}" class="modal-content rounded-4 border-0 shadow">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title h6 fw-bold" id="cancelOrderModalLabel">Xác nhận hủy đơn {{ $order->order_code }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <label for="cancelled_reason" class="form-label small fw-medium mb-1">Lý do hủy đơn</label>
                        <textarea id="cancelled_reason"
                                  name="cancelled_reason"
                                  rows="3"
                                  class="form-control"
                                  placeholder="Nhập lý do hủy đơn hàng nếu có...">{{ old('cancelled_reason') }}</textarea>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-sm btn-sh-outline" data-bs-dismiss="modal">Giữ lại đơn</button>
                        <button type="submit" class="btn btn-sm btn-danger">Xác nhận hủy đơn</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
