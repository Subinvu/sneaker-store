@extends('admin.layouts.main')

@section('title', 'Quản lý Banner trang chủ — SneakerHub Admin')
@section('page_title', 'Banner trang chủ')

@section('breadcrumb')
    <li class="breadcrumb-item active">Banner trang chủ</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Banner trang chủ</h1>
            <p class="text-muted small mb-0">Quản lý hình ảnh quảng bá, vị trí hiển thị và bật/tắt trực tiếp không tải lại trang.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('shop.home') }}" target="_blank" rel="noopener" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-box-arrow-up-right me-1"></i> Xem trang chủ
            </a>
            <a href="{{ route('admin.banners.create') }}" class="btn btn-sm btn-sh-primary">
                <i class="bi bi-plus-lg me-1"></i> Thêm banner
            </a>
        </div>
    </div>

    {{-- Khu vực thông báo AJAX --}}
    <div id="banner-ajax-feedback" class="mb-3 d-none" role="status" aria-live="polite"></div>

    {{-- Thanh tìm kiếm & bộ lọc --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.banners.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Tìm theo tiêu đề hoặc phụ đề...">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select name="position" class="form-select form-select-sm" aria-label="Lọc theo vị trí">
                    <option value="">Tất cả vị trí</option>
                    @foreach($positions as $key => $cfg)
                        <option value="{{ $key }}" @selected($position === $key)>{{ $cfg['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm" aria-label="Lọc theo trạng thái">
                    <option value="">Mọi trạng thái</option>
                    <option value="active" @selected($status === 'active')>Đang hiển thị</option>
                    <option value="inactive" @selected($status === 'inactive')>Đang ẩn</option>
                </select>
            </div>

            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Lọc</button>
                @if($kw !== '' || $position !== '' || $status !== '')
                    <a href="{{ route('admin.banners.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>

            <div class="col-12 col-xl text-xl-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $banners->total() }}</strong> banner
            </div>
        </form>
    </div>

    {{-- Bảng danh sách banner --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 52px;">STT</th>
                        <th style="width: 130px;">Hình ảnh</th>
                        <th>Nội dung & Liên kết</th>
                        <th style="width: 165px;">Vị trí</th>
                        <th class="text-center" style="width: 86px;">Thứ tự</th>
                        <th style="width: 165px;">Hiển thị (AJAX)</th>
                        <th class="text-end" style="width: 88px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($banners as $banner)
                        @php
                            $stt = ($banners->currentPage() - 1) * $banners->perPage() + $loop->iteration;
                            $posCfg = $positions[$banner->position] ?? ['label' => $banner->position, 'badge' => 'sh-badge-neutral'];
                            $confirmMessage = "Bạn có chắc muốn xóa banner \"{$banner->title}\"? Tệp ảnh đi kèm cũng sẽ bị xóa khỏi máy chủ.";
                        @endphp
                        <tr class="js-clickable-row"
                            data-href="{{ route('admin.banners.edit', $banner) }}"
                            style="cursor: pointer;"
                            title="Nhấn để chỉnh sửa banner {{ $banner->title }}">
                            <td class="text-muted">{{ $stt }}</td>
                            <td>
                                <img src="{{ $banner->image_url }}"
                                     alt="{{ $banner->title }}"
                                     class="rounded-2 border bg-light object-fit-cover"
                                     style="width: 112px; height: 56px;"
                                     loading="lazy">
                            </td>
                            <td style="min-width: 220px; max-width: 340px;">
                                <div class="fw-semibold text-dark">{{ $banner->title }}</div>
                                @if($banner->subtitle)
                                    <div class="text-muted small text-truncate" style="max-width: 320px;" title="{{ $banner->subtitle }}">
                                        {{ $banner->subtitle }}
                                    </div>
                                @endif
                                @if($banner->link_url || $banner->button_text)
                                    <div class="small mt-1 d-flex flex-wrap align-items-center gap-2 text-secondary">
                                        @if($banner->button_text)
                                            <span class="badge text-bg-light border fw-normal">CTA: {{ $banner->button_text }}</span>
                                        @endif
                                        @if($banner->link_url)
                                            <span class="text-truncate" style="max-width: 180px;" title="{{ $banner->link_url }}">
                                                <i class="bi bi-link-45deg"></i>{{ $banner->link_url }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="sh-badge {{ $posCfg['badge'] }} text-nowrap">{{ $posCfg['label'] }}</span>
                                @if($banner->position === 'promo_bar')
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Chỉ hiện chữ trên đầu trang</div>
                                @endif
                            </td>
                            <td class="text-center fw-semibold sh-price">{{ $banner->sort_order }}</td>
                            <td class="js-no-row-click">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-banner-toggle"
                                               type="checkbox"
                                               role="switch"
                                               id="banner-toggle-{{ $banner->id }}"
                                               data-url="{{ route('admin.banners.toggle', $banner) }}"
                                               data-label-id="banner-status-label-{{ $banner->id }}"
                                               @checked($banner->is_active)
                                               aria-label="Bật hoặc tắt hiển thị banner {{ $banner->title }}">
                                    </div>
                                    <span id="banner-status-label-{{ $banner->id }}"
                                          class="sh-badge text-nowrap {{ $banner->is_active ? 'sh-badge-success' : 'sh-badge-neutral' }}">
                                        {{ $banner->is_active ? 'Đang hiện' : 'Đang ẩn' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-end js-no-row-click">
                                <form action="{{ route('admin.banners.destroy', $banner) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger px-2 py-1"
                                            title="Xóa banner">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-images fs-3 d-block mb-2 opacity-50"></i>
                                @if($kw !== '' || $position !== '' || $status !== '')
                                    Không tìm thấy banner nào phù hợp với bộ lọc hiện tại.
                                @else
                                    Chưa có banner nào. Hãy bấm <strong>Thêm banner</strong> để bắt đầu.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($banners->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $banners->firstItem() }}–{{ $banners->lastItem() }} trên {{ $banners->total() }} banner
                </div>
                <div>
                    {{ $banners->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const feedbackEl = document.getElementById('banner-ajax-feedback');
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

        document.querySelectorAll('.js-banner-toggle').forEach((toggle) => {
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
                        throw new Error(payload.message || 'Không thể cập nhật trạng thái banner.');
                    }

                    const isActive = Boolean(payload.is_active);
                    toggle.checked = isActive;

                    if (labelEl) {
                        labelEl.textContent = isActive ? 'Đang hiện' : 'Đang ẩn';
                        labelEl.className = 'sh-badge text-nowrap ' + (isActive ? 'sh-badge-success' : 'sh-badge-neutral');
                    }

                    showFeedback(payload.message || 'Đã cập nhật trạng thái hiển thị.', true);
                } catch (error) {
                    toggle.checked = previousState;
                    showFeedback(error.message || 'Đã xảy ra lỗi kết nối khi cập nhật banner.', false);
                } finally {
                    toggle.disabled = false;
                }
            });
        });

        document.querySelectorAll('.js-clickable-row').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, input, label, form, .form-check, .js-no-row-click')) {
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
