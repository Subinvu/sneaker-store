@extends('admin.layouts.main')

@section('title', 'Quản lý Đánh giá — SneakerHub Admin')
@section('page_title', 'Đánh giá sản phẩm')

@section('breadcrumb')
    <li class="breadcrumb-item active">Đánh giá</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Duyệt Đánh giá sản phẩm</h1>
            <p class="text-muted small mb-0">Kiểm duyệt bình luận khách hàng, theo dõi trạng thái xác thực đã mua hàng và ẩn/xóa nội dung vi phạm.</p>
        </div>
    </div>

    {{-- Khu vực thông báo AJAX --}}
    <div id="review-ajax-feedback" class="mb-3 d-none" role="status" aria-live="polite"></div>

    {{-- Thanh tìm kiếm & bộ lọc --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.reviews.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Tìm theo nội dung, tên giày hoặc khách...">
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="rating" class="form-select form-select-sm" aria-label="Lọc theo số sao">
                    <option value="">Tất cả số sao</option>
                    @for($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" @selected($rating === (string) $star)>{{ $star }} sao</option>
                    @endfor
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="status" class="form-select form-select-sm" aria-label="Lọc theo hiển thị">
                    <option value="">Mọi trạng thái</option>
                    <option value="approved" @selected($status === 'approved')>Đang hiển thị</option>
                    <option value="hidden" @selected($status === 'hidden')>Đang ẩn</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="verified" class="form-select form-select-sm" aria-label="Lọc theo xác thực mua hàng">
                    <option value="">Tất cả nguồn</option>
                    <option value="1" @selected($verified === '1')>Đã mua hàng</option>
                    <option value="0" @selected($verified === '0')>Chưa xác thực</option>
                </select>
            </div>

            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Lọc</button>
                @if($kw !== '' || $rating !== '' || $status !== '' || $verified !== '')
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>

            <div class="col-12 text-xl-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $reviews->total() }}</strong> đánh giá
            </div>
        </form>
    </div>

    {{-- Bảng danh sách đánh giá --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 44px;">STT</th>
                        <th>Sản phẩm</th>
                        <th>Khách hàng</th>
                        <th style="min-width: 210px;">Đánh giá & Nhận xét</th>
                        <th class="text-nowrap" style="width: 96px;">Ngày gửi</th>
                        <th class="text-nowrap" style="width: 136px;">Hiển thị</th>
                        <th class="text-end" style="width: 58px;">Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviews as $review)
                        @php
                            $stt = ($reviews->currentPage() - 1) * $reviews->perPage() + $loop->iteration;
                            $fitLabel = $review->fit_feedback ? ($fitLabels[$review->fit_feedback] ?? null) : null;
                            $reviewerName = $review->user->name ?? 'Khách hàng';
                            $confirmMessage = "Bạn có chắc muốn xóa vĩnh viễn đánh giá của \"{$reviewerName}\"?";
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $stt }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($review->sneaker)
                                        <img src="{{ $review->sneaker->thumb_url }}"
                                             alt="{{ $review->sneaker->name }}"
                                             class="rounded-2 border bg-light object-fit-cover flex-shrink-0"
                                             style="width: 38px; height: 38px;"
                                             loading="lazy">
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark small text-truncate" style="max-width: 145px;" title="{{ $review->sneaker->name }}">
                                                {{ $review->sneaker->name }}
                                            </div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ $review->sneaker->style_code }}
                                                @if($review->sneaker->trashed())
                                                    <span class="text-danger">· Thùng rác</span>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted small">Sản phẩm không còn tồn tại</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark small text-nowrap">{{ $reviewerName }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.73rem; max-width: 165px;" title="{{ $review->user->email ?? '' }}">{{ $review->user->email ?? '—' }}</div>
                                @if($review->order_id)
                                    <span class="sh-badge sh-badge-success text-nowrap mt-1"
                                          style="font-size: 0.67rem; padding: 0.18rem 0.5rem;"
                                          title="{{ $review->order ? 'Đơn hàng ' . $review->order->order_code : 'Đã mua hàng' }}">
                                        <i class="bi bi-patch-check-fill"></i> Đã mua hàng
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <span class="text-dark" aria-label="{{ $review->rating }} trên 5 sao" title="{{ $review->rating }}/5 sao">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="bi {{ $i <= $review->rating ? 'bi-star-fill text-warning' : 'bi-star text-muted opacity-50' }}" style="font-size: 0.82rem;"></i>
                                        @endfor
                                    </span>
                                    @if($fitLabel)
                                        <span class="badge text-bg-light border fw-normal text-secondary" style="font-size: 0.72rem;">
                                            {{ $fitLabel }}
                                        </span>
                                    @endif
                                </div>
                                <div class="small text-dark" style="line-height: 1.45;">
                                    {{ $review->comment ?: 'Không có nội dung nhận xét.' }}
                                </div>
                            </td>
                            <td class="text-muted small text-nowrap">
                                {{ $review->created_at?->format('d/m/Y') }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-review-toggle"
                                               type="checkbox"
                                               role="switch"
                                               id="review-toggle-{{ $review->id }}"
                                               data-url="{{ route('admin.reviews.toggle', $review) }}"
                                               data-label-id="review-status-label-{{ $review->id }}"
                                               @checked($review->is_approved)
                                               aria-label="Ẩn hoặc hiện đánh giá #{{ $review->id }}">
                                    </div>
                                    <span id="review-status-label-{{ $review->id }}"
                                          class="sh-badge text-nowrap {{ $review->is_approved ? 'sh-badge-success' : 'sh-badge-neutral' }}">
                                        {{ $review->is_approved ? 'Đang hiện' : 'Đang ẩn' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.reviews.destroy', $review) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger px-2 py-1"
                                            title="Xóa đánh giá">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-chat-square-text fs-3 d-block mb-2 opacity-50"></i>
                                Không tìm thấy đánh giá nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reviews->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $reviews->firstItem() }}–{{ $reviews->lastItem() }} trên {{ $reviews->total() }} đánh giá
                </div>
                <div>
                    {{ $reviews->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const feedbackEl = document.getElementById('review-ajax-feedback');
        let hideTimer = null;

        function showFeedback(message, isSuccess) {
            if (!feedbackEl) return;

            feedbackEl.className = 'alert d-flex align-items-center justify-content-between gap-2 rounded-3 border-0 shadow-sm mb-3 small ' +
                (isSuccess ? 'alert-success' : 'alert-danger');

            feedbackEl.replaceChildren();

            const left = document.createElement('div');
            left.className = 'd-flex align-items-center gap-2';

            const icon = document.createElement('i');
            icon.className = isSuccess ? 'bi bi-check-circle' : 'bi bi-exclamation-triangle';

            const text = document.createElement('span');
            text.textContent = message;

            left.appendChild(icon);
            left.appendChild(text);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'btn-close';
            closeBtn.setAttribute('aria-label', 'Đóng');
            closeBtn.addEventListener('click', () => feedbackEl.classList.add('d-none'));

            feedbackEl.appendChild(left);
            feedbackEl.appendChild(closeBtn);

            if (hideTimer) clearTimeout(hideTimer);
            hideTimer = setTimeout(() => feedbackEl.classList.add('d-none'), 4000);
        }

        document.querySelectorAll('.js-review-toggle').forEach((toggle) => {
            toggle.addEventListener('change', async () => {
                const url = toggle.dataset.url;
                const labelEl = document.getElementById(toggle.dataset.labelId);
                const previousState = !toggle.checked;

                toggle.disabled = true;

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({}),
                    });

                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok || !payload.ok) {
                        throw new Error(payload.message || 'Không thể cập nhật trạng thái đánh giá.');
                    }

                    const isApproved = Boolean(payload.is_approved);
                    toggle.checked = isApproved;

                    if (labelEl) {
                        labelEl.textContent = isApproved ? 'Đang hiện' : 'Đang ẩn';
                        labelEl.className = 'sh-badge text-nowrap ' + (isApproved ? 'sh-badge-success' : 'sh-badge-neutral');
                    }

                    showFeedback(payload.message || 'Đã cập nhật trạng thái đánh giá.', true);
                } catch (error) {
                    toggle.checked = previousState;
                    showFeedback(error.message || 'Đã xảy ra lỗi kết nối khi cập nhật đánh giá.', false);
                } finally {
                    toggle.disabled = false;
                }
            });
        });
    });
</script>
@endpush
