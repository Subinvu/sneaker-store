@extends('shop.layouts.app')

@section('title', 'Xác minh email — SneakerHub')

@section('content')
    <section class="container py-5">
        <div class="mx-auto bg-white border rounded-4 p-4 p-md-5" style="max-width: 480px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center bg-light border rounded-3 mb-3"
                      style="width: 44px; height: 44px;">
                    <i class="bi bi-envelope-check fs-5 text-dark"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Xác minh địa chỉ email</h1>
                <p class="text-muted small mb-0">
                    Cảm ơn bạn đã đăng ký! Vui lòng mở hộp thư và nhấp vào liên kết xác minh chúng tôi vừa gửi.
                </p>
            </div>

            @if(session('status') == 'verification-link-sent')
                <x-alert type="success" class="mb-3">
                    Liên kết xác minh mới đã được gửi tới địa chỉ email bạn đã đăng ký.
                </x-alert>
            @endif

            <div class="d-flex flex-column gap-2">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-sh-primary w-100 py-2">
                        Gửi lại email xác minh
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sh-outline w-100 py-2">
                        Đăng xuất
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
