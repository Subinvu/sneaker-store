@extends('admin.layouts.main')

@section('title', 'Chỉnh sửa ' . $sneaker->name . ' — SneakerHub Admin')
@section('page_title', 'Chỉnh sửa sản phẩm Sneaker')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.sneakers.index') }}" class="text-muted">Sản phẩm Sneaker</a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('admin.sneakers.show', $sneaker) }}" class="text-muted">{{ $sneaker->style_code }}</a>
    </li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Chỉnh sửa: {{ $sneaker->name }}</h1>
            <p class="text-muted small mb-0">
                Style Code: <span class="font-monospace text-dark">{{ $sneaker->style_code }}</span>
                · Slug hiện tại: <span class="font-monospace">{{ $sneaker->slug }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.sneakers.show', $sneaker) }}" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-eye me-1"></i> Xem chi tiết
            </a>
            <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-arrow-left me-1"></i> Danh sách
            </a>
        </div>
    </div>

    <form method="POST"
          action="{{ route('admin.sneakers.update', $sneaker) }}"
          enctype="multipart/form-data"
          novalidate>
        @csrf
        @method('PUT')
        @include('admin.sneakers._form')
    </form>

    {{-- Form ẩn tách biệt để xóa lẻ ảnh Gallery (tránh lồng thẻ <form>) --}}
    <form id="delete-gallery-image-form" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endsection
