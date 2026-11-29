# Hiệu năng KLEER trên Docker Desktop / Windows

Đo trên máy local ngày 29/11/2026, cổng 8082, trước khi chuyển runtime:

| Phép đo | Trước | Sau chuyển runtime |
| --- | ---: | ---: |
| Trang chủ, HTTP tổng | 14,15 giây | 0,45–1,32 giây (warm); 2,13 giây lượt đầu |
| Trang giới thiệu, HTTP tổng | 14,77 giây | 0,64 giây |
| WordPress bootstrap qua CLI | 19,69 giây | 1,57 giây |
| Tổng thời gian 33 truy vấn database | 0,01 giây | 0,01 giây |
| CSS tĩnh, HTTP tổng | 0,025 giây | Không phải nút thắt |

Chi phí chính nằm ở việc nạp hàng nghìn file WordPress/WooCommerce qua bind mount Windows. Database và file CSS không phải nút thắt trong phép đo này. Docker cũng khuyến nghị dùng filesystem Linux để cải thiện tốc độ bind mount: [Docker Desktop WSL best practices](https://docs.docker.com/desktop/features/wsl/best-practices/).

## Bật runtime nhanh

Từ thư mục dự án, khi stack hiện tại đang chạy:

```powershell
powershell -NoProfile -File tools/enable-fast-docker.ps1
```

Script dùng đúng image PHP hiện có, sao chép bản WordPress/WooCommerce hiện tại sang ba named volume Linux, rồi tạo lại riêng PHP và Nginx với `docker-compose.fast.yml`. Lần đóng gói đầu có thể mất vài phút. Script kiểm tra đúng workspace/project trước khi thao tác và không ghi đè volume đã khởi tạo.

| Thành phần | Nơi lưu |
| --- | --- |
| `wp-includes`, `wp-admin`, plugin `woocommerce` | Named volume Linux, dùng chung giữa PHP và Nginx |
| Theme `kleer-theme`, các plugin KLEER, mu-plugins, uploads, file cấu hình WordPress | Bind mount hiện có; sửa trên Windows vẫn áp dụng trực tiếp |
| Database và Redis | Giữ nguyên volume hiện có |

Nếu chưa có `docker-compose.override.yml`, script tạo bản override local (đã được Git ignore) để lệnh `docker compose up -d` tiếp tục dùng các mount nhanh. Nếu đã có override riêng, script giữ nguyên file đó; khi khởi động lại dùng:

```powershell
docker compose -f docker-compose.yml -f docker-compose.fast.yml up -d
```

Cấu hình production không tự động dùng chế độ này. PHP vẫn bật kiểm tra thay đổi mã nguồn (`opcache.validate_timestamps=1`); tăng bộ nhớ OPcache và realpath cache để giảm việc phân giải đường dẫn lặp lại. Không dùng cache HTML chung cho giỏ hàng, checkout hoặc phiên đăng nhập.

Font Be Vietnam Pro được phục vụ từ `assets/fonts/` bằng WOFF2, có giấy phép OFL kèm theo; không còn request CSS/font đến Google Fonts. Bộ lọc sản phẩm hủy request cũ và giữ cache tối đa 12 lựa chọn trong phiên trang hiện tại.

## Đo lại

```powershell
curl.exe --noproxy "*" -s -o NUL -w "TTFB=%{time_starttransfer} total=%{time_total}\n" http://127.0.0.1:8082/
curl.exe --noproxy "*" -s -o NUL -w "TTFB=%{time_starttransfer} total=%{time_total}\n" http://127.0.0.1:8082/about/
docker exec kleer-php php /var/www/html/tools/profile-wp.php full
```

So sánh nhiều lần sau khi PHP đã khởi động; thời gian phản hồi HTML không bao gồm tất cả ảnh/font trong trình duyệt.

## Cập nhật và quay lại bind mount

Các cập nhật lõi WordPress/WooCommerce thực hiện qua WP Admin nằm trong volume, không tự chép ngược về Windows. Sao lưu và đồng bộ các thư mục đó trước khi chuyển chế độ hoặc cập nhật dependency.

Để chạy lại cấu hình bind mount gốc, không xóa dữ liệu/volume:

```powershell
docker compose -f docker-compose.yml up -d --no-deps php nginx
```

Nếu có override local do script tạo, đổi tên file đó trước khi tiếp tục dùng lệnh Compose mặc định. Không dùng `down -v` vì lệnh đó có thể xóa database và các volume khác.
