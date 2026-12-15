@extends('admin.layouts.main')

@section('title', 'Quản lý Đơn hàng — SneakerHub Admin')
@section('page_title', 'Đơn hàng')

@section('breadcrumb')
    <li class="breadcrumb-item active">Đơn hàng</li>
@endsection

@section('content')
    @php
        $hasFilters = $kw !== '' || filled($orderStatus) || filled($paymentStatus) || filled($from) || filled($to);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Đơn hàng</h1>
            <p class="text-muted small mb-0">Theo dõi, lọc đa tiêu chí và xử lý trạng thái đơn hàng theo quy trình chuẩn.</p>
        </div>
        <div class="small text-muted">
            Tổng cộng <strong class="text-dark">{{ number_format($orders->total()) }}</strong> đơn hàng
        </div>
    </div>

    {{-- Bộ lọc đa tiêu chí --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-4 col-xl-2">
                <label for="filter_kw" class="form-label small text-muted mb-1">Từ khóa</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           id="filter_kw"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Mã đơn, tên, SĐT, email...">
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-4 col-xl-2">
                <label for="filter_order_status" class="form-label small text-muted mb-1">Trạng thái đơn</label>
                <select id="filter_order_status" name="order_status" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" @selected($orderStatus === 'pending')>Chờ xác nhận</option>
                    <option value="confirmed" @selected($orderStatus === 'confirmed')>Đã xác nhận</option>
                    <option value="shipping" @selected($orderStatus === 'shipping')>Đang giao</option>
                    <option value="completed" @selected($orderStatus === 'completed')>Hoàn thành</option>
                    <option value="cancelled" @selected($orderStatus === 'cancelled')>Đã hủy</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-4 col-xl-2">
                <label for="filter_payment_status" class="form-label small text-muted mb-1">Thanh toán</label>
                <select id="filter_payment_status" name="payment_status" class="form-select form-select-sm">
                    <option value="">Mọi thanh toán</option>
                    <option value="unpaid" @selected($paymentStatus === 'unpaid')>Chưa thanh toán</option>
                    <option value="paid" @selected($paymentStatus === 'paid')>Đã thanh toán</option>
                    <option value="refunded" @selected($paymentStatus === 'refunded')>Đã hoàn tiền</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-4 col-xl-2">
                <label for="filter_from" class="form-label small text-muted mb-1">Từ ngày</label>
                <input type="date"
                       id="filter_from"
                       name="from"
                       value="{{ $from }}"
                       class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-4 col-lg-4 col-xl-2">
                <label for="filter_to" class="form-label small text-muted mb-1">Đến ngày</label>
                <input type="date"
                       id="filter_to"
                       name="to"
                       value="{{ $to }}"
                       class="form-control form-control-sm">
            </div>

            <div class="col-12 col-md-4 col-lg-4 col-xl-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary flex-grow-1">Lọc</button>
                @if($hasFilters)
                    <a href="{{ route('admin.orders.index') }}"
                       class="btn btn-sm btn-sh-outline px-2"
                       title="Xóa bộ lọc">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Bảng danh sách đơn hàng --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th class="text-center">Số món</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th class="text-end" style="width: 100px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="js-clickable-row"
                            data-href="{{ route('admin.orders.show', $order) }}"
                            style="cursor: pointer;"
                            title="Nhấn để xem chi tiết đơn {{ $order->order_code }}">
                            <td class="text-nowrap">
                                <div class="fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
                                    {{ $order->order_code }}
                                </div>
                                @if($order->tracking_code)
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-truck me-1"></i>{{ $order->tracking_code }}
                                    </div>
                                @elseif($order->coupon_code_snapshot)
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-ticket-perforated me-1"></i>{{ $order->coupon_code_snapshot }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium text-dark">{{ $order->customer_name }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">
                                    {{ $order->customer_phone }}
                                    @if($order->customer_email)
                                        <span class="mx-1">·</span>{{ $order->customer_email }}
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill text-bg-light border text-dark fw-medium">
                                    {{ $order->items_count }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap sh-price">
                                <div class="fw-semibold text-dark">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</div>
                                @if((int) $order->discount_amount > 0)
                                    <div class="text-muted fw-normal" style="font-size: 0.75rem;">
                                        Giảm {{ number_format((int) $order->discount_amount, 0, ',', '.') }} ₫
                                    </div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <x-status-badge :status="$order->payment_status" />
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                    COD
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <x-status-badge :status="$order->order_status" />
                                @if($order->is_overdue_shipping)
                                    <div class="text-danger fw-medium mt-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Quá hạn giao ({{ $order->shipping_days_elapsed }} ngày)
                                    </div>
                                @endif
                            </td>
                            <td class="small text-muted text-nowrap">
                                <div>{{ $order->created_at->format('d/m/Y') }}</div>
                                <div style="font-size: 0.75rem;">{{ $order->created_at->format('H:i') }}</div>
                            </td>
                            <td class="text-end js-no-row-click">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="btn btn-sm btn-sh-outline px-2 py-1 text-nowrap">
                                    Chi tiết
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-receipt fs-3 d-block mb-2 opacity-50"></i>
                                @if($hasFilters)
                                    Không tìm thấy đơn hàng nào khớp với bộ lọc hiện tại.
                                @else
                                    Chưa có đơn hàng nào trong hệ thống.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $orders->firstItem() }}–{{ $orders->lastItem() }} trên {{ $orders->total() }} đơn hàng
                </div>
                <div>
                    {{ $orders->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-clickable-row').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, input, label, form, .js-no-row-click')) {
                    return;
                }
                if (window.getSelection && window.getSelection().toString().length > 0) {
                    return;
                }
                const href = row.dataset.href;
                if (!href) return;

                if (event.ctrlKey || event.metaKey) {
                    window.open(href, '_blank', 'noopener');
                } else {
                    window.location.href = href;
                }
            });
        });
    });
</script>
@endpush
