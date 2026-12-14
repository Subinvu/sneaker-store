@extends('admin.layouts.main')

@section('title', 'Chỉnh sửa Banner — SneakerHub Admin')
@section('page_title', 'Chỉnh sửa banner')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}" class="text-muted">Banner trang chủ</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Chỉnh sửa Banner</h1>
            <p class="text-muted small mb-0">
                Đang chỉnh sửa <strong class="text-dark">{{ $banner->title }}</strong>.
            </p>
        </div>
        <a href="{{ route('admin.banners.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form action="{{ route('admin.banners.update', $banner) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.banners._form', ['banner' => $banner])

            <div class="d-flex flex-wrap gap-2 pt-3 mt-3 border-top">
                <button type="submit" class="btn btn-sh-primary btn-sm px-4">
                    <i class="bi bi-check2 me-1"></i> Cập nhật banner
                </button>
                <a href="{{ route('admin.banners.index') }}" class="btn btn-sh-outline btn-sm px-3">Hủy</a>
            </div>
        </form>
    </div>
@endsection
