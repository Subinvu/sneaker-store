@extends('shop.layouts.app')

@section('title', 'Đặt lại mật khẩu — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 440px;">
            <div class="text-center mb-4">
                <h1 class="h4 fw-bold mb-1">Đặt lại mật khẩu</h1>
                <p class="text-muted small mb-0">Tạo mật khẩu mới cho tài khoản SneakerHub của bạn.</p>
            </div>

            <form method="POST" action="{{ route('password.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <x-input name="email"
                         type="email"
                         label="Email"
                         :value="$request->email"
                         autocomplete="username"
                         autofocus
                         required />

                <x-input name="password"
                         type="password"
                         label="Mật khẩu mới"
                         autocomplete="new-password"
                         required />

                <x-input name="password_confirmation"
                         type="password"
                         label="Xác nhận mật khẩu mới"
                         autocomplete="new-password"
                         required />

                <button type="submit" class="btn btn-sh-primary w-100 py-2 mt-2">
                    Cập nhật mật khẩu
                </button>
            </form>
        </div>
    </section>
@endsection
