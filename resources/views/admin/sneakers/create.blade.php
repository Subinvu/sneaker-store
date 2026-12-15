@extends('admin.layouts.main')

@section('title', 'Thêm sản phẩm | SneakerHub')
@section('page_title', 'Thêm sản phẩm')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.sneakers.index') }}" class="text-muted">Sản phẩm</a>
    </li>
    <li class="breadcrumb-item active">Thêm mới</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h4 fw-bold mb-0">Thêm sản phẩm mới</h1>
        <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại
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
