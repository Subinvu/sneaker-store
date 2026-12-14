@extends('shop.layouts.app')

@section('title', 'Xác nhận mật khẩu — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 440px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center bg-light border rounded-3 mb-3"
                      style="width: 44px; height: 44px;">
                    <i class="bi bi-shield-lock fs-5 text-dark"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Xác nhận mật khẩu</h1>
                <p class="text-muted small mb-0">Đây là khu vực bảo mật. Vui lòng nhập lại mật khẩu của bạn trước khi tiếp tục.</p>
            </div>

            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf

                <x-input name="password"
                         type="password"
                         label="Mật khẩu hiện tại"
                         autocomplete="current-password"
                         autofocus
                         required />

                <button type="submit" class="btn btn-sh-primary w-100 py-2 mt-2">
                    Xác nhận
                </button>
            </form>
        </div>
    </section>
@endsection
