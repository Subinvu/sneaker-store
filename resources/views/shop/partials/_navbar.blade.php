@php
    $promoBar = \App\Models\Banner::active()->where('position', 'promo_bar')->first();
    $cartCount = collect(session('cart', []))->sum('quantity');
    $catalogUrl = Route::has('shop.products.index') ? route('shop.products.index') : route('shop.home');
@endphp

@if($promoBar)
    <div class="sh-promo-bar py-2 text-center px-3">
        <div class="container d-flex justify-content-center align-items-center gap-2 flex-wrap">
            <span>{{ $promoBar->title }}</span>
            @if($promoBar->button_text && $promoBar->link_url)
                <a href="{{ $promoBar->link_url }}" class="text-white text-decoration-underline fw-semibold">
                    {{ $promoBar->button_text }}
                </a>
            @endif
        </div>
    </div>
@endif

<header class="sh-navbar sticky-top">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container">
            <a class="navbar-brand sh-brand-mark d-flex align-items-center gap-2 me-4" href="{{ route('shop.home') }}">
                <span class="d-inline-flex align-items-center justify-content-center bg-dark text-white rounded-2" style="width:28px;height:28px;font-size:0.8rem;">SH</span>
                <span>SneakerHub</span>
            </a>

            <div class="d-flex align-items-center gap-1 order-lg-3">
                <a href="{{ Route::has('shop.cart.index') ? route('shop.cart.index') : '#' }}"
                   class="sh-icon-btn position-relative"
                   title="Giỏ hàng">
                    <i class="bi bi-bag fs-5"></i>
                    <span id="cart-count-badge"
                          class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark"
                          style="font-size:0.65rem;">
                        {{ $cartCount }}
                    </span>
                </a>

                @auth
                    <div class="dropdown ms-1">
                        <button class="btn btn-sm btn-sh-outline dropdown-toggle d-flex align-items-center gap-1 py-1 px-2"
                                type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person"></i>
                            <span class="d-none d-sm-inline">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 mt-2" style="min-width:210px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                                <div class="text-muted" style="font-size:0.75rem;">{{ auth()->user()->email }}</div>
                            </li>
                            @can('access-admin')
                                <li>
                                    <a class="dropdown-item py-2 small fw-semibold" href="{{ route('admin.dashboard') }}">
                                        <i class="bi bi-speedometer2 me-2"></i>Khu vực Quản trị
                                    </a>
                                </li>
                            @endcan
                            @if(Route::has('shop.orders.index'))
                                <li>
                                    <a class="dropdown-item py-2 small" href="{{ route('shop.orders.index') }}">
                                        <i class="bi bi-receipt me-2"></i>Đơn hàng của tôi
                                    </a>
                                </li>
                            @endif
                            @if(Route::has('shop.wishlist.index'))
                                <li>
                                    <a class="dropdown-item py-2 small" href="{{ route('shop.wishlist.index') }}">
                                        <i class="bi bi-heart me-2"></i>Sản phẩm yêu thích
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a class="dropdown-item py-2 small" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person-gear me-2"></i>Tài khoản
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item py-2 small text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-sh-outline ms-1 d-none d-sm-inline-flex">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="btn btn-sm btn-sh-primary ms-1 d-none d-md-inline-flex">Đăng ký</a>
                @endauth

                <button class="navbar-toggler border-0 ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#shopMainNav" aria-label="Menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2 mt-2 mt-lg-0" id="shopMainNav">
                <ul class="navbar-nav me-auto gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link sh-nav-link {{ request()->routeIs('shop.home') ? 'active' : '' }}"
                           href="{{ route('shop.home') }}">Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sh-nav-link {{ request()->routeIs('shop.products.*') && !request('gender') && !request('sale') ? 'active' : '' }}"
                           href="{{ $catalogUrl }}">Tất cả giày</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sh-nav-link {{ request('gender') === 'men' ? 'active' : '' }}"
                           href="{{ $catalogUrl }}?gender=men">Nam</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sh-nav-link {{ request('gender') === 'women' ? 'active' : '' }}"
                           href="{{ $catalogUrl }}?gender=women">Nữ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link sh-nav-link {{ request('sale') ? 'active' : '' }}"
                           href="{{ $catalogUrl }}?sale=1">Ưu đãi</a>
                    </li>
                </ul>

                <form action="{{ $catalogUrl }}" method="GET" class="sh-search-wrap my-2 my-lg-0 me-lg-3">
                    <i class="bi bi-search sh-search-icon"></i>
                    <input type="search"
                           name="kw"
                           id="live-search-input"
                           value="{{ request('kw') }}"
                           class="form-control form-control-sm sh-search-input"
                           placeholder="Tìm giày, mã sản phẩm..."
                           autocomplete="off">
                    <div id="live-search-dropdown"
                         class="position-absolute start-0 end-0 mt-1 bg-white border rounded-3 shadow-sm d-none"
                         style="z-index: 1050;"></div>
                </form>

                @guest
                    <div class="d-flex gap-2 d-sm-none pt-2 border-top">
                        <a href="{{ route('login') }}" class="btn btn-sm btn-sh-outline flex-fill">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-sh-primary flex-fill">Đăng ký</a>
                    </div>
                @endguest
            </div>
        </div>
    </nav>
</header>
