@extends('shop.layouts.app')

@section('title', 'Đăng nhập — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 440px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center bg-dark text-white fw-bold rounded-3 mb-3"
                      style="width: 42px; height: 42px; font-size: 0.95rem; letter-spacing: 0.05em;">SH</span>
                <h1 class="h4 fw-bold mb-1">Đăng nhập</h1>
                <p class="text-muted small mb-0">Chào mừng bạn quay lại SneakerHub.</p>
            </div>

            @if(session('status'))
                <x-alert type="success" class="mb-3">{{ session('status') }}</x-alert>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <x-input name="email"
                         type="email"
                         label="Email"
                         placeholder="ban@example.com"
                         autocomplete="username"
                         autofocus
                         required />

                <x-input name="password"
                         type="password"
                         label="Mật khẩu"
                         placeholder="Nhập mật khẩu của bạn"
                         autocomplete="current-password"
                         required />

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input id="remember_me" type="checkbox" class="form-check-input" name="remember" @checked(old('remember'))>
                        <label for="remember_me" class="form-check-label small text-muted">Ghi nhớ đăng nhập</label>
                    </div>

                    @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="small text-muted text-decoration-underline">
                            Quên mật khẩu?
                        </a>
                    @endif
                </div>

                <button type="submit" class="btn btn-sh-primary w-100 py-2">
                    Đăng nhập
                </button>
            </form>

            @if(Route::has('register'))
                <div class="text-center mt-4 pt-3 border-top small text-muted">
                    Chưa có tài khoản?
                    <a href="{{ route('register') }}" class="text-dark fw-semibold text-decoration-underline">Đăng ký ngay</a>
                </div>
            @endif
        </div>
    </section>
@endsection
