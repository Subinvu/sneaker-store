<footer class="sh-footer mt-5 py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="sh-brand-mark mb-2">SneakerHub</div>
                <p class="mb-3">
                    Cửa hàng giày Sneaker chính hãng đa thương hiệu — Nike, Air Jordan, Adidas, New Balance, Puma, Vans, Converse &amp; Ananas.
                </p>
                <div class="small">
                    <div><i class="bi bi-geo-alt me-1"></i> 140 Lê Trọng Tấn, Phường Tây Thạnh, TP. Hồ Chí Minh</div>
                    <div><i class="bi bi-telephone me-1"></i> 0901 234 567 · 08:30 – 21:30</div>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <div class="fw-semibold text-dark mb-2 small text-uppercase">Thương hiệu</div>
                <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                    <li><a href="{{ Route::has('shop.products.index') ? route('shop.products.index', ['brand' => 'nike']) : '#' }}">Nike</a></li>
                    <li><a href="{{ Route::has('shop.products.index') ? route('shop.products.index', ['brand' => 'air-jordan']) : '#' }}">Air Jordan</a></li>
                    <li><a href="{{ Route::has('shop.products.index') ? route('shop.products.index', ['brand' => 'adidas']) : '#' }}">Adidas</a></li>
                    <li><a href="{{ Route::has('shop.products.index') ? route('shop.products.index', ['brand' => 'new-balance']) : '#' }}">New Balance</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <div class="fw-semibold text-dark mb-2 small text-uppercase">Hỗ trợ khách hàng</div>
                <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                    <li>Hướng dẫn chọn Size EU / US / CM</li>
                    <li>Chính sách đổi trả trong 7 ngày</li>
                    <li>Cam kết chính hãng 100%</li>
                    <li>Thanh toán COD &amp; Chuyển khoản QR</li>
                </ul>
            </div>

            <div class="col-lg-3">
                <div class="fw-semibold text-dark mb-2 small text-uppercase">Hệ thống cửa hàng</div>
                <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                    <li>Mở cửa hằng ngày: 08:30 – 21:30</li>
                    <li>Miễn phí giao hàng đơn từ 2.000.000 ₫</li>
                    <li>Email: support@sneakerhub.vn</li>
                </ul>
            </div>
        </div>

        <div class="border-top mt-4 pt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small">
            <div>&copy; {{ date('Y') }} SneakerHub. All rights reserved.</div>
            <div>Chính hãng 100% · Giao hàng toàn quốc</div>
        </div>
    </div>
</footer>
