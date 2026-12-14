@extends('shop.layouts.app')

@section('title', 'Tất cả giày Sneaker chính hãng — SneakerHub')

@section('content')
    <div class="container py-3 py-md-4">
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('shop.home') }}" class="text-muted">Trang chủ</a></li>
                <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Tất cả giày</li>
            </ol>
        </nav>

        {{-- Tiêu đề & Thanh sắp xếp --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 pb-3 mb-4 border-bottom">
            <div>
                <div class="sh-eyebrow mb-1">SneakerHub Catalog</div>
                <h1 class="h3 fw-bold mb-1">Khám phá giày Sneaker</h1>
                <p class="text-muted small mb-0">
                    Hiển thị <strong class="text-dark">{{ $sneakers->total() }}</strong> mẫu giày chính hãng
                    @if($sneakers->total() > 0)
                        ({{ $sneakers->firstItem() }}–{{ $sneakers->lastItem() }})
                    @endif
                </p>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                {{-- Nút mở bộ lọc Mobile (< 992px) --}}
                <button type="button"
                        class="btn btn-sm btn-sh-outline d-lg-none d-inline-flex align-items-center gap-2"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#filterOffcanvas"
                        aria-controls="filterOffcanvas">
                    <i class="bi bi-sliders"></i>
                    <span>Bộ lọc</span>
                    @if(count($activeFilters) > 0)
                        <span class="badge rounded-pill bg-dark">{{ count($activeFilters) }}</span>
                    @endif
                </button>

                {{-- Form sắp xếp giữ toàn bộ bộ lọc --}}
                <form action="{{ route('shop.products.index') }}" method="GET" class="d-flex align-items-center gap-2">
                    @foreach(request()->except(['sort', 'page']) as $key => $val)
                        @if(is_scalar($val) && $val !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endif
                    @endforeach
                    <label for="plp-sort" class="small text-muted text-nowrap d-none d-sm-inline">Sắp xếp:</label>
                    <select name="sort"
                            id="plp-sort"
                            class="form-select form-select-sm rounded-3"
                            style="min-width: 170px;"
                            onchange="this.form.submit()">
                        @foreach($sorts as $sortKey => $sortLabel)
                            <option value="{{ $sortKey }}" @selected($currentSort === $sortKey)>{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        {{-- Chip bộ lọc đang chọn --}}
        @if(count($activeFilters) > 0)
            <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                <span class="small text-muted me-1">Đang lọc:</span>
                @foreach($activeFilters as $chip)
                    <a href="{{ $chip['remove_url'] }}"
                       class="badge rounded-pill text-bg-light border text-dark text-decoration-none d-inline-flex align-items-center gap-1 py-2 px-3 fw-normal">
                        <span>{{ $chip['label'] }}</span>
                        <i class="bi bi-x-lg" style="font-size:0.68rem;"></i>
                    </a>
                @endforeach
                <a href="{{ route('shop.products.index') }}" class="small text-dark text-decoration-underline ms-1 fw-medium">
                    Xóa bộ lọc
                </a>
            </div>
        @endif

        <div class="row g-4">
            {{-- Sidebar Lọc Desktop --}}
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="border rounded-4 p-3 p-xl-4 bg-white sticky-top" style="top: 84px;">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="fw-semibold small text-uppercase" style="letter-spacing:0.06em;">Bộ lọc sản phẩm</span>
                        @if(count($activeFilters) > 0)
                            <a href="{{ route('shop.products.index') }}" class="small text-muted text-decoration-underline">Đặt lại</a>
                        @endif
                    </div>

                    @include('shop.products._filters', [
                        'prefix' => 'desktop',
                        'brands' => $brands,
                        'categories' => $categories,
                        'colors' => $colors,
                        'sizes' => $sizes,
                        'genders' => $genders,
                        'currentSort' => $currentSort,
                    ])
                </div>
            </aside>

            {{-- Lưới sản phẩm (2 cột Mobile / 3 cột Tablet / 4 cột Desktop) --}}
            <div class="col-lg-9">
                @if($sneakers->isEmpty())
                    <div class="border rounded-4 p-5 text-center bg-light">
                        <i class="bi bi-search fs-1 text-muted d-block mb-3"></i>
                        <h2 class="h5 fw-semibold mb-2">Không tìm thấy sản phẩm phù hợp</h2>
                        <p class="text-muted small mb-4">
                            Thử bỏ bớt điều kiện lọc hoặc tìm theo từ khóa khác như Air Force 1, Samba, Jordan...
                        </p>
                        <a href="{{ route('shop.products.index') }}" class="btn btn-sh-primary btn-sm">
                            Xem tất cả giày
                        </a>
                    </div>
                @else
                    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 g-md-4">
                        @foreach($sneakers as $sneaker)
                            <div class="col">
                                <x-sneaker-card
                                    :sneaker="$sneaker"
                                    :wishlisted="in_array($sneaker->id, $wishlistIds, true)" />
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 d-flex justify-content-center">
                        {{ $sneakers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Offcanvas Filter Drawer (Mobile < 992px) --}}
    <div class="offcanvas offcanvas-start" tabindex="-1" id="filterOffcanvas" aria-labelledby="filterOffcanvasLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold" id="filterOffcanvasLabel">Bộ lọc sản phẩm</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
        </div>
        <div class="offcanvas-body">
            @include('shop.products._filters', [
                'prefix' => 'mobile',
                'brands' => $brands,
                'categories' => $categories,
                'colors' => $colors,
                'sizes' => $sizes,
                'genders' => $genders,
                'currentSort' => $currentSort,
            ])
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-price-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            if (!form) return;
            const [minVal, maxVal] = (btn.dataset.pricePreset || '').split(',');
            const minInput = form.querySelector('input[name="min_price"]');
            const maxInput = form.querySelector('input[name="max_price"]');
            if (minInput) minInput.value = minVal || '';
            if (maxInput) maxInput.value = maxVal || '';
        });
    });

    document.querySelectorAll('[data-clear-radio-group]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const name = btn.dataset.clearRadioGroup;
            if (!form || !name) return;
            form.querySelectorAll(`input[name="${name}"]`).forEach((radio) => {
                radio.checked = false;
            });
            form.submit();
        });
    });
});
</script>
@endpush
