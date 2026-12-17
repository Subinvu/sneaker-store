@extends('shop.layouts.app')

@section('title', 'Tài khoản cá nhân — SneakerHub')

@section('content')
    <section class="container py-4 py-md-5" style="max-width: 920px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <div class="sh-eyebrow">Quản lý tài khoản</div>
                <h1 class="h4 fw-bold mb-0">Hồ sơ của {{ $user->name }}</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <x-status-badge :status="$user->role" />
                @can('access-admin')
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-sh-outline">
                        <i class="bi bi-speedometer2 me-1"></i> Vào Admin
                    </a>
                @endcan
            </div>
        </div>

        <div class="d-flex flex-column gap-4">
            {{-- 1. Thông tin cá nhân (name, email, phone, address) --}}
            <div class="bg-white border rounded-4 p-4">
                <h2 class="h6 fw-bold mb-1">Thông tin cá nhân</h2>
                <p class="text-muted small mb-4">Cập nhật họ tên, email, số điện thoại và địa chỉ liên hệ của bạn.</p>

                <form id="send-verification" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                </form>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-input name="name" label="Họ và tên" :value="$user->name" autocomplete="name" required />
                        </div>
                        <div class="col-md-6">
                            <x-input name="email" type="email" label="Email" :value="$user->email" autocomplete="username" required />
                        </div>
                        <div class="col-md-6">
                            <x-input name="phone" type="tel" label="Số điện thoại" :value="$user->phone" placeholder="Nhập số điện thoại 10 chữ số" maxlength="15" autocomplete="tel" />
                        </div>
                        <div class="col-md-6">
                            <x-input name="address" label="Địa chỉ liên hệ" :value="$user->address" placeholder="Số nhà, tên đường, phường/xã, tỉnh/thành phố..." autocomplete="street-address" />
                        </div>
                    </div>

                    @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <div class="alert alert-warning small rounded-3 border-0 mt-2">
                            Email của bạn chưa được xác minh.
                            <button form="send-verification" class="btn btn-link btn-sm p-0 align-baseline text-dark fw-semibold">
                                Gửi lại email xác minh
                            </button>
                            @if(session('status') === 'verification-link-sent')
                                <div class="text-success mt-1">Đã gửi liên kết xác minh mới tới email của bạn.</div>
                            @endif
                        </div>
                    @endif

                    <div class="mt-3 pt-3 border-top d-flex align-items-center gap-3">
                        <button type="submit" class="btn btn-sh-primary">
                            <i class="bi bi-check-lg me-1"></i> Lưu thay đổi
                        </button>
                        @if(session('status') === 'profile-updated')
                            <span class="small text-success fw-medium"><i class="bi bi-check-circle me-1"></i>Đã lưu</span>
                        @endif
                    </div>
                </form>
            </div>

            {{-- 2. Đổi mật khẩu --}}
            <div class="bg-white border rounded-4 p-4">
                <h2 class="h6 fw-bold mb-1">Đổi mật khẩu</h2>
                <p class="text-muted small mb-4">Sử dụng mật khẩu mạnh tối thiểu 8 ký tự để bảo vệ tài khoản.</p>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="update_password_current_password" class="form-label fw-medium small mb-1">Mật khẩu hiện tại</label>
                            <div class="input-group">
                                <input id="update_password_current_password"
                                       name="current_password"
                                       type="password"
                                       autocomplete="current-password"
                                       class="form-control {{ $errors->updatePassword->has('current_password') ? 'is-invalid' : '' }}">
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="update_password_current_password" aria-label="Hiện hoặc ẩn mật khẩu">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @foreach($errors->updatePassword->get('current_password') as $msg)
                                <div class="invalid-feedback d-block">{{ $msg }}</div>
                            @endforeach
                        </div>

                        <div class="col-md-4">
                            <label for="update_password_password" class="form-label fw-medium small mb-1">Mật khẩu mới</label>
                            <div class="input-group">
                                <input id="update_password_password"
                                       name="password"
                                       type="password"
                                       autocomplete="new-password"
                                       class="form-control {{ $errors->updatePassword->has('password') ? 'is-invalid' : '' }}">
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="update_password_password" aria-label="Hiện hoặc ẩn mật khẩu">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @foreach($errors->updatePassword->get('password') as $msg)
                                <div class="invalid-feedback d-block">{{ $msg }}</div>
                            @endforeach
                        </div>

                        <div class="col-md-4">
                            <label for="update_password_password_confirmation" class="form-label fw-medium small mb-1">Xác nhận mật khẩu mới</label>
                            <div class="input-group">
                                <input id="update_password_password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       autocomplete="new-password"
                                       class="form-control {{ $errors->updatePassword->has('password_confirmation') ? 'is-invalid' : '' }}">
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="update_password_password_confirmation" aria-label="Hiện hoặc ẩn mật khẩu">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @foreach($errors->updatePassword->get('password_confirmation') as $msg)
                                <div class="invalid-feedback d-block">{{ $msg }}</div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex align-items-center gap-3">
                        <button type="submit" class="btn btn-sh-primary">Cập nhật mật khẩu</button>
                        @if(session('status') === 'password-updated')
                            <span class="small text-success fw-medium"><i class="bi bi-check-circle me-1"></i>Đã đổi mật khẩu</span>
                        @endif
                    </div>
                </form>
            </div>

            {{-- 3. Xóa tài khoản (chỉ áp dụng cho khách hàng) --}}
            @if(! $user->isAdmin())
                <div class="bg-white border rounded-4 p-4">
                    <h2 class="h6 fw-bold text-danger mb-1">Xóa tài khoản</h2>
                    <p class="text-muted small mb-3">
                        Sau khi xóa tài khoản, bạn sẽ đăng xuất ngay và không thể khôi phục thông tin đăng nhập. Vui lòng nhập mật khẩu để xác nhận.
                    </p>

                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                        <i class="bi bi-trash me-1"></i> Xóa tài khoản của tôi
                    </button>
                </div>
            @endif
        </div>
    </section>

    {{-- Modal xác nhận xóa tài khoản --}}
    @if(! $user->isAdmin())
    <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('profile.destroy') }}" class="modal-content rounded-4 border-0 shadow">
                @csrf
                @method('DELETE')

                <div class="modal-header border-bottom">
                    <h5 class="modal-title h6 fw-bold" id="deleteAccountModalLabel">Xác nhận xóa tài khoản</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Bạn chắc chắn muốn xóa vĩnh viễn tài khoản này? Nhập mật khẩu hiện tại của bạn để tiếp tục.
                    </p>
                    <label for="delete_password" class="form-label fw-medium small mb-1">Mật khẩu xác nhận</label>
                    <div class="input-group">
                        <input id="delete_password"
                               name="password"
                               type="password"
                               class="form-control {{ $errors->userDeletion->has('password') ? 'is-invalid' : '' }}"
                               placeholder="Nhập mật khẩu của bạn"
                               required>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="delete_password" aria-label="Hiện hoặc ẩn mật khẩu">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @foreach($errors->userDeletion->get('password') as $msg)
                        <div class="invalid-feedback d-block">{{ $msg }}</div>
                    @endforeach
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-sh-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-sm btn-danger">Xác nhận xóa</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endsection

@if($errors->userDeletion->isNotEmpty())
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            new bootstrap.Modal(document.getElementById('deleteAccountModal')).show();
        });
    </script>
    @endpush
@endif
