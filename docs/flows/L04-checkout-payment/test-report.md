# Báo cáo kiểm thử checkout và thanh toán (L04-G7-01)

- **Thời gian kiểm thử:** 17–20/11/2026
- **Môi trường:** Docker local với WordPress, WooCommerce + HPOS, PHP 8.2, MariaDB 10.11 và Redis
- **Kết quả theo báo cáo QA:** 7 ca đạt, 0 ca thất bại, 3 ca bị chặn

| Ca | Phạm vi | Kết quả ghi nhận |
| --- | --- | --- |
| TC01 | Đơn COD thông thường | Đơn chuyển sang `Processing` và tồn kho giảm. |
| TC02 | Đơn COD có mã giảm giá | Tổng tiền sau giảm giá và phí vận chuyển khớp giữa trang xác nhận và trang quản trị. |
| TC03 | Tạo VietQR theo đơn | Mã QR có số tiền và nội dung chuyển khoản đúng. Ảnh QR hiển thị quá lớn trên desktop. |
| TC04 | Trạng thái đơn VietQR | Đơn ở trạng thái `On hold` trong lúc chờ đối soát. |
| TC05 | Quét VietQR bằng ứng dụng ngân hàng | Ứng dụng đọc đúng số tiền và nội dung chuyển khoản. |
| TC06 | Thanh toán thành công qua VNPay Sandbox | Bị chặn trước khi có thể kiểm tra giao dịch và IPN. |
| TC07 | Hủy thanh toán tại VNPay Sandbox | Bị chặn trước bước hủy. Đơn vẫn ở trạng thái `Pending payment`. |
| TC08 | Giao dịch VNPay Sandbox bị từ chối | Bị chặn trước bước nhập OTP. Đơn vẫn ở trạng thái `Pending payment`. |
| TC09 | Phản hồi VNPay có chữ ký không hợp lệ | Yêu cầu thử nghiệm bị từ chối và trạng thái đơn giữ nguyên. |
| TC10 | Kiểm tra dữ liệu thanh toán trong HPOS và ghi chú đơn | QA ghi nhận mã tham chiếu và trạng thái thanh toán trong các bản ghi đã kiểm tra. |

VNPay Sandbox trả về `code=72` ở cả ba ca TC06–TC08. Cần xác minh cấu hình merchant và URL trả về, sau đó chạy lại các ca này trong môi trường được Sandbox chấp nhận. Kết quả trên chỉ áp dụng cho môi trường và các ca đã thực thi trong đợt QA.

Bằng chứng kiểm thử được lưu trong thư mục `L04-G7-01-Evidence` trên Drive của dự án.
