<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Không có quyền truy cập | SneakerHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/sneakerhub.css') }}" rel="stylesheet">
</head>
<body class="bg-light min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="bg-white border rounded-4 p-4 p-md-5 text-center" style="max-width: 420px; width: 100%;">
        <div class="display-3 fw-bold text-dark mb-2" style="letter-spacing: -0.04em;">403</div>
        <h1 class="h5 fw-bold mb-4">Không có quyền truy cập</h1>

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
