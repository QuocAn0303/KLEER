# Chính sách giao hàng KLEER — bản local chờ duyệt

Ngày soạn: 29/11/2026. Trang: `/chinh-sach-giao-hang/`.

## Nguồn công khai đã đọc

- [Cocoon — Chính sách bán hàng](https://cocoonvietnam.com/trang/chinh-sach-ban-hang): tham khảo cách chia phần phạm vi, phí, thời gian, giao không thành công và chứng từ. Nội dung KLEER được viết lại; không sử dụng danh tính, nhà vận chuyển hay ưu đãi của Cocoon.
- [Hasaki — Quy trình giao hàng](https://hotro.hasaki.vn/quy-trinh-giao-hang.html): tham khảo các tình huống đổi địa chỉ, giao lại, kiểm tra kiện và phân chia trách nhiệm với bên vận chuyển. Không sao chép điều khoản miễn trách nhiệm hay yêu cầu bắt buộc có video.
- [Hasaki — Phí vận chuyển](https://hotro.hasaki.vn/phi-van-chuyen.html): tham khảo cách trình bày phí rõ ràng. Hai trang Hasaki có thông tin ngưỡng phí khác nhau tại thời điểm đọc; không lấy ngưỡng nào làm mức phí KLEER.
- [Cơ quan quản lý thị trường — Luật Thương mại điện tử 122/2025/QH15](https://hatinh.dms.gov.vn/vi/chi-tiet-vb/chi-tiet-van-ban/luat-thuong-mai-dien-tu-16798): đối chiếu thông tin văn bản, có hiệu lực 01/07/2026. Tài liệu này không xác nhận website đã đáp ứng mọi nghĩa vụ pháp lý.

Chính sách công khai của doanh nghiệp là tài liệu tham khảo về cách vận hành, không phải sự bảo đảm rằng mọi điều khoản của họ hợp pháp hoặc phù hợp với KLEER.

## Quyết định nội dung cần nhóm duyệt

- Phạm vi đề xuất: trong Việt Nam, giới hạn theo địa chỉ thực sự được hỗ trợ; chưa giao quốc tế.
- Thời gian **đề xuất**, chưa được xác nhận bằng hợp đồng vận chuyển: TP.HCM 2–3, đô thị khác 3–5, vùng xa/hải đảo 5–7 ngày làm việc sau xác nhận. Ngày làm việc: thứ Hai đến thứ Sáu, trừ lễ/Tết. Cần điều chỉnh theo kho và tuyến thực tế trước khi công bố.
- Không đặt một mức phí hoặc ngưỡng miễn phí cố định. Lần kiểm tra local không có shipping zone riêng được trả về; cần kiểm tra cả phương thức mặc định và tình huống checkout với địa chỉ thực tế trước khi triển khai bán hàng.
- Không tự nhận có hợp đồng với GHN/GHTK hoặc kênh hotline/email chưa xác minh. Hỗ trợ dùng trang `/contact/` hiện có.
- Không bắt buộc video để tiếp nhận khiếu nại; ký nhận không tự động làm mất quyền phản ánh lỗi.
- Khi giao sai/mất/hỏng do KLEER hoặc vận chuyển: KLEER phối hợp khắc phục và chịu chi phí tương ứng. Giao trễ: cập nhật, cho chọn tiếp tục hoặc hủy phần chưa nhận và hoàn tiền tương ứng.
- Không ép nhận Store Credit thay hoàn tiền. Trang contact hiện có quy trình Store Credit 7 ngày; chưa sửa quy trình đó trong phạm vi thay đổi này. Nhóm cần thống nhất phương thức và thời hạn hoàn tiền thực tế, cũng như quy trình tiếp nhận khiếu nại, trước khi bán thật.

## Triển khai

- Template riêng theo chuẩn WordPress `page-chinh-sach-giao-hang.php`, CSS chỉ nạp trên trang này; không thêm thư viện/JavaScript.
- Migration riêng `kleer_shipping_page_ready_v1` tạo trang còn thiếu trên bản cài cũ; không chỉnh sửa hoặc công khai lại trang có sẵn. Chỉ flush rewrite khi vừa tạo trang. Thất bại sẽ được thử lại ở lần chạy sau.
- Chỉ làm trong checkout `KLEER` đang bind vào Docker cổng 8081; không sửa `KLEER-nhan-v4`.
- Nội dung và tạo trang mới đã áp dụng cho WordPress **local** để xem trước. Chưa commit, push hoặc triển khai từ xa. Khi được duyệt và triển khai mã lên môi trường khác, migration sẽ tạo trang ở môi trường đó.

## Kết quả kiểm tra local

- Hai file PHP vượt qua `php -l`; `git diff --check` không báo lỗi.
- URL chính sách trả HTTP 200, nạp CSS riêng và đủ 3 câu hỏi thường gặp.
- Đã xem giao diện desktop 1440px và mobile 375px; mobile không có tràn ngang. Mục lục cuộn tới đúng phần, không bị header che; FAQ mở/đóng bằng phần tử `details` có sẵn của trình duyệt.
- Thẻ main dùng `kleer-main` để liên kết “Bỏ qua điều hướng” hiện có hoạt động trên trang mới.
