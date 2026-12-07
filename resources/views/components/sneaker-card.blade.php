@props([
    'sneaker',
    'detailUrl' => null,
])

@php
    $url = $detailUrl ?? (Route::has('shop.products.show') ? route('shop.products.show', $sneaker->slug) : '#');
    $colors = $sneaker->relationLoaded('variants')
        ? $sneaker->variants->pluck('color')->filter()->unique('id')->take(5)
        : collect();
    $discount = $sneaker->discount_percent;
@endphp

<article class="sh-product-card">
    <div class="sh-card-media mb-2">
        <a href="{{ $url }}" class="d-block w-100 h-100">
            <img src="{{ $sneaker->thumb_url }}" alt="{{ $sneaker->name }}" loading="lazy">
        </a>

        @if($discount > 0)
            <span class="sh-sale-tag">-{{ $discount }}%</span>
        @elseif($sneaker->is_featured)
            <span class="sh-sale-tag" style="background-color:#111111;">NỔI BẬT</span>
        @endif

        <button type="button"
                class="sh-wishlist-btn"
                title="Lưu vào yêu thích"
                data-sneaker-id="{{ $sneaker->id }}">
            <i class="bi bi-heart"></i>
        </button>
    </div>

    <div class="pt-1 d-flex flex-column flex-grow-1">
        @if($colors->isNotEmpty())
            <div class="d-flex align-items-center gap-1 mb-1">
                @foreach($colors as $color)
                    <span class="sh-swatch-dot"
                          style="background-color: {{ $color->hex_code ?? '#d1d5db' }};"
                          title="{{ $color->name }}"></span>
                @endforeach
            </div>
        @endif

        <div class="sh-eyebrow mb-1">
            {{ $sneaker->brand->name ?? 'Sneaker' }}
            @if($sneaker->category)
                · {{ $sneaker->category->name }}
            @endif
        </div>

        <h3 class="sh-card-title mb-2">
            <a href="{{ $url }}">{{ $sneaker->name }}</a>
        </h3>

        <div class="mt-auto d-flex align-items-baseline gap-2 flex-wrap">
            <span class="sh-price">{{ number_format($sneaker->effective_price, 0, ',', '.') }} ₫</span>
            @if($discount > 0)
                <span class="sh-price-old">{{ number_format($sneaker->price, 0, ',', '.') }} ₫</span>
            @endif
        </div>
    </div>
</article>
