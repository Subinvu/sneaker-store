# HƯỚNG DẪN CHẠY & KIỂM THỬ LUỒNG CÔNG VIỆC THÀNH VIÊN 4 (TV 4)

> Tài liệu này hướng dẫn cài đặt môi trường trên Laragon, chạy kiểm thử tự động và kiểm tra thủ công toàn bộ các luồng nghiệp vụ do **Thành viên 4** phụ trách: **Danh sách lọc sản phẩm (PLP)**, **Tìm kiếm Live AJAX**, **Chi tiết sản phẩm (PDP) & Bảng Size**, **Wishlist AJAX** và **Đánh giá xác thực (Verified Reviews)**.

---

## 1. Chuẩn bị môi trường & Khởi chạy dự án (Laragon)

### 1.1. Yêu cầu môi trường
- **PHP**: `8.3` · **Composer** · **MySQL** `8.4` (Laragon) · **Node.js & npm**

### 1.2. Các bước khởi chạy
1. Mở **Laragon → Start All** (đảm bảo MySQL chạy ở cổng `3306`).
2. Tạo database trống `sneaker_store`:
   ```sql
   CREATE DATABASE IF NOT EXISTS sneaker_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Mở Terminal tại thư mục `sneaker-store/` và cài đặt gói + cấu hình `.env`:
   ```powershell
   composer install
   copy .env.example .env
   ```
   Kiểm tra lại các dòng cấu hình CSDL trong `.env`:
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
4. Tạo app key, chạy migration + seeder dữ liệu mẫu, nối thư mục ảnh và build tài nguyên:
   ```powershell
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   npm install && npm run build
   ```
   > **Lưu ý về ảnh mẫu**: Các ảnh sản phẩm/banner đã có sẵn trong `storage/app/public/`. Chỉ cần chạy `php artisan storage:link` là giao diện hiển thị đầy đủ ảnh offline.
5. Khởi động server phát triển:
   ```powershell
   php artisan serve
   ```
   Truy cập: `http://127.0.0.1:8000`

### 1.3. Tài khoản mẫu đã Seed sẵn
| Vai trò | Email | Mật khẩu | Ghi chú kiểm thử |
| :--- | :--- | :--- | :--- |
| **Khách hàng (`customer`)** | `khach@sneakerhub.vn` | `12345678` | Có sẵn đơn hàng `completed` (dùng test badge **Đã mua hàng**) và wishlist mẫu |
| **Khách hàng phụ** | `thaovy@example.com` | `12345678` | Dùng test thêm đánh giá / wishlist độc lập |
| **Quản trị viên (`admin`)** | `admin@sneakerhub.vn` | `admin123` | Dùng đăng nhập `/admin/dashboard` nếu cần kiểm tra chéo |

---

## 2. Chạy kiểm thử tự động (PHPUnit)

Bộ test dùng SQLite `:memory:` (cấu hình sẵn trong `phpunit.xml`), **không làm mất dữ liệu MySQL** đang chạy trên Laragon:

```powershell
# Chạy riêng bộ test của Thành viên 4
php artisan test --filter=ShopCatalogTest

# Chạy toàn bộ test suite của dự án (bao gồm AdminAccessTest + Breeze + ShopCatalogTest)
php artisan test
```

**Các kịch bản đã được phủ trong `tests/Feature/ShopCatalogTest.php`**:
1. Lọc kết hợp `brand` + `color` + `size` + `min_price`/`max_price` trên `/sneakers`.
2. Phân trang `/sneakers?brand=nike&page=2` giữ nguyên query string bộ lọc.
3. API tìm kiếm Live `/api/sneakers/search?q=Dunk` chỉ trả về sản phẩm `active` (ẩn `draft`) và đúng định dạng JSON hợp đồng (`name`, `brand`, `style_code`, `price_formatted`, `thumb_url`, `url`).
4. Trang chi tiết `/sneakers/{slug}` hiển thị sản phẩm `active`, trả `404` với sản phẩm `draft`.
5. Wishlist toggle: chưa đăng nhập nhận `401`, đăng nhập `POST /wishlist/toggle/{sneaker}` thêm/xóa bản ghi trong bảng `wishlists` và hiển thị tại `/wishlist`.
6. Gửi đánh giá `POST /sneakers/{sneaker}/reviews`: bắt lỗi validation tiếng Việt (`rating` ngoài 1–5), tự gắn `order_id` khi khách có đơn `completed`, và cập nhật lại đánh giá cũ (`updateOrCreate`) khi gửi lần 2.

---

## 3. Hướng dẫn chạy & kiểm tra thủ công 5 luồng nghiệp vụ TV 4

### Luồng 1: Trang danh sách & lọc đa tiêu chí (PLP — `/sneakers`)
1. Mở `http://127.0.0.1:8000/sneakers` (hoặc bấm **"Tất cả giày"** trên Navbar).
2. **Trên Desktop**: Ở sidebar bên trái, chọn kết hợp nhiều điều kiện, ví dụ:
   - Từ khóa: `Nike` hoặc `CW2288`
   - Thương hiệu: `Nike`
   - Màu sắc: `Trắng`
   - Size EU: `42`
   - Khoảng giá: bấm preset `2tr – 3.5tr` hoặc nhập tay `min_price` / `max_price`
   - Bấm **"Áp dụng bộ lọc"**.
3. Đổi hộp chọn **"Sắp xếp"** sang *Giá thấp đến cao* hoặc *Giá cao đến thấp*.
4. Bấm vào chip bộ lọc đang chọn hoặc nút **"Xóa bộ lọc"** để bỏ điều kiện.
5. **Nếu có từ >12 sản phẩm** (hoặc thử `?page=2`): kiểm tra URL trang 2 vẫn giữ nguyên tham số lọc.
6. **Trên Mobile (`375px` trong DevTools F12)**:
   - Lưới sản phẩm tự co thành **2 cột**.
   - Nút **"Bộ lọc"** hiện lên và mở **Offcanvas Drawer** mượt mà, không tràn ngang trang.

---

### Luồng 2: Tìm kiếm Live AJAX trên Navbar (`/api/sneakers/search`)
1. Đặt con trỏ vào ô tìm kiếm `#live-search-input` trên thanh Navbar (*"Tìm giày, mã sản phẩm..."*).
2. Gõ nhanh từ khóa: `Air` hoặc `CW2288` hoặc `Samba`.
3. Mở **DevTools → Network** để kiểm tra:
   - Sau khi ngừng gõ ~`300ms` (debounce), trình duyệt mới gửi `GET /api/sneakers/search?q=...`.
   - Response trả về `200 OK` tối đa 6 phần tử JSON đúng hợp đồng.
   - Dropdown `#live-search-dropdown` hiển thị ảnh nhỏ, tên giày, thương hiệu · style code và giá VNĐ.
4. Click 1 dòng gợi ý → chuyển thẳng tới trang chi tiết `/sneakers/{slug}`; click **"Xem tất cả kết quả..."** → chuyển tới `/sneakers?kw=...`; bấm `Esc` hoặc click ra ngoài → đóng dropdown.
5. Thử gõ chuỗi không tồn tại (vd `zzzzzz`) → hiện thông báo *"Không tìm thấy mẫu giày phù hợp."*

---

### Luồng 3: Trang chi tiết giày (PDP — `/sneakers/{slug}`), Gallery, Lưới Size & Bảng quy đổi Size
1. Mở một đôi giày có nhiều màu và có size hết hàng / sắp hết hàng (theo `SneakerSeeder`, ví dụ: `http://127.0.0.1:8000/sneakers/nike-air-force-1-07-triple-white` hoặc `http://127.0.0.1:8000/sneakers/adidas-samba-og-cloud-white`).
2. **Gallery ảnh**:
   - Bấm các ảnh nhỏ ở dải thumbnail hoặc nút mũi tên `<` / `>` → ảnh chính cập nhật tương ứng.
   - Bấm chuyển sang **Phối màu** khác → dải thumbnail và lưới size tự lọc theo màu đang chọn.
3. **Lưới Size (`.sh-size-tile`)**:
   - Các size có `stock = 0` bị gạch chéo và `disabled` (không bấm được).
   - Chọn một size có `stock <= 3` → hiển thị cảnh báo màu vàng *"Chỉ còn X đôi size EU Y trong kho."* kèm `SKU` biến thể tương ứng.
   - Kiểm tra hộp tư vấn form giày (`fit_note`, ví dụ với Adidas Samba là *"Form ôm (Nên tăng 0.5 size)"*).
4. **Modal Bảng quy đổi Size**:
   - Bấm nút **"Bảng quy đổi Size"** → mở Bootstrap Modal hiển thị đầy đủ các mức `EU / US / UK / Chiều dài bàn chân (cm)` lấy từ bảng `sizes`.
5. **Nút "Thêm vào giỏ hàng" (tương tác với TV 5)**:
   - Chọn size còn hàng, chỉnh số lượng bằng nút `-` / `+` (tự giới hạn theo tồn kho).
   - **Nếu chưa ghép code TV 5**: bấm *"Thêm vào giỏ hàng"* sẽ hiện Toast thông báo *"Chức năng giỏ hàng đang được hoàn thiện."* (không bị lỗi JS 404/500).
   - **Sau khi TV 5 đã hoàn tất route `shop.cart.add` (`POST /cart/add`)**: bấm *"Thêm vào giỏ hàng"* sẽ gửi AJAX JSON `{ variant_id, quantity }`, cập nhật số lượng trên `#cart-count-badge` ở Navbar và hiện Toast thành công.
6. Kéo xuống cuối trang kiểm tra khối **Sản phẩm liên quan** (4 thẻ giày cùng hãng/danh mục).

---

### Luồng 4: Wishlist AJAX (`POST /wishlist/toggle/{sneaker}` & `/wishlist`)
1. **Khi chưa đăng nhập**:
   - Bấm nút trái tim trên thẻ sản phẩm hoặc nút **"Lưu vào yêu thích"** ở trang chi tiết → API trả `401`, JS tự chuyển hướng sang `/login`.
2. **Sau khi đăng nhập** (`khach@sneakerhub.vn` / `12345678`):
   - Bấm nút trái tim ở trang chủ `/`, trang `/sneakers` hoặc trang chi tiết `/sneakers/{slug}`:
     - Không reload trang, icon chuyển `bi-heart` ↔ `bi-heart-fill text-danger`, nút ở PDP đổi chữ *"Lưu vào yêu thích"* ↔ *"Đã yêu thích"*, hiện Toast thông báo.
     - F5 tải lại trang → trạng thái tim vẫn được giữ đúng từ CSDL.
3. Truy cập `http://127.0.0.1:8000/wishlist` (hoặc chọn **"Sản phẩm yêu thích"** ở menu tài khoản):
   - Thấy toàn bộ các mẫu giày đã lưu.
   - Bấm bỏ tim ngay trên trang `/wishlist` → thẻ sản phẩm biến mất ngay lập tức và bộ đếm số lượng giảm theo thời gian thực.

---

### Luồng 5: Đánh giá xác thực (`POST /sneakers/{sneaker}/reviews`)
1. **Khi chưa đăng nhập**: Khu vực `#reviews` hiển thị nút *"Đăng nhập ngay"* thay cho form gửi đánh giá.
2. **Đăng nhập bằng `khach@sneakerhub.vn`** (tài khoản có đơn hàng `completed` trong `OrderAndReviewSeeder`):
   - Mở sản phẩm thuộc đơn đã mua (hoặc bất kỳ sản phẩm `active`), kéo xuống mục `#reviews`.
   - Thử gửi form hợp lệ: chọn số sao (`1–5`), chọn cảm nhận form (*Hơi chật / Vừa chân / Hơi rộng*), nhập nhận xét → bấm **"Gửi đánh giá"**.
   - Kết quả:
     - Redirect về `#reviews` kèm thông báo thành công.
     - Nếu đôi giày nằm trong đơn hàng `completed` của tài khoản → đánh giá hiển thị kèm badge xanh **"Đã mua hàng"**.
     - Thống kê điểm sao trung bình và thanh tỷ lệ `fit_feedback` ở cột trái tự cập nhật.
3. Gửi đánh giá **lần thứ 2** trên cùng đôi giày → hệ thống **cập nhật đánh giá cũ** (không tạo bản ghi trùng lặp).

---

## 4. Tổng hợp File & Route thuộc Thành viên 4

| Thành phần | Đường dẫn |
| :--- | :--- |
| **Routes** | `routes/web.php` (khối `[TV 4]`) |
| **FormRequest** | `app/Http/Requests/Shop/ReviewRequest.php` |
| **Controllers** | `app/Http/Controllers/Shop/ProductController.php`<br>`app/Http/Controllers/Shop/WishlistController.php`<br>`app/Http/Controllers/Shop/ReviewController.php` |
| **Blade Views** | `resources/views/shop/products/index.blade.php`<br>`resources/views/shop/products/_filters.blade.php`<br>`resources/views/shop/products/show.blade.php`<br>`resources/views/shop/wishlist/index.blade.php` |
| **Hooks Layout & Card** | `resources/views/shop/layouts/app.blade.php`<br>`resources/views/components/sneaker-card.blade.php` |
| **JavaScript** | `public/js/shop-interactions.js`<br>`public/js/pdp.js` |
| **Feature Tests** | `tests/Feature/ShopCatalogTest.php` |

---

## 5. Xử lý nhanh nếu gặp sự cố khi chạy
- **Ảnh không hiển thị (`404`)**: Chạy lại `php artisan storage:link` và kiểm tra thư mục `public/storage` đã trỏ về `storage/app/public`.
- **Lỗi `419 Page Expired` khi bấm tim / thêm giỏ**: Đảm bảo chưa mở tab quá lâu khiến session hết hạn; kiểm tra `<meta name="csrf-token">` trong `shop/layouts/app.blade.php`.
- **Không thấy dữ liệu giày**: Chạy lại `php artisan migrate:fresh --seed` để nạp đủ 6 thương hiệu, 5 danh mục, 10 màu, 10 size, 12 mẫu giày và đơn hàng/đánh giá mẫu.
- **Lỗi `Route [shop.cart.add] not defined`**: Không xảy ra khi chưa ghép TV 5 vì code TV 4 đã bọc `Route::has('shop.cart.add')`. Sau khi ghép nhánh TV 5, kiểm tra đúng tên route `shop.cart.add` trong `routes/web.php`.
