# SneakerHub — Website Thương Mại Điện Tử Bán Giày Sneaker (Laravel 12)

> Đồ án môn **Lập trình Mã nguồn mở (PHP / Laravel)** — Khoa Công nghệ Thông tin, Trường Đại học Công Thương TP.HCM (**HUIT**).

**SneakerHub** là hệ thống bán giày Sneaker chính hãng đa thương hiệu (**8 hãng / 24 mẫu giày**: Nike, Air Jordan, Adidas, New Balance, Puma, Vans, Converse, Ananas) xây dựng trên **Laravel 12 + Bootstrap 5.3 + MySQL 8.4**, áp dụng phong cách giao diện **Monochrome bo nhẹ tối giản (8–10px)** và tách biệt rõ 2 phân hệ **Khách hàng (Storefront)** & **Quản trị viên (Admin Panel)**.

---

## 1. Công nghệ sử dụng (Tech Stack)

- **Backend**: PHP `8.3` · Laravel `12` · Laravel Breeze (Blade Auth) · Eloquent ORM · Policies & Middleware RBAC (`CheckRole`, `EnsureUserIsActive`)
- **Cơ sở dữ liệu**: MySQL `8.4` (Laragon) với **19 migrations** (14 bảng nghiệp vụ chuẩn hóa + bảng nền Laravel)
- **Frontend**: Blade Templates & Components · Bootstrap `5.3.3` · Bootstrap Icons · Chart.js `4.4` · Vanilla JavaScript (Fetch API / AJAX)
- **Tích hợp bên ngoài**:
  - API Hành chính Việt Nam **v2** (`provinces.open-api.vn/api/v2`, mô hình 2 cấp **34 Tỉnh/TP → Phường/Xã/Đặc khu**) qua Server Proxy có **Cache 7 ngày**, `retry`, `throttle:60,1` và dữ liệu dự phòng cục bộ (`database/data/vn-locations-v2.json`) khi mất kết nối
- **Kiểm thử tự động**: PHPUnit chạy độc lập trên SQLite `:memory:` (**90 Feature/Unit tests xanh 100%**)

---

## 2. Chức năng chính của hệ thống

### A. Phân hệ Khách hàng (Storefront)
- **Trang chủ (`/`)**: Hiển thị đồng bộ 3 vị trí Banner động (`promo_bar`, `hero` carousel, `mid_section`), thanh thương hiệu, sản phẩm nổi bật và ưu đãi giảm giá.
- **Danh sách & Lọc sản phẩm (`/sneakers` — PLP)**: Lọc kết hợp đa tiêu chí (Từ khóa, Thương hiệu, Danh mục, Giới tính, Màu swatch, Size EU còn hàng, Khoảng giá `COALESCE(sale_price, price)`, Đang Sale, Sắp xếp), chip xóa lọc nhanh, phân trang giữ bộ lọc (`withQueryString()`) và **Offcanvas Filter Drawer** cho Mobile.
- **Tìm kiếm Live AJAX (`/api/sneakers/search`)**: Debounce `300ms` + `AbortController`, hiển thị tối đa 6 gợi ý ngay trên Navbar.
- **Chi tiết sản phẩm (`/sneakers/{slug}` — PDP)**: Gallery ảnh lọc theo màu sắc, lưới chọn Size (gạch chéo size hết hàng, cảnh báo sắp hết `stock <= 3`), hộp tư vấn form giày (`fit_note`), **Modal Bảng quy đổi Size (EU / US / UK / CM)** từ CSDL, sản phẩm liên quan.
- **Wishlist AJAX (`/wishlist`)**: Quan hệ N–N `wishlists`, thả tim/bỏ tim không reload trang.
- **Đánh giá xác thực (`POST /sneakers/{sneaker}/reviews`)**: Thống kê sao trung bình, tỷ lệ cảm nhận form giày và siết chặt chỉ tài khoản có đơn hàng `completed` chứa sản phẩm mới được gửi/cập nhật đánh giá kèm huy hiệu **"Đã mua hàng"**.
- **Giỏ hàng & Mã giảm giá AJAX (`/cart`)**: Lưu trên Session đồng bộ tồn kho thực tế (giới hạn tối đa 10 đôi/biến thể, cảnh báo vượt tồn kho), tăng/giảm/xóa món và áp/gỡ mã giảm giá tức thì; tự tính miễn phí vận chuyển từ `2.000.000 ₫` (dưới ngưỡng `35.000 ₫`).
- **Thanh toán an toàn (`/checkout`)**: Chọn Tỉnh/Thành phố → Phường/Xã/Đặc khu qua API proxy v2, đặt hàng nguyên tử trong `DB::transaction()` + `lockForUpdate()`, trừ kho (tự đồng bộ trạng thái `out_of_stock` khi hết hàng), kiểm tra lại & tăng lượt dùng voucher, lưu snapshot `order_items`, hỗ trợ **thanh toán khi nhận hàng (COD)**.
- **Đơn hàng của tôi (`/my-orders`)**: Bảo vệ sở hữu bằng `OrderPolicy` (`403 Forbidden` khi truy cập đơn người khác), cho phép khách hủy đơn ở trạng thái `pending` (tự hoàn kho + hoàn lượt coupon nguyên tử) và điều hướng trực tiếp sang đánh giá sản phẩm khi đơn hoàn thành.

### B. Phân hệ Quản trị viên (Admin Panel — `/admin`, yêu cầu `auth` + `role:admin`)
- **Dashboard Thống kê (`/admin/dashboard`)**: Các thẻ KPI tổng quan, **Biểu đồ doanh thu 14 ngày** (Chart.js + `SUM(orders.total_amount)` + `GROUP BY DATE` khớp tuyệt đối với KPI), Top 5 sản phẩm bán chạy, biến thể sắp hết hàng (lọc bỏ sản phẩm xóa mềm), **Khách hàng VIP** (`GROUP BY` + `HAVING >= 3.000.000₫`), **Sản phẩm chưa từng bán** (`LEFT JOIN ... IS NULL`) và đơn hàng gần nhất.
- **Quản lý Sneaker (`/admin/sneakers`)**: CRUD sản phẩm, tự động sinh toàn bộ mã (`style_code`, `slug`, `SKU`), quản lý động **Biến thể Màu × Size × Giá riêng × Tồn kho** (tự mở bán lại khi nhập thêm hàng cho sản phẩm hết hàng), upload ảnh đại diện + nhiều ảnh Gallery có preview & xóa lẻ, Custom Rule `NoForbiddenWords`, **Thùng rác `SoftDeletes`** (`?trash=1`, khôi phục & xóa vĩnh viễn dọn file ảnh).
- **Quản lý Thương hiệu & Danh mục (`/admin/brands`, `/admin/categories`)**: CRUD đầy đủ, tự sinh slug duy nhất, upload/gỡ logo thương hiệu, `withCount('sneakers')` và xóa an toàn `nullOnDelete()`.
- **Quản lý Banner (`/admin/banners`)**: CRUD banner cho đủ 3 vị trí (`hero`, `promo_bar`, `mid_section`), bật/tắt bằng **AJAX `PATCH`** phản ánh tức thì ra trang chủ.
- **Quản lý Mã giảm giá (`/admin/coupons`)**: CRUD mã `%` / tiền mặt cố định (do Admin tự đặt mã), áp trần giảm tối đa, giới hạn lượt dùng, khoảng thời gian hiệu lực và lọc theo trạng thái.
- **Quản lý Đơn hàng (`/admin/orders`)**: Lọc đa tiêu chí (mã đơn/khách/SĐT, trạng thái đơn, trạng thái thanh toán, khoảng ngày), xử lý theo **Order State Machine** (`pending → confirmed → shipping → completed`) kèm mốc thời gian 4 bước: bắt buộc chọn **Đơn vị vận chuyển** để hệ thống **tự sinh Mã vận đơn duy nhất** khi giao (`ShippingCarrierService`), cảnh báo **Quá hạn giao (> 5 ngày)** để kiểm tra sự cố vận chuyển, bắt buộc **tick xác nhận đối soát COD** khi chốt hoàn thành (`completed → paid`), hủy đơn hoàn kho + hoàn lượt mã giảm giá **đúng 1 lần** & tự đổi `paid → refunded`.
- **Quản lý Tài khoản & Đánh giá (`/admin/users`, `/admin/reviews`)**: Khóa/mở tài khoản bằng AJAX (cấm tự khóa chính mình, tự động đăng xuất ngay tài khoản bị khóa qua `EnsureUserIsActive` và chặn đăng nhập tại `LoginRequest`); duyệt ẩn/hiện AJAX hoặc xóa đánh giá vi phạm.

---

## 3. Phân công 5 thành viên

| Thành viên | Vai trò / Phân hệ phụ trách |
| :--- | :--- |
| **Thành viên 1 (Nhóm trưởng)** | Kiến trúc lõi Laravel 12, 14 Migrations / 13 Models / 5 Seeders + ảnh mẫu, Breeze Auth & RBAC (`CheckRole`, `OrderPolicy`), hệ giao diện Monochrome, Layout/Components, Trang chủ, Trang lỗi `403`/`404`, Tích hợp Git & Kiểm thử tổng thể |
| **Thành viên 2** | Admin CRUD Sản phẩm Sneaker, quản lý biến thể động Màu × Size × SKU, Upload Thumbnail & Gallery, Custom Rule `NoForbiddenWords`, Thùng rác `SoftDeletes` |
| **Thành viên 3** | Admin CRUD Thương hiệu, Danh mục, Banner (AJAX toggle), Mã giảm giá, Tài khoản, Duyệt Đánh giá và mở rộng Dashboard SQL Aggregates (Chart.js 14 ngày, Khách VIP, SP chưa từng bán) |
| **Thành viên 4** | Storefront PLP lọc đa tiêu chí + Offcanvas Mobile, Tìm kiếm Live AJAX, PDP + Gallery theo màu + Lưới Size + Modal Bảng Size, Wishlist AJAX (N–N), Đánh giá xác thực *"Đã mua hàng"* |
| **Thành viên 5** | Giỏ hàng & Voucher AJAX, Proxy API Hành chính Việt Nam v2 (Cache 7 ngày + Snapshot cục bộ), Checkout nguyên tử COD (`DB::transaction` + `lockForUpdate`), Đơn hàng khách hàng (`OrderPolicy`) & Quản lý Đơn hàng Admin (State Machine) |

> Chi tiết kiến trúc CSDL, sơ đồ nghiệp vụ và quy ước nhóm xem tại [TEAM_GUIDE.md](./TEAM_GUIDE.md).

---

## 4. Hướng dẫn cài đặt & khởi chạy (Laragon — Windows)

### Yêu cầu môi trường
- **Laragon** kèm **PHP 8.3**, **Composer**, **MySQL 8.4** (cổng `3306`) và **Node.js**.

### Các bước thực hiện
1. Mở **Laragon → Start All** (đảm bảo **MySQL** đang chạy xanh ở cổng `3306`).
2. Tạo cơ sở dữ liệu trống `sneaker_store` trong MySQL (HeidiSQL / phpMyAdmin / CLI):
   ```sql
   CREATE DATABASE IF NOT EXISTS sneaker_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Mở **Laragon Terminal**, di chuyển vào thư mục dự án và cài đặt thư viện:
   ```bash
   cd /d c:\HUIT\Semeter1_2026-2027\LTMNM\project\sneaker-store
   composer install
   copy .env.example .env
   ```
4. Khởi tạo khóa ứng dụng, chạy migration + dữ liệu mẫu (24 mẫu giày & 28 ảnh offline) và nối thư mục `storage`:
   ```bash
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
5. Khởi chạy server phát triển:
   ```bash
   php artisan serve
   ```
   Truy cập website tại: **http://127.0.0.1:8000**

---

## 5. Tài khoản mẫu & Mã giảm giá demo

### Tài khoản đăng nhập
| Vai trò | Email | Mật khẩu | Ghi chú |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `admin@sneakerhub.vn` | `admin123` | Truy cập toàn bộ `/admin/*` |
| **Khách hàng 1 (`customer`)** | `khach@sneakerhub.vn` | `12345678` | Có sẵn đơn `completed` (test badge *"Đã mua hàng"*), đơn `pending` (test hủy) và Wishlist |
| **Khách hàng 2 (`customer`)** | `thaovy@example.com` | `12345678` | Dùng test phân quyền `403` của `OrderPolicy` |

### Mã giảm giá có sẵn
- `SNEAKER10`: Giảm **10%** (đơn tối thiểu `1.000.000 ₫`, tối đa `350.000 ₫`)
- `GIAM200K`: Giảm cố định **200.000 ₫** (đơn tối thiểu `2.500.000 ₫`)
- `FREESHIP`: Giảm cố định **35.000 ₫** (đơn tối thiểu `500.000 ₫`)

---

## 6. Chạy kiểm thử tự động (PHPUnit)

Cấu hình trong `phpunit.xml` chạy trên **SQLite `:memory:`**, hoàn toàn không ảnh hưởng dữ liệu MySQL đang chạy trên Laragon:

```bash
php artisan test
```

Hoặc chạy riêng từng phân hệ:
```bash
php artisan test --filter=AdminAccessTest
php artisan test --filter=AdminSneakerTest
php artisan test --filter=ShopCatalogTest
php artisan test --filter=ShopAndAdminOrderFlowTest
php artisan test --filter=FullSystemIntegrationTest
php artisan test --filter=ProductionPolishAndBusinessRulesTest
```

---

## 7. Cấu trúc thư mục chính

```text
sneaker-store/
├── app/
│   ├── Http/
│   │   ├── Controllers/Admin/   # Dashboard, Sneaker, Brand, Category, Banner, Coupon, Order, User, Review
│   │   ├── Controllers/Shop/    # Home, Product, Wishlist, Review, Cart, Checkout, LocationApi, AccountOrder
│   │   ├── Middleware/          # CheckRole (RBAC admin/customer), EnsureUserIsActive (đăng xuất user bị khóa)
│   │   └── Requests/            # 10 FormRequest tiếng Việt (Admin & Shop)
│   ├── Models/                  # 13 Eloquent Models
│   ├── Policies/                # OrderPolicy (phân quyền sở hữu & hủy đơn)
│   ├── Rules/                   # NoForbiddenWords (Custom ValidationRule)
│   └── Services/                # CartService, OrderService, ShippingCarrierService
├── database/
│   ├── data/                    # vn-locations-v2.json (34 Tỉnh/TP -> Phường/Xã dự phòng offline)
│   ├── factories/               # Brand, Category, Sneaker, User
│   ├── migrations/              # 16 migrations SneakerHub + 3 migrations nền Laravel
│   └── seeders/                 # User, Catalog, Sneaker (24 mẫu), OrderAndReview
├── public/
│   ├── css/                     # sneakerhub.css, admin.css (Monochrome Design System)
│   └── js/                      # shop-interactions.js, pdp.js
├── resources/views/
│   ├── admin/                   # Layouts, Partials, Dashboard & 7 phân hệ quản trị
│   ├── shop/                    # Layouts, Partials, Home, Products, Wishlist, Cart, Checkout, Orders
│   ├── auth/ & profile/ & errors/
│   └── components/              # x-alert, x-input, x-status-badge, x-sneaker-card
└── tests/Feature/               # 90 Feature/Unit Tests (xanh 100%)
```
