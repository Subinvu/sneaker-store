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
            <p class="text-muted small mb-0">Theo dõi doanh thu, đơn hàng, khách hàng và tồn kho SneakerHub theo thời gian thực.</p>
        </div>
        <a href="{{ route('shop.home') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-box-arrow-up-right me-1"></i> Xem cửa hàng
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

    {{-- [TV 3] Biểu đồ doanh thu 14 ngày gần nhất (Chart.js tối giản tông đen/xám) --}}
    <div class="admin-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="sh-eyebrow mb-1">Biểu đồ doanh thu theo ngày</div>
                <h2 class="h6 fw-bold mb-0">Doanh thu bán hàng 14 ngày gần nhất</h2>
            </div>
            <div class="text-sm-end">
                <div class="small text-muted">Tổng doanh thu 14 ngày</div>
                <div class="fw-bold sh-price">{{ number_format($revenue14DaysTotal, 0, ',', '.') }} ₫</div>
            </div>
        </div>

        <div id="revenue-chart-wrap" style="position: relative; height: 270px;">
            <canvas id="revenue14DaysChart" aria-label="Biểu đồ doanh thu 14 ngày gần nhất" role="img"></canvas>
        </div>
        <div id="revenue-chart-fallback" class="alert alert-secondary small mt-3 mb-0 d-none">
            Không thể tải biểu đồ doanh thu lúc này. Vui lòng kiểm tra kết nối mạng và tải lại trang.
        </div>
    </div>

    <div class="row g-4">
        {{-- Top 5 bán chạy (SQL Aggregate) --}}
        <div class="col-lg-7">
            <div class="admin-card overflow-hidden h-100">
                <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Top 5 Sneaker bán chạy</h2>
                    <span class="sh-eyebrow">Bán chạy nhất</span>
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
                <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                    <h2 class="h6 fw-bold mb-0">Cảnh báo tồn kho (≤ 3 đôi)</h2>
                    @if($allLowStockVariants->isNotEmpty())
                        <button type="button"
                                class="btn btn-sm btn-sh-outline py-1 px-2"
                                data-bs-toggle="modal"
                                data-bs-target="#allLowStockModal">
                            Xem hết ({{ $allLowStockVariants->count() }})
                        </button>
                    @else
                        <span class="sh-eyebrow">Biến thể</span>
                    @endif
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
                                        @if($variant->sneaker)
                                            <a href="{{ route('admin.sneakers.edit', $variant->sneaker) }}"
                                               class="fw-medium small text-dark text-decoration-none">
                                                {{ $variant->sneaker->name }}
                                            </a>
                                        @else
                                            <div class="fw-medium small">-</div>
                                        @endif
                                        <div class="text-muted" style="font-size:0.75rem;">{{ $variant->color->name ?? '-' }} · {{ $variant->sku }}</div>
                                    </td>
                                    <td class="small">EU {{ $variant->size->eu_size ?? '-' }}</td>
                                    <td class="text-end">
                                        @if($variant->stock === 0)
                                            <span class="sh-badge sh-badge-danger text-nowrap">Hết (0)</span>
                                        @else
                                            <span class="sh-badge sh-badge-warning text-nowrap">Còn {{ $variant->stock }}</span>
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

        {{-- [TV 3] Khách hàng chi tiêu cao (GROUP BY + HAVING) --}}
        <div class="col-lg-6">
            <div class="admin-card overflow-hidden h-100">
                <div class="px-3 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Khách hàng chi tiêu cao (VIP)</h2>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            Tổng chi tiêu hợp lệ từ {{ number_format($vipMinSpent, 0, ',', '.') }} ₫ trở lên
                        </div>
                    </div>
                    <span class="sh-eyebrow">Khách hàng thân thiết</span>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Khách hàng</th>
                                <th class="text-center text-nowrap">Số đơn</th>
                                <th class="text-end text-nowrap">Tổng chi tiêu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vipCustomers as $vip)
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="fw-semibold small text-dark">{{ $vip->name }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ $vip->email }}
                                            @if($vip->phone)
                                                · {{ $vip->phone }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="sh-badge sh-badge-neutral text-nowrap">{{ $vip->orders_count }} đơn</span>
                                    </td>
                                    <td class="text-end fw-semibold sh-price text-nowrap">
                                        {{ number_format((int) $vip->total_spent, 0, ',', '.') }} ₫
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Chưa có khách hàng đạt ngưỡng chi tiêu VIP.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- [TV 3] Sản phẩm chưa từng bán (LEFT JOIN ... IS NULL) --}}
        <div class="col-lg-6">
            <div class="admin-card overflow-hidden h-100">
                <div class="px-3 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">
                            Sản phẩm chưa từng bán
                            <span class="sh-badge sh-badge-neutral ms-1">{{ $unsoldSneakersCount }} mẫu</span>
                        </h2>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            Các mẫu đang hoạt động nhưng chưa phát sinh đơn hàng hợp lệ
                        </div>
                    </div>
                    <span class="sh-eyebrow">Cần đẩy bán</span>
                </div>
                <div class="table-responsive">
                    <table class="table admin-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-end text-nowrap">Giá bán</th>
                                <th class="text-center text-nowrap">Tồn kho</th>
                                <th class="text-end text-nowrap">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($unsoldSneakers as $item)
                                @php
                                    $effectivePrice = (int) ($item->sale_price ?? $item->price);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-medium small text-dark">{{ $item->name }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ $item->brand_name ?? 'Chưa gắn hãng' }} · {{ $item->style_code }}
                                        </div>
                                    </td>
                                    <td class="text-end sh-price small text-nowrap">
                                        {{ number_format($effectivePrice, 0, ',', '.') }} ₫
                                    </td>
                                    <td class="text-center small sh-price">
                                        {{ (int) $item->total_stock }}
                                    </td>
                                    <td class="text-end">
                                        <x-status-badge :status="$item->status" class="text-nowrap" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Toàn bộ sản phẩm đều đã có lượt bán.
                                    </td>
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
                    <span class="sh-eyebrow">Mới nhất</span>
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
                                    <td class="fw-semibold">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-dark text-decoration-none font-monospace">
                                            {{ $order->order_code }}
                                        </a>
                                    </td>
                                    <td>
                                        <div>{{ $order->customer_name }}</div>
                                        <div class="text-muted small">{{ $order->customer_phone }}</div>
                                    </td>
                                    <td>{{ $order->items_count }}</td>
                                    <td class="sh-price">{{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫</td>
                                    <td><x-status-badge :status="$order->payment_status" class="text-nowrap" /></td>
                                    <td><x-status-badge :status="$order->order_status" class="text-nowrap" /></td>
                                    <td class="text-muted small text-nowrap">{{ $order->created_at->format('d/m/Y H:i') }}</td>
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

    {{-- Modal xem toàn bộ biến thể cảnh báo tồn kho (≤ 3 đôi) --}}
    <div class="modal fade" id="allLowStockModal" tabindex="-1" aria-labelledby="allLowStockModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom">
                    <div>
                        <h2 class="modal-title h6 fw-bold mb-0" id="allLowStockModalLabel">
                            Toàn bộ biến thể cảnh báo tồn kho (≤ 3 đôi)
                        </h2>
                        <div class="text-muted small">
                            Tổng cộng {{ $allLowStockVariants->count() }} biến thể cần theo dõi hoặc nhập thêm hàng.
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table admin-table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 44px;">#</th>
                                    <th>Giày / Màu &amp; Mã kho</th>
                                    <th class="text-nowrap">Size</th>
                                    <th class="text-end text-nowrap">Tồn kho</th>
                                    <th class="text-end text-nowrap">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($allLowStockVariants as $variant)
                                    <tr>
                                        <td class="text-muted small">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="fw-medium small text-dark">{{ $variant->sneaker->name ?? '-' }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                {{ $variant->color->name ?? '-' }} · <span class="font-monospace">{{ $variant->sku }}</span>
                                            </div>
                                        </td>
                                        <td class="small text-nowrap">EU {{ $variant->size->eu_size ?? '-' }}</td>
                                        <td class="text-end">
                                            @if($variant->stock === 0)
                                                <span class="sh-badge sh-badge-danger text-nowrap">Hết (0)</span>
                                            @else
                                                <span class="sh-badge sh-badge-warning text-nowrap">Còn {{ $variant->stock }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($variant->sneaker)
                                                <a href="{{ route('admin.sneakers.edit', $variant->sneaker) }}"
                                                   class="btn btn-sm btn-sh-outline py-1 px-2 text-nowrap">
                                                    <i class="bi bi-pencil me-1"></i> Cập nhật kho
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Tồn kho ổn định.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-sh-outline" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('revenue14DaysChart');
        const fallback = document.getElementById('revenue-chart-fallback');
        const chartWrap = document.getElementById('revenue-chart-wrap');

        if (!canvas) return;

        if (typeof Chart === 'undefined') {
            if (chartWrap) chartWrap.classList.add('d-none');
            if (fallback) fallback.classList.remove('d-none');
            return;
        }

        const labels = @json($revenueChartLabels);
        const revenues = @json($revenueChartData);
        const orderCounts = @json($revenueChartOrders);

        const formatVnd = (val) => new Intl.NumberFormat('vi-VN').format(val) + ' ₫';

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Doanh thu',
                        data: revenues,
                        backgroundColor: '#111827',
                        hoverBackgroundColor: '#374151',
                        borderRadius: 6,
                        maxBarThickness: 32,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: '#111827',
                        titleColor: '#f9fafb',
                        bodyColor: '#e5e7eb',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            title: (items) => items.length ? 'Ngày ' + items[0].label : '',
                            label: (ctx) => {
                                const idx = ctx.dataIndex;
                                const orders = orderCounts[idx] ?? 0;
                                return [
                                    'Doanh thu: ' + formatVnd(ctx.parsed.y || 0),
                                    'Số đơn hợp lệ: ' + orders + ' đơn',
                                ];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 11,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        border: {
                            display: false,
                        },
                        grid: {
                            color: '#f1f5f9',
                        },
                        ticks: {
                            color: '#6b7280',
                            font: {
                                size: 11,
                            },
                            callback: (value) => {
                                const num = Number(value);
                                if (num >= 1000000) {
                                    return (num / 1000000).toFixed(num % 1000000 === 0 ? 0 : 1) + ' tr';
                                }
                                if (num >= 1000) {
                                    return Math.round(num / 1000) + 'k';
                                }
                                return num;
                            },
                        },
                    },
                },
            },
        });
    });
</script>
@endpush
