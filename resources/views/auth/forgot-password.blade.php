@extends('shop.layouts.app')

@section('title', 'Quên mật khẩu — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 440px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center bg-light border rounded-3 mb-3"
                      style="width: 44px; height: 44px;">
                    <i class="bi bi-key fs-5 text-dark"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Quên mật khẩu?</h1>
                <p class="text-muted small mb-0">Nhập địa chỉ email đã đăng ký, chúng tôi sẽ gửi liên kết đặt lại mật khẩu cho bạn.</p>
            </div>

            @if(session('status'))
                <x-alert type="success" class="mb-3">{{ session('status') }}</x-alert>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <x-input name="email"
                         type="email"
                         label="Email đã đăng ký"
                         placeholder="ban@example.com"
                         autofocus
                         required />

                <button type="submit" class="btn btn-sh-primary w-100 py-2 mt-2">
                    Gửi liên kết đặt lại mật khẩu
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top small">
                <a href="{{ route('login') }}" class="text-muted text-decoration-underline">
                    <i class="bi bi-arrow-left me-1"></i> Quay lại trang đăng nhập
                </a>
            </div>
        </div>
    </section>
@endsection
