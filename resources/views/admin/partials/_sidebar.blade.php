<div class="d-flex align-items-center gap-2 px-2 pb-3 mb-2 border-bottom border-secondary border-opacity-25">
    <span class="d-inline-flex align-items-center justify-content-center bg-white text-dark fw-bold rounded-2" style="width:28px;height:28px;font-size:0.78rem;">SH</span>
    <div>
        <div class="fw-bold small text-uppercase" style="letter-spacing:0.08em;">SneakerHub</div>
        <div style="font-size:0.7rem;color:#9ca3af;">Admin Console</div>
    </div>
</div>

<nav class="nav flex-column flex-nowrap gap-1 flex-grow-1">
    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
       href="{{ route('admin.dashboard') }}">
        <i class="bi bi-speedometer2 me-2"></i> Tổng quan
    </a>

    <div class="nav-section-label">Kho hàng & Danh mục</div>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.sneakers.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.sneakers.index') ? route('admin.sneakers.index') : '#' }}">
        <i class="bi bi-bag-check me-2"></i> Sản phẩm Sneaker
    </a>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.brands.index') ? route('admin.brands.index') : '#' }}">
        <i class="bi bi-award me-2"></i> Thương hiệu
    </a>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.categories.index') ? route('admin.categories.index') : '#' }}">
        <i class="bi bi-folder2-open me-2"></i> Danh mục
    </a>

    <div class="nav-section-label">Bán hàng & Tiếp thị</div>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.orders.index') ? route('admin.orders.index') : '#' }}">
        <i class="bi bi-receipt me-2"></i> Đơn hàng
    </a>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.coupons.index') ? route('admin.coupons.index') : '#' }}">
        <i class="bi bi-ticket-perforated me-2"></i> Mã giảm giá
    </a>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.banners.index') ? route('admin.banners.index') : '#' }}">
        <i class="bi bi-images me-2"></i> Banner trang chủ
    </a>

    <div class="nav-section-label">Người dùng</div>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.users.index') ? route('admin.users.index') : '#' }}">
        <i class="bi bi-people me-2"></i> Tài khoản
    </a>

    <a class="nav-link d-flex align-items-center {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}"
       href="{{ Route::has('admin.reviews.index') ? route('admin.reviews.index') : '#' }}">
        <i class="bi bi-chat-square-text me-2"></i> Đánh giá
    </a>
</nav>

<div class="pt-3 mt-3 border-top border-secondary border-opacity-25 d-flex flex-column gap-2">
    <a class="nav-link d-flex align-items-center" href="{{ route('shop.home') }}">
        <i class="bi bi-shop me-2"></i> Xem trang bán hàng
    </a>

    @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </button>
        </form>
    @endauth
</div>
