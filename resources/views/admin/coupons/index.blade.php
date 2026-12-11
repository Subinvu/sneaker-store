@extends('admin.layouts.main')

@section('title', 'Quản lý Mã giảm giá — SneakerHub Admin')
@section('page_title', 'Mã giảm giá')

@section('breadcrumb')
    <li class="breadcrumb-item active">Mã giảm giá</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Mã giảm giá</h1>
            <p class="text-muted small mb-0">Thiết lập mã khuyến mãi theo phần trăm hoặc tiền mặt, điều kiện áp dụng và giới hạn lượt dùng.</p>
        </div>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-sm btn-sh-primary">
            <i class="bi bi-plus-lg me-1"></i> Thêm mã giảm giá
        </a>
    </div>

    {{-- Thanh tìm kiếm & bộ lọc --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.coupons.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control text-uppercase"
                           placeholder="Tìm theo mã (ví dụ: SNEAKER10)...">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select name="discount_type" class="form-select form-select-sm" aria-label="Lọc theo loại giảm">
                    <option value="">Tất cả loại giảm</option>
                    <option value="percent" @selected($discountType === 'percent')>Giảm theo %</option>
                    <option value="fixed" @selected($discountType === 'fixed')>Giảm tiền cố định</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm" aria-label="Lọc theo trạng thái">
                    <option value="">Mọi trạng thái</option>
                    <option value="active" @selected($status === 'active')>Đang hiệu lực</option>
                    <option value="upcoming" @selected($status === 'upcoming')>Sắp diễn ra</option>
                    <option value="expired" @selected($status === 'expired')>Hết hạn / Hết lượt</option>
                    <option value="inactive" @selected($status === 'inactive')>Đang tắt</option>
                </select>
            </div>

            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Lọc</button>
                @if($kw !== '' || $discountType !== '' || $status !== '')
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>

            <div class="col-12 col-xl text-xl-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $coupons->total() }}</strong> mã
            </div>
        </form>
    </div>

    {{-- Bảng danh sách mã giảm giá --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 52px;">STT</th>
                        <th>Mã giảm giá</th>
                        <th>Mức giảm</th>
                        <th>Đơn tối thiểu</th>
                        <th>Lượt sử dụng</th>
                        <th>Thời hạn áp dụng</th>
                        <th>Trạng thái</th>
                        <th class="text-end" style="width: 88px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @php $now = now(); @endphp
                    @forelse($coupons as $coupon)
                        @php
                            $stt = ($coupons->currentPage() - 1) * $coupons->perPage() + $loop->iteration;

                            if (! $coupon->is_active) {
                                $stateLabel = 'Đang tắt';
                                $stateClass = 'sh-badge-neutral';
                            } elseif ($coupon->expires_at && $now->gt($coupon->expires_at)) {
                                $stateLabel = 'Đã hết hạn';
                                $stateClass = 'sh-badge-danger';
                            } elseif ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
                                $stateLabel = 'Hết lượt';
                                $stateClass = 'sh-badge-danger';
                            } elseif ($coupon->starts_at && $now->lt($coupon->starts_at)) {
                                $stateLabel = 'Sắp diễn ra';
                                $stateClass = 'sh-badge-info';
                            } else {
                                $stateLabel = 'Đang hiệu lực';
                                $stateClass = 'sh-badge-success';
                            }

                            $confirmMessage = $coupon->orders_count > 0
                                ? "Mã \"{$coupon->code}\" đã từng áp dụng cho {$coupon->orders_count} đơn hàng. Lịch sử đơn hàng cũ vẫn được giữ nguyên bản chụp mã. Bạn có chắc muốn xóa?"
                                : "Bạn có chắc muốn xóa mã giảm giá \"{$coupon->code}\"?";
                        @endphp
                        <tr class="js-clickable-row"
                            data-href="{{ route('admin.coupons.edit', $coupon) }}"
                            style="cursor: pointer;"
                            title="Nhấn để chỉnh sửa mã {{ $coupon->code }}">
                            <td class="text-muted">{{ $stt }}</td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-2">
                                    <span class="badge text-bg-dark fw-semibold px-2 py-1" style="letter-spacing: 0.04em;">
                                        {{ $coupon->code }}
                                    </span>
                                </div>
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                    {{ $coupon->discount_type === 'percent' ? 'Giảm theo phần trăm' : 'Giảm tiền mặt cố định' }}
                                </div>
                            </td>
                            <td class="sh-price">
                                @if($coupon->discount_type === 'percent')
                                    <div class="fw-semibold text-dark">{{ (int) $coupon->discount_value }}%</div>
                                    <div class="text-muted fw-normal" style="font-size: 0.75rem;">
                                        @if($coupon->max_discount_amount)
                                            Tối đa {{ number_format((int) $coupon->max_discount_amount, 0, ',', '.') }} ₫
                                        @else
                                            Không giới hạn mức trần
                                        @endif
                                    </div>
                                @else
                                    <div class="fw-semibold text-dark">{{ number_format((int) $coupon->discount_value, 0, ',', '.') }} ₫</div>
                                @endif
                            </td>
                            <td class="sh-price text-nowrap">
                                @if((int) $coupon->min_order_amount > 0)
                                    {{ number_format((int) $coupon->min_order_amount, 0, ',', '.') }} ₫
                                @else
                                    <span class="text-muted fw-normal">0 ₫</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-medium sh-price">
                                    {{ $coupon->used_count }}
                                    <span class="text-muted fw-normal">/ {{ $coupon->usage_limit ?? '∞' }}</span>
                                </div>
                                @if($coupon->orders_count > 0)
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $coupon->orders_count }} đơn gắn mã</div>
                                @endif
                            </td>
                            <td class="small text-muted text-nowrap">
                                <div>
                                    <span class="text-dark">Từ:</span>
                                    {{ $coupon->starts_at ? $coupon->starts_at->format('d/m/Y H:i') : 'Ngay lập tức' }}
                                </div>
                                <div>
                                    <span class="text-dark">Đến:</span>
                                    {{ $coupon->expires_at ? $coupon->expires_at->format('d/m/Y H:i') : 'Không thời hạn' }}
                                </div>
                            </td>
                            <td>
                                <span class="sh-badge text-nowrap {{ $stateClass }}">{{ $stateLabel }}</span>
                            </td>
                            <td class="text-end js-no-row-click">
                                <form action="{{ route('admin.coupons.destroy', $coupon) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger px-2 py-1"
                                            title="Xóa mã giảm giá">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-ticket-perforated fs-3 d-block mb-2 opacity-50"></i>
                                @if($kw !== '' || $discountType !== '' || $status !== '')
                                    Không tìm thấy mã giảm giá nào phù hợp với bộ lọc hiện tại.
                                @else
                                    Chưa có mã giảm giá nào. Hãy bấm <strong>Thêm mã giảm giá</strong> để tạo mới.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($coupons->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $coupons->firstItem() }}–{{ $coupons->lastItem() }} trên {{ $coupons->total() }} mã giảm giá
                </div>
                <div>
                    {{ $coupons->links() }}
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
