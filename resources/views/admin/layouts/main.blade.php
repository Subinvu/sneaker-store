<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị — SneakerHub')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/sneakerhub.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="sh-admin-body">
    <div class="d-lg-flex min-vh-100">
        <aside class="admin-sidebar p-3 d-none d-lg-flex flex-column">
            @include('admin.partials._sidebar')
        </aside>

        {{-- Sidebar Offcanvas cho Mobile (< 992px) --}}
        <div class="offcanvas offcanvas-start bg-dark text-white d-lg-none" tabindex="-1" id="adminMobileSidebar" style="width: 270px;">
            <div class="offcanvas-header border-bottom border-secondary">
                <span class="fw-bold text-uppercase small" style="letter-spacing:0.08em;">SneakerHub Admin</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
            </div>
            <div class="offcanvas-body admin-sidebar w-100 p-3 d-flex flex-column">
                @include('admin.partials._sidebar')
            </div>
        </div>

        <main class="admin-content flex-grow-1 d-flex flex-column">
            @include('admin.partials._topbar')

            <div class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">
                @include('admin.partials._breadcrumb')
                @include('admin.partials._flash')
                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
