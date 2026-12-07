@extends('admin.layouts.main')

@section('title', 'Tổng quan — SneakerHub Admin')
@section('page_title', 'Tổng quan hệ thống')

@section('breadcrumb')
    <li class="breadcrumb-item active">Tổng quan</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Bảng điều khiển</h1>
            <p class="text-muted small mb-0">Theo dõi doanh thu, đơn hàng và tồn kho SneakerHub theo thời gian thực.</p>
        </div>
        <a href="{{ route('shop.home') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-box-arrow-up-right me-1"></i> Mở Storefront
        </a>
    </div>

    {{-- 4 KPI Cards (Monochrome Minimalist) --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="admin-card p-3 h-100 d-flex align-items-center gap-3">
                <div class="admin-kpi-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="min-w-0">
                    <div class="sh-eyebrow">Doanh thu (không hủy)</div>
                    <div class="h5 fw-bold mb-0 sh-price">{{ number_format($totalRevenue, 0, ',', '.') }} ₫</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="admin-card p-3 h-100 d-flex align-items-center gap-3">
                <div class="admin-kpi-icon"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="sh-eyebrow">Đơn hàng</div>
                    <div class="h5 fw-bold mb-0 sh-price">
                        {{ $totalOrders }}
                        @if($pendingOrders > 0)
                            <span class="sh-badge sh-badge-warning ms-1">{{ $pendingOrders }} chờ duyệt</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="admin-card p-3 h-100 d-flex align-items-center gap-3">
                <div class="admin-kpi-icon"><i class="bi bi-bag-check"></i></div>
                <div>
                    <div class="sh-eyebrow">Mẫu Sneaker</div>
                    <div class="h5 fw-bold mb-0 sh-price">
                        {{ $totalSneakers }}
                        <span class="text-muted fw-normal small">({{ $trashedSneakers }} thùng rác)</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="admin-card p-3 h-100 d-flex align-items-center gap-3">
                <div class="admin-kpi-icon"><i class="bi bi-people"></i></div>
                <div>
                    <div class="sh-eyebrow">Khách hàng</div>
                    <div class="h5 fw-bold mb-0 sh-price">{{ $totalCustomers }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Top 5 bán chạy (SQL Aggregate) --}}
        <div class="col-lg-7">
            <div class="admin-card overflow-hidden h-100">
                <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Top 5 Sneaker bán chạy</h2>
                    <span class="sh-eyebrow">SQL Aggregate</span>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Sản phẩm</th>
                                <th>Style Code</th>
                                <th class="text-end">Đã bán</th>
                                <th class="text-end">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topSneakers as $row)
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td class="fw-medium">{{ $row->name }}</td>
                                    <td class="text-muted small">{{ $row->style_code }}</td>
                                    <td class="text-end fw-semibold sh-price">{{ $row->total_sold }}</td>
                                    <td class="text-end sh-price">{{ number_format((int) $row->total_revenue, 0, ',', '.') }} ₫</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Chưa có dữ liệu đơn hàng.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Cảnh báo tồn kho thấp --}}
        <div class="col-lg-5">
            <div class="admin-card overflow-hidden h-100">
                <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Cảnh báo tồn kho (≤ 3 đôi)</h2>
                    <span class="sh-eyebrow">Variants</span>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Giày / Màu</th>
                                <th>Size</th>
                                <th class="text-end">Tồn</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockVariants as $variant)
                                <tr>
                                    <td>
                                        <div class="fw-medium small">{{ $variant->sneaker->name ?? '-' }}</div>
                                        <div class="text-muted" style="font-size:0.75rem;">{{ $variant->color->name ?? '-' }} · {{ $variant->sku }}</div>
                                    </td>
                                    <td class="small">EU {{ $variant->size->eu_size ?? '-' }}</td>
                                    <td class="text-end">
                                        @if($variant->stock === 0)
                                            <span class="sh-badge sh-badge-danger">Hết (0)</span>
                                        @else
                                            <span class="sh-badge sh-badge-warning">Còn {{ $variant->stock }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Tồn kho ổn định.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Đơn hàng gần nhất --}}
        <div class="col-12">
            <div class="admin-card overflow-hidden">
                <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Đơn hàng gần nhất</h2>
                    <span class="sh-eyebrow">Recent Orders</span>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Khách hàng</th>
                                <th>Số món</th>
                                <th>Tổng tiền</th>
                                <th>Thanh toán</th>
                                <th>Trạng thái</th>
                                <th>Ngày đặt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="fw-semibold">{{ $order->order_code }}</td>
                                    <td>
                                        <div>{{ $order->customer_name }}</div>
                                        <div class="text-muted small">{{ $order->customer_phone }}</div>
                                    </td>
                                    <td>{{ $order->items_count }}</td>
                                    <td class="sh-price">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</td>
                                    <td><x-status-badge :status="$order->payment_status" /></td>
                                    <td><x-status-badge :status="$order->order_status" /></td>
                                    <td class="text-muted small">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Chưa có đơn hàng nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
