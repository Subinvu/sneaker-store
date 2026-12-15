# SNEAKERHUB — TÀI LIỆU KIẾN TRÚC HỆ THỐNG, QUY ƯỚC CHUNG & PHÂN CÔNG 5 THÀNH VIÊN

> **Môn học**: Lập trình Mã nguồn mở (PHP & Laravel 12) — Khoa CNTT, Trường ĐH Công Thương TP.HCM (HUIT)  
> **Đề tài**: Website bán giày Sneaker chính hãng tách biệt 2 phân hệ (**Khách hàng / Storefront** & **Quản trị viên / Admin Panel**)  
> **Mục tiêu**: Đáp ứng đầy đủ các tiêu chí trong barem đánh giá học phần; tổ chức mã nguồn sạch chuẩn Laravel 12, giao diện **Monochrome tối giản bo nhẹ (8–10px)** đồng nhất cho toàn nhóm.

---

## 1. Công nghệ & Mục tiêu Barem điểm (10.0đ)

- **Stack kỹ thuật**: PHP `8.3` · Laravel `12.75` · MySQL `8.4` (Laragon) · Eloquent ORM · Blade Template · Bootstrap `5.3` + Bootstrap Icons · Chart.js `4.4` · Laravel Breeze · JavaScript Fetch API (AJAX) · API Hành chính Việt Nam v2.
- **Ánh xạ Barem điểm**:

| # | Tiêu chí Barem | Điểm | Cách dự án SneakerHub đáp ứng | TV phụ trách chính |
| :- | :--- | :-: | :--- | :--- |
| 1 | **Hoàn thiện chức năng chính** | **4.0** | CRUD đầy đủ trên nhiều bảng quan hệ (`brands`, `categories`, `sneakers`, `variants`, `banners`, `coupons`, `orders`); Đăng nhập/Đăng xuất & Phân quyền `admin`/`customer`; Tìm kiếm đa tiêu chí & Phân trang giữ bộ lọc; Validation `FormRequest` tiếng Việt + Custom Rule. | Cả 5 TV |
| 2 | **Áp dụng công nghệ Laravel** | **2.5** | Eloquent ORM đúng chuẩn (1–N, N–N pivot `wishlists`, `SoftDeletes`, Eager Loading); 15 Migrations nghiệp vụ (18 tổng cộng) + 4 Factories + 5 Seeders dữ liệu thật offline (24 mẫu / 8 hãng); Tổ chức gọn Controller (`Admin/` & `Shop/`), Services (`CartService`, `OrderService`), Middleware `CheckRole` & `EnsureUserIsActive` (`bootstrap/app.php`), Policy, Blade Components. | TV 1 (nền) + cả nhóm |
| 3 | **Thiết kế & Trải nghiệm UX/UI** | **1.5** | Hệ thống giao diện **Monochrome tối giản** (Trắng `#FFF` – Xám nhạt `#F5F5F5` – Đen than `#111`) lấy cảm hứng Nike/Adidas/Kith/Ananas, Bootstrap 5.3 Responsive (Mobile 2 cột, Offcanvas Filter/Sidebar). | TV 1 (hệ thiết kế) + TV 2, 3, 4, 5 |
| 4 | **Báo cáo & Thuyết trình** | **1.0** | File báo cáo đủ Mô tả đề tài, Khảo sát, ERD 14 bảng, UML Use Case, ảnh chụp Desktop + Mobile, trả lời vấn đáp tốt. | Cả 5 TV |
| 5 | **Sáng tạo & Mở rộng** | **1.0** | Làm đủ cả 4 hạng mục: **Upload ảnh + Gallery** (0.5đ), **AJAX Fetch API** (0.5đ), **API Hành chính VN v2 (34 Tỉnh/TP 2 cấp + snapshot dự phòng)** (0.5đ), **Tối ưu hóa** Eager Loading / SQL Aggregates / `Cache` 7 ngày / `DB::transaction` + `lockForUpdate()` / `throttle` (0.5đ). | TV 2, 3, 4, 5 |

---

## 2. Hướng dẫn cài đặt cho thành viên mới (Laragon)

Mỗi thành viên sau khi lấy mã nguồn thư mục `sneaker-store/` về máy thực hiện đúng 6 bước:

1. **Mở Laragon → bấm `Start All`** (đảm bảo **MySQL cổng 3306** đang chạy; nếu gặp lỗi `Access denied` hãy tắt dịch vụ MySQL chạy ngầm khác trong Task Manager rồi bật lại Laragon).
2. *(Khuyên làm 1 lần)* Trên Laragon vào **Menu → Tools → Path → Add Laragon to Path** để dùng được lệnh `php`, `composer`, `npm` ở mọi Terminal. Hoặc bấm trực tiếp nút **`Terminal`** ở dưới cùng Laragon.
3. Tạo database trống `sneaker_store` trên MySQL Laragon (qua HeidiSQL / phpMyAdmin hoặc CLI):
   ```sql
   CREATE DATABASE IF NOT EXISTS sneaker_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Vào thư mục `sneaker-store/` và cài gói:
   ```powershell
   composer install
   copy .env.example .env
   ```
   Mở `.env` chỉnh cấu hình CSDL Laragon:
   ```env
   APP_NAME="SneakerHub"
   APP_LOCALE=vi
   APP_TIMEZONE=Asia/Ho_Chi_Minh
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sneaker_store
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Khởi tạo khóa, nạp CSDL mẫu & nối thư mục ảnh:
   ```powershell
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   npm install && npm run build
   ```
   > **Ảnh mẫu offline**: Toàn bộ 28 ảnh mẫu (24 mẫu giày chính hãng + 4 banner) trong `storage/app/public/banners/` và `storage/app/public/sneakers/` đã được đẩy sẵn lên Git — chỉ cần chạy đúng lệnh `php artisan storage:link` ở trên là web hiển thị đầy đủ hình ảnh không cần mạng.
6. Chạy web & kiểm thử:
   ```powershell
   php artisan test      # 90/90 tests pass 100% (chạy trên SQLite :memory:, không xóa MySQL)
   php artisan serve     # Mở http://127.0.0.1:8000
   ```

### Tài khoản mẫu đã Seed sẵn
| Vai trò | Email | Mật khẩu | Trang đích sau đăng nhập |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `admin@sneakerhub.vn` | `admin123` | `/admin/dashboard` |
| **Khách hàng (`customer`)** | `khach@sneakerhub.vn` | `12345678` | `/` (Storefront) |

---

## 3. Kiến trúc hệ thống hiện tại (Đã hoàn thiện & tích hợp toàn bộ 5 thành viên)

### 3.1. Cấu trúc thư mục chuẩn
```text
sneaker-store/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                 # 9 Controllers Quản trị (/admin/*) [ĐÃ XONG]
│   │   │   │   └── Dashboard, Sneaker, Brand, Category, Banner, Coupon, Order, User, Review
│   │   │   ├── Shop/                  # 8 Controllers Storefront [ĐÃ XONG]
│   │   │   │   └── Home, Product, Wishlist, Review, Cart, Checkout, LocationApi, AccountOrder
│   │   │   ├── ProfileController.php  # Hồ sơ cá nhân + chặn tự xóa Admin / đơn chưa xong [ĐÃ XONG]
│   │   │   └── Auth/                  # Laravel Breeze [ĐÃ XONG]
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php          # Alias 'role' trong bootstrap/app.php [ĐÃ XONG]
│   │   │   └── EnsureUserIsActive.php # Alias 'active': tự đăng xuất ngay user bị khóa [ĐÃ XONG]
│   │   └── Requests/
│   │       ├── Admin/                 # Banner, Brand, Category, Coupon, OrderUpdate, Sneaker [ĐÃ XONG]
│   │       └── Shop/                  # Checkout, Review [ĐÃ XONG]
│   ├── Models/                        # ĐỦ 13 MODELS [ĐÃ XONG]
│   │   ├── User.php, Brand.php, Category.php, Color.php, Size.php
│   │   ├── Sneaker.php (SoftDeletes), SneakerVariant.php, SneakerImage.php
│   │   ├── Coupon.php, Banner.php, Order.php, OrderItem.php, Review.php
│   ├── Policies/
│   │   └── OrderPolicy.php            # Quyền xem/hủy đơn của chính khách [ĐÃ XONG]
│   ├── Providers/
│   │   └── AppServiceProvider.php     # Paginator::useBootstrapFive() + Gate access-admin [ĐÃ XONG]
│   ├── Rules/
│   │   └── NoForbiddenWords.php       # Custom ValidationRule chống từ khóa cấm [ĐÃ XONG]
│   └── Services/
│       ├── CartService.php            # Đồng bộ giỏ hàng, tồn kho & coupon [ĐÃ XONG]
│       ├── OrderService.php           # Đặt hàng nguyên tử, hủy hoàn kho/coupon & State Machine [ĐÃ XONG]
│       └── ShippingCarrierService.php # Tự sinh mã vận đơn duy nhất theo hãng vận chuyển [ĐÃ XONG]
├── bootstrap/
│   └── app.php                        # Đăng ký middleware alias 'role' & 'active' [ĐÃ XONG]
├── database/
│   ├── data/vn-locations-v2.json      # Dữ liệu 34 Tỉnh/TP -> Phường/Xã dự phòng offline [ĐÃ XONG]
│   ├── migrations/                    # 16 migrations nghiệp vụ (000001 -> 000016) + 3 bảng nền [ĐÃ XONG]
│   ├── factories/                     # UserFactory, BrandFactory, CategoryFactory, SneakerFactory [ĐÃ XONG]
│   └── seeders/                       # User, Catalog, Sneaker (24 mẫu), OrderAndReview, DatabaseSeeder [ĐÃ XONG]
├── lang/vi/                           # auth.php, passwords.php, validation.php [ĐÃ XONG]
├── public/
│   ├── css/
│   │   ├── sneakerhub.css             # Design System Monochrome bo nhẹ 8-10px [ĐÃ XONG]
│   │   └── admin.css                  # CSS Admin Panel [ĐÃ XONG]
│   ├── js/
│   │   ├── shop-interactions.js       # Live search, Wishlist AJAX, Toast, Hiện/ẩn mật khẩu [ĐÃ XONG]
│   │   └── pdp.js                     # Gallery theo màu, lưới Size, giới hạn SL, Add to cart [ĐÃ XONG]
│   ├── images/no-sneaker.svg          # Ảnh dự phòng [ĐÃ XONG]
│   └── storage -> storage/app/public  # Symlink (28 ảnh offline) [ĐÃ XONG]
├── resources/views/
│   ├── admin/                         # Layouts, Partials, Dashboard & 7 phân hệ quản trị [ĐÃ XONG]
│   ├── shop/                          # Layouts, Partials, Home, Products, Wishlist, Cart, Checkout, Orders [ĐÃ XONG]
│   ├── auth/ & profile/ & errors/     # Monochrome Auth, Profile, 403.blade.php, 404.blade.php [ĐÃ XONG]
│   └── components/                    # <x-alert>, <x-input>, <x-status-badge>, <x-sneaker-card> [ĐÃ XONG]
├── routes/web.php                     # Đã tích hợp đầy đủ 5 phân hệ [ĐÃ XONG]
└── tests/Feature/                     # 88/88 tests PASSED (746 assertions) [ĐÃ XONG]
```

### 3.2. Vòng đời Request An toàn (Laravel 12)
```text
Client Request
  → Route (web.php, regex constraints)
  → Middleware: throttle (429) → auth (302/401) → active (đẩy user bị khóa) → role:admin (403)
  → FormRequest Validation (422 + old() + @error tiếng Việt)
  → Policy Ownership (403 - OrderPolicy)
  → Controller (Slim Controller) → Service (CartService / OrderService)
  → Eloquent ORM / DB::transaction (MySQL)
  → Blade View (escaped {{ }}) hoặc JSON Response (AJAX)
```

### 3.3. Sơ đồ Cơ sở dữ liệu (14 bảng nghiệp vụ — Đã chạy trên MySQL `sneaker_store`)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ WISHLISTS : saves
    SNEAKERS ||--o{ WISHLISTS : saved_in
    BRANDS ||--o{ SNEAKERS : manufactures
    CATEGORIES ||--o{ SNEAKERS : classifies
    SNEAKERS ||--o{ SNEAKER_VARIANTS : has_variants
    COLORS ||--o{ SNEAKER_VARIANTS : defines_color
    SIZES ||--o{ SNEAKER_VARIANTS : defines_size
    SNEAKERS ||--o{ SNEAKER_IMAGES : has_gallery
    COLORS ||--o{ SNEAKER_IMAGES : color_photos
    COUPONS ||--o{ ORDERS : applied_to
    ORDERS ||--|{ ORDER_ITEMS : contains
    SNEAKERS ||--o{ ORDER_ITEMS : referenced_by
    SNEAKER_VARIANTS ||--o{ ORDER_ITEMS : ordered_sku
    SNEAKERS ||--o{ REVIEWS : receives
    ORDERS ||--o{ REVIEWS : verifies_purchase

    BANNERS {
        bigint id PK
        string title
        string image_path
        enum position "hero|promo_bar|mid_section"
        int sort_order
        boolean is_active
    }
```

**Ghi chú quan trọng về thiết kế CSDL**:
- **Tồn kho & SKU nằm ở `sneaker_variants`** (`sneaker_id`, `color_id`, `size_id`, `sku`, `price_override`, `stock`), KHÔNG lưu tồn kho chung ở `sneakers`.
- **`sneakers` dùng `SoftDeletes`** (`deleted_at`) để xóa mềm vào thùng rác, không làm mất lịch sử đơn hàng.
- **`order_items` lưu snapshot bất biến** (`sneaker_name_snapshot`, `sku_snapshot`, `color_snapshot`, `size_snapshot`, `thumbnail_snapshot`, `unit_price`, `quantity`, `line_total`).
- **`orders` tách riêng `order_status` và `payment_status`**.
- **Giỏ hàng (Cart)** lưu trong **Laravel Session** (cấu trúc chuẩn ở mục 4.5 bên dưới).

---

## 4. Quy ước & Quy tắc chung bắt buộc (Toàn bộ 5 thành viên)

### 4.1. Quy tắc đặt tên & PHP PSR-12
- **Class**: `StudlyCaps` (`SneakerController`, `StoreBannerRequest`, `NoForbiddenWords`).
- **Method & biến**: `camelCase` (`makeUniqueSlug()`, `$totalRevenue`).
- **Route name**:
  - Khu vực Admin: `admin.<resource>.<action>` (vd `admin.sneakers.index`, `admin.brands.store`, `admin.sneakers.restore`).
  - Khu vực Khách hàng: `shop.<module>.<action>` (vd `shop.products.index`, `shop.products.show`, `shop.cart.add`, `shop.orders.cancel`).
  - Endpoint JSON/AJAX: `api.<module>.<action>` (vd `api.sneakers.search`, `api.locations.provinces`).
- **Cấm hard-code URL** trong Blade/Controller: luôn dùng `route('...')`.

### 4.2. Quy tắc Cơ sở dữ liệu & Eloquent
1. **Không tự ý sửa các file migration đã tồn tại** (`000001` → `000014`). Nếu thực sự cần thêm cột mới, tạo một migration bổ sung riêng và báo Nhóm trưởng (TV 1) duyệt trước.
2. **Bắt buộc chống lỗi N+1**: Mọi danh sách có gọi quan hệ (`brand`, `category`, `variants`, `user`, `items`) **phải** dùng `with(...)`, `withCount(...)`, `withSum(...)`.
3. **Thống kê tính ở MySQL**: Dùng `SUM()`, `COUNT()`, `GROUP BY`, `HAVING`, `JOIN` qua Query Builder/Eloquent — **cấm** gọi `Order::all()` rồi dùng vòng lặp `foreach` PHP để cộng tổng.
4. **Phân trang luôn giữ bộ lọc**: Luôn gọi `->paginate(10)->withQueryString()` (Admin) hoặc `->paginate(12)->withQueryString()` (Shop) và hiển thị `{{ $rows->links() }}`.
5. **Trừ/hoàn tồn kho nguyên tử**: Mọi thao tác đặt hàng hoặc hủy đơn **phải** bọc trong `DB::transaction()` và dùng `SneakerVariant::where('id', $id)->lockForUpdate()->first()`.

### 4.3. Quy tắc Validation & Upload file
1. **Controller sạch ("Slim Controller")**: Mọi form thêm/sửa phức tạp **phải** tách validation sang `FormRequest` trong `app/Http/Requests/Admin/` hoặc `app/Http/Requests/Shop/`.
2. **Tiếng Việt đầy đủ**: Mọi `FormRequest` phải khai báo `messages()` và `attributes()` tiếng Việt rõ ràng; khi `update` phải dùng `Rule::unique('bảng', 'cột')->ignore($id)`.
3. **Upload file chuẩn**:
   - Thẻ `<form>` bắt buộc có `enctype="multipart/form-data"` và `@csrf`.
   - Luật file: `['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']`.
   - Lưu bằng `$request->file('...')->store('thu_muc', 'public')` (`sneakers`, `sneakers/gallery`, `brands`, `banners`).
   - Khi `update()` ảnh mới hoặc `forceDelete()`: **phải kiểm tra** `Storage::disk('public')->exists($oldPath)` và xóa file cũ (chỉ xóa khi không phải `http...`).

### 4.4. Quy tắc Bảo mật ("Kỷ luật thép" — Chương 9)
- Mọi form `POST`/`PUT`/`PATCH`/`DELETE` **bắt buộc** có `@csrf` và `@method('PUT'|'PATCH'|'DELETE')`.
- Mọi request AJAX gửi phương thức ghi dữ liệu **bắt buộc** gửi kèm header:
  ```js
  headers: {
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
  ```
- Luôn xuất dữ liệu bằng `{{ $var }}` (tự escape XSS); **cấm** dùng `{!! $var !!}` với dữ liệu người dùng nhập.
- Trong Controller Laravel 12, nếu gọi `$this->authorize(...)` **bắt buộc** khai báo `use Illuminate\Foundation\Auth\Access\AuthorizesRequests;` trong class Controller.
- Không bao giờ gắn `'role'` từ input form đăng ký công khai của khách.

### 4.5. Quy tắc UI Monochrome & Session Cart dùng chung
- **Bắt buộc kế thừa đúng Layout**:
  - Trang Khách hàng: `@extends('shop.layouts.app')`
  - Trang Quản trị: `@extends('admin.layouts.main')` + khai báo `@section('title', ...)`, `@section('page_title', ...)` và `@section('breadcrumb')`.
- **Giữ chặt phong cách Monochrome bo nhẹ (8–10px)**:
  - Dùng class có sẵn trong `sneakerhub.css` / `admin.css`: `.btn-sh-primary` (đen mờ), `.btn-sh-outline`, `.admin-card`, `.admin-table`, `.sh-price`, `.sh-size-tile`, `.sh-eyebrow`.
  - Tái sử dụng 4 Blade Components: `<x-alert>`, `<x-input>`, `<x-status-badge :status="..." />`, `<x-sneaker-card :sneaker="$s" />`.
  - **Không** tự thêm nền màu chói, gradient cầu vồng hay thư viện CSS xung đột với Bootstrap 5.3.
  - Mọi bảng dữ liệu phải bọc `<div class="table-responsive">`; lưới sản phẩm khách dùng `row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4`.
- **Flash message thống nhất**: Luôn redirect kèm `->with('ok', 'Thông báo thành công')` hoặc `->with('error', 'Thông báo lỗi')` (partial `_flash.blade.php` đã đọc sẵn).
- **Cấu trúc chuẩn `session('cart')` (để TV 1 navbar, TV 4 trang chi tiết & TV 5 giỏ hàng/checkout khớp nhau 100%)**:
  ```php
  // Key của mảng cart là (string) $variant->id
  $cart[(string) $variant->id] = [
      'variant_id' => $variant->id,
      'sneaker_id' => $variant->sneaker_id,
      'slug'       => $variant->sneaker->slug,
      'name'       => $variant->sneaker->name,
      'sku'        => $variant->sku,
      'color'      => $variant->color->name,
      'size'       => $variant->size->eu_size,
      'price'      => $variant->final_price, // int (VNĐ)
      'thumb_url'  => $variant->sneaker->thumb_url,
      'quantity'   => $qty,
  ];
  ```

---

## 5. Quy trình nghiệp vụ chi tiết & Hợp đồng JSON nội bộ

> Toàn bộ 5 thành viên bắt buộc tuân thủ đúng 6 quy trình nghiệp vụ dưới đây để logic giữa Storefront (TV 4, TV 5) và Admin Panel (TV 2, TV 3, TV 5) khớp 100%, không bị lệch trạng thái hay sai lệch tồn kho / doanh thu.

### 5.1. Quy trình Vòng đời Đơn hàng & Thanh toán (Order State Machine)

```mermaid
stateDiagram-v2
    [*] --> pending : Khách đặt hàng (trừ tồn kho)
    pending --> confirmed : Admin xác nhận đơn
    pending --> cancelled : Khách hoặc Admin hủy (hoàn kho)
    confirmed --> shipping : Admin bàn giao vận chuyển + mã vận đơn
    confirmed --> cancelled : Admin hủy (hoàn kho)
    shipping --> completed : Giao thành công (COD -> payment_status = paid)
    completed --> [*]
    cancelled --> [*]
```

- **Quy tắc chuyển trạng thái bắt buộc (Admin & Khách)**:
  - **Khách hàng** chỉ được hủy đơn khi `order_status === 'pending'` (kiểm soát bằng `OrderPolicy::cancel`).
  - **Admin** chỉ được chuyển tiến theo luồng hợp lệ: `pending → confirmed → shipping → completed`, hoặc hủy (`cancelled`) khi đơn còn ở `pending` / `confirmed`. **Cấm** chuyển ngược từ `completed` hoặc `cancelled` về trạng thái trước đó, và **cấm** hủy khi đã `shipping` / `completed`.
- **Phương thức thanh toán & Đồng bộ `payment_status`**:
  - Hệ thống chỉ hỗ trợ **Thanh toán khi nhận hàng (`cod`)** (chặn mọi phương thức trực tuyến tại `CheckoutRequest`).
  - Đơn COD khi chuyển sang `order_status = 'completed'` → tự động cập nhật `payment_status = 'paid'`.
  - Đơn đã có `payment_status === 'paid'` mà Admin hủy → tự động cập nhật `payment_status = 'refunded'`. Không cho phép chọn `refunded` khi đơn chưa bị hủy hoặc hạ ngược đơn `completed + paid` về `unpaid`.
- **Quy tắc tính tiền & phí vận chuyển thống nhất** (phải khớp giữa Giỏ hàng, Checkout, Promo Bar & Seeder):
  - `subtotal` = tổng `unit_price * quantity` của các món trong giỏ.
  - `discount_amount` = `$coupon->calculateDiscount($subtotal)` (bằng `0` nếu không có mã hợp lệ).
  - `shipping_fee` = **`0₫`** nếu `subtotal >= 2.000.000₫`, ngược lại **`35.000₫`**.
  - `total_amount` = `max(0, $subtotal - $discount_amount + $shipping_fee)`.
  - **Sinh mã đơn hàng**: `SNK-YYYYMMDD-XXXX` (vd `SNK-20261207-0007`, đảm bảo `unique`).

### 5.2. Quy trình Tồn kho, Biến thể & Tính giá (Inventory & Checkout Flow)

```mermaid
sequenceDiagram
    participant C as Khách hàng (Browser)
    participant S as CheckoutController
    participant DB as MySQL (Transaction)

    C->>S: POST /checkout (địa chỉ + phương thức TT)
    S->>DB: BEGIN TRANSACTION
    loop Từng món trong session('cart')
        S->>DB: SELECT ... FROM sneaker_variants WHERE id=? FOR UPDATE
        alt stock < quantity
            S->>DB: ROLLBACK
            S-->>C: Redirect /cart + lỗi "Sản phẩm không đủ tồn kho"
        end
    end
    S->>DB: INSERT orders & order_items (lưu đầy đủ snapshot)
    S->>DB: UPDATE sneaker_variants SET stock = stock - quantity
    S->>DB: UPDATE coupons SET used_count = used_count + 1 (nếu có mã)
    S->>DB: COMMIT
    S-->>C: Xóa session('cart','coupon_code') → Redirect /checkout/success/{order}
```

- **Quy tắc giá hiển thị thống nhất** (TV 1, TV 2, TV 4, TV 5 dùng chung Accessor có sẵn trên Model):
  - Giá sản phẩm cha: `$sneaker->effective_price` (`sale_price ?? price`).
  - Giá biến thể khi mua: `$variant->final_price` (`price_override ?? sneaker->effective_price`).
- **Quy tắc hoàn kho, hoàn lượt coupon & đồng bộ trạng thái `out_of_stock`**:
  - Khi đặt hàng trừ đôi cuối cùng (tổng tồn các biến thể đang bật = `0`) → tự động chuyển `sneakers.status = 'out_of_stock'`.
  - Khi hủy đơn (chỉ chạy **đúng 1 lần** trong `DB::transaction()` có `lockForUpdate()`): hoàn lại `stock` từng biến thể, tự khôi phục `sneakers.status = 'active'` nếu tổng tồn > `0`, và giảm `coupons.used_count` đi 1 nếu đơn có dùng mã giảm giá.
  - Khi Admin nhập thêm tồn kho (`0 → > 0`) cho sản phẩm đang `out_of_stock` trong `Admin\SneakerController::update()` → hệ thống tự mở bán lại (`active`).
- **Hiển thị hết hàng trên Storefront**:
  - Trên trang danh sách (`/sneakers`), sản phẩm `out_of_stock` vẫn hiển thị kèm huy hiệu **`HẾT HÀNG`**.
  - Trên PDP, ô Size có `stock <= 0` bị gạch chéo & `disabled`; nếu toàn bộ biến thể đều hết hàng → nút "Thêm vào giỏ" đổi thành *"Tạm hết hàng"* (`disabled`).

### 5.3. Quy trình Áp mã giảm giá (Coupon Lifecycle)
1. Khách nhập mã ở trang Giỏ hàng → chuẩn hóa `strtoupper(trim($code))` → tra `Coupon::where('code', $code)->first()`.
2. Kiểm tra đủ **5 điều kiện** bằng `$coupon->isValidForAmount($subtotal)` (đã cài sẵn trong `App\Models\Coupon`):
   - `is_active === true`
   - `starts_at === null || now() >= starts_at`
   - `expires_at === null || now() <= expires_at`
   - `usage_limit === null || used_count < usage_limit`
   - `$subtotal >= min_order_amount`
3. Nếu không hợp lệ → trả thông báo tiếng Việt cụ thể (*"Mã đã hết hạn"*, *"Đơn tối thiểu 1.000.000₫"*, *"Mã đã hết lượt sử dụng"*).
4. Tính tiền giảm bằng `$coupon->calculateDiscount($subtotal)` (tự áp trần `max_discount_amount` với loại `percent`).
5. **Bắt buộc kiểm tra lại mã một lần nữa bên trong `DB::transaction()` lúc chốt đơn**: nếu mã vừa hết hạn / hết lượt / bị tắt, hệ thống **hủy thao tác đặt hàng**, gỡ mã khỏi session và đẩy về `/cart` kèm cảnh báo rõ ràng (tuyệt đối không âm thầm tính giá gốc).

### 5.4. Quy trình Xóa an toàn & Khóa tài khoản (SoftDeletes & Data Integrity)
- **Sản phẩm Sneaker (`sneakers`)**:
  - Nút **Xóa** ở danh sách → Soft Delete (`$sneaker->delete()`), **KHÔNG** xóa file ảnh để còn khôi phục được.
  - Ở màn hình **Thùng rác (`?trash=1`)**:
    - **Khôi phục** → `Sneaker::withTrashed()->findOrFail($id)->restore()`.
    - **Xóa vĩnh viễn** → xóa vật lý `thumbnail_path` + toàn bộ `images[].image_path` trên `Storage::disk('public')` (trừ link `http*` và chỉ xóa khi không còn sản phẩm nào khác dùng chung), sau đó `$sneaker->forceDelete()`. Lịch sử `order_items` vẫn nguyên vẹn nhờ `nullOnDelete()` + snapshot.
- **Thương hiệu & Danh mục (`brands`, `categories`)**:
  - Trước khi xóa hiển thị xác nhận kèm số sản phẩm đang gắn (`withCount('sneakers')`); khi xóa, DB tự chuyển `brand_id` / `category_id` của sản phẩm sang `NULL` (`nullOnDelete()`), không làm mất sản phẩm.
- **Tài khoản (`users`)**:
  - Admin chỉ bật/tắt `is_active` (khóa/mở) và **cấm Admin tự khóa chính mình** (`$user->id === auth()->id()`). Tài khoản bị khóa khi đang đăng nhập sẽ bị đăng xuất ngay lập tức bởi middleware `EnsureUserIsActive`.
  - Tại trang Hồ sơ (`/profile`), **chặn Admin tự xóa chính mình** và **chặn khách tự xóa tài khoản khi đang có đơn hàng chưa hoàn tất** (`pending`, `confirmed`, `shipping`).

### 5.5. Quy trình Đánh giá xác thực (Strict Verified Purchase Review)
1. **Siết chặt quyền đánh giá**: Chỉ khách hàng đã đăng nhập (`auth`, `active`) **và đã có đơn hàng `completed` chứa sản phẩm đó** mới thấy form và được gửi/cập nhật đánh giá (`rating`: 1–5 bắt buộc, `fit_feedback`: `runs_small|true_to_size|runs_large`, `comment`).
2. Mỗi khách chỉ có **tối đa 1 đánh giá cho mỗi mẫu giày** (`unique(['user_id', 'sneaker_id'])`) — nếu gửi lại sẽ cập nhật đánh giá cũ và luôn giữ nguyên trạng thái `is_approved` hiện tại (không thể tự bỏ ẩn nếu Admin đã ẩn).
3. Mọi đánh giá hợp lệ đều gắn `order_id` xác thực và hiển thị huy hiệu xanh **"Đã mua hàng"**. Nếu Admin ẩn đánh giá (`is_approved = false`), chủ đánh giá sẽ thấy thông báo chờ kiểm duyệt trên trang chi tiết.
4. Trang chi tiết chỉ hiển thị công khai các đánh giá `Review::approved()` (`is_approved = true`); Admin (TV 3) có quyền ẩn/hiện AJAX hoặc xóa đánh giá vi phạm.

### 5.6. Hợp đồng JSON nội bộ (Contract giao tiếp giữa TV 4 ↔ TV 5)

Để TV 4 (Trang chi tiết, Navbar live search, Wishlist) và TV 5 (Giỏ hàng, API địa chỉ) liên thông chuẩn xác:

1. **Thêm vào giỏ hàng — `POST /cart/add`** (TV 5 viết backend, TV 4 gọi từ trang chi tiết PDP; giới hạn tối đa **10 đôi / phiên bản**):
   - **Request JSON**:
     ```json
     { "variant_id": 12, "quantity": 1 }
     ```
   - **Response `200 OK`**:
     ```json
     {
       "ok": true,
       "message": "Đã thêm vào giỏ hàng!",
       "cart_count": 3,
       "subtotal": 5380000
     }
     ```
   - **Response `422 Unprocessable Entity`** (vượt tồn kho / vượt giới hạn 10 đôi / biến thể không hợp lệ):
     ```json
     { "ok": false, "message": "Chỉ còn 2 đôi size 42." }
     ```

2. **Tìm kiếm Live AJAX — `GET /api/sneakers/search?q=air`** (TV 4 viết cả backend & JS):
   - **Response `200 OK`**: Mảng tối đa 6 phần tử:
     ```json
     [
       {
         "name": "Nike Air Force 1 '07 Triple White",
         "brand": "Nike",
         "style_code": "CW2288-111",
         "price_formatted": "2.690.000 ₫",
         "thumb_url": "/storage/sneakers/cw2288-111.jpg",
         "url": "/sneakers/nike-air-force-1-07-triple-white"
       }
     ]
     ```

3. **Thả tim Wishlist AJAX — `POST /wishlist/toggle/{sneaker}`** (TV 4 viết):
   - Nếu chưa đăng nhập → trả `401` (JS tự chuyển `window.location.href = '/login'`).
   - Nếu tài khoản đã bị khóa → trả `403` từ `EnsureUserIsActive`.
   - **Response `200 OK`**:
     ```json
     { "ok": true, "favorited": true, "message": "Đã thêm vào danh sách yêu thích." }
     ```

4. **API Hành chính VN v2 Proxy — `GET /api/locations/provinces`, `GET /api/locations/wards/{code}`** (TV 5 viết):
   - Mô hình 2 cấp mới: **34 Tỉnh / Thành phố → Phường / Xã / Đặc khu** (cột `orders.district` đặt `nullable`).
   - **Response `200 OK`**: Mảng các đối tượng `{ "code": 79, "name": "Thành phố Hồ Chí Minh" }`; nếu API nguồn lỗi/timeout, server tự động trả về dữ liệu chuẩn từ snapshot cục bộ `database/data/vn-locations-v2.json`.

---

## 6. Quy trình Git & Chống Conflict cho nhóm 5 người

1. Nhánh `main` chỉ chứa mã nguồn chạy sạch và pass `php artisan test`.
2. Mỗi thành viên tạo nhánh riêng từ `main`:
   - TV 1: `feat/tv1-core-integration`
   - TV 2: `feat/tv2-admin-sneakers`
   - TV 3: `feat/tv3-admin-catalog`
   - TV 4: `feat/tv4-shop-catalog`
   - TV 5: `feat/tv5-cart-checkout-orders`
3. **Cách tránh xung đột file duy nhất dùng chung (`routes/web.php`)**:
   - Trong `routes/web.php` đã chia sẵn các khối comment `// [TV 2]`, `// [TV 3]`, `// [TV 4]`, `// [TV 5]`. Mỗi thành viên **chỉ thêm route đúng vào khối của mình**, tuyệt đối không chỉnh sửa khối của người khác.
   - Sidebar Admin (`_sidebar.blade.php`) và Navbar Shop (`_navbar.blade.php`) đã gắn sẵn `Route::has(...)` trỏ tới đúng tên route chuẩn — chỉ cần các bạn đặt **đúng tên route** là menu tự động sáng và liên kết ngay, không cần sửa file layout chung!
4. **Checklist trước khi mở Pull Request merge vào `main`**:
   - [ ] Chạy `php artisan test` xanh 100%.
   - [ ] Mở trình duyệt kiểm tra Console (F12) không có lỗi JS, tab Network không có lỗi 404/500.
   - [ ] Thu nhỏ trình duyệt về Mobile `375px` kiểm tra không vỡ khung, không tràn ngang.
   - [ ] Không đẩy file rác (`.env`, `vendor/`, `node_modules/`).

---

## 7. Phân chia công việc chi tiết cho 5 thành viên

### Thành viên 1 (Nhóm trưởng / Bạn) — Kiến trúc lõi, Auth/RBAC, Hệ giao diện, Tích hợp & Kiểm thử *(Đã hoàn thành)*

- Khởi tạo Laravel 12 + cấu hình Laragon MySQL + Laravel Breeze + `phpunit.xml` (`sqlite :memory:`).
- Toàn bộ 15 Migrations nghiệp vụ (18 tổng cộng), 13 Models, 4 Factories, 5 Seeders dữ liệu 24 mẫu giày chính hãng (8 hãng) + 28 ảnh offline trong `storage/app/public/` + `storage:link`.
- `CheckRole` & `EnsureUserIsActive` middleware (`bootstrap/app.php`), `OrderPolicy`, `AppServiceProvider` (`Paginator::useBootstrapFive`, `Gate::define('access-admin')`).
- Hệ thống CSS Monochrome (`sneakerhub.css`, `admin.css`), 4 Blade Components (`<x-alert>`, `<x-input>` kèm nút mắt hiện/ẩn mật khẩu, `<x-status-badge>`, `<x-sneaker-card>`).
- 2 bộ Layout + Partials tách biệt (`shop/layouts/app`, `admin/layouts/main`), Trang chủ `HomeController` (đồng bộ đủ 3 vị trí banner `promo_bar`, `hero`, `mid_section`), Admin `DashboardController`, toàn bộ trang Auth/Profile/403/404 theo tông Monochrome tiếng Việt (`lang/vi/`).
- Tích hợp Git 5 phân hệ, hoàn thiện tinh chỉnh thương mại & viết bộ Feature Test hồi quy tổng thể (**88/88 tests xanh**).

---

### Thành viên 2 — Admin: Quản lý Sản phẩm Sneaker, Biến thể, Upload Gallery & Thùng rác SoftDeletes

**Mục tiêu Barem**: CRUD bảng chính (1.5đ), Validation + Custom Rule (0.5đ), Tìm kiếm & Phân trang Admin (1.0đ), Upload ảnh & Gallery (0.5đ).

**File sở hữu**:
- `app/Http/Controllers/Admin/SneakerController.php`
- `app/Http/Requests/Admin/SneakerRequest.php`
- `app/Rules/NoForbiddenWords.php`
- `resources/views/admin/sneakers/{index,create,edit,show}.blade.php`

**Route phải khớp chính xác** (trong nhóm `admin.`):
- `Route::resource('sneakers', SneakerController::class);` (`admin.sneakers.index/create/store/show/edit/update/destroy`)
- `POST /admin/sneakers/{id}/restore` → `admin.sneakers.restore`
- `DELETE /admin/sneakers/{id}/force` → `admin.sneakers.force-delete`
- `DELETE /admin/sneakers/{sneaker}/images/{image}` → `admin.sneakers.images.destroy` (xóa lẻ ảnh gallery)

**Yêu cầu chức năng chi tiết**:
1. **Trang danh sách (`index`)**:
   - Eager load `with(['brand', 'category'])->withSum('variants', 'stock')`.
   - Bộ lọc đa tiêu chí bằng `$q->when(...)`: từ khóa `kw` (tên / `style_code` / `silhouette`), `brand_id`, `category_id`, `status`, `gender`, và nút chuyển đổi **Xem thùng rác (`?trash=1`)**.
   - Phân trang `paginate(10)->withQueryString()`, hiển thị STT liên tục qua trang, ảnh thumbnail, Style Code, Giá (kèm giá sale nếu có), Tổng tồn kho, `<x-status-badge>`, nút Sửa / Xóa mềm (hoặc Khôi phục / Xóa vĩnh viễn khi ở thùng rác).
2. **Thêm mới & Chỉnh sửa (`create` / `store` / `edit` / `update`)**:
   - Validate bằng `SneakerRequest` (tiếng Việt, gắn Custom Rule `NoForbiddenWords` cho `name`, kiểm tra `sale_price < price` và chống trùng cặp Màu × Size).
   - **Tự động sinh toàn bộ mã**: `style_code` (`NK-2026-0001`...), `slug` duy nhất và `SKU` từng biến thể (`STYLE-COLOR-SIZE`) để tránh sai sót nhập tay.
   - Upload **ảnh đại diện (`thumbnail`)** có JS preview + upload **nhiều ảnh Gallery (`gallery[]` multiple)** vào `sneakers/gallery`; nếu chỉ upload Gallery mà chưa chọn Thumbnail thì tự dùng ảnh Gallery đầu tiên. Khi thay ảnh mới → xóa ảnh cũ không còn sử dụng trên `Storage::disk('public')`.
   - Quản lý **Biến thể Màu × Size × Giá riêng × Tồn kho** động trong form; tự mở lại trạng thái `active` nếu nhập thêm hàng cho sản phẩm đang `out_of_stock` (tồn = 0).
3. **Thùng rác SoftDeletes (`destroy`, `restore`, `forceDelete`)**:
   - `destroy()`: xóa mềm (`$sneaker->delete()`).
   - `restore($id)`: khôi phục từ `withTrashed()`.
   - `forceDelete($id)`: xóa toàn bộ ảnh vật lý (thumbnail + gallery) trên disk rồi xóa vĩnh viễn.

**Tiêu chí nghiệm thu (DoD)**:
- Tạo mới, sửa (không báo lỗi trùng `style_code` với chính nó), xóa mềm, khôi phục, xóa vĩnh viễn đều chạy mượt + flash `ok`.
- Lọc theo hãng + từ khóa rồi sang trang 2 vẫn giữ nguyên URL filter.
- Upload file không phải ảnh hoặc > 2MB bị chặn với lỗi tiếng Việt dưới từng trường.

---

### Thành viên 3 — Admin: Dashboard Thống kê mở rộng, Danh mục, Thương hiệu, Banner, Mã giảm giá, Tài khoản & Đánh giá

**Mục tiêu Barem**: CRUD ≥ 2 bảng quan hệ (1.5đ), Eloquent & SQL Aggregates tối ưu hóa (1.0đ + 0.5đ), AJAX Admin toggle (0.5đ), Upload logo/banner.

**File sở hữu**:
- `app/Http/Controllers/Admin/BrandController.php`
- `app/Http/Controllers/Admin/CategoryController.php`
- `app/Http/Controllers/Admin/BannerController.php`
- `app/Http/Controllers/Admin/CouponController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Admin/ReviewController.php`
- `app/Http/Requests/Admin/{BrandRequest,CategoryRequest,BannerRequest,CouponRequest}.php`
- `resources/views/admin/{brands,categories,banners,coupons,users,reviews}/*`
- *(Mở rộng thêm biểu đồ doanh thu theo ngày & bảng Khách VIP / SP chưa từng bán trong `DashboardController` + `admin/dashboard/index.blade.php`.)*

**Route phải khớp chính xác** (trong nhóm `admin.`):
- `admin.brands.*` (`index, create, store, edit, update, destroy`)
- `admin.categories.*` (`index, create, store, edit, update, destroy`)
- `admin.banners.*` (`index, create, store, edit, update, destroy`) + `PATCH /admin/banners/{banner}/toggle` (`admin.banners.toggle` — AJAX)
- `admin.coupons.*` (`index, create, store, edit, update, destroy`)
- `admin.users.index`, `PATCH /admin/users/{user}/toggle-status` (`admin.users.toggle`)
- `admin.reviews.index`, `PATCH /admin/reviews/{review}/toggle` (`admin.reviews.toggle`), `DELETE /admin/reviews/{review}` (`admin.reviews.destroy`)

**Yêu cầu chức năng chi tiết**:
1. **CRUD Thương hiệu (`brands`) & Danh mục (`categories`)**:
   - Đếm số sản phẩm bằng `withCount('sneakers')`, tìm kiếm theo tên/slug + phân trang `withQueryString()`.
   - Tự sinh slug duy nhất; `brands` hỗ trợ upload `logo_path` (xóa logo cũ khi thay mới).
2. **CRUD Banner trang chủ (`banners`)**:
   - Upload ảnh banner vào `storage/app/public/banners`, chọn vị trí (`hero` / `promo_bar` / `mid_section`), thứ tự `sort_order`, link đích, nút CTA.
   - Nút gạt bật/tắt `is_active` bằng **AJAX Fetch (`PATCH`)** cập nhật ngay không reload trang (và tự phản ánh ra trang chủ Storefront!).
3. **CRUD Mã giảm giá (`coupons`)**:
   - Quản lý `code` (tự viết hoa, unique), `discount_type` (`percent`/`fixed`), `discount_value`, `min_order_amount`, `max_discount_amount`, `usage_limit`, `starts_at`, `expires_at`, `is_active`.
4. **Quản lý Tài khoản (`users`) & Duyệt đánh giá (`reviews`)**:
   - Tìm kiếm/lọc người dùng theo vai trò, bật/tắt khóa tài khoản `is_active` (chặn Admin tự khóa chính mình!).
   - Xem danh sách đánh giá kèm tên giày & khách, nút Ẩn/Hiện (`is_approved`) hoặc xóa đánh giá vi phạm.
5. **Mở rộng Dashboard Thống kê (SQL Aggregates – Lab 5)**:
   - Bổ sung biểu đồ doanh thu 14 ngày gần nhất (Chart.js tối giản tông đen/xám) dùng `SUM(o.total_amount)` + `GROUP BY DATE(o.created_at)` khớp hoàn toàn với KPI Tổng doanh thu.
   - Thêm bảng **Khách hàng chi tiêu cao (`GROUP BY` + `HAVING`)** và **Sản phẩm chưa từng bán (`LEFT JOIN ... IS NULL`)**; lọc bỏ sản phẩm đã xóa mềm khỏi bảng Cảnh báo tồn kho.

**Tiêu chí nghiệm thu (DoD)**:
- Tất cả 6 mục menu quản trị (Thương hiệu, Danh mục, Banner, Mã giảm giá, Tài khoản, Đánh giá) hoạt động đầy đủ, có tìm kiếm + phân trang + Validation tiếng Việt.
- Tắt 1 Banner bằng AJAX trong Admin → F5 trang chủ thấy banner đó ẩn ngay.

---

### Thành viên 4 — Khách hàng: Danh sách lọc PLP, Tìm kiếm Live AJAX, Chi tiết Giày PDP, Bảng Size, Wishlist AJAX & Đánh giá

**Mục tiêu Barem**: UX/UI Bootstrap 5 Responsive Mobile (1.5đ), Tìm kiếm & Phân trang khách hàng (1.0đ), AJAX Fetch API (0.5đ), Quan hệ N–N (`wishlists`).

**File sở hữu**:
- `app/Http/Controllers/Shop/ProductController.php`
- `app/Http/Controllers/Shop/WishlistController.php`
- `app/Http/Controllers/Shop/ReviewController.php`
- `app/Http/Requests/Shop/ReviewRequest.php`
- `resources/views/shop/products/{index,show}.blade.php`
- `resources/views/shop/wishlist/index.blade.php`

**Route phải khớp chính xác**:
- `GET /sneakers` → `shop.products.index`
- `GET /sneakers/{sneaker:slug}` → `shop.products.show` (ràng buộc `where('sneaker', '[a-z0-9-]+')`)
- `GET /api/sneakers/search` → `api.sneakers.search` (gắn `middleware('throttle:60,1')`)
- *(Nhóm `auth`)*:
  - `GET /wishlist` → `shop.wishlist.index`
  - `POST /wishlist/toggle/{sneaker}` → `shop.wishlist.toggle` (AJAX JSON)
  - `POST /sneakers/{sneaker}/reviews` → `shop.reviews.store`

**Yêu cầu chức năng chi tiết**:
1. **Trang Danh sách & Lọc Sneaker (`/sneakers` — PLP)**:
   - Sidebar lọc bên trái (Desktop) + **Bootstrap 5 Offcanvas Drawer** (Mobile `< 992px`) + lưới **2 cột Mobile / 3–4 cột Desktop** dùng component `<x-sneaker-card>`.
   - Hỗ trợ lọc đồng thời bằng `$q->when(...)`: từ khóa `kw`, `brand` (slug), `category` (slug), `gender`, `color` (chấm màu swatch từ bảng `colors`), `size` (lọc qua `whereHas('variants', fn($v) => $v->where('size_id', ...)->where('stock', '>', 0))`), `min_price`/`max_price`, `sale=1`, và sắp xếp (`newest`, `price_asc`, `price_desc`).
   - Phân trang `paginate(12)->withQueryString()`, hiển thị tổng kết quả & nút "Xóa bộ lọc".
2. **Tìm kiếm Live AJAX (`/api/sneakers/search`)**:
   - Gắn script debounce 300ms cho `#live-search-input` trong `_navbar.blade.php` → gọi `fetch('/api/sneakers/search?q=...')` → đổ tối đa 6 gợi ý (ảnh nhỏ, tên, hãng, giá) vào `#live-search-dropdown` (escape text chống XSS!).
3. **Trang Chi tiết Giày (`/sneakers/{slug}` — PDP)**:
   - Gallery ảnh lớn nền `#F5F5F5` + dải thumbnail click đổi ảnh; khi đổi màu sắc tự lọc lại ảnh & các ô Size tương ứng màu đó.
   - **Lưới chọn Size (`sh-size-tile`)**: hiển thị rõ size còn hàng, làm mờ & gạch chéo size `stock = 0`, cảnh báo nhẹ nếu `stock <= 3` (*"Chỉ còn 2 đôi"*).
   - Hiển thị tư vấn form giày (`fit_note`) + nút mở **Modal Bảng quy đổi Size (EU / US / UK / CM)** nạp động từ bảng `sizes`.
   - Nút **"Thêm vào giỏ hàng"** gửi AJAX `POST` tới route `shop.cart.add` của TV 5 (truyền `variant_id`, `quantity`), cập nhật `#cart-count-badge` và hiện Toast thông báo.
   - Phần **Sản phẩm liên quan** (4 đôi cùng thương hiệu/danh mục).
4. **Wishlist AJAX (Quan hệ N–N `wishlists`)**:
   - Gắn sự kiện click nút tim `.sh-wishlist-btn` gọi `POST /wishlist/toggle/{sneaker}` → `$user->wishlistSneakers()->toggle($sneaker->id)` trả JSON `{favorited: true/false}` (nếu chưa đăng nhập chuyển tới `/login`), đổi icon `bi-heart` ↔ `bi-heart-fill text-danger`.
   - Trang `/wishlist` liệt kê toàn bộ giày khách đã lưu.
5. **Đánh giá sản phẩm (`reviews`)**:
   - Hiển thị sao trung bình, thống kê tỷ lệ `fit_feedback` (chật / vừa chân / rộng), danh sách bình luận có badge **"Đã mua hàng"**.
   - Siết chặt chỉ khách đã đăng nhập **và có đơn hàng `completed` chứa sản phẩm** mới được gửi/cập nhật đánh giá; hiển thị cảnh báo chờ duyệt nếu đánh giá đang bị Admin tạm ẩn.

**Tiêu chí nghiệm thu (DoD)**:
- Lọc kết hợp Thương hiệu + Màu + Size + Giá và chuyển trang 2 không mất lọc.
- Tìm kiếm live AJAX, đổi ảnh theo màu/thumbnail, lưới size hết hàng bị disable, Wishlist toggle AJAX và Modal bảng Size chạy chuẩn trên cả Desktop & Mobile `375px`.

---

### Thành viên 5 — Giỏ hàng AJAX, Checkout COD + API Hành chính VN v2 & Quản lý Đơn hàng (Khách + Admin)

**Mục tiêu Barem**: AJAX Giỏ hàng & Voucher (0.5đ), **Tích hợp API bên ngoài có Cache & Snapshot** (0.5đ), **Tối ưu hóa `DB::transaction` + `lockForUpdate()`** (0.5đ), **Policy phân quyền sở hữu đơn hàng** (1.0đ).

**File sở hữu**:
- `app/Services/CartService.php`, `app/Services/OrderService.php`
- `app/Http/Controllers/Shop/CartController.php`
- `app/Http/Controllers/Shop/CheckoutController.php`
- `app/Http/Controllers/Shop/LocationApiController.php`
- `app/Http/Controllers/Shop/AccountOrderController.php`
- `app/Http/Controllers/Admin/OrderController.php`
- `app/Http/Requests/Shop/CheckoutRequest.php`, `app/Http/Requests/Admin/OrderUpdateRequest.php`
- `resources/views/shop/cart/index.blade.php`
- `resources/views/shop/checkout/{index,success}.blade.php`
- `resources/views/shop/orders/{index,show}.blade.php`
- `resources/views/admin/orders/{index,show}.blade.php`

**Route phải khớp chính xác**:
- **Giỏ hàng** (`prefix('cart')->middleware('active')->name('shop.cart.')`):
  - `GET /cart` (`shop.cart.index`), `POST /cart/add` (`shop.cart.add`), `PATCH /cart/update` (`shop.cart.update`), `DELETE /cart/remove/{key}` (`shop.cart.remove`), `POST /cart/coupon` (`shop.cart.coupon`), `DELETE /cart/coupon` (`shop.cart.coupon.remove`)
- **API Địa chỉ VN v2 Proxy** (`prefix('api/locations')->middleware('throttle:60,1')`):
  - `GET /api/locations/provinces`, `GET /api/locations/wards/{code}`
- **Đặt hàng & Đơn hàng của khách** (`middleware(['auth', 'active'])`):
  - `GET /checkout` (`shop.checkout.index`), `POST /checkout` (`shop.checkout.store`), `GET /checkout/success/{order}` (`shop.checkout.success`)
  - `GET /my-orders` (`shop.orders.index`), `GET /my-orders/{order}` (`shop.orders.show`), `POST /my-orders/{order}/cancel` (`shop.orders.cancel`)
- **Quản lý đơn hàng Admin** (trong nhóm `admin.`):
  - `Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);` (`admin.orders.index/show/update`)

**Yêu cầu chức năng chi tiết**:
1. **Giỏ hàng Session + AJAX (`CartController` + `CartService`)**:
   - Dùng đúng cấu trúc `session('cart')` quy ước ở Mục 4.5; giới hạn tối đa **10 đôi / phiên bản**, cảnh báo đỏ từng dòng vượt tồn kho và chặn sang Checkout khi chưa điều chỉnh.
   - `add` / `update` / `remove`: kiểm tra tồn kho thực tế của `SneakerVariant`, vượt tồn trả `422 JSON`; trả về `{ok, message, cart_count, subtotal, discount, shipping_fee, total, has_stock_issue}` để JS cập nhật trực tiếp DOM và `#cart-count-badge` không reload trang.
   - Áp mã giảm giá **AJAX (`POST /cart/coupon`)**: kiểm tra tính hợp lệ bằng `$coupon->isValidForAmount($subtotal)` & `$coupon->calculateDiscount($subtotal)`, lưu mã vào `session('coupon_code')`.
   - Khối gợi ý *Có thể bạn sẽ thích* lọc tối đa 4 mẫu giày khác nhau đang còn hàng.
2. **Tích hợp API Hành chính Việt Nam v2 có Cache & Snapshot cục bộ (`LocationApiController`)**:
   - Gọi `https://provinces.open-api.vn/api/v2` (34 Tỉnh/TP → Phường/Xã/Đặc khu) qua Laravel `Http::timeout(5)->retry(2, 200)` kết hợp `Cache` 7 ngày.
   - Nếu API lỗi/mất mạng → tự động đọc dữ liệu chuẩn từ `database/data/vn-locations-v2.json` (không crash 500, không mất danh sách).
3. **Checkout COD an toàn (`CheckoutController` + `OrderService`)**:
   - Validate bằng `CheckoutRequest` (tên, SĐT VN, tỉnh/TP, phường/xã, địa chỉ chi tiết, phương thức `cod`).
   - Toàn bộ quy trình đặt hàng bọc trong `DB::transaction()`: khóa dòng tồn kho bằng `lockForUpdate()`, kiểm tra lại tồn kho & hiệu lực mã giảm giá, tạo `Order` (mã `SNK-YYYYMMDD-XXXX`), tạo `OrderItem` (lưu đầy đủ snapshot), trừ `variant.stock` (tự chuyển `sneaker.status = 'out_of_stock'` nếu tổng tồn về 0), tăng `coupon.used_count`, xóa `session(['cart', 'coupon_code'])`.
   - Trang thành công (`checkout/success`) hiển thị thông tin đơn hàng và đường dẫn theo dõi đơn.
4. **Đơn hàng của khách (`AccountOrderController` + `OrderPolicy`)**:
   - Khai báo `use AuthorizesRequests;` và kiểm tra `$this->authorize('view', $order)` / `$this->authorize('cancel', $order)` + dùng `@can('cancel', $order)` trong Blade.
   - Khi khách hủy đơn `pending`: cập nhật `order_status = 'cancelled'`, lưu `cancelled_reason`, **hoàn lại `stock`** (tự mở bán lại nếu đang `out_of_stock`) và **hoàn lại `coupons.used_count`** trong `DB::transaction()`.
   - Khi đơn ở trạng thái `completed`: hiển thị nút dẫn thẳng tới `/sneakers/{slug}#reviews` để khách đánh giá sản phẩm.
5. **Quản lý đơn hàng Admin (`Admin\OrderController` + `OrderService` + `ShippingCarrierService`)**:
   - Lọc theo mã đơn / tên / SĐT khách, `order_status`, `payment_status`, khoảng ngày đặt + phân trang `withQueryString()`.
   - Xem chi tiết hóa đơn (timeline 4 bước kèm mốc thời gian, địa chỉ đầy đủ, đơn vị vận chuyển, mã vận đơn, danh sách sản phẩm tại thời điểm đặt, mã giảm giá).
   - Cập nhật theo State Machine có căn cứ rõ ràng: bắt buộc chọn **Đơn vị vận chuyển** để hệ thống tự sinh **Mã vận đơn duy nhất** khi chuyển `Đang giao hàng`; hiển thị cảnh báo **Quá hạn giao (> 5 ngày)** để kiểm tra sự cố vận chuyển; bắt buộc **tick xác nhận đối soát giao hàng & thu đủ COD** khi chốt `Hoàn thành` (`completed → paid`); hủy đơn hoàn kho + hoàn lượt coupon đúng 1 lần, chặn chuyển `refunded` trái quy trình hoặc hạ ngược `completed + paid` về `unpaid`.

**Tiêu chí nghiệm thu (DoD)**:
- Thêm/tăng/giảm/xóa giỏ hàng & áp mã `SNEAKER10` chạy bằng AJAX mượt, không reload.
- Đặt hàng COD thành công thấy tồn kho giảm chính xác trong MySQL; đặt vượt tồn hoặc mã hết lượt bị chặn; khách A truy cập `/my-orders/{id_cua_khach_B}` nhận `403 Forbidden`.
- Chọn Tỉnh/TP → Phường/Xã nạp động từ API v2 (kiểm tra tab Network) và không lỗi khi mất mạng.

---

## 8. Lộ trình thực hiện & Phân công Báo cáo cuối kỳ

| Giai đoạn | Nội dung trọng tâm | Kết quả đầu ra |
| :--- | :--- | :--- |
| **Giai đoạn 1 (Đã xong)** | TV 1 dựng Laravel 12, 14 bảng MySQL Laragon, Seeder + ảnh offline, Breeze Auth, Middleware/Policy, Hệ CSS Monochrome, 2 Layout + Components + Trang chủ + Dashboard. | Nền móng chạy ổn định, cả nhóm clone chạy được ngay. |
| **Giai đoạn 2 (Đã xong)** | TV 2, TV 3, TV 4, TV 5 tách nhánh code độc lập các phân hệ của mình; TV 1 hoàn thiện Auth/Profile UI, trang lỗi 403/404 và hỗ trợ kỹ thuật. | 5 phân hệ hoàn chỉnh trên nhánh riêng. |
| **Giai đoạn 3 (Tích hợp xong — Đang hoàn thiện Báo cáo)** | TV 1 merge toàn bộ vào `main`, hoàn thiện 24 mẫu giày chính hãng, địa chỉ 2 cấp v2, COD-only, kiểm thử hồi quy **88/88 tests xanh**; cả 5 TV chụp ảnh Desktop + Mobile và ghép file Báo cáo + Slide. | Website hoàn chỉnh trên `main` + File Báo cáo + Slide + luyện 10 câu vấn đáp. |

### Phân công viết Báo cáo & Chụp ảnh minh chứng (Tiêu chí 4 — 1.0đ)
- **TV 1**: Chương 1 (Giới thiệu đề tài, bảng phân công), Chương 2 (Khảo sát hiện trạng & kiến trúc MVC/Laravel 12), ERD 14 bảng, chụp màn hình Auth/403 & Responsive.
- **TV 2**: Đặc tả & chụp ảnh màn hình CRUD Sneaker, Biến thể, Upload Gallery, Validation tiếng Việt, Thùng rác SoftDeletes.
- **TV 3**: Đặc tả & chụp ảnh màn hình Dashboard SQL Aggregates, CRUD Brands/Categories/Banners/Coupons/Users/Reviews.
- **TV 4**: Đặc tả & chụp ảnh màn hình Storefront PLP lọc đa tiêu chí (Desktop + Mobile 375px), Tìm kiếm Live AJAX, PDP lưới Size + Modal bảng Size, Wishlist & Đánh giá xác thực.
- **TV 5**: Đặc tả & chụp ảnh màn hình Giỏ hàng AJAX, Checkout COD + API Tỉnh/TP → Phường/Xã (v2), Quản lý Đơn hàng Admin & Policy khách hàng.

---

## 9. Bảng xử lý nhanh các lỗi thường gặp

| Lỗi gặp phải | Nguyên nhân | Cách khắc phục |
| :--- | :--- | :--- |
| `'php' is not recognized` | Chưa chạy trong Laragon Terminal / chưa thêm PATH | Mở nút **Terminal** của Laragon hoặc vào *Menu → Tools → Path → Add Laragon to Path*. |
| `ERROR 1045 Access denied` khi vào MySQL | Có tiến trình MySQL khác chiếm cổng `3306` | Tắt `mysqld` lạ trong Task Manager rồi bật lại MySQL trên Laragon. |
| `419 Page Expired` khi submit form / AJAX | Thiếu `@csrf` hoặc thiếu header `X-CSRF-TOKEN` | Thêm `@csrf` vào `<form>` hoặc gửi `X-CSRF-TOKEN` từ `<meta name="csrf-token">`. |
| `405 Method Not Allowed` khi sửa / xóa | Form HTML chỉ có GET/POST | Bổ sung `@method('PUT')` hoặc `@method('DELETE')` bên trong `<form method="POST">`. |
| Ảnh upload bị `404` | Chưa chạy `storage:link` hoặc quên disk `'public'` | Chạy `php artisan storage:link` và lưu bằng `->store('...', 'public')`. |
| `Call to undefined method authorize()` | Laravel 12 base Controller không có sẵn trait | Thêm `use Illuminate\Foundation\Auth\Access\AuthorizesRequests;` trong Controller. |
| Mất điều kiện lọc khi bấm trang 2 | Thiếu giữ query string | Gắn `->withQueryString()` ngay sau `->paginate(...)`. |
| Vỡ thanh phân trang (mũi tên to khổng lồ) | Chưa bật Bootstrap 5 Paginator | Đã cấu hình sẵn `Paginator::useBootstrapFive()` trong `AppServiceProvider`. |
