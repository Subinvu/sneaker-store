@extends('shop.layouts.app')

@section('title', 'Đăng ký tài khoản — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 460px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center bg-dark text-white fw-bold rounded-3 mb-3"
                      style="width: 42px; height: 42px; font-size: 0.95rem; letter-spacing: 0.05em;">SH</span>
                <h1 class="h4 fw-bold mb-1">Tạo tài khoản mới</h1>
                <p class="text-muted small mb-0">Đăng ký để theo dõi đơn hàng, lưu yêu thích và nhận ưu đãi.</p>
            </div>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <x-input name="name"
                         type="text"
                         label="Họ và tên"
                         placeholder="Nguyễn Văn A"
                         autocomplete="name"
                         autofocus
                         required />

                <x-input name="email"
                         type="email"
                         label="Email"
                         placeholder="ban@example.com"
                         autocomplete="username"
                         required />

                <x-input name="password"
                         type="password"
                         label="Mật khẩu"
                         placeholder="Tối thiểu 8 ký tự"
                         autocomplete="new-password"
                         required />

                <x-input name="password_confirmation"
                         type="password"
                         label="Xác nhận mật khẩu"
                         placeholder="Nhập lại mật khẩu"
                         autocomplete="new-password"
                         required />

                <button type="submit" class="btn btn-sh-primary w-100 py-2 mt-2">
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top small text-muted">
                Đã có tài khoản?
                <a href="{{ route('login') }}" class="text-dark fw-semibold text-decoration-underline">Đăng nhập</a>
            </div>
        </div>
    </section>
@endsection
