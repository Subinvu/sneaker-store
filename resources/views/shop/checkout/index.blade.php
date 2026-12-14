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
                                <x-input name="customer_phone" label="Số điện thoại" :value="$user->phone" placeholder="VD: 0912345678" required />
                            </div>
                            <div class="col-12">
                                <x-input name="customer_email" type="email" label="Email nhận xác nhận đơn" :value="$user->email" />
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border rounded-4 p-4 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h2 class="h6 fw-bold mb-0">2. Địa chỉ giao hàng (API Hành chính Việt Nam)</h2>
                                <div class="text-muted small" id="locationApiStatus">Đang tải danh sách Tỉnh / Thành phố...</div>
                            </div>
                            <button type="button" id="toggleManualAddressBtn" class="btn btn-sm btn-sh-outline py-1 px-2">
                                Nhập tay địa chỉ
                            </button>
                        </div>

                        {{-- Chế độ chọn qua API Provinces --}}
                        <div id="apiAddressWrap" class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="provinceSelect" class="form-label fw-medium small mb-1">Tỉnh / Thành phố <span class="text-danger">*</span></label>
                                <select id="provinceSelect" class="form-select @error('province') is-invalid @enderror">
                                    <option value="">-- Chọn Tỉnh/TP --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="districtSelect" class="form-label fw-medium small mb-1">Quận / Huyện <span class="text-danger">*</span></label>
                                <select id="districtSelect" class="form-select @error('district') is-invalid @enderror" disabled>
                                    <option value="">-- Chọn Quận/Huyện --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="wardSelect" class="form-label fw-medium small mb-1">Phường / Xã <span class="text-danger">*</span></label>
                                <select id="wardSelect" class="form-select @error('ward') is-invalid @enderror" disabled>
                                    <option value="">-- Chọn Phường/Xã --</option>
                                </select>
                            </div>
                        </div>

                        {{-- Chế độ nhập tay dự phòng (tự bật khi API mất mạng / lỗi) --}}
                        <div id="manualAddressWrap" class="row g-3 mb-3 d-none">
                            <div class="col-md-4">
                                <label for="provinceInput" class="form-label fw-medium small mb-1">Tỉnh / Thành phố <span class="text-danger">*</span></label>
                                <input id="provinceInput" type="text" name="province" value="{{ old('province') }}"
                                       class="form-control @error('province') is-invalid @enderror" placeholder="VD: TP. Hồ Chí Minh">
                                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="districtInput" class="form-label fw-medium small mb-1">Quận / Huyện <span class="text-danger">*</span></label>
                                <input id="districtInput" type="text" name="district" value="{{ old('district') }}"
                                       class="form-control @error('district') is-invalid @enderror" placeholder="VD: Quận Tân Phú">
                                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="wardInput" class="form-label fw-medium small mb-1">Phường / Xã <span class="text-danger">*</span></label>
                                <input id="wardInput" type="text" name="ward" value="{{ old('ward') }}"
                                       class="form-control @error('ward') is-invalid @enderror" placeholder="VD: Phường Tây Thạnh">
                                @error('ward')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <x-input name="address_detail" label="Số nhà, tên đường cụ thể" :value="$user->address" placeholder="VD: 140 Lê Trọng Tấn" required />

                        <div class="mb-0">
                            <label for="note" class="form-label fw-medium small mb-1">Ghi chú cho đơn hàng (tùy chọn)</label>
                            <textarea id="note" name="note" rows="2" class="form-control @error('note') is-invalid @enderror"
                                      placeholder="VD: Giao giờ hành chính, gọi trước 15 phút...">{{ old('note') }}</textarea>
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
                            Tồn kho được khóa và kiểm tra an toàn trong giao dịch CSDL.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    const apiWrap = document.getElementById('apiAddressWrap');
    const manualWrap = document.getElementById('manualAddressWrap');
    const toggleBtn = document.getElementById('toggleManualAddressBtn');
    const statusText = document.getElementById('locationApiStatus');

    const provinceSelect = document.getElementById('provinceSelect');
    const districtSelect = document.getElementById('districtSelect');
    const wardSelect = document.getElementById('wardSelect');

    const provinceInput = document.getElementById('provinceInput');
    const districtInput = document.getElementById('districtInput');
    const wardInput = document.getElementById('wardInput');

    let manualMode = false;

    function setManualMode(enabled, reasonText = null) {
        manualMode = enabled;
        apiWrap.classList.toggle('d-none', enabled);
        manualWrap.classList.toggle('d-none', !enabled);
        toggleBtn.textContent = enabled ? 'Chọn từ danh sách API' : 'Nhập tay địa chỉ';
        if (reasonText) {
            statusText.textContent = reasonText;
        }
    }

    toggleBtn?.addEventListener('click', () => {
        setManualMode(!manualMode, !manualMode ? 'Đang dùng chế độ nhập địa chỉ thủ công.' : 'Chọn địa chỉ từ API Hành chính Việt Nam.');
    });

    async function loadProvinces() {
        try {
            const res = await fetch("{{ route('api.locations.provinces') }}", { headers: { 'Accept': 'application/json' } });
            const list = await res.json();
            if (!Array.isArray(list) || list.length === 0) {
                throw new Error('Empty location list');
            }
            provinceSelect.innerHTML = '<option value="">-- Chọn Tỉnh/TP --</option>';
            list.forEach((p) => {
                const opt = document.createElement('option');
                opt.value = p.code;
                opt.textContent = p.name;
                opt.dataset.name = p.name;
                if (provinceInput.value && provinceInput.value === p.name) {
                    opt.selected = true;
                }
                provinceSelect.appendChild(opt);
            });
            statusText.textContent = `Đã nạp ${list.length} Tỉnh / Thành phố (có Cache).`;
            if (provinceSelect.value) {
                await loadDistricts(provinceSelect.value);
            }
        } catch {
            setManualMode(true, 'Không kết nối được API địa chỉ — đã tự chuyển sang ô nhập tay dự phòng.');
        }
    }

    async function loadDistricts(provinceCode) {
        districtSelect.disabled = true;
        wardSelect.disabled = true;
        districtSelect.innerHTML = '<option value="">Đang tải...</option>';
        wardSelect.innerHTML = '<option value="">-- Chọn Phường/Xã --</option>';

        try {
            const res = await fetch(`/api/locations/districts/${provinceCode}`, { headers: { 'Accept': 'application/json' } });
            const list = await res.json();
            if (!Array.isArray(list) || list.length === 0) {
                throw new Error('Empty districts');
            }
            districtSelect.innerHTML = '<option value="">-- Chọn Quận/Huyện --</option>';
            list.forEach((d) => {
                const opt = document.createElement('option');
                opt.value = d.code;
                opt.textContent = d.name;
                opt.dataset.name = d.name;
                districtSelect.appendChild(opt);
            });
            districtSelect.disabled = false;
        } catch {
            setManualMode(true, 'Không tải được Quận/Huyện từ API — vui lòng nhập tay.');
        }
    }

    async function loadWards(districtCode) {
        wardSelect.disabled = true;
        wardSelect.innerHTML = '<option value="">Đang tải...</option>';

        try {
            const res = await fetch(`/api/locations/wards/${districtCode}`, { headers: { 'Accept': 'application/json' } });
            const list = await res.json();
            if (!Array.isArray(list) || list.length === 0) {
                throw new Error('Empty wards');
            }
            wardSelect.innerHTML = '<option value="">-- Chọn Phường/Xã --</option>';
            list.forEach((w) => {
                const opt = document.createElement('option');
                opt.value = w.code;
                opt.textContent = w.name;
                opt.dataset.name = w.name;
                wardSelect.appendChild(opt);
            });
            wardSelect.disabled = false;
        } catch {
            setManualMode(true, 'Không tải được Phường/Xã từ API — vui lòng nhập tay.');
        }
    }

    provinceSelect?.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        provinceInput.value = selected?.dataset?.name || '';
        districtInput.value = '';
        wardInput.value = '';
        if (this.value) {
            loadDistricts(this.value);
        } else {
            districtSelect.disabled = true;
            wardSelect.disabled = true;
        }
    });

    districtSelect?.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        districtInput.value = selected?.dataset?.name || '';
        wardInput.value = '';
        if (this.value) {
            loadWards(this.value);
        } else {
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
