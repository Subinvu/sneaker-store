@extends('admin.layouts.main')

@section('title', 'Chỉnh sửa Mã giảm giá — SneakerHub Admin')
@section('page_title', 'Chỉnh sửa mã giảm giá')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.coupons.index') }}" class="text-muted">Mã giảm giá</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Chỉnh sửa Mã giảm giá</h1>
            <p class="text-muted small mb-0">
                Đang chỉnh sửa mã <strong class="text-dark">{{ $coupon->code }}</strong>
                · Đã sử dụng <strong class="text-dark">{{ $coupon->used_count }}</strong> lượt
                @if($coupon->orders_count > 0)
                    ({{ $coupon->orders_count }} đơn hàng)
                @endif
            </p>
        </div>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-sm btn-sh-outline">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form action="{{ route('admin.coupons.update', $coupon) }}" method="POST">
            @csrf
            @method('PUT')

            @include('admin.coupons._form', ['coupon' => $coupon])

            <div class="d-flex flex-wrap gap-2 pt-3 mt-3 border-top">
                <button type="submit" class="btn btn-sh-primary btn-sm px-4">
                    <i class="bi bi-check2 me-1"></i> Cập nhật mã giảm giá
                </button>
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-sh-outline btn-sm px-3">Hủy</a>
            </div>
        </form>
    </div>
@endsection
