@extends('shop.layouts.app')

@section('title', $sneaker->name . ' — SneakerHub')

@section('content')
    @php
        $fitLabels = [
            'true_to_size' => ['label' => 'Đúng size (True to size)', 'note' => 'Form chuẩn — nên chọn đúng size EU bạn thường mang.'],
            'runs_small' => ['label' => 'Form ôm (Nên tăng 0.5 size)', 'note' => 'Form hơi ôm ngang; chân bè hoặc thích đi thoải mái nên tăng 0.5–1 size.'],
            'runs_large' => ['label' => 'Form rộng (Có thể giảm 0.5 size)', 'note' => 'Form hơi rộng chiều dài; chân thon có thể cân nhắc lùi 0.5 size.'],
        ];
        $fitInfo = $fitLabels[$sneaker->fit_note] ?? $fitLabels['true_to_size'];
        $initialImage = $pdpPayload['images'][0] ?? ['url' => $sneaker->thumb_url, 'caption' => $sneaker->name];
    @endphp

    <div class="container py-3 py-md-4">
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3 mb-md-4">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('shop.home') }}" class="text-muted">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.products.index') }}" class="text-muted">Tất cả giày</a></li>
                @if($sneaker->brand)
                    <li class="breadcrumb-item">
                        <a href="{{ route('shop.products.index', ['brand' => $sneaker->brand->slug]) }}" class="text-muted">
                            {{ $sneaker->brand->name }}
                        </a>
                    </li>
                @endif
                <li class="breadcrumb-item active text-dark fw-medium text-truncate" style="max-width: 240px;" aria-current="page">
                    {{ $sneaker->name }}
                </li>
            </ol>
        </nav>

        {{-- Main Product Grid --}}
        <div class="row g-4 g-lg-5 mb-5">
            {{-- Cột trái: Gallery ảnh lớn + Dải thumbnail --}}
            <div class="col-lg-7">
                <div class="position-relative rounded-4 overflow-hidden mb-3" style="background-color: #F5F5F5; aspect-ratio: 4 / 3;">
                    <img id="pdp-main-image"
                         src="{{ $initialImage['url'] }}"
                         alt="{{ $initialImage['caption'] }}"
                         class="w-100 h-100 object-fit-cover">

                    @if($sneaker->discount_percent > 0)
                        <span class="sh-sale-tag fs-6 px-3 py-1">-{{ $sneaker->discount_percent }}%</span>
                    @elseif($sneaker->is_featured)
                        <span class="sh-sale-tag px-3 py-1" style="background-color: #111111;">NỔI BẬT</span>
                    @endif

                    <button type="button"
                            id="pdp-gallery-prev"
                            class="btn btn-light btn-sm rounded-circle position-absolute top-50 start-0 translate-middle-y ms-2 shadow-sm d-none"
                            style="width: 36px; height: 36px;"
                            aria-label="Ảnh trước">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button"
                            id="pdp-gallery-next"
                            class="btn btn-light btn-sm rounded-circle position-absolute top-50 end-0 translate-middle-y me-2 shadow-sm d-none"
                            style="width: 36px; height: 36px;"
                            aria-label="Ảnh sau">
                        <i class="bi bi-chevron-right"></i>
                    </button>

                    <div id="pdp-main-caption"
                         class="position-absolute bottom-0 start-0 m-3 px-2 py-1 rounded-2 bg-dark bg-opacity-75 text-white small {{ empty($initialImage['caption']) ? 'd-none' : '' }}">
                        {{ $initialImage['caption'] }}
                    </div>
                </div>

                {{-- Dải Thumbnail (render động theo màu từ pdp.js) --}}
                <div id="pdp-thumbnail-strip" class="d-flex gap-2 overflow-auto pb-1"></div>
            </div>

            {{-- Cột phải: Thông tin, Chọn màu, Chọn Size, Mua hàng --}}
            <div class="col-lg-5">
                <div class="d-flex flex-wrap align-items-center gap-2 sh-eyebrow mb-2">
                    <span>{{ $sneaker->brand->name ?? 'SneakerHub' }}</span>
                    @if($sneaker->category)
                        <span>·</span>
                        <span>{{ $sneaker->category->name }}</span>
                    @endif
                    <span>·</span>
                    <span>SKU gốc: {{ $sneaker->style_code }}</span>
                </div>

                <h1 class="h3 fw-bold mb-2" style="letter-spacing: -0.02em;">{{ $sneaker->name }}</h1>

                {{-- Tóm tắt đánh giá --}}
                <div class="d-flex align-items-center gap-3 mb-3 small">
                    <a href="#reviews" class="d-inline-flex align-items-center gap-1 text-dark">
                        @if($reviewStats['total'] > 0)
                            <i class="bi bi-star-fill text-warning"></i>
                            <span class="fw-semibold">{{ number_format($reviewStats['avg_rating'], 1) }}</span>
                            <span class="text-muted">({{ $reviewStats['total'] }} đánh giá)</span>
                        @else
                            <i class="bi bi-star text-muted"></i>
                            <span class="text-muted">Chưa có đánh giá</span>
                        @endif
                    </a>
                    <span class="text-muted">·</span>
                    <span class="text-muted">Giới tính: <strong class="text-dark">{{ $genders[$sneaker->gender] ?? 'Unisex' }}</strong></span>
                </div>

                {{-- Giá bán --}}
                <div class="d-flex align-items-baseline gap-2 mb-4 pb-3 border-bottom">
                    <span id="pdp-price" class="fs-3 fw-bold sh-price">
                        {{ number_format($sneaker->effective_price, 0, ',', '.') }} ₫
                    </span>
                    @if($sneaker->discount_percent > 0)
                        <span class="sh-price-old fs-6">
                            {{ number_format($sneaker->price, 0, ',', '.') }} ₫
                        </span>
                        <span class="sh-badge sh-badge-danger ms-1">Tiết kiệm {{ $sneaker->discount_percent }}%</span>
                    @endif
                </div>

                {{-- Chọn Màu sắc --}}
                @if($availableColors->isNotEmpty())
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold">
                                Phối màu: <span id="pdp-selected-color-name" class="fw-normal text-muted"></span>
                            </span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($availableColors as $color)
                                <button type="button"
                                        data-pdp-color-btn="1"
                                        data-color-id="{{ $color->id }}"
                                        data-color-name="{{ $color->name }}"
                                        class="btn btn-sm btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-2 px-3 py-1 bg-white text-dark">
                                    <span class="sh-swatch-dot" style="background-color: {{ $color->hex_code ?? '#d1d5db' }};"></span>
                                    <span class="small">{{ $color->name }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Lưới chọn Size EU + Modal Bảng quy đổi Size --}}
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold">Chọn Size (EU)</span>
                        <button type="button"
                                class="btn btn-link btn-sm p-0 text-dark text-decoration-underline small"
                                data-bs-toggle="modal"
                                data-bs-target="#sizeGuideModal">
                            <i class="bi bi-rulers me-1"></i>Bảng quy đổi Size
                        </button>
                    </div>

                    <div id="pdp-size-grid" class="row row-cols-3 row-cols-sm-4 g-2">
                        @foreach($sortedVariants->where('color_id', $initialColorId) as $variant)
                            <div class="col">
                                <button type="button" class="sh-size-tile w-100" @disabled($variant->stock <= 0)>
                                    EU {{ $variant->size->eu_size }}
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                        <div id="pdp-stock-hint" class="small text-muted"></div>
                        <div class="small text-muted">Mã biến thể: <span id="pdp-sku" class="fw-medium text-dark">—</span></div>
                    </div>
                </div>

                {{-- Tư vấn Form giày (fit_note) --}}
                <div class="rounded-3 p-3 mb-4 border" style="background-color: #F5F5F5;">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle text-dark mt-1"></i>
                        <div class="small">
                            <div class="fw-semibold">{{ $fitInfo['label'] }}</div>
                            <div class="text-muted">{{ $fitInfo['note'] }}</div>
                        </div>
                    </div>
                </div>

                {{-- Số lượng + Nút Thêm vào giỏ hàng + Wishlist --}}
                <div class="d-flex flex-column gap-2 mb-4">
                    <div class="d-flex align-items-stretch gap-2">
                        <div class="input-group flex-shrink-0" style="width: 144px;">
                            <button type="button"
                                    id="pdp-qty-minus"
                                    class="btn btn-outline-secondary rounded-start-3 px-2"
                                    @disabled($isOutOfStock)
                                    aria-label="Giảm số lượng">
                                <i class="bi bi-dash"></i>
                            </button>
                            <input type="number"
                                   id="pdp-qty-input"
                                   class="form-control text-center fw-semibold px-1 sh-qty-input"
                                   value="1"
                                   min="1"
                                   @disabled($isOutOfStock)
                                   aria-label="Số lượng">
                            <button type="button"
                                    id="pdp-qty-plus"
                                    class="btn btn-outline-secondary rounded-end-3 px-2"
                                    @disabled($isOutOfStock)
                                    aria-label="Tăng số lượng">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>

                        @if($isOutOfStock)
                            <button type="button"
                                    id="pdp-add-to-cart-btn"
                                    class="btn btn-sh-primary flex-grow-1 py-2"
                                    disabled>
                                <i class="bi bi-bag-x me-1"></i> Tạm hết hàng
                            </button>
                        @else
                            <button type="button"
                                    id="pdp-add-to-cart-btn"
                                    class="btn btn-sh-primary flex-grow-1 py-2">
                                <i class="bi bi-bag-plus me-1"></i> Thêm vào giỏ hàng
                            </button>
                        @endif
                    </div>

                    <button type="button"
                            data-wishlist-toggle="1"
                            data-sneaker-id="{{ $sneaker->id }}"
                            aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
                            class="btn btn-sh-outline w-100 d-inline-flex align-items-center justify-content-center gap-2 py-2">
                        <i class="bi {{ $isWishlisted ? 'bi-heart-fill text-danger' : 'bi-heart' }}"></i>
                        <span data-wishlist-label="1">{{ $isWishlisted ? 'Đã yêu thích' : 'Lưu vào yêu thích' }}</span>
                    </button>
                </div>

                {{-- Thông số & Mô tả chi tiết --}}
                <div class="border-top pt-3">
                    <h2 class="h6 fw-bold mb-2">Thông tin sản phẩm</h2>
                    @if($sneaker->description)
                        <p class="small text-muted mb-3">{{ $sneaker->description }}</p>
                    @endif
                    <dl class="row small mb-0 g-2">
                        @if($sneaker->silhouette)
                            <dt class="col-5 text-muted fw-normal">Dòng sản phẩm</dt>
                            <dd class="col-7 fw-medium mb-0">{{ $sneaker->silhouette }}</dd>
                        @endif
                        @if($sneaker->upper_material)
                            <dt class="col-5 text-muted fw-normal">Chất liệu thân</dt>
                            <dd class="col-7 fw-medium mb-0">{{ $sneaker->upper_material }}</dd>
                        @endif
                        @if($sneaker->release_date)
                            <dt class="col-5 text-muted fw-normal">Ngày phát hành</dt>
                            <dd class="col-7 fw-medium mb-0">{{ $sneaker->release_date->format('d/m/Y') }}</dd>
                        @endif
                        <dt class="col-5 text-muted fw-normal">Chính sách</dt>
                        <dd class="col-7 fw-medium mb-0">Chính hãng 100% · Đổi size trong 7 ngày</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Khu vực Đánh giá sản phẩm --}}
        <section id="reviews" class="border-top pt-5 mb-5">
            <div class="row g-4">
                {{-- Cột thống kê sao & Tỷ lệ Fit Feedback --}}
                <div class="col-lg-4">
                    <div class="border rounded-4 p-4 bg-white">
                        <div class="sh-eyebrow mb-1">Verified Reviews</div>
                        <h2 class="h5 fw-bold mb-3">Đánh giá từ khách hàng</h2>

                        <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                            <div class="display-5 fw-bold mb-0">
                                {{ $reviewStats['total'] > 0 ? number_format($reviewStats['avg_rating'], 1) : '—' }}
                            </div>
                            <div>
                                <div class="text-warning mb-1">
                                    @php $roundedAvg = (int) round($reviewStats['avg_rating']); @endphp
                                    @for($star = 1; $star <= 5; $star++)
                                        <i class="bi {{ $star <= $roundedAvg ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </div>
                                <div class="small text-muted">
                                    Dựa trên {{ $reviewStats['total'] }} đánh giá đã duyệt
                                </div>
                            </div>
                        </div>

                        {{-- Thống kê tỷ lệ fit_feedback --}}
                        @php
                            $fitTotal = max(1, $reviewStats['fit_answered']);
                            $fitRows = [
                                ['label' => 'Hơi chật (Runs small)', 'count' => $reviewStats['runs_small_count']],
                                ['label' => 'Vừa chân (True to size)', 'count' => $reviewStats['true_to_size_count']],
                                ['label' => 'Hơi rộng (Runs large)', 'count' => $reviewStats['runs_large_count']],
                            ];
                        @endphp
                        <div class="d-flex flex-column gap-2">
                            <div class="small fw-semibold mb-1">Cảm nhận kích cỡ thực tế</div>
                            @foreach($fitRows as $fitRow)
                                @php
                                    $pct = $reviewStats['fit_answered'] > 0
                                        ? (int) round(($fitRow['count'] / $fitTotal) * 100)
                                        : 0;
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>{{ $fitRow['label'] }}</span>
                                        <span>{{ $pct }}% ({{ $fitRow['count'] }})</span>
                                    </div>
                                    <div class="progress rounded-pill" style="height: 6px; background-color: #f3f4f6;">
                                        <div class="progress-bar bg-dark rounded-pill"
                                             role="progressbar"
                                             style="width: {{ $pct }}%;"
                                             aria-valuenow="{{ $pct }}"
                                             aria-valuemin="0"
                                             aria-valuemax="100"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Cột Form gửi đánh giá & Danh sách bình luận --}}
                <div class="col-lg-8">
                    {{-- Form gửi / cập nhật đánh giá --}}
                    <div class="border rounded-4 p-4 bg-white mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h6 fw-bold mb-0">
                                {{ $userReview ? 'Cập nhật đánh giá của bạn' : 'Viết đánh giá sản phẩm' }}
                            </h3>
                            @auth
                                @if($hasCompletedOrder)
                                    <span class="sh-badge sh-badge-success">
                                        <i class="bi bi-patch-check-fill"></i> Đã mua sản phẩm này
                                    </span>
                                @endif
                            @endauth
                        </div>

                        @auth
                            @if($hasCompletedOrder)
                                @if($userReview && ! $userReview->is_approved)
                                    <div class="alert alert-warning border-0 rounded-3 py-2 px-3 small mb-3">
                                        <i class="bi bi-eye-slash me-1"></i>
                                        Đánh giá của bạn hiện đang tạm ẩn và chờ kiểm duyệt hiển thị.
                                    </div>
                                @endif

                                <form action="{{ route('shop.reviews.store', $sneaker->id) }}" method="POST" class="d-flex flex-column gap-3">
                                    @csrf

                                    <div>
                                        <label class="form-label small fw-semibold mb-2">
                                            Chất lượng sản phẩm <span class="text-danger">*</span>
                                        </label>
                                        <div class="d-flex flex-wrap gap-2">
                                            @php
                                                $selectedRating = (int) old('rating', $userReview?->rating ?? 5);
                                            @endphp
                                            @for($star = 5; $star >= 1; $star--)
                                                <input type="radio"
                                                       class="btn-check"
                                                       name="rating"
                                                       id="review-rating-{{ $star }}"
                                                       value="{{ $star }}"
                                                       @checked($selectedRating === $star)>
                                                <label class="btn btn-sm btn-outline-dark rounded-3" for="review-rating-{{ $star }}">
                                                    {{ $star }} <i class="bi bi-star-fill text-warning"></i>
                                                </label>
                                            @endfor
                                        </div>
                                        @error('rating')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="form-label small fw-semibold mb-2">Cảm nhận form giày</label>
                                        @php
                                            $selectedFit = old('fit_feedback', $userReview?->fit_feedback ?? 'true_to_size');
                                        @endphp
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach(['runs_small' => 'Hơi chật', 'true_to_size' => 'Vừa chân', 'runs_large' => 'Hơi rộng'] as $fitKey => $fitText)
                                                <input type="radio"
                                                       class="btn-check"
                                                       name="fit_feedback"
                                                       id="review-fit-{{ $fitKey }}"
                                                       value="{{ $fitKey }}"
                                                       @checked($selectedFit === $fitKey)>
                                                <label class="btn btn-sm btn-outline-secondary rounded-pill px-3" for="review-fit-{{ $fitKey }}">
                                                    {{ $fitText }}
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('fit_feedback')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="review-comment" class="form-label small fw-semibold">Nhận xét chi tiết</label>
                                        <textarea id="review-comment"
                                                  name="comment"
                                                  rows="3"
                                                  maxlength="1000"
                                                  class="form-control rounded-3 @error('comment') is-invalid @enderror"
                                                  placeholder="Chia sẻ trải nghiệm về chất liệu, độ êm và size thực tế...">{{ old('comment', $userReview?->comment) }}</textarea>
                                        @error('comment')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn btn-sh-primary btn-sm px-4">
                                            {{ $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 p-3 rounded-3 bg-light">
                                    <div class="small text-muted">
                                        <i class="bi bi-bag-check me-1 text-dark"></i>
                                        Chỉ khách hàng đã mua và hoàn thành đơn hàng cho mẫu giày này mới có thể gửi đánh giá.
                                    </div>
                                    <a href="{{ route('shop.orders.index') }}" class="btn btn-sh-outline btn-sm flex-shrink-0">
                                        Đơn hàng của tôi
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 p-3 rounded-3 bg-light">
                                <div class="small text-muted">
                                    Đăng nhập tài khoản đã mua sản phẩm này để chia sẻ đánh giá thực tế.
                                </div>
                                <a href="{{ route('login') }}" class="btn btn-sh-primary btn-sm flex-shrink-0">
                                    Đăng nhập ngay
                                </a>
                            </div>
                        @endauth
                    </div>

                    {{-- Danh sách bình luận --}}
                    @forelse($reviews as $review)
                        <article class="border rounded-4 p-3 p-md-4 bg-white mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="fw-semibold small">{{ $review->user->name ?? 'Khách hàng' }}</span>
                                        @if($review->order_id)
                                            <span class="sh-badge sh-badge-success">
                                                <i class="bi bi-patch-check-fill"></i> Đã mua hàng
                                            </span>
                                        @endif
                                        @if($review->fit_feedback)
                                            @php
                                                $fitChip = match ($review->fit_feedback) {
                                                    'runs_small' => 'Hơi chật',
                                                    'runs_large' => 'Hơi rộng',
                                                    default => 'Vừa chân',
                                                };
                                            @endphp
                                            <span class="sh-badge sh-badge-neutral">Form: {{ $fitChip }}</span>
                                        @endif
                                    </div>
                                    <div class="text-warning small mt-1">
                                        @for($star = 1; $star <= 5; $star++)
                                            <i class="bi {{ $star <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                        @endfor
                                    </div>
                                </div>
                                <time class="text-muted small">{{ $review->created_at?->format('d/m/Y') }}</time>
                            </div>
                            @if($review->comment)
                                <p class="small text-dark mb-0">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @empty
                        <div class="border rounded-4 p-4 text-center bg-light">
                            <p class="text-muted small mb-0">Chưa có đánh giá nào cho mẫu giày này. Hãy là người đầu tiên chia sẻ cảm nhận!</p>
                        </div>
                    @endforelse

                    @if($reviews->hasPages())
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $reviews->fragment('reviews')->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Sản phẩm liên quan --}}
        @if($relatedSneakers->isNotEmpty())
            <section class="border-top pt-5">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <div class="sh-eyebrow">You May Also Like</div>
                        <h2 class="h4 fw-bold mb-0">Sản phẩm liên quan</h2>
                    </div>
                    <a href="{{ route('shop.products.index') }}" class="small fw-semibold text-dark text-decoration-underline">
                        Xem thêm <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                    @foreach($relatedSneakers as $related)
                        <div class="col">
                            <x-sneaker-card
                                :sneaker="$related"
                                :wishlisted="in_array($related->id, $wishlistIds, true)" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Modal Bảng quy đổi Size (EU / US / UK / CM) --}}
    <div class="modal fade" id="sizeGuideModal" tabindex="-1" aria-labelledby="sizeGuideModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <div class="sh-eyebrow">Size Chart</div>
                        <h5 class="modal-title fw-bold" id="sizeGuideModalLabel">Bảng quy đổi kích cỡ giày chuẩn</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center small mb-3">
                            <thead class="table-light">
                                <tr>
                                    <th>Size EU</th>
                                    <th>Size US</th>
                                    <th>Size UK</th>
                                    <th>Chiều dài bàn chân (cm)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($allSizes as $sizeRow)
                                    <tr>
                                        <td class="fw-semibold">{{ $sizeRow->eu_size }}</td>
                                        <td>{{ $sizeRow->us_size ?? '—' }}</td>
                                        <td>{{ $sizeRow->uk_size ?? '—' }}</td>
                                        <td>{{ $sizeRow->foot_length_cm ? number_format((float) $sizeRow->foot_length_cm, 1) . ' cm' : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-muted py-3">Chưa có dữ liệu bảng size.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="rounded-3 p-3 bg-light small text-muted">
                        <div class="fw-semibold text-dark mb-1">Mẹo đo chân chọn size chính xác:</div>
                        <ul class="mb-0 ps-3">
                            <li>Đo chiều dài bàn chân vào cuối ngày (từ gót đến đầu ngón dài nhất) khi đang đứng thẳng.</li>
                            <li>Cộng thêm 0.5 cm dự phòng cho vớ dày hoặc mũi chân thoải mái khi di chuyển.</li>
                            <li>Nếu bàn chân bè ngang, ưu tiên tăng 0.5–1 size đối với các mẫu có ghi chú <em>Form ôm</em>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="pdp-data">@json($pdpPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/pdp.js') }}?v={{ filemtime(public_path('js/pdp.js')) }}" defer></script>
@endpush
