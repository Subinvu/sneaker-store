@extends('admin.layouts.main')

@section('title', 'Chỉnh sửa Thương hiệu — SneakerHub Admin')
@section('page_title', 'Chỉnh sửa thương hiệu')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.brands.index') }}" class="text-muted">Thương hiệu</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Chỉnh sửa Thương hiệu</h1>
            <p class="text-muted small mb-0">
                Đang chỉnh sửa <strong class="text-dark">{{ $brand->name }}</strong>
                · Hiện có <strong class="text-dark">{{ $brand->sneakers_count }}</strong> sản phẩm thuộc thương hiệu này.
            </p>
        </div>
        <a href="{{ route('admin.brands.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form action="{{ route('admin.brands.update', $brand) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.brands._form', ['brand' => $brand])

            <div class="d-flex flex-wrap gap-2 pt-3 mt-3 border-top">
                <button type="submit" class="btn btn-sh-primary btn-sm px-4">
                    <i class="bi bi-check2 me-1"></i> Cập nhật thương hiệu
                </button>
                <a href="{{ route('admin.brands.index') }}" class="btn btn-sh-outline btn-sm px-3">Hủy</a>
            </div>
        </form>
    </div>
@endsection
