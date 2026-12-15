@php
    /** @var \App\Models\Coupon|null $coupon */
    $coupon = $coupon ?? null;
    $discountType = old('discount_type', $coupon?->discount_type ?? 'percent');
    $isActive = (bool) old('is_active', $coupon ? $coupon->is_active : true);
    $startsAtValue = old('starts_at', $coupon?->starts_at?->format('Y-m-d\TH:i') ?? '');
    $expiresAtValue = old('expires_at', $coupon?->expires_at?->format('Y-m-d\TH:i') ?? '');
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6">
        <x-input
            name="code"
            label="Mã giảm giá"
            :value="$coupon?->code ?? ''"
            :required="true"
            placeholder="Nhập mã giảm giá (chữ in hoa, không dấu)"
            help="Tự động chuyển sang chữ in hoa; chỉ gồm chữ cái không dấu, số, - hoặc _."
            maxlength="50"
            class="text-uppercase"
        />
    </div>

    <div class="col-12 col-md-6">
        <label for="discount_type" class="form-label fw-medium small text-dark mb-1">
            Loại giảm giá <span class="text-danger">*</span>
        </label>
        <select id="discount_type"
                name="discount_type"
                class="form-select @error('discount_type') is-invalid @enderror"
                required>
            <option value="percent" @selected($discountType === 'percent')>Giảm theo phần trăm (%)</option>
            <option value="fixed" @selected($discountType === 'fixed')>Giảm số tiền cố định (₫)</option>
        </select>
        @error('discount_type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="discount_value" class="form-label fw-medium small text-dark mb-1">
            Giá trị giảm <span class="text-danger">*</span>
        </label>
        <div class="input-group">
            <input id="discount_value"
                   type="number"
                   name="discount_value"
                   value="{{ old('discount_value', $coupon ? (int) $coupon->discount_value : '') }}"
                   min="1"
                   max="{{ $discountType === 'percent' ? 100 : 999999999 }}"
                   class="form-control @error('discount_value') is-invalid @enderror"
                   placeholder="{{ $discountType === 'percent' ? 'Nhập phần trăm giảm (1–100)' : 'Nhập số tiền giảm (₫)' }}"
                   required>
            <span id="discount-value-unit" class="input-group-text bg-light fw-semibold">
                {{ $discountType === 'percent' ? '%' : '₫' }}
            </span>
        </div>
        <div id="discount-value-help" class="form-text">
            {{ $discountType === 'percent' ? 'Nhập từ 1 đến 100 (%).' : 'Nhập số tiền giảm trực tiếp theo VNĐ.' }}
        </div>
        @error('discount_value')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="max_discount_amount" class="form-label fw-medium small text-dark mb-1">
            Mức giảm tối đa (trần)
        </label>
        <div class="input-group">
            <input id="max_discount_amount"
                   type="number"
                   name="max_discount_amount"
                   value="{{ old('max_discount_amount', $coupon && $coupon->max_discount_amount !== null ? (int) $coupon->max_discount_amount : '') }}"
                   min="1"
                   class="form-control @error('max_discount_amount') is-invalid @enderror"
                   placeholder="Để trống = không giới hạn"
                   @disabled($discountType === 'fixed')>
            <span class="input-group-text bg-light">₫</span>
        </div>
        <div id="max-discount-help" class="form-text">
            {{ $discountType === 'fixed' ? 'Chỉ áp dụng cho mã giảm theo phần trăm (%).' : 'Áp trần số tiền giảm tối đa với mã phần trăm.' }}
        </div>
        @error('max_discount_amount')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="min_order_amount" class="form-label fw-medium small text-dark mb-1">
            Giá trị đơn tối thiểu <span class="text-danger">*</span>
        </label>
        <div class="input-group">
            <input id="min_order_amount"
                   type="number"
                   name="min_order_amount"
                   value="{{ old('min_order_amount', $coupon ? (int) $coupon->min_order_amount : 0) }}"
                   min="0"
                   class="form-control @error('min_order_amount') is-invalid @enderror"
                   required>
            <span class="input-group-text bg-light">₫</span>
        </div>
        <div class="form-text">Nhập 0 nếu áp dụng cho mọi giá trị đơn hàng.</div>
        @error('min_order_amount')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-4">
        <x-input
            name="usage_limit"
            label="Giới hạn tổng lượt dùng"
            type="number"
            :value="$coupon?->usage_limit ?? ''"
            min="{{ max(1, (int) ($coupon?->used_count ?? 0)) }}"
            placeholder="Để trống = không giới hạn"
            help="{{ $coupon ? 'Hiện đã sử dụng ' . $coupon->used_count . ' lượt.' : 'Tổng số lần toàn bộ khách được áp mã này.' }}"
        />
    </div>

    <div class="col-12 col-md-4">
        <div class="mb-3">
            <label for="starts_at" class="form-label fw-medium small text-dark mb-1">Thời gian bắt đầu</label>
            <input id="starts_at"
                   type="datetime-local"
                   name="starts_at"
                   value="{{ $startsAtValue }}"
                   class="form-control @error('starts_at') is-invalid @enderror">
            <div class="form-text">Để trống để áp dụng ngay lập tức.</div>
            @error('starts_at')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="mb-3">
            <label for="expires_at" class="form-label fw-medium small text-dark mb-1">Thời gian hết hạn</label>
            <input id="expires_at"
                   type="datetime-local"
                   name="expires_at"
                   value="{{ $expiresAtValue }}"
                   class="form-control @error('expires_at') is-invalid @enderror">
            <div class="form-text">Để trống nếu mã không có ngày kết thúc.</div>
            @error('expires_at')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-12">
        <div class="p-3 rounded-3 border bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div class="fw-medium small text-dark">Kích hoạt mã giảm giá</div>
                <div class="text-muted" style="font-size: 0.8rem;">Tắt tùy chọn này nếu muốn tạm ngưng không cho khách áp mã ở giỏ hàng.</div>
            </div>
            <div class="form-check form-switch mb-0">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input"
                       type="checkbox"
                       role="switch"
                       id="is_active"
                       name="is_active"
                       value="1"
                       @checked($isActive)>
                <label class="form-check-label small fw-medium" for="is_active">Đang kích hoạt</label>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const codeInput = document.getElementById('code');
        const typeSelect = document.getElementById('discount_type');
        const valueInput = document.getElementById('discount_value');
        const valueUnit = document.getElementById('discount-value-unit');
        const valueHelp = document.getElementById('discount-value-help');
        const maxDiscountInput = document.getElementById('max_discount_amount');
        const maxDiscountHelp = document.getElementById('max-discount-help');

        if (codeInput) {
            codeInput.addEventListener('input', () => {
                const start = codeInput.selectionStart;
                const end = codeInput.selectionEnd;
                codeInput.value = codeInput.value.toUpperCase();
                if (start !== null && end !== null) {
                    codeInput.setSelectionRange(start, end);
                }
            });
        }

        function syncDiscountTypeUI() {
            if (!typeSelect) return;
            const isPercent = typeSelect.value === 'percent';

            if (valueUnit) valueUnit.textContent = isPercent ? '%' : '₫';
            if (valueInput) {
                valueInput.max = isPercent ? '100' : '999999999';
                valueInput.placeholder = isPercent ? 'Nhập phần trăm giảm (1–100)' : 'Nhập số tiền giảm (₫)';
            }
            if (valueHelp) {
                valueHelp.textContent = isPercent
                    ? 'Nhập từ 1 đến 100 (%).'
                    : 'Nhập số tiền giảm trực tiếp theo VNĐ.';
            }
            if (maxDiscountInput) {
                maxDiscountInput.disabled = !isPercent;
                if (!isPercent) {
                    maxDiscountInput.value = '';
                }
            }
            if (maxDiscountHelp) {
                maxDiscountHelp.textContent = isPercent
                    ? 'Áp trần số tiền giảm tối đa với mã phần trăm.'
                    : 'Chỉ áp dụng cho mã giảm theo phần trăm (%).';
            }
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', syncDiscountTypeUI);
            syncDiscountTypeUI();
        }
    });
</script>
@endpush
