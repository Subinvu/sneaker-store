@extends('shop.layouts.app')

@section('title', 'Thanh toán đơn hàng — SneakerHub')

@section('content')
    <section class="container py-4 py-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <div class="sh-eyebrow">Checkout</div>
                <h1 class="h4 fw-bold mb-0">Thông tin giao hàng &amp; Thanh toán</h1>
            </div>
            <a href="{{ route('shop.cart.index') }}" class="small text-dark text-decoration-underline">
                <i class="bi bi-arrow-left me-1"></i> Quay lại giỏ hàng
            </a>
        </div>

        <form method="POST" action="{{ route('shop.checkout.store') }}" id="checkoutForm">
            @csrf

            <div class="row g-4">
                {{-- Cột trái: Thông tin nhận hàng + API Hành chính VN + Thanh toán --}}
                <div class="col-lg-7">
                    <div class="bg-white border rounded-4 p-4 mb-4">
                        <h2 class="h6 fw-bold mb-3">1. Thông tin người nhận</h2>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-input name="customer_name" label="Họ và tên người nhận" :value="$user->name" required />
                            </div>
                            <div class="col-md-6">
                                <x-input name="customer_phone" label="Số điện thoại" :value="$user->phone" placeholder="Nhập số điện thoại người nhận" required />
                            </div>
                            <div class="col-12">
                                <x-input name="customer_email" type="email" label="Email nhận xác nhận đơn" :value="$user->email" />
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border rounded-4 p-4 mb-4">
                        <div class="mb-3">
                            <h2 class="h6 fw-bold mb-0">2. Địa chỉ giao hàng</h2>
                            <div class="text-danger small mt-1 d-none" id="locationApiStatus" role="alert"></div>
                        </div>

                        <input type="hidden" id="provinceInput" name="province" value="{{ old('province') }}">
                        <input type="hidden" id="wardInput" name="ward" value="{{ old('ward') }}">

                        {{-- Chọn địa chỉ 2 cấp chuẩn mới nhất: Tỉnh/Thành phố -> Phường/Xã/Đặc khu --}}
                        <div id="apiAddressWrap" class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="provinceSelect" class="form-label fw-medium small mb-1">
                                    Tỉnh / Thành phố <span class="text-danger">*</span>
                                </label>
                                <select id="provinceSelect" class="form-select @error('province') is-invalid @enderror" required>
                                    <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                </select>
                                @error('province')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="wardSelect" class="form-label fw-medium small mb-1">
                                    Phường / Xã / Đặc khu <span class="text-danger">*</span>
                                </label>
                                <select id="wardSelect" class="form-select @error('ward') is-invalid @enderror" disabled required>
                                    <option value="">-- Chọn Phường / Xã / Đặc khu --</option>
                                </select>
                                @error('ward')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <x-input name="address_detail" label="Số nhà, tên đường cụ thể" placeholder="Nhập số nhà, tên đường, tòa nhà..." required />

                        <div class="mb-0">
                            <label for="note" class="form-label fw-medium small mb-1">Ghi chú cho đơn hàng</label>
                            <textarea id="note" name="note" rows="2" class="form-control @error('note') is-invalid @enderror"
                                      placeholder="Nhập ghi chú giao hàng nếu có...">{{ old('note') }}</textarea>
                            @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="bg-white border rounded-4 p-4">
                        <h2 class="h6 fw-bold mb-3">3. Phương thức thanh toán</h2>

                        <div class="d-flex flex-column gap-2">
                            <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer">
                                <input type="radio" name="payment_method" value="cod" class="form-check-input mt-1"
                                       @checked(old('payment_method', 'cod') === 'cod')>
                                <div>
                                    <div class="fw-semibold small">Thanh toán khi nhận hàng (COD)</div>
                                    <div class="text-muted" style="font-size: 0.8rem;">Kiểm tra giày, đúng mẫu và size rồi mới thanh toán tiền mặt cho shipper.</div>
                                </div>
                            </label>

                            <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer">
                                <input type="radio" name="payment_method" value="bank_transfer" class="form-check-input mt-1"
                                       @checked(old('payment_method') === 'bank_transfer')>
                                <div>
                                    <div class="fw-semibold small">Chuyển khoản ngân hàng qua mã VietQR</div>
                                    <div class="text-muted" style="font-size: 0.8rem;">Hệ thống tự sinh mã QR có sẵn số tiền &amp; nội dung mã đơn ngay sau khi đặt hàng.</div>
                                </div>
                            </label>
                        </div>
                        @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Cột phải: Tóm tắt đơn hàng --}}
                <div class="col-lg-5">
                    <div class="bg-white border rounded-4 p-4 sticky-lg-top" style="top: 84px;">
                        <h2 class="h6 fw-bold mb-3">Đơn hàng của bạn ({{ $summary['cart_count'] }} món)</h2>

                        <div class="d-flex flex-column gap-3 mb-3 pb-3 border-bottom" style="max-height: 320px; overflow-y: auto;">
                            @foreach($summary['items'] as $item)
                                <div class="d-flex gap-3 align-items-center">
                                    <img src="{{ $item['thumb_url'] }}"
                                         alt="{{ $item['name'] }}"
                                         class="rounded-3 bg-light border flex-shrink-0"
                                         style="width: 60px; height: 48px; object-fit: cover;">
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold small text-truncate">{{ $item['name'] }}</div>
                                        <div class="text-muted" style="font-size: 0.76rem;">
                                            {{ $item['color'] }} · EU {{ $item['size'] }} · SL: {{ $item['quantity'] }}
                                        </div>
                                    </div>
                                    <div class="sh-price small text-nowrap">
                                        {{ number_format((int) $item['price'] * (int) $item['quantity'], 0, ',', '.') }} ₫
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex flex-column gap-2 small mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Tạm tính</span>
                                <span class="sh-price">{{ number_format($summary['subtotal'], 0, ',', '.') }} ₫</span>
                            </div>
                            @if($summary['discount'] > 0)
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Mã giảm giá (<code>{{ $summary['coupon_code'] }}</code>)</span>
                                    <span class="sh-price text-success">-{{ number_format($summary['discount'], 0, ',', '.') }} ₫</span>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Phí vận chuyển</span>
                                <span class="sh-price">
                                    {{ $summary['shipping_fee'] === 0 ? 'Miễn phí' : number_format($summary['shipping_fee'], 0, ',', '.') . ' ₫' }}
                                </span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-baseline border-top pt-3 mb-4">
                            <span class="fw-semibold">Tổng thanh toán</span>
                            <span class="h5 fw-bold mb-0 sh-price">{{ number_format($summary['total'], 0, ',', '.') }} ₫</span>
                        </div>

                        <button type="submit" class="btn btn-sh-primary w-100 py-2">
                            <i class="bi bi-lock me-1"></i> Xác nhận đặt hàng
                        </button>
                        <div class="text-center text-muted mt-2" style="font-size: 0.75rem;">
                            Thông tin đơn hàng và thanh toán của bạn luôn được bảo mật.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    const statusText = document.getElementById('locationApiStatus');
    const provinceSelect = document.getElementById('provinceSelect');
    const wardSelect = document.getElementById('wardSelect');
    const provinceInput = document.getElementById('provinceInput');
    const wardInput = document.getElementById('wardInput');

    const initialProvinceName = provinceInput.value || '';
    const initialWardName = wardInput.value || '';

    async function loadProvinces() {
        try {
            const res = await fetch("{{ route('api.locations.provinces') }}", { headers: { 'Accept': 'application/json' } });
            const list = await res.json();
            if (!Array.isArray(list) || list.length === 0) {
                throw new Error('Empty location list');
            }
            provinceSelect.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố --</option>';
            list.forEach((p) => {
                const opt = document.createElement('option');
                opt.value = p.code;
                opt.textContent = p.name;
                opt.dataset.name = p.name;
                if (initialProvinceName && initialProvinceName === p.name) {
                    opt.selected = true;
                }
                provinceSelect.appendChild(opt);
            });
            if (statusText) {
                statusText.textContent = '';
                statusText.classList.add('d-none');
            }
            if (provinceSelect.value) {
                await loadWards(provinceSelect.value, initialWardName);
            }
        } catch {
            if (statusText) {
                statusText.textContent = 'Không thể tải danh sách Tỉnh / Thành phố. Vui lòng tải lại trang.';
                statusText.classList.remove('d-none');
            }
        }
    }

    async function loadWards(provinceCode, preselectName = '') {
        wardSelect.disabled = true;
        wardSelect.innerHTML = '<option value="">Đang tải danh sách Phường / Xã...</option>';

        try {
            const res = await fetch(`/api/locations/wards/${provinceCode}`, { headers: { 'Accept': 'application/json' } });
            const list = await res.json();
            if (!Array.isArray(list) || list.length === 0) {
                throw new Error('Empty wards');
            }
            wardSelect.innerHTML = '<option value="">-- Chọn Phường / Xã / Đặc khu --</option>';
            list.forEach((w) => {
                const opt = document.createElement('option');
                opt.value = w.code;
                opt.textContent = w.name;
                opt.dataset.name = w.name;
                if (preselectName && preselectName === w.name) {
                    opt.selected = true;
                    wardInput.value = w.name;
                }
                wardSelect.appendChild(opt);
            });
            wardSelect.disabled = false;
        } catch {
            wardSelect.innerHTML = '<option value="">Lỗi tải Phường / Xã — vui lòng chọn lại Tỉnh/TP</option>';
        }
    }

    provinceSelect?.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        provinceInput.value = selected?.dataset?.name || '';
        wardInput.value = '';
        if (this.value) {
            loadWards(this.value);
        } else {
            wardSelect.innerHTML = '<option value="">-- Chọn Phường / Xã / Đặc khu --</option>';
            wardSelect.disabled = true;
        }
    });

    wardSelect?.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        wardInput.value = selected?.dataset?.name || '';
    });

    loadProvinces();
</script>
@endpush
