<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Không tìm thấy trang | SneakerHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/sneakerhub.css') }}" rel="stylesheet">
</head>
<body class="bg-light min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="bg-white border rounded-4 p-4 p-md-5 text-center" style="max-width: 480px; width: 100%;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border mb-3"
             style="width: 64px; height: 64px;">
            <i class="bi bi-compass fs-2 text-dark"></i>
        </div>

        <div class="sh-eyebrow mb-1">Lỗi 404 · Not Found</div>
        <h1 class="h4 fw-bold mb-2">Không tìm thấy trang yêu cầu</h1>
        <p class="text-muted small mb-4">
            Đường dẫn bạn truy cập không tồn tại hoặc sản phẩm đã ngừng kinh doanh.
        </p>

        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="{{ url('/') }}" class="btn btn-sh-primary">
                <i class="bi bi-house me-1"></i> Về trang chủ
            </a>
            <button type="button" onclick="history.back()" class="btn btn-sh-outline">
                <i class="bi bi-arrow-left me-1"></i> Quay lại
            </button>
        </div>
    </div>
</body>
</html>
