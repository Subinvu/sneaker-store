@extends('admin.layouts.main')

@section('title', 'Chi tiết đơn ' . $order->order_code . ' — SneakerHub Admin')
@section('page_title', 'Chi tiết đơn hàng')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.orders.index') }}" class="text-decoration-none text-muted">Đơn hàng</a>
    </li>
    <li class="breadcrumb-item active">{{ $order->order_code }}</li>
@endsection

@section('content')
    @php
        $statusLabels = [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping'  => 'Đang giao hàng',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        $steps = [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping'  => 'Đang giao',
            'completed' => 'Hoàn thành',
        ];
        $stepOrder = ['pending' => 0, 'confirmed' => 1, 'shipping' => 2, 'completed' => 3];
        $currentStepIndex = $stepOrder[$order->order_status] ?? -1;
        $isCancelled = $order->order_status === 'cancelled';
        $isCompleted = $order->order_status === 'completed';
    @endphp

    {{-- Header đơn hàng --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold mb-0" style="font-variant-numeric: tabular-nums;">{{ $order->order_code }}</h1>
                <x-status-badge :status="$order->order_status" />
                <x-status-badge :status="$order->payment_status" />
            </div>
            <p class="text-muted small mb-0">
                Đặt lúc {{ $order->created_at->format('H:i \n\g\à\y d/m/Y') }}
                @if($order->user)
                    <span class="mx-1">·</span>Tài khoản: <strong class="text-dark">{{ $order->user->name }}</strong> ({{ $order->user->email }})
                @endif
            </p>
        </div>

        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    {{-- Tiến trình xử lý đơn hàng --}}
    <div class="admin-card p-3 p-md-4 mb-4">
        @if($isCancelled)
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 40px; height: 40px;">
                    <i class="bi bi-x-circle fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold text-danger">Đơn hàng đã bị hủy</div>
                    <div class="small text-muted mt-1">
                        Lý do: {{ $order->cancelled_reason ?: 'Không ghi nhận lý do cụ thể.' }}
                    </div>
                </div>
            </div>
        @else
            <div class="row g-2 text-center">
                @php
                    $stepTimestamps = [
                        'pending'   => $order->created_at,
                        'confirmed' => $order->confirmed_at,
                        'shipping'  => $order->shipped_at,
                        'completed' => $order->completed_at,
                    ];
                @endphp
                @foreach($steps as $key => $label)
                    @php
                        $idx = $stepOrder[$key];
                        $done = $idx <= $currentStepIndex;
                        $active = $idx === $currentStepIndex;
                        $ts = $stepTimestamps[$key] ?? null;
                    @endphp
                    <div class="col-6 col-md-3">
                        <div class="p-2 rounded border h-100 {{ $active ? 'border-dark bg-dark text-white' : ($done ? 'border-dark-subtle bg-light text-dark' : 'border-light bg-white text-muted') }}">
                            <div class="small fw-semibold">
                                @if($done)
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                @else
                                    <i class="bi bi-circle me-1"></i>
                                @endif
                                {{ $label }}
                            </div>
                            <div class="mt-1 {{ $active ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.72rem;">
                                {{ $ts ? $ts->format('d/m/Y H:i') : '—' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if($order->is_overdue_shipping)
        <div class="alert alert-warning border-0 rounded-4 shadow-sm d-flex align-items-start gap-3 mb-4 small">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger flex-shrink-0 mt-1"></i>
            <div>
                <div class="fw-semibold text-dark">Đơn giao quá hạn — Cần kiểm tra với đơn vị vận chuyển</div>
                <div class="text-muted mt-1">
                    Đơn hàng đã bàn giao cho <strong>{{ $order->shipping_carrier_label ?? 'đơn vị vận chuyển' }}</strong>
                    hơn <strong>{{ $order->shipping_days_elapsed }} ngày</strong> nhưng chưa có xác nhận giao thành công.
                    @if($order->tracking_code)
                        Vui lòng tra cứu mã vận đơn <strong class="font-monospace text-dark">{{ $order->tracking_code }}</strong> để xử lý kịp thời.
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4">
        {{-- Cột trái: Danh sách sản phẩm snapshot + Thông tin giao hàng --}}
        <div class="col-12 col-lg-8 d-flex flex-column gap-4">
            {{-- Bảng sản phẩm trong đơn --}}
            <div class="admin-card overflow-hidden">
                <div class="px-3 px-md-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-semibold mb-0">Sản phẩm đã đặt ({{ $order->items->sum('quantity') }} đôi)</h2>
                    <span class="small text-muted">Thông tin &amp; đơn giá tại thời điểm đặt hàng</span>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="{{ $item->thumb_url }}"
                                                 alt="{{ $item->sneaker_name_snapshot }}"
                                                 class="rounded border flex-shrink-0"
                                                 style="width: 56px; height: 56px; object-fit: cover; background: #f5f5f5;">
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $item->sneaker_name_snapshot }}</div>
                                                <div class="small text-muted">
                                                    Màu: {{ $item->color_snapshot }} · Size EU {{ $item->size_snapshot }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                    SKU: {{ $item->sku_snapshot }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap sh-price">
                                        {{ number_format((int) $item->unit_price, 0, ',', '.') }} ₫
                                    </td>
                                    <td class="text-center fw-medium">
                                        {{ $item->quantity }}
                                    </td>
                                    <td class="text-end text-nowrap fw-semibold sh-price">
                                        {{ number_format((int) $item->line_total, 0, ',', '.') }} ₫
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tổng kết tài chính --}}
                <div class="p-3 p-md-4 border-top bg-light bg-opacity-50">
                    <div class="row justify-content-end">
                        <div class="col-12 col-md-7 col-xl-6">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Tạm tính</span>
                                <span class="sh-price fw-medium">{{ number_format((int) $order->subtotal, 0, ',', '.') }} ₫</span>
                            </div>

                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">
                                    Giảm giá
                                    @if($order->coupon_code_snapshot)
                                        <span class="badge text-bg-dark ms-1">{{ $order->coupon_code_snapshot }}</span>
                                    @endif
                                </span>
                                <span class="sh-price {{ (int) $order->discount_amount > 0 ? 'text-success fw-medium' : 'text-muted' }}">
                                    -{{ number_format((int) $order->discount_amount, 0, ',', '.') }} ₫
                                </span>
                            </div>

                            <div class="d-flex justify-content-between small mb-3">
                                <span class="text-muted">Phí vận chuyển</span>
                                <span class="sh-price fw-medium">
                                    @if((int) $order->shipping_fee === 0)
                                        <span class="text-success">Miễn phí</span>
                                    @else
                                        {{ number_format((int) $order->shipping_fee, 0, ',', '.') }} ₫
                                    @endif
                                </span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <span class="fw-semibold text-dark">Tổng thanh toán</span>
                                <span class="fs-5 fw-bold text-dark sh-price">
                                    {{ number_format((int) $order->total_amount, 0, ',', '.') }} ₫
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Thông tin người nhận & giao hàng --}}
            <div class="admin-card p-3 p-md-4">
                <h2 class="h6 fw-semibold mb-3">Thông tin nhận hàng & Thanh toán</h2>

                <div class="row g-3 small">
                    <div class="col-12 col-md-6">
                        <div class="text-muted mb-1">Người nhận</div>
                        <div class="fw-semibold text-dark">{{ $order->customer_name }}</div>
                        <div class="text-muted mt-1">{{ $order->customer_phone }}</div>
                        @if($order->customer_email)
                            <div class="text-muted">{{ $order->customer_email }}</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted mb-1">Địa chỉ giao hàng</div>
                        <div class="text-dark">{{ $order->full_address }}</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted mb-1">Phương thức thanh toán</div>
                        <div class="fw-medium text-dark">
                            <i class="bi bi-cash-stack me-1"></i> Thanh toán khi nhận hàng (COD)
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="text-muted mb-1">Đơn vị vận chuyển &amp; Mã vận đơn</div>
                        <div class="fw-medium text-dark">
                            @if($order->shipping_carrier_label)
                                <div>{{ $order->shipping_carrier_label }}</div>
                            @endif
                            <div class="{{ $order->tracking_code ? 'font-monospace' : 'text-muted fw-normal' }}">
                                {{ $order->tracking_code ?: 'Tự động cấp khi bàn giao vận chuyển' }}
                            </div>
                        </div>
                    </div>

                    @if($order->completion_source_label)
                        <div class="col-12">
                            <div class="text-muted mb-1">Căn cứ hoàn thành</div>
                            <div class="fw-medium text-dark">
                                <i class="bi bi-patch-check me-1 text-success"></i>{{ $order->completion_source_label }}
                                @if($order->completed_at)
                                    <span class="text-muted fw-normal">({{ $order->completed_at->format('d/m/Y H:i') }})</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($order->note)
                        <div class="col-12">
                            <div class="text-muted mb-1">Ghi chú từ khách hàng</div>
                            <div class="p-2 px-3 rounded bg-light border text-dark">
                                {{ $order->note }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Cột phải: Form cập nhật trạng thái đơn hàng --}}
        <div class="col-12 col-lg-4">
            <div class="admin-card p-3 p-md-4">
                <h2 class="h6 fw-semibold mb-3">Xử lý đơn hàng</h2>

                @if($isCancelled)
                    <div class="alert alert-secondary small mb-0">
                        <i class="bi bi-lock me-1"></i>
                        Đơn hàng đã ở trạng thái <strong>Đã hủy</strong>. Tồn kho đã được hoàn lại và không thể thay đổi trạng thái tiếp theo.
                    </div>
                @elseif($isCompleted && $order->payment_status === 'paid')
                    <div class="alert alert-light border small mb-0">
                        <div class="fw-semibold text-dark mb-1">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> Đơn hàng đã hoàn thành
                        </div>
                        <div class="text-muted">
                            @if($order->completion_source_label)
                                <div>{{ $order->completion_source_label }}</div>
                            @endif
                            @if($order->completed_at)
                                <div class="mt-1">Hoàn tất lúc {{ $order->completed_at->format('H:i \n\g\à\y d/m/Y') }}</div>
                            @endif
                        </div>
                    </div>
                @else
                    <form action="{{ route('admin.orders.update', $order) }}"
                          method="POST"
                          id="adminOrderUpdateForm">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="order_status" class="form-label fw-medium small text-dark mb-1">
                                Trạng thái đơn hàng <span class="text-danger">*</span>
                            </label>
                            <select id="order_status"
                                    name="order_status"
                                    class="form-select @error('order_status') is-invalid @enderror"
                                    required>
                                @foreach($allowedStatuses as $st)
                                    <option value="{{ $st }}" @selected(old('order_status', $order->order_status) === $st)>
                                        {{ $statusLabels[$st] ?? $st }}
                                    </option>
                                @endforeach
                            </select>
                            @error('order_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="payment_status" class="form-label fw-medium small text-dark mb-1">
                                Trạng thái thanh toán <span class="text-danger">*</span>
                            </label>
                            <select id="payment_status"
                                    name="payment_status"
                                    class="form-select @error('payment_status') is-invalid @enderror"
                                    required>
                                @if(!($isCompleted && $order->payment_status === 'paid'))
                                    <option value="unpaid" @selected(old('payment_status', $order->payment_status) === 'unpaid')>Chưa thanh toán</option>
                                @endif
                                <option value="paid" @selected(old('payment_status', $order->payment_status) === 'paid')>Đã thanh toán</option>
                            </select>
                            @error('payment_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @php
                            $selectedStatus = old('order_status', $order->order_status);
                            $showCarrierBox = $selectedStatus === 'shipping' || $order->shipping_carrier !== null;
                            $showReconcileBox = $selectedStatus === 'completed' && ! $isCompleted;
                        @endphp

                        {{-- Khối chọn Đơn vị vận chuyển & Mã vận đơn tự sinh --}}
                        <div class="mb-3 {{ $showCarrierBox ? '' : 'd-none' }}" id="shippingCarrierBox">
                            <label for="shipping_carrier" class="form-label fw-medium small text-dark mb-1">
                                Đơn vị vận chuyển <span class="text-danger" id="carrierRequiredStar">*</span>
                            </label>
                            @if($order->tracking_code)
                                <input type="text"
                                       class="form-control bg-light text-dark mb-2"
                                       value="{{ $order->shipping_carrier_label ?? $order->shipping_carrier }}"
                                       readonly
                                       disabled>
                                <input type="hidden" name="shipping_carrier" value="{{ $order->shipping_carrier }}">
                            @else
                                <select id="shipping_carrier"
                                        name="shipping_carrier"
                                        class="form-select @error('shipping_carrier') is-invalid @enderror">
                                    <option value="">-- Chọn đơn vị vận chuyển --</option>
                                    @foreach($shippingCarriers as $carrierKey => $carrierCfg)
                                        <option value="{{ $carrierKey }}" @selected(old('shipping_carrier', $order->shipping_carrier) === $carrierKey)>
                                            {{ $carrierCfg['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('shipping_carrier')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif

                            <div class="mt-2">
                                <label class="form-label fw-medium small text-dark mb-1">Mã vận đơn</label>
                                <input type="text"
                                       class="form-control bg-light font-monospace text-muted"
                                       value="{{ $order->tracking_code ?: 'Hệ thống tự động cấp theo hãng khi lưu' }}"
                                       readonly
                                       disabled>
                            </div>
                        </div>

                        {{-- Khối xác nhận đối soát giao hàng & COD khi chốt Hoàn thành --}}
                        <div class="mb-3 p-3 rounded-3 bg-light border {{ $showReconcileBox ? '' : 'd-none' }}" id="codReconciledBox">
                            <div class="form-check mb-0">
                                <input class="form-check-input @error('cod_reconciled') is-invalid @enderror"
                                       type="checkbox"
                                       id="cod_reconciled"
                                       name="cod_reconciled"
                                       value="1"
                                       @checked(old('cod_reconciled'))>
                                <label class="form-check-label small fw-medium text-dark" for="cod_reconciled">
                                    Xác nhận đơn vị vận chuyển đã giao hàng thành công và đã đối soát thu đủ tiền COD.
                                </label>
                                @error('cod_reconciled')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3 {{ $selectedStatus === 'cancelled' ? '' : 'd-none' }}"
                             id="cancelledReasonBox">
                            <label for="cancelled_reason" class="form-label fw-medium small text-dark mb-1">
                                Lý do hủy đơn
                            </label>
                            <textarea id="cancelled_reason"
                                      name="cancelled_reason"
                                      rows="3"
                                      maxlength="255"
                                      class="form-control @error('cancelled_reason') is-invalid @enderror"
                                      placeholder="Nhập lý do hủy đơn hàng...">{{ old('cancelled_reason', $order->cancelled_reason) }}</textarea>
                            @error('cancelled_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-sh-primary w-100">
                            <i class="bi bi-check2-circle me-1"></i> Cập nhật đơn hàng
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const statusSelect = document.getElementById('order_status');
        const carrierBox = document.getElementById('shippingCarrierBox');
        const carrierSelect = document.getElementById('shipping_carrier');
        const reconcileBox = document.getElementById('codReconciledBox');
        const reconcileInput = document.getElementById('cod_reconciled');
        const reasonBox = document.getElementById('cancelledReasonBox');
        const form = document.getElementById('adminOrderUpdateForm');
        const hasExistingCarrier = @json($order->shipping_carrier !== null);
        const alreadyCompleted = @json($isCompleted);

        if (!statusSelect || !form) return;

        const syncStatusDependentBoxes = () => {
            const val = statusSelect.value;

            if (carrierBox) {
                const needCarrier = val === 'shipping';
                carrierBox.classList.toggle('d-none', !needCarrier && !hasExistingCarrier);
                if (carrierSelect) {
                    carrierSelect.required = needCarrier;
                }
            }

            if (reconcileBox) {
                const needReconcile = val === 'completed' && !alreadyCompleted;
                reconcileBox.classList.toggle('d-none', !needReconcile);
                if (reconcileInput) {
                    reconcileInput.required = needReconcile;
                }
            }

            if (reasonBox) {
                reasonBox.classList.toggle('d-none', val !== 'cancelled');
            }
        };

        statusSelect.addEventListener('change', syncStatusDependentBoxes);
        syncStatusDependentBoxes();

        form.addEventListener('submit', (event) => {
            if (statusSelect.value === 'cancelled') {
                const ok = confirm('Xác nhận hủy đơn hàng {{ $order->order_code }}? Tồn kho sẽ được hoàn lại tự động và không thể khôi phục trạng thái.');
                if (!ok) {
                    event.preventDefault();
                }
            }
        });
    });
</script>
@endpush
