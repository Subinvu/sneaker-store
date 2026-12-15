@extends('shop.layouts.app')

@section('title', 'SneakerHub — Cửa hàng giày Sneaker chính hãng')

@section('content')
    {{-- 1. Hero Banner Carousel (Nạp động từ bảng banners) --}}
    @if($heroBanners->isNotEmpty())
        <section class="container mb-5">
            <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
                @if($heroBanners->count() > 1)
                    <div class="carousel-indicators">
                        @foreach($heroBanners as $banner)
                            <button type="button"
                                    data-bs-target="#heroCarousel"
                                    data-bs-slide-to="{{ $loop->index }}"
                                    @class(['active' => $loop->first])
                                    aria-label="Slide {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                @endif

                <div class="carousel-inner rounded-4">
                    @foreach($heroBanners as $banner)
                        <div @class(['carousel-item', 'active' => $loop->first])>
                            <div class="sh-hero-slide">
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                                <div class="sh-hero-overlay">
                                    <div class="p-4 p-md-5 text-white" style="max-width: 580px;">
                                        <div class="text-uppercase small fw-semibold mb-2 opacity-75" style="letter-spacing:0.12em;">
                                            SneakerHub Collection
                                        </div>
                                        <h1 class="display-6 fw-bold mb-3" style="letter-spacing:-0.02em;">
                                            {{ $banner->title }}
                                        </h1>
                                        @if($banner->subtitle)
                                            <p class="mb-4 text-white-50">{{ $banner->subtitle }}</p>
                                        @endif
                                        @if($banner->button_text)
                                            <a href="{{ $banner->link_url ?? '#' }}" class="btn bg-white text-dark fw-semibold px-4 py-2 rounded-3">
                                                {{ $banner->button_text }} <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($heroBanners->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Trước</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Sau</span>
                    </button>
                @endif
            </div>
        </section>
    @endif

    {{-- 2. Thanh Thương hiệu nổi bật --}}
    <section class="container mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <div class="sh-eyebrow">Thương hiệu chính hãng</div>
                <h2 class="h5 fw-bold mb-0">Khám phá theo hãng</h2>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @foreach($brands as $brand)
                <a href="{{ Route::has('shop.products.index') ? route('shop.products.index', ['brand' => $brand->slug]) : '#' }}"
                   class="sh-brand-pill">
                    {{ $brand->name }}
                    <span class="ms-1 opacity-50 small">({{ $brand->sneakers_count }})</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 3. Sản phẩm nổi bật (Grid 2 cột mobile / 4 cột desktop) --}}
    <section class="container mb-5">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <div class="sh-eyebrow">Featured Drops</div>
                <h2 class="h4 fw-bold mb-0">Sản phẩm nổi bật</h2>
            </div>
            @if(Route::has('shop.products.index'))
                <a href="{{ route('shop.products.index') }}" class="small fw-semibold text-dark text-decoration-underline">
                    Xem tất cả <i class="bi bi-arrow-right"></i>
                </a>
            @endif
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
            @forelse($featuredSneakers as $sneaker)
                <div class="col">
                    <x-sneaker-card :sneaker="$sneaker" />
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">Chưa có sản phẩm nổi bật.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- 3.5. Banner quảng bá giữa trang (position = mid_section) --}}
    @if(isset($midBanners) && $midBanners->isNotEmpty())
        <section class="container mb-5">
            <div class="row g-3 g-md-4">
                @foreach($midBanners as $banner)
                    <div class="{{ $midBanners->count() > 1 ? 'col-12 col-lg-6' : 'col-12' }}">
                        <div class="sh-mid-banner">
                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy">
                            <div class="sh-hero-overlay">
                                <div class="p-4 p-md-5 text-white" style="max-width: 540px;">
                                    <div class="text-uppercase small fw-semibold mb-1 opacity-75" style="letter-spacing:0.12em;">
                                        Special Spotlight
                                    </div>
                                    <h2 class="h3 fw-bold mb-2" style="letter-spacing:-0.02em;">
                                        {{ $banner->title }}
                                    </h2>
                                    @if($banner->subtitle)
                                        <p class="small mb-3 text-white-50">{{ $banner->subtitle }}</p>
                                    @endif
                                    @if($banner->button_text)
                                        <a href="{{ $banner->link_url ?? route('shop.products.index') }}"
                                           class="btn btn-sm bg-white text-dark fw-semibold px-3 py-2 rounded-3">
                                            {{ $banner->button_text }} <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. Ưu đãi giảm giá --}}
    @if($saleSneakers->isNotEmpty())
        <section class="container mb-5">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <div class="sh-eyebrow">Limited Offers</div>
                    <h2 class="h4 fw-bold mb-0">Đang ưu đãi giá tốt</h2>
                </div>
                @if(Route::has('shop.products.index'))
                    <a href="{{ route('shop.products.index', ['sale' => 1]) }}" class="small fw-semibold text-dark text-decoration-underline">
                        Xem toàn bộ Sale <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                @foreach($saleSneakers as $sneaker)
                    <div class="col">
                        <x-sneaker-card :sneaker="$sneaker" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. Cam kết dịch vụ tối giản --}}
    <section class="container mb-4">
        <div class="row g-3 border-top pt-4">
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-patch-check fs-4 text-dark"></i>
                    <div>
                        <div class="fw-semibold small">Chính hãng 100%</div>
                        <div class="text-muted" style="font-size:0.8rem;">Đầy đủ box, tem & Style Code</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-arrow-left-right fs-4 text-dark"></i>
                    <div>
                        <div class="fw-semibold small">Đổi size trong 7 ngày</div>
                        <div class="text-muted" style="font-size:0.8rem;">Hỗ trợ đổi size nhanh gọn</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-truck fs-4 text-dark"></i>
                    <div>
                        <div class="fw-semibold small">Freeship từ 2 triệu</div>
                        <div class="text-muted" style="font-size:0.8rem;">Giao hàng toàn quốc 2–4 ngày</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-shield-lock fs-4 text-dark"></i>
                    <div>
                        <div class="fw-semibold small">Thanh toán an toàn</div>
                        <div class="text-muted" style="font-size:0.8rem;">Kiểm tra hàng &amp; thanh toán COD</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
