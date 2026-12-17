@extends('shop.layouts.app')

@section('title', 'Giỏ hàng — SneakerHub')

@section('content')
    <section class="container py-4 py-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <div class="sh-eyebrow">Shopping Bag</div>
                <h1 class="h4 fw-bold mb-0">
                    Giỏ hàng của bạn
                    <span class="text-muted fw-normal fs-6">(<span id="cartHeadingCount">{{ $summary['cart_count'] }}</span> sản phẩm)</span>
                </h1>
            </div>
            <a href="{{ Route::has('shop.products.index') ? route('shop.products.index') : route('shop.home') }}" class="small text-dark text-decoration-underline">
                <i class="bi bi-arrow-left me-1"></i> Tiếp tục xem giày
            </a>
        </div>

        <div id="cartAjaxNotice" class="d-none mb-3"></div>

        @if(!empty($summary['coupon_error']))
            <x-alert type="warning" class="mb-3">{{ $summary['coupon_error'] }}</x-alert>
        @endif

        <div id="cartContentWrap" class="row g-4 {{ empty($summary['items']) ? 'd-none' : '' }}">
            {{-- Danh sách sản phẩm trong giỏ --}}
            <div class="col-lg-8">
                <div class="bg-white border rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted text-uppercase" style="font-size: 0.74rem; letter-spacing: 0.05em;">
                                    <th class="ps-3 py-3">Sản phẩm</th>
                                    <th class="py-3 text-end">Đơn giá</th>
                                    <th class="py-3 text-center" style="width: 140px;">Số lượng</th>
                                    <th class="py-3 text-end">Thành tiền</th>
                                    <th class="py-3 pe-3 text-end" style="width: 56px;"></th>
                                </tr>
                            </thead>
                            <tbody id="cartItemsBody">
                                @foreach($summary['items'] as $key => $item)
                                    <tr data-key="{{ $key }}" data-variant-id="{{ $item['variant_id'] }}">
                                        <td class="ps-3 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="{{ $item['thumb_url'] }}"
                                                     alt="{{ $item['name'] }}"
                                                     class="rounded-3 bg-light border flex-shrink-0"
                                                     style="width: 72px; height: 56px; object-fit: cover;">
                                                <div class="min-w-0">
                                                    @if(!empty($item['slug']) && Route::has('shop.products.show'))
                                                        <a href="{{ route('shop.products.show', $item['slug']) }}"
                                                           class="fw-semibold small text-dark text-decoration-none">
                                                            {{ $item['name'] }}
                                                        </a>
                                                    @else
                                                        <div class="fw-semibold small text-dark">{{ $item['name'] }}</div>
                                                    @endif
                                                    <div class="text-muted" style="font-size: 0.78rem;">
                                                        Màu: {{ $item['color'] }} · Size EU {{ $item['size'] }}
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        SKU: {{ $item['sku'] }} · Còn {{ $item['stock'] }} đôi
                                                    </div>
                                                    @if(!empty($item['stock_issue']))
                                                        <div class="text-danger fw-medium mt-1 js-stock-warning" style="font-size: 0.75rem;">
                                                            <i class="bi bi-exclamation-circle me-1"></i>
                                                            @if($item['stock'] <= 0)
                                                                Phiên bản này hiện đã hết hàng, vui lòng xóa khỏi giỏ.
                                                            @else
                                                                Vượt số lượng hiện có (chỉ còn {{ $item['stock'] }} đôi), vui lòng giảm số lượng.
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="text-danger fw-medium mt-1 js-stock-warning d-none" style="font-size: 0.75rem;"></div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end sh-price small text-nowrap">
                                            {{ number_format((int) $item['price'], 0, ',', '.') }} ₫
                                        </td>
                                        <td class="text-center">
                                            <div class="input-group input-group-sm justify-content-center flex-nowrap" style="max-width: 112px; margin: 0 auto;">
                                                <button type="button" class="btn btn-outline-secondary js-qty-dec" aria-label="Giảm">−</button>
                                                <input type="text"
                                                       class="form-control text-center fw-semibold js-qty-val bg-white"
                                                       value="{{ $item['quantity'] }}"
                                                       readonly
                                                       style="max-width: 42px;">
                                                <button type="button" class="btn btn-outline-secondary js-qty-inc" aria-label="Tăng">+</button>
                                            </div>
                                        </td>
                                        <td class="text-end sh-price small text-nowrap js-line-total">
                                            {{ number_format((int) $item['price'] * (int) $item['quantity'], 0, ',', '.') }} ₫
                                        </td>
                                        <td class="pe-3 text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-link text-muted p-1 js-cart-remove"
                                                    data-url="{{ route('shop.cart.remove', $key) }}"
                                                    title="Xóa khỏi giỏ">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Tóm tắt đơn hàng + Mã giảm giá AJAX --}}
            <div class="col-lg-4">
                <div class="bg-white border rounded-4 p-4">
                    <h2 class="h6 fw-bold mb-3">Tóm tắt đơn hàng</h2>

                    {{-- Áp mã giảm giá AJAX --}}
                    <div class="mb-3 pb-3 border-bottom">
                        <label for="couponCodeInput" class="form-label small fw-medium mb-1">Mã giảm giá</label>
                        <div class="input-group input-group-sm">
                            <input type="text"
                                   id="couponCodeInput"
                                   class="form-control text-uppercase"
                                   placeholder="Nhập mã giảm giá"
                                   value="{{ $summary['coupon_code'] ?? '' }}">
                            <button type="button" id="applyCouponBtn" class="btn btn-sh-primary px-3">Áp dụng</button>
                        </div>

                        <div id="appliedCouponRow" class="mt-2 d-flex justify-content-between align-items-center small {{ $summary['coupon_code'] ? '' : 'd-none' }}">
                            <span class="sh-badge sh-badge-success">
                                <i class="bi bi-ticket-perforated"></i>
                                <span id="appliedCouponCode">{{ $summary['coupon_code'] }}</span>
                            </span>
                            <button type="button" id="removeCouponBtn" class="btn btn-link btn-sm text-danger p-0 text-decoration-underline">
                                Gỡ mã
                            </button>
                        </div>
                        <div id="couponFeedback" class="small mt-1 d-none"></div>
                    </div>

                    {{-- Bảng tính tiền --}}
                    <div class="d-flex flex-column gap-2 small mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Tạm tính</span>
                            <span class="sh-price" id="summarySubtotal">{{ number_format($summary['subtotal'], 0, ',', '.') }} ₫</span>
                        </div>
                        <div class="d-flex justify-content-between {{ $summary['discount'] > 0 ? '' : 'd-none' }}" id="summaryDiscountRow">
                            <span class="text-muted">Giảm giá</span>
                            <span class="sh-price text-success" id="summaryDiscount">-{{ number_format($summary['discount'], 0, ',', '.') }} ₫</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Phí vận chuyển</span>
                            <span class="sh-price" id="summaryShipping">
                                {{ $summary['shipping_fee'] === 0 ? 'Miễn phí' : number_format($summary['shipping_fee'], 0, ',', '.') . ' ₫' }}
                            </span>
                        </div>
                    </div>

                    <div id="freeShipHint" class="p-2 px-3 rounded-3 bg-light small text-muted mb-3">
                        @if($summary['free_shipping_remaining'] > 0)
                            Mua thêm <strong class="text-dark">{{ number_format($summary['free_shipping_remaining'], 0, ',', '.') }} ₫</strong> để được <strong>miễn phí vận chuyển</strong>.
                        @else
                            <i class="bi bi-check-circle text-success me-1"></i> Đơn hàng của bạn đã được <strong>miễn phí vận chuyển</strong>!
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-baseline border-top pt-3 mb-4">
                        <span class="fw-semibold">Tổng thanh toán</span>
                        <span class="h5 fw-bold mb-0 sh-price" id="summaryTotal">{{ number_format($summary['total'], 0, ',', '.') }} ₫</span>
                    </div>

                    <div id="cartStockAlert" class="alert alert-danger border-0 py-2 px-3 small mb-3 {{ !empty($summary['has_stock_issue']) ? '' : 'd-none' }}">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Vui lòng điều chỉnh hoặc xóa sản phẩm đã hết hàng trước khi đặt hàng.
                    </div>

                    @auth
                        <a href="{{ route('shop.checkout.index') }}"
                           id="proceedCheckoutBtn"
                           class="btn btn-sh-primary w-100 py-2 {{ !empty($summary['has_stock_issue']) ? 'disabled' : '' }}"
                           @if(!empty($summary['has_stock_issue'])) aria-disabled="true" tabindex="-1" @endif>
                            Tiến hành đặt hàng <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    @else
                        <a href="{{ route('shop.checkout.index') }}"
                           id="proceedCheckoutBtn"
                           class="btn btn-sh-primary w-100 py-2 {{ !empty($summary['has_stock_issue']) ? 'disabled' : '' }}"
                           @if(!empty($summary['has_stock_issue'])) aria-disabled="true" tabindex="-1" @endif>
                            Đăng nhập để đặt hàng <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <div class="text-center text-muted small mt-2">Giỏ hàng của bạn được giữ nguyên sau khi đăng nhập.</div>
                    @endauth
                </div>
            </div>
        </div>

        {{-- Trạng thái giỏ trống --}}
        <div id="emptyCartBox" class="bg-white border rounded-4 p-5 text-center {{ empty($summary['items']) ? '' : 'd-none' }}">
            <i class="bi bi-bag fs-1 text-muted d-block mb-2"></i>
            <h2 class="h5 fw-bold mb-1">Giỏ hàng đang trống</h2>
            <p class="text-muted small mb-3">Hãy khám phá bộ sưu tập Sneaker mới nhất hoặc chọn nhanh bên dưới.</p>
            <a href="{{ Route::has('shop.products.index') ? route('shop.products.index') : route('shop.home') }}" class="btn btn-sh-primary">Khám phá giày Sneaker</a>
        </div>

        {{-- Khối Gợi ý thêm nhanh vào giỏ (chỉ hiện nổi bật khi giỏ trống hoặc gợi ý mua kèm) --}}
        @if($quickVariants->isNotEmpty())
            <div class="mt-5 pt-4 border-top">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <div class="sh-eyebrow">Recommended</div>
                        <h2 class="h5 fw-bold mb-0">Có thể bạn sẽ thích</h2>
                    </div>
                    @if(Route::has('shop.products.index'))
                        <a href="{{ route('shop.products.index') }}" class="small text-dark text-decoration-underline">
                            Xem tất cả <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                    @foreach($quickVariants->take(4) as $v)
                        <div class="col">
                            <div class="bg-white border rounded-4 p-3 h-100 d-flex flex-column">
                                <div class="d-flex gap-3 align-items-center mb-2">
                                    <a href="{{ Route::has('shop.products.show') ? route('shop.products.show', $v->sneaker->slug) : '#' }}" class="flex-shrink-0">
                                        <img src="{{ $v->sneaker->thumb_url }}"
                                             alt="{{ $v->sneaker->name }}"
                                             class="rounded-3 bg-light"
                                             style="width: 64px; height: 48px; object-fit: cover;">
                                    </a>
                                    <div class="min-w-0">
                                        <div class="sh-eyebrow">{{ $v->sneaker->brand->name ?? 'Sneaker' }}</div>
                                        <a href="{{ Route::has('shop.products.show') ? route('shop.products.show', $v->sneaker->slug) : '#' }}"
                                           class="fw-semibold small text-dark text-decoration-none d-block text-truncate">
                                            {{ $v->sneaker->name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            {{ $v->color->name }} · EU {{ $v->size->eu_size }} · Còn {{ $v->stock }} đôi
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                    <span class="sh-price small">{{ number_format($v->final_price, 0, ',', '.') }} ₫</span>
                                    <button type="button"
                                            class="btn btn-sm btn-sh-outline py-1 px-2 js-quick-add"
                                            data-variant-id="{{ $v->id }}">
                                        <i class="bi bi-plus-lg me-1"></i>Thêm
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const noticeBox = document.getElementById('cartAjaxNotice');
    const cartBadge = document.getElementById('cart-count-badge');
    const headingCount = document.getElementById('cartHeadingCount');

    const formatVnd = (n) => Number(n || 0).toLocaleString('vi-VN') + ' ₫';

    function showCartNotice(msg, isError = false) {
        noticeBox.className = `alert ${isError ? 'alert-danger' : 'alert-success'} border-0 shadow-sm small py-2 px-3 mb-3`;
        noticeBox.textContent = msg;
    }

    function syncSummaryUI(data) {
        if (cartBadge) cartBadge.textContent = data.cart_count;
        if (headingCount) headingCount.textContent = data.cart_count;

        document.getElementById('summarySubtotal').textContent = formatVnd(data.subtotal);
        document.getElementById('summaryShipping').textContent = data.shipping_fee === 0 ? 'Miễn phí' : formatVnd(data.shipping_fee);
        document.getElementById('summaryTotal').textContent = formatVnd(data.total);

        const discRow = document.getElementById('summaryDiscountRow');
        const discEl = document.getElementById('summaryDiscount');
        if (data.discount > 0) {
            discRow.classList.remove('d-none');
            discEl.textContent = '-' + formatVnd(data.discount);
        } else {
            discRow.classList.add('d-none');
        }

        const appliedRow = document.getElementById('appliedCouponRow');
        const appliedCode = document.getElementById('appliedCouponCode');
        if (data.coupon_code) {
            appliedRow.classList.remove('d-none');
            appliedCode.textContent = data.coupon_code;
        } else {
            appliedRow.classList.add('d-none');
            appliedCode.textContent = '';
        }

        const shipHint = document.getElementById('freeShipHint');
        if (data.free_shipping_remaining > 0) {
            shipHint.innerHTML = `Mua thêm <strong class="text-dark">${formatVnd(data.free_shipping_remaining)}</strong> để được <strong>miễn phí vận chuyển</strong>.`;
        } else {
            shipHint.innerHTML = '<i class="bi bi-check-circle text-success me-1"></i> Đơn hàng của bạn đã được <strong>miễn phí vận chuyển</strong>!';
        }

        const stockAlert = document.getElementById('cartStockAlert');
        const checkoutBtn = document.getElementById('proceedCheckoutBtn');
        if (stockAlert) {
            stockAlert.classList.toggle('d-none', !data.has_stock_issue);
        }
        if (checkoutBtn) {
            checkoutBtn.classList.toggle('disabled', Boolean(data.has_stock_issue));
            if (data.has_stock_issue) {
                checkoutBtn.setAttribute('aria-disabled', 'true');
                checkoutBtn.setAttribute('tabindex', '-1');
            } else {
                checkoutBtn.removeAttribute('aria-disabled');
                checkoutBtn.removeAttribute('tabindex');
            }
        }

        if (data.cart_count === 0) {
            document.getElementById('cartContentWrap').classList.add('d-none');
            document.getElementById('emptyCartBox').classList.remove('d-none');
        }
    }

    function handleSessionRedirect(res, data) {
        if (res.status === 419) {
            window.location.reload();
            return true;
        }
        if ((res.status === 401 || res.status === 403) && data && data.redirect) {
            window.location.href = data.redirect;
            return true;
        }
        return false;
    }

    async function updateCartQty(row, newQty) {
        const variantId = Number(row.dataset.variantId);
        const res = await fetch("{{ route('shop.cart.update') }}", {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ variant_id: variantId, quantity: newQty }),
        });
        const data = await res.json().catch(() => ({}));
        if (handleSessionRedirect(res, data)) return;
        if (!res.ok || !data.ok) {
            showCartNotice(data.message || 'Không thể cập nhật số lượng.', true);
            return;
        }

        if (newQty <= 0) {
            row.remove();
        } else {
            row.querySelector('.js-qty-val').value = newQty;
            row.querySelector('.js-line-total').textContent = formatVnd(data.line_total);
            const warnEl = row.querySelector('.js-stock-warning');
            if (warnEl && !data.item_stock_issue) {
                warnEl.classList.add('d-none');
                warnEl.textContent = '';
            }
        }
        syncSummaryUI(data);
        showCartNotice(data.coupon_error || data.message, Boolean(data.coupon_error));
    }

    document.querySelectorAll('#cartItemsBody tr').forEach((row) => {
        row.querySelector('.js-qty-dec')?.addEventListener('click', () => {
            const cur = Number(row.querySelector('.js-qty-val').value);
            updateCartQty(row, cur - 1);
        });
        row.querySelector('.js-qty-inc')?.addEventListener('click', () => {
            const cur = Number(row.querySelector('.js-qty-val').value);
            updateCartQty(row, cur + 1);
        });
        row.querySelector('.js-cart-remove')?.addEventListener('click', async function () {
            const res = await fetch(this.dataset.url, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            });
            const data = await res.json().catch(() => ({}));
            if (handleSessionRedirect(res, data)) return;
            if (!res.ok || !data.ok) {
                showCartNotice(data.message || 'Lỗi xóa sản phẩm.', true);
                return;
            }
            row.remove();
            syncSummaryUI(data);
            showCartNotice(data.message, false);
        });
    });

    // Áp mã giảm giá AJAX
    document.getElementById('applyCouponBtn')?.addEventListener('click', async () => {
        const code = document.getElementById('couponCodeInput').value.trim();
        const fb = document.getElementById('couponFeedback');
        const res = await fetch("{{ route('shop.cart.coupon') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ code }),
        });
        const data = await res.json().catch(() => ({}));
        if (handleSessionRedirect(res, data)) return;
        fb.classList.remove('d-none', 'text-danger', 'text-success');
        if (!res.ok || !data.ok) {
            fb.classList.add('text-danger');
            fb.textContent = data.message || 'Mã không hợp lệ.';
            return;
        }
        fb.classList.add('text-success');
        fb.textContent = data.message;
        syncSummaryUI(data);
    });

    // Gỡ mã giảm giá AJAX
    document.getElementById('removeCouponBtn')?.addEventListener('click', async () => {
        const res = await fetch("{{ route('shop.cart.coupon.remove') }}", {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        const data = await res.json().catch(() => ({}));
        if (handleSessionRedirect(res, data)) return;
        if (res.ok && data.ok) {
            document.getElementById('couponCodeInput').value = '';
            document.getElementById('couponFeedback').classList.add('d-none');
            syncSummaryUI(data);
            showCartNotice(data.message, false);
        }
    });

    // Thêm nhanh vào giỏ bằng AJAX POST /cart/add
    document.querySelectorAll('.js-quick-add').forEach((btn) => {
        btn.addEventListener('click', async function () {
            this.disabled = true;
            try {
                const res = await fetch("{{ route('shop.cart.add') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ variant_id: Number(this.dataset.variantId), quantity: 1 }),
                });
                const data = await res.json().catch(() => ({}));
                if (handleSessionRedirect(res, data)) return;
                if (!res.ok || !data.ok) {
                    showCartNotice(data.message || 'Không thể thêm vào giỏ.', true);
                    return;
                }
                if (cartBadge) cartBadge.textContent = data.cart_count;
                window.location.reload();
            } finally {
                this.disabled = false;
            }
        });
    });
</script>
@endpush
