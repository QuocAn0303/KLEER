# Kleer — Nền tảng thương mại điện tử chăm sóc da unisex

**Kleer** là cửa hàng trực tuyến bán sản phẩm chăm sóc da cho mọi giới, xây dựng trên WordPress và WooCommerce. Khách hàng có thể tìm sản phẩm theo loại da, nhu cầu và bước chăm sóc, hoặc làm Skin Quiz để nhận gợi ý routine cá nhân hóa. Từ kết quả quiz, khách có thể thêm cả routine vào giỏ hàng và tiếp tục đặt mua.

## Tính năng

| Tính năng | Cách Kleer xử lý |
| --- | --- |
| **Skin Quiz và gợi ý routine** | Kết quả gồm hồ sơ da, các bước chăm sóc và sản phẩm gợi ý. Giao diện dùng thuật toán v4 để xét loại da, vấn đề da và độ nhạy cảm, đồng thời tìm sản phẩm dịu nhẹ thay thế khi phù hợp. |
| **Danh mục và chi tiết sản phẩm** | Lọc danh mục bằng AJAX theo các tiêu chí như loại da, vấn đề da, bước chăm sóc, hoạt chất và khoảng giá. Trang sản phẩm hiển thị thông tin chăm sóc da và danh sách thành phần INCI khi dữ liệu có sẵn. |
| **Giỏ hàng theo routine** | Thêm nhiều sản phẩm từ kết quả quiz trong một thao tác. Khi giỏ có ít nhất **3 bước chăm sóc hợp lệ khác nhau**, hệ thống giảm **15% trên tạm tính của các sản phẩm thuộc routine**. Giỏ hàng và trang thanh toán hiển thị cảnh báo khi phát hiện AHA/BHA kết hợp với retinoid. |
| **Thanh toán** | Hỗ trợ COD, chuyển khoản với VietQR tạo theo từng đơn và VNPay Sandbox. Với VietQR, cửa hàng đối soát chuyển khoản. Với VNPay, hệ thống xử lý thông báo IPN từ cổng thanh toán để cập nhật đơn hàng. |
| **Đơn hàng và email** | WooCommerce quản lý đơn hàng với hỗ trợ HPOS. Kleer Mailer gửi hóa đơn HTML qua SMTP kèm mã QR tra cứu khi đơn chuyển sang trạng thái phù hợp. |
| **Đổi trả bằng Store Credit** | Khách gửi mã đơn, email đặt hàng và mã vận đơn trả hàng qua trang liên hệ. Với đơn đủ điều kiện đã hoàn tất trong vòng 7 ngày, Kleer gửi mã mua hàng dùng một lần, trị giá bằng tổng đơn gốc, đến email đặt hàng. |
| **Tài khoản khách hàng** | Trang `/dang-nhap/` cho phép tạo tài khoản và đăng nhập bằng email/Gmail hoặc số điện thoại Việt Nam (chuẩn hóa `0xxxxxxxxx` / `+84`). Hỗ trợ thêm đăng nhập Google OAuth nếu cấu hình `KLEER_GOOGLE_CLIENT_ID` và `KLEER_GOOGLE_CLIENT_SECRET`. |

## Kiến trúc

Nginx phục vụ tài nguyên tĩnh và chuyển yêu cầu PHP sang **PHP 8.2-FPM**. WordPress và WooCommerce chạy trên PHP-FPM, lưu dữ liệu trong **MariaDB 10.11**. **Redis 7** làm bộ nhớ đệm đối tượng thông qua `wp-content/object-cache.php`. Docker Compose quản lý các dịch vụ này và phpMyAdmin trong môi trường local.

| Thành phần | Vai trò |
| --- | --- |
| [`kleer-theme`](wp-content/themes/kleer-theme/) | Giao diện cửa hàng, trang sản phẩm, quiz, giỏ hàng và thanh toán. Sử dụng template PHP, CSS và JavaScript. |
| [`kleer-plugin`](wp-content/plugins/kleer-plugin/) | REST API, công cụ gợi ý routine, bộ lọc danh mục, ưu đãi combo, hỗ trợ HPOS và Store Credit. Mã nguồn tổ chức theo các lớp endpoint, controller, service và repository. |
| [`kleer-payments`](wp-content/plugins/kleer-payments/) | Tích hợp cổng VNPay Sandbox, cấu hình COD và chuyển khoản, tạo mã VietQR trên trang xác nhận đơn. |
| [`kleer-mailer`](wp-content/plugins/kleer-mailer/) | Cấu hình SMTP, mẫu hóa đơn HTML và tạo mã QR tra cứu đơn. |
| [`data/`](data/) và [`tools/`](tools/) | Danh mục CSV, ảnh WebP, công cụ thu thập và nhập dữ liệu, cùng các tiện ích vận hành. |
| [`deploy/`](deploy/) và [`tests/`](tests/) | Cấu hình triển khai HTTPS và các kịch bản kiểm thử giao diện, luồng mua hàng và tải. |

Sản phẩm và thuộc tính sử dụng cấu trúc dữ liệu của WooCommerce. Bốn thuộc tính chính là `pa_skin_type`, `pa_skin_concern`, `pa_routine_step` và `pa_active_ingredient`. Khi bật HPOS, WooCommerce lưu đơn vào nhóm bảng `wc_orders` theo tiền tố cài đặt. Store Credit được lưu dưới dạng mã giảm giá WooCommerce.

## Chạy trên máy local

Cần Git, Docker đang chạy và Docker Compose. Các lệnh thiết lập dưới đây dùng PowerShell và chạy từ thư mục gốc của dự án.

```powershell
git clone https://github.com/QuocAn0303/KLEER.git
Set-Location KLEER
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

Trên Docker Desktop/Windows, nếu web mất nhiều giây để tải, chạy `powershell -NoProfile -File tools/enable-fast-docker.ps1` sau khi stack đã khởi động. Công cụ chuyển lõi WordPress và WooCommerce sang named volume Linux; theme, plugin KLEER và uploads vẫn dùng thư mục hiện có. Xem [cách vận hành và đo hiệu năng](docs/PERFORMANCE.md).

- Cửa hàng dùng [http://localhost](http://localhost), trang quản trị dùng [http://localhost/wp-admin/](http://localhost/wp-admin/) và phpMyAdmin dùng [http://localhost:8080](http://localhost:8080). Khi đổi cổng, kiểm tra `NGINX_PORT`, `PHPMYADMIN_PORT` và URL WordPress.
- MariaDB nạp [snapshot phát triển](init-scripts/01-init.sql) khi khởi tạo volume dữ liệu lần đầu. Snapshot dùng database `kleer_db`, tiền tố bảng `wp_` và URL `http://localhost`. Nếu đổi URL, cập nhật cả `WP_HOME` và `WP_SITEURL` trong cấu hình WordPress. Nếu dùng database hoặc tiền tố khác, dùng bộ dữ liệu tương ứng.
- Bản clone cần cấu hình WordPress riêng. Nếu thiếu cả `wp-config.php` và `wp-config-sample.php`, chép `wp-config-sample.php` từ bộ cài WordPress vào thư mục gốc trước khi mở `/wp-admin/setup-config.php`. Điền tên database, user, mật khẩu, host và tiền tố tương ứng với `WORDPRESS_DB_*` và `WORDPRESS_TABLE_PREFIX` trong `.env`. Host MariaDB từ container PHP là `mariadb:3306`. Có thể tạo `wp-config.php` trực tiếp từ file mẫu nếu WordPress cần ghi cấu hình thủ công.
- Trong WordPress Admin, cài và kích hoạt **WooCommerce**, sau đó kích hoạt các plugin có sẵn **KLEER Plugin**, **KLEER Payments** và **KLEER Mailer**. Chọn **KLEER Skincare Theme** và kiểm tra các trang đã gán trong cài đặt WooCommerce. Trang giỏ hàng dùng shortcode `[woocommerce_cart]` và trang thanh toán dùng `[woocommerce_checkout]`.

### Dữ liệu và ảnh sản phẩm

[Danh mục CSV](data/woocommerce_500_skus.csv) có **513 SKU**. Để bổ sung ảnh cho dữ liệu mẫu hoặc nhập danh mục vào một bản cài WordPress và WooCommerce đã thiết lập, chép ảnh WebP vào thư mục uploads rồi chạy trình nhập.

```powershell
New-Item -ItemType Directory -Force wp-content/uploads/products | Out-Null
Copy-Item data/images/products/*.webp wp-content/uploads/products/
docker compose exec -T php php tools/import_500_skus.php
```

### Kiểm tra email và thanh toán

Khởi động Mailpit để nhận thư thử nghiệm.

```powershell
docker compose -f docker-compose.yml -f docker-compose.mail.yml up -d mailpit
```

Trong `wp-config.php`, đặt `KLEER_SMTP_HOST` thành `mailpit`, `KLEER_SMTP_PORT` thành `1025` và `KLEER_SMTP_SECURE` thành chuỗi rỗng. Đặt các hằng cấu hình trước dòng nạp `wp-settings.php`. Xem thư tại [http://localhost:8025](http://localhost:8025).

Bật phương thức thanh toán và cấu hình tài khoản nhận chuyển khoản trong **WooCommerce → Settings → Payments**. Kiểm thử VNPay cần thông tin Sandbox và URL IPN mà VNPay truy cập được. Xem [tài liệu cổng thanh toán](docs/PAYMENT_GATEWAYS.md) và [cấu hình SMTP](docs/flows/L05-order-processing/email-smtp.md).

## REST API

| Phương thức | Đường dẫn | Chức năng |
| --- | --- | --- |
| `GET` | `/wp-json/kleer/v1/health` | Kiểm tra API của plugin. |
| `POST` | `/wp-json/kleer/v1/skin-quiz` | Nhận bài quiz và trả về kết quả gợi ý. |
| `POST` | `/wp-json/kleer/v1/recommend` | Đường dẫn tương thích cho cùng chức năng gợi ý. |

Thêm `?version=v4` để gửi bài quiz theo phiên bản v4. Client dùng cookie đăng nhập WordPress cần gửi `X-WP-Nonce`. Khách ẩn danh có thể gửi quiz và cần xác nhận đồng ý trong payload. Với client trình duyệt khác origin, cấu hình `KLEER_CORS_ALLOWED_ORIGINS`.

```powershell
curl.exe --fail --show-error "http://localhost/health"
curl.exe --fail --show-error "http://localhost/?rest_route=/kleer/v1/health"
```

Lệnh đầu kiểm tra Nginx. Lệnh sau kiểm tra REST API qua WordPress sau khi kích hoạt plugin. Xem [hướng dẫn tích hợp API](docs/api/README.md), [OpenAPI](docs/api/openapi.json) và [Postman collection v4](docs/api/KLEER-Routine-v4.postman_collection.json).

## Tài khoản & đăng nhập

Trang `/dang-nhap/` (tự động tạo khi theme kích hoạt) hỗ trợ:

- **Đăng nhập** bằng email/Gmail hoặc số điện thoại Việt Nam kèm mật khẩu. Số điện thoại được chuẩn hóa về `0xxxxxxxxx` (chấp nhận `+84`, khoảng trắng, dấu chấm, gạch nối) và dùng được ở cả form đăng nhập mặc định của WooCommerce.
- **Tạo tài khoản** bằng họ tên + email/Gmail **hoặc** số điện thoại + mật khẩu. Tài khoản SĐT lưu `kleer_phone` và `billing_phone`, đăng nhập bằng chính số điện thoại đó.
- **Đăng nhập Google (tùy chọn):** khai báo `KLEER_GOOGLE_CLIENT_ID` và `KLEER_GOOGLE_CLIENT_SECRET` trong `.env` (hoặc hằng trong `wp-config.php`). Thêm Redirect URI `http(s)://<domain>/wp-admin/admin-post.php?action=kleer_google_callback` trong Google Cloud Console. Nếu bỏ trống, nút Google được ẩn và các hình thức email/SĐT vẫn hoạt động bình thường.

Biểu tượng tài khoản trên header dẫn tới `/dang-nhap/` khi chưa đăng nhập và `/my-account/` khi đã đăng nhập. Mật khẩu tối thiểu 8 ký tự; đăng nhập/đăng ký có giới hạn tần suất theo IP và nonce CSRF.

## Kiểm thử và vận hành

```powershell
docker compose exec -T php php wp-content/plugins/kleer-plugin/tests/run_tests.php
docker compose exec -T php php wp-content/plugins/kleer-plugin/tests/run_credit_tests.php
docker compose exec -T php php wp-content/plugins/kleer-payments/tests/test-qr-payload.php
docker compose exec -T php php wp-content/plugins/kleer-mailer/tests/test-qr-encoder.php
docker compose logs --tail=100 nginx php mariadb redis
```

Sau khi cấu hình cửa hàng, có thể kiểm tra toàn bộ luồng từ quiz đến giỏ hàng, thanh toán và email. Kịch bản đo tải nằm trong [`tests/load/kleer-load.js`](tests/load/kleer-load.js). Xem thêm [cấu hình cache và HPOS](docs/PERFORMANCE.md).

## Triển khai

Repo có [Compose override cho HTTPS](docker-compose.prod.yml), [template Nginx](deploy/nginx.https.conf.template) và [script triển khai trên Linux](deploy/deploy.sh) cho VPS có Docker Compose. Script dùng tên miền để tạo cấu hình Nginx và thiết lập chứng chỉ Let's Encrypt qua Certbot. Trước khi triển khai, chuẩn bị DNS, cấu hình `.env.production` và `wp-config.php` khớp với database và URL công khai. Snapshot trong `init-scripts/` dành cho phát triển, nên môi trường sản xuất cần dùng cơ sở dữ liệu riêng thay cho snapshot này.
