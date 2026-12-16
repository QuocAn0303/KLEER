# Đối chiếu ảnh giao diện — 15/12/2026

Ảnh được chụp từ KLEER đang chạy tại localhost:8082. Thư mục `Bo-sung-2026-12-15` chứa ảnh sau lần sửa mới nhất; ảnh cũ còn phù hợp nằm trong `Desktop`, `Admin`, `Mobile-375px`. Đã bỏ hai ảnh cũ về INCI/Store Credit khỏi bộ bàn giao để tránh dùng nhầm.

| Yêu cầu trong docs | Ảnh / tình trạng |
| --- | --- |
| 1. Trang chủ | `Desktop/01-Trang-chu-desktop.png` |
| 2. SPA Skin Quiz + kết quả routine | `Desktop/02a…`, `Desktop/02b…` |
| 3. Catalog + lọc đa tiêu chí | Ảnh mới `03c…`: đồng thời loại da sensitive và bước toner, 5 kết quả |
| 4. PDP có INCI đầy đủ | Ảnh mới `04c…`: Klairs Unscented Toner 20ml, SKU KLR-1D8689A0; có nguồn hãng. Đây là sản phẩm đã nhập INCI xác minh, chưa bổ sung cho toàn bộ danh mục. |
| 5. Giỏ thông minh: giảm 15% + cảnh báo xung đột | Ảnh mới `05d…` và `05e…`: cảnh báo AHA/BHA–Retinoid, tổng 602.000đ giảm 90.300đ còn 511.700đ |
| 6a. Checkout | `Desktop/06a…` và `06b-Checkout-lua-chon-thanh-toan-desktop.png` |
| 6b. VietQR động hoặc VNPay Sandbox | **Chưa có ảnh mã QR thực tế.** Chọn phương thức thanh toán trong checkout chưa đáp ứng mục này. Chưa có tài khoản ngân hàng cấu hình và chưa có thông tin VNPay Sandbox. |
| 6c. Giao diện đổi trả Store Credit | Ảnh mới `06d…`, `06e…`, `06f…`; ưu tiên 06f để thấy trọn form. Đã có backend tiếp nhận, trạng thái, xét duyệt và cấp mã. Chưa có ảnh khách đã được cấp mã vì chưa có dữ liệu đổi trả để thao tác. |
| 7. Admin đơn hàng HPOS | `Admin/07b-Admin-Don-hang-HPOS.png`; đã kiểm tra HPOS đang bật |
| 8a. Admin sản phẩm / 4 taxonomy | `Admin/08a…` đến `08d…` |
| 8b. Admin duyệt đổi trả | Ảnh mới `Admin/08e…` là danh sách trống đang chạy thật. **Chưa có ảnh chi tiết yêu cầu và thao tác duyệt**, cần đơn đổi trả hợp lệ hoặc dữ liệu kiểm thử riêng được đồng ý. |
| Mobile 375px | 8 ảnh trong `Mobile-375px`; có thể chọn Home, Skin Quiz và Catalog cho báo cáo |

## Phần code đã bổ sung

- Trang `/doi-tra/`, liên kết ở chân trang; form có mã đơn, email, lý do, vận đơn trả hàng.
- Khách gửi yêu cầu trong 7 ngày từ khi hoàn tất đơn; yêu cầu lưu trong metadata của đơn qua WooCommerce CRUD, tương thích HPOS.
- WooCommerce → Đổi trả Store Credit: danh sách phân trang, chi tiết, duyệt/từ chối có kiểm tra quyền, nonce và trạng thái. Từ chối cần lý do.
- Duyệt hợp lệ mới cấp mã một lần, giới hạn email đặt hàng; xử lý lặp không tạo mã thứ hai. Có trạng thái email và thao tác thử gửi lại.
- Khách đã đăng nhập xem trạng thái ở trang đổi trả và chi tiết đơn hàng.
- Trường quản trị nhập INCI đầy đủ + nguồn, tách rõ với taxonomy hoạt chất nổi bật.
- Cảnh báo giỏ hàng dùng cùng bộ kiểm tra hoạt chất với giỏ routine.

## Kiểm chứng

259 kiểm tra plugin, 32 kiểm tra đổi trả/Store Credit và 41 kiểm tra payload VietQR đã qua. Kiểm tra cú pháp PHP đã qua. Sáu kiểm tra đọc từ WordPress đang chạy đã xác nhận trang đổi trả, shortcode, handler quản trị, HPOS, dữ liệu INCI và nguồn được lưu.

Kiểm tra đổi trả hiện dùng mock cho đơn/coupon/email; **chưa xác nhận luồng tạo yêu cầu → duyệt → cấp mã trên DB bằng đơn kiểm thử mới**. Không sửa ba đơn cũ để giả lập điều kiện đổi trả. Hai điểm cần hoàn tất trước khi coi bộ ảnh đáp ứng toàn bộ docs: ảnh duyệt/cấp Store Credit với dữ liệu hợp lệ và ảnh VietQR động/VNPay Sandbox.

Nguồn INCI: https://www.klairscosmetics.com/product/supple-preparation-unscented-toner/
