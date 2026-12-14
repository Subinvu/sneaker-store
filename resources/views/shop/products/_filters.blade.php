@props([
    'prefix' => 'desktop',
    'brands',
    'categories',
    'colors',
    'sizes',
    'genders',
    'currentSort' => 'newest',
])

<form action="{{ route('shop.products.index') }}" method="GET" id="{{ $prefix }}-filter-form" class="d-flex flex-column gap-4">
    @if($currentSort !== 'newest')
        <input type="hidden" name="sort" value="{{ $currentSort }}">
    @endif

    {{-- Từ khóa --}}
    <div>
        <label for="{{ $prefix }}-kw" class="form-label sh-eyebrow mb-2">Từ khóa</label>
        <input type="search"
               id="{{ $prefix }}-kw"
               name="kw"
               value="{{ request('kw') }}"
               class="form-control form-control-sm rounded-3"
               placeholder="Tên giày, mã SKU, dòng...">
    </div>

    {{-- Thương hiệu --}}
    <div>
        <div class="sh-eyebrow mb-2">Thương hiệu</div>
        <div class="d-flex flex-column gap-1">
            <div class="form-check">
                <input class="form-check-input"
                       type="radio"
                       name="brand"
                       id="{{ $prefix }}-brand-all"
                       value=""
                       @checked(!request('brand'))>
                <label class="form-check-label small" for="{{ $prefix }}-brand-all">Tất cả thương hiệu</label>
            </div>
            @foreach($brands as $brand)
                <div class="form-check d-flex justify-content-between align-items-center">
                    <div>
                        <input class="form-check-input"
                               type="radio"
                               name="brand"
                               id="{{ $prefix }}-brand-{{ $brand->id }}"
                               value="{{ $brand->slug }}"
                               @checked(request('brand') === $brand->slug)>
                        <label class="form-check-label small" for="{{ $prefix }}-brand-{{ $brand->id }}">
                            {{ $brand->name }}
                        </label>
                    </div>
                    <span class="text-muted" style="font-size:0.75rem;">{{ $brand->sneakers_count }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Danh mục --}}
    <div>
        <div class="sh-eyebrow mb-2">Danh mục</div>
        <div class="d-flex flex-column gap-1">
            <div class="form-check">
                <input class="form-check-input"
                       type="radio"
                       name="category"
                       id="{{ $prefix }}-cat-all"
                       value=""
                       @checked(!request('category'))>
                <label class="form-check-label small" for="{{ $prefix }}-cat-all">Tất cả danh mục</label>
            </div>
            @foreach($categories as $category)
                <div class="form-check d-flex justify-content-between align-items-center">
                    <div>
                        <input class="form-check-input"
                               type="radio"
                               name="category"
                               id="{{ $prefix }}-cat-{{ $category->id }}"
                               value="{{ $category->slug }}"
                               @checked(request('category') === $category->slug)>
                        <label class="form-check-label small" for="{{ $prefix }}-cat-{{ $category->id }}">
                            {{ $category->name }}
                        </label>
                    </div>
                    <span class="text-muted" style="font-size:0.75rem;">{{ $category->sneakers_count }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Giới tính --}}
    <div>
        <div class="sh-eyebrow mb-2">Giới tính</div>
        <div class="d-flex flex-wrap gap-2">
            <input type="radio" class="btn-check" name="gender" id="{{ $prefix }}-gender-all" value="" @checked(!request('gender'))>
            <label class="btn btn-sm btn-outline-dark rounded-3" for="{{ $prefix }}-gender-all">Tất cả</label>

            @foreach($genders as $key => $label)
                <input type="radio"
                       class="btn-check"
                       name="gender"
                       id="{{ $prefix }}-gender-{{ $key }}"
                       value="{{ $key }}"
                       @checked(request('gender') === $key)>
                <label class="btn btn-sm btn-outline-dark rounded-3" for="{{ $prefix }}-gender-{{ $key }}">{{ $label }}</label>
            @endforeach
        </div>
    </div>

    {{-- Màu sắc (Swatch) --}}
    <div>
        <div class="sh-eyebrow mb-2">Màu sắc</div>
        <div class="d-flex flex-wrap gap-2">
            <input type="radio" class="btn-check" name="color" id="{{ $prefix }}-color-all" value="" @checked(!request('color'))>
            <label class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" for="{{ $prefix }}-color-all" style="font-size:0.75rem;">
                Tất cả
            </label>

            @foreach($colors as $color)
                @php
                    $isColorSelected = request('color') === $color->slug || (string) request('color') === (string) $color->id;
                @endphp
                <input type="radio"
                       class="btn-check"
                       name="color"
                       id="{{ $prefix }}-color-{{ $color->id }}"
                       value="{{ $color->slug }}"
                       @checked($isColorSelected)>
                <label class="btn btn-sm btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-1 px-2 py-1"
                       for="{{ $prefix }}-color-{{ $color->id }}"
                       title="{{ $color->name }}"
                       style="font-size:0.75rem;">
                    <span class="sh-swatch-dot" style="background-color: {{ $color->hex_code ?? '#d1d5db' }};"></span>
                    <span>{{ $color->name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Size EU --}}
    <div>
        <div class="sh-eyebrow mb-2">Size (EU)</div>
        <div class="row row-cols-4 g-1">
            @foreach($sizes as $size)
                <div class="col">
                    <input type="radio"
                           class="btn-check"
                           name="size"
                           id="{{ $prefix }}-size-{{ $size->id }}"
                           value="{{ $size->id }}"
                           @checked((string) request('size') === (string) $size->id)>
                    <label class="btn btn-sm btn-outline-dark w-100 rounded-2 px-0" for="{{ $prefix }}-size-{{ $size->id }}">
                        {{ $size->eu_size }}
                    </label>
                </div>
            @endforeach
        </div>
        @if(request('size'))
            <div class="mt-1">
                <button type="button"
                        class="btn btn-link btn-sm text-muted p-0 text-decoration-underline"
                        data-clear-radio-group="size">
                    Bỏ chọn size
                </button>
            </div>
        @endif
    </div>

    {{-- Khoảng giá --}}
    <div>
        <div class="sh-eyebrow mb-2">Khoảng giá (VNĐ)</div>
        <div class="row g-2 mb-2">
            <div class="col-6">
                <input type="number"
                       name="min_price"
                       id="{{ $prefix }}-min-price"
                       value="{{ request('min_price') }}"
                       min="0"
                       step="50000"
                       class="form-control form-control-sm rounded-3"
                       placeholder="Từ">
            </div>
            <div class="col-6">
                <input type="number"
                       name="max_price"
                       id="{{ $prefix }}-max-price"
                       value="{{ request('max_price') }}"
                       min="0"
                       step="50000"
                       class="form-control form-control-sm rounded-3"
                       placeholder="Đến">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <button type="button"
                    class="btn btn-sm btn-light border rounded-pill px-2 py-0"
                    style="font-size:0.72rem;"
                    data-price-preset="0,2000000">Dưới 2 triệu</button>
            <button type="button"
                    class="btn btn-sm btn-light border rounded-pill px-2 py-0"
                    style="font-size:0.72rem;"
                    data-price-preset="2000000,3500000">2tr – 3.5tr</button>
            <button type="button"
                    class="btn btn-sm btn-light border rounded-pill px-2 py-0"
                    style="font-size:0.72rem;"
                    data-price-preset="3500000,">Trên 3.5tr</button>
        </div>
    </div>

    {{-- Chỉ hiện giảm giá --}}
    <div class="form-check">
        <input class="form-check-input"
               type="checkbox"
               name="sale"
               value="1"
               id="{{ $prefix }}-sale"
               @checked(request()->boolean('sale'))>
        <label class="form-check-label small fw-medium" for="{{ $prefix }}-sale">
            Chỉ hiển thị sản phẩm đang Sale
        </label>
    </div>

    <div class="d-grid gap-2 pt-2 border-top">
        <button type="submit" class="btn btn-sh-primary btn-sm">
            <i class="bi bi-funnel me-1"></i> Áp dụng bộ lọc
        </button>
        <a href="{{ route('shop.products.index') }}" class="btn btn-sh-outline btn-sm">
            Xóa bộ lọc
        </a>
    </div>
</form>
