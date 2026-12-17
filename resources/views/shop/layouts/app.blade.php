<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SneakerHub — Cửa hàng giày Sneaker chính hãng')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/sneakerhub.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100"
      data-search-url="{{ Route::has('api.sneakers.search') ? route('api.sneakers.search') : '' }}"
      data-catalog-url="{{ Route::has('shop.products.index') ? route('shop.products.index') : '' }}"
      data-wishlist-toggle-url="{{ Route::has('shop.wishlist.toggle') ? route('shop.wishlist.toggle', ['sneaker' => 0]) : '' }}"
      data-login-url="{{ route('login') }}">

    @include('shop.partials._navbar')

    <main class="flex-grow-1">
        <div class="container pt-3">
            @include('shop.partials._flash')
        </div>
        @yield('content')
    </main>

    @include('shop.partials._footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/shop-interactions.js') }}?v={{ filemtime(public_path('js/shop-interactions.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
