@extends('admin.layouts.main')

@section('title', 'Thêm sản phẩm Sneaker — SneakerHub Admin')
@section('page_title', 'Thêm sản phẩm Sneaker')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.sneakers.index') }}" class="text-muted">Sản phẩm Sneaker</a>
    </li>
    <li class="breadcrumb-item active">Thêm mới</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Thêm sản phẩm Sneaker mới</h1>
            <p class="text-muted small mb-0">
                Nhập thông tin sản phẩm, tải ảnh đại diện / gallery và cấu hình danh sách biến thể Màu × Size × Tồn kho.
            </p>
        </div>
        <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <form method="POST"
          action="{{ route('admin.sneakers.store') }}"
          enctype="multipart/form-data"
          novalidate>
        @csrf
        @include('admin.sneakers._form')
    </form>
@endsection
