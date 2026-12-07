<header class="admin-topbar py-2 px-3 px-lg-4 d-flex justify-content-between align-items-center sticky-top">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-sh-outline d-lg-none px-2 py-1"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#adminMobileSidebar"
                aria-label="Mở menu quản trị">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="fw-semibold small text-dark">@yield('page_title', 'Khu vực Quản trị')</span>
    </div>

    <div class="d-flex align-items-center gap-3">
        @auth
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-person-circle text-muted fs-5"></i>
                <div class="d-none d-sm-block lh-sm">
                    <div class="fw-medium text-dark">{{ auth()->user()->name }}</div>
                </div>
                <x-status-badge :status="auth()->user()->role" />
            </div>
        @endauth
    </div>
</header>
