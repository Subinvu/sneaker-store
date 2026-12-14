@extends('admin.layouts.main')

@section('title', 'Thêm Danh mục — SneakerHub Admin')
@section('page_title', 'Thêm danh mục mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}" class="text-muted">Danh mục</a></li>
    <li class="breadcrumb-item active">Thêm mới</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Thêm Danh mục mới</h1>
            <p class="text-muted small mb-0">Tạo nhóm phân loại sản phẩm mới cho SneakerHub.</p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf

            @include('admin.categories._form')

            <div class="d-flex flex-wrap gap-2 pt-3 mt-3 border-top">
                <button type="submit" class="btn btn-sh-primary btn-sm px-4">
                    <i class="bi bi-check2 me-1"></i> Lưu danh mục
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sh-outline btn-sm px-3">Hủy</a>
            </div>
        </form>
    </div>
@endsection
