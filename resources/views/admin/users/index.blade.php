@extends('admin.layouts.main')

@section('title', 'Quản lý Tài khoản — SneakerHub Admin')
@section('page_title', 'Tài khoản người dùng')

@section('breadcrumb')
    <li class="breadcrumb-item active">Tài khoản</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Tài khoản</h1>
            <p class="text-muted small mb-0">Tra cứu khách hàng, quản trị viên và khóa/mở quyền truy cập (không xóa cứng để bảo toàn lịch sử đơn hàng).</p>
        </div>
    </div>

    {{-- Khu vực thông báo AJAX --}}
    <div id="user-ajax-feedback" class="mb-3 d-none" role="status" aria-live="polite"></div>

    {{-- Thanh tìm kiếm & bộ lọc --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Tìm theo tên, email hoặc SĐT...">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <select name="role" class="form-select form-select-sm" aria-label="Lọc theo vai trò">
                    <option value="">Tất cả vai trò</option>
                    <option value="customer" @selected($role === 'customer')>Khách hàng</option>
                    <option value="admin" @selected($role === 'admin')>Quản trị viên</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm" aria-label="Lọc theo trạng thái">
                    <option value="">Mọi trạng thái</option>
                    <option value="active" @selected($status === 'active')>Hoạt động</option>
                    <option value="locked" @selected($status === 'locked')>Đã khóa</option>
                </select>
            </div>

            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Lọc</button>
                @if($kw !== '' || $role !== '' || $status !== '')
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>

            <div class="col-12 col-xl text-xl-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $users->total() }}</strong> tài khoản
            </div>
        </form>
    </div>

    {{-- Bảng danh sách tài khoản --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 52px;">STT</th>
                        <th>Người dùng</th>
                        <th>Liên hệ</th>
                        <th style="width: 120px;">Vai trò</th>
                        <th style="width: 170px;">Đơn hàng & Chi tiêu</th>
                        <th style="width: 120px;">Ngày tạo</th>
                        <th style="width: 185px;">Trạng thái / Khóa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $stt = ($users->currentPage() - 1) * $users->perPage() + $loop->iteration;
                            $isSelf = $user->id === auth()->id();
                            $totalSpent = (int) ($user->total_spent ?? 0);
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $stt }}</td>
                            <td style="min-width: 210px;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-semibold text-dark">{{ $user->name }}</span>
                                    @if($isSelf)
                                        <span class="badge text-bg-dark fw-normal" style="font-size: 0.68rem;">Bạn</span>
                                    @endif
                                </div>
                                <div class="text-muted small">{{ $user->email }}</div>
                            </td>
                            <td style="min-width: 190px; max-width: 260px;">
                                <div class="small text-dark">{{ $user->phone ?: 'Chưa cập nhật SĐT' }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.76rem; max-width: 240px;" title="{{ $user->address }}">
                                    {{ $user->address ?: '—' }}
                                </div>
                            </td>
                            <td>
                                <x-status-badge :status="$user->role" class="text-nowrap" />
                            </td>
                            <td class="text-nowrap">
                                <div class="small">
                                    <strong class="text-dark">{{ $user->orders_count }}</strong> đơn
                                    <span class="text-muted">· {{ $user->reviews_count }} đánh giá</span>
                                </div>
                                <div class="sh-price small text-dark">
                                    {{ number_format($totalSpent, 0, ',', '.') }} ₫
                                </div>
                            </td>
                            <td class="text-muted small text-nowrap">
                                {{ $user->created_at?->format('d/m/Y') }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input js-user-toggle"
                                               type="checkbox"
                                               role="switch"
                                               id="user-toggle-{{ $user->id }}"
                                               data-url="{{ route('admin.users.toggle', $user) }}"
                                               data-label-id="user-status-label-{{ $user->id }}"
                                               @checked($user->is_active)
                                               @disabled($isSelf)
                                               title="{{ $isSelf ? 'Không thể tự khóa tài khoản đang đăng nhập' : 'Bật/tắt trạng thái hoạt động' }}"
                                               aria-label="Khóa hoặc mở khóa tài khoản {{ $user->name }}">
                                    </div>
                                    <span id="user-status-label-{{ $user->id }}"
                                          class="sh-badge text-nowrap {{ $user->is_active ? 'sh-badge-success' : 'sh-badge-danger' }}">
                                        {{ $user->is_active ? 'Hoạt động' : 'Đã khóa' }}
                                    </span>
                                </div>
                                @if($isSelf)
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Đang đăng nhập</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-3 d-block mb-2 opacity-50"></i>
                                Không tìm thấy tài khoản nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $users->firstItem() }}–{{ $users->lastItem() }} trên {{ $users->total() }} tài khoản
                </div>
                <div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const feedbackEl = document.getElementById('user-ajax-feedback');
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

        document.querySelectorAll('.js-user-toggle').forEach((toggle) => {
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
                        throw new Error(payload.message || 'Không thể cập nhật trạng thái tài khoản.');
                    }

                    const isActive = Boolean(payload.is_active);
                    toggle.checked = isActive;

                    if (labelEl) {
                        labelEl.textContent = isActive ? 'Hoạt động' : 'Đã khóa';
                        labelEl.className = 'sh-badge text-nowrap ' + (isActive ? 'sh-badge-success' : 'sh-badge-danger');
                    }

                    showFeedback(payload.message || 'Đã cập nhật trạng thái tài khoản.', true);
                } catch (error) {
                    toggle.checked = previousState;
                    showFeedback(error.message || 'Đã xảy ra lỗi kết nối khi cập nhật tài khoản.', false);
                } finally {
                    toggle.disabled = false;
                }
            });
        });
    });
</script>
@endpush
