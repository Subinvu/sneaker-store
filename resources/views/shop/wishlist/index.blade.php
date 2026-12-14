@extends('shop.layouts.app')

@section('title', 'Sản phẩm yêu thích — SneakerHub')

@section('content')
    <div class="container py-3 py-md-4">
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('shop.home') }}" class="text-muted">Trang chủ</a></li>
                <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Sản phẩm yêu thích</li>
            </ol>
        </nav>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 pb-3 mb-4 border-bottom">
            <div>
                <div class="sh-eyebrow mb-1">My Wishlist</div>
                <h1 class="h3 fw-bold mb-1">Sản phẩm yêu thích</h1>
                <p class="text-muted small mb-0">
                    Bạn đang lưu <strong class="text-dark" data-wishlist-count="1">{{ $sneakers->total() }}</strong> mẫu giày yêu thích.
                </p>
            </div>
            <a href="{{ route('shop.products.index') }}" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-grid me-1"></i> Tiếp tục khám phá
            </a>
        </div>

        <div id="wishlist-empty-state" class="border rounded-4 p-5 text-center bg-light {{ $sneakers->isEmpty() ? '' : 'd-none' }}">
            <i class="bi bi-heart fs-1 text-muted d-block mb-3"></i>
            <h2 class="h5 fw-semibold mb-2">Danh sách yêu thích đang trống</h2>
            <p class="text-muted small mb-4">
                Nhấn vào biểu tượng trái tim trên mỗi đôi giày để lưu lại và theo dõi nhanh hơn.
            </p>
            <a href="{{ route('shop.products.index') }}" class="btn btn-sh-primary btn-sm">
                Khám phá bộ sưu tập
            </a>
        </div>

        @if($sneakers->isNotEmpty())
            <div id="wishlist-grid" class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                @foreach($sneakers as $sneaker)
                    <div class="col" data-wishlist-card="1">
                        <x-sneaker-card :sneaker="$sneaker" :wishlisted="true" />
                    </div>
                @endforeach
            </div>

            @if($sneakers->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $sneakers->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
