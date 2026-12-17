# BẢNG KẾT QUẢ TEST END-TO-END [DEMO] – KLEER Odoo Integration

Mục đích: Chụp ảnh báo cáo B2.4, B6.3, B7. Toàn bộ dữ liệu dùng tiền tố/hậu tố `[DEMO]`, **KHÔNG xóa sau khi test**.

Môi trường: Odoo `https://edu-uit-crm-aurafarming.odoo.com`, WooCommerce trên Docker (`kleer-php`, `kleer-mariadb`), `.env` đã nạp `KLEER_ODOO_URL`, `KLEER_ODOO_API_KEY`, `KLEER_ODOO_TEAM_ID=1`, `KLEER_ODOO_STORE_CREDIT_MODEL=x_yeu_cau_oi_tra_store`.

## 1. Skin Quiz → crm.lead trên Odoo (T12 → MF_01 → S_B → T01)

| STT | Luồng test | Dữ liệu [DEMO] | Kết quả mong đợi trên Odoo | Meta / Mã sync | Ghi chú |
|-----|-----------|----------------|---------------------------|----------------|---------|
| 1 | Gửi Skin Quiz (kleer/v1/skin-quiz) | email: `demo.kleer@example.com`, họ tên: `Nguyen Van Demo [DEMO]`, loại da: dầu, vấn đề: mụn | Tạo mới `crm.lead` có `name` bắt đầu bằng `Skin Quiz:`, `description` chứa loại da, vấn đề da, danh sách sản phẩm routine, số bước routine | `source_id` = UTM source "Skin Quiz", `team_id` = 1 | Xem log `kleer-odoo` nếu fail-open |
| 2 | Gửi Skin Quiz lại cùng email | cùng email trên | Lead mới (không bắt buộc trùng partner vì Odoo cho phép nhiều lead cùng email) | - | Kiểm tra `crm.lead` mới tạo |

## 2. Form liên hệ /contact/ → crm.lead (không tạo trùng res.partner)

| STT | Luồng test | Dữ liệu [DEMO] | Kết quả mong đợi trên Odoo | Meta / Mã sync | Ghi chú |
|-----|-----------|----------------|---------------------------|----------------|---------|
| 3 | Gửi form /contact/ | email: `demo.kleer@example.com`, tên: `Demo Contact [DEMO]` | Tạo `crm.lead` với `contact_name`, `email_from`; `partner_id` gán bằng ID res.partner tìm được qua `=ilike` email (không tạo partner mới) | `partner_id` trùng với lead từ Skin Quiz nếu cùng email | Xác nhận **không tạo trùng res.partner** |
| 4 | Gửi form /contact/ cùng email lần 2 | cùng email trên | Lead mới, partner_id giữ nguyên ID cũ | - | Xác định tính idempotent của partner |

## 3. Đơn WooCommerce → sale.order (không tạo trùng đơn)

| STT | Luồng test | Dữ liệu [DEMO] | Kết quả mong đợi trên Odoo | Meta / Mã sync | Ghi chú |
|-----|-----------|----------------|---------------------------|----------------|---------|
| 5 | Đặt đơn WC ≥ 3 SKU | email: `demo.kleer@example.com`, 3 SKU routine | Tạo `sale.order` với `client_order_ref = WC-<order_id>`, partner tìm qua email `=ilike` | `_kleer_odoo_sync_status = synced`, `_kleer_odoo_order_id` = sale.order ID | |
| 6 | Đồng bộ lại đơn đã có | cùng `WC-<order_id>` | **Không tạo trùng** sale.order (short-circuit do client_order_ref tồn tại) | Meta giữ nguyên `synced` | Kiểm tra Odoo chỉ có 1 sale.order với ref đó |

## 4. Form đổi trả Store Credit → x_yeu_cau_oi_tra_store (T16 → MF_07 → T10)

| STT | Luồng test | Dữ liệu [DEMO] | Kết quả mong đợi trên Odoo | Meta / Mã sync | Ghi chú |
|-----|-----------|----------------|---------------------------|----------------|---------|
| 7 | Gửi form đổi trả | đơn `WC-<order_id>` hoàn tất ≤ 7 ngày, email `demo.kleer@example.com`, mã vận đơn `SPXVN20261217` | Tạo bản ghi `x_yeu_cau_oi_tra_store`: `x_name = SC-WC-<order_id>`, `x_studio_khach_hang` = ID partner, `x_studio_ma_on_hang_goc = WC-<order_id>`, `x_studio_ma_van_on_tra_hang` = mã vận đơn | `_kleer_odoo_store_credit_sync_status = synced`, `_kleer_odoo_store_credit_record_id` | 4 trường bắt buộc đã điền |
| 8 | Chạy script B7 trên bản ghi mẫu | bản ghi từ test 7, ngày yêu cầu - date_order ≤ 7 ngày | `x_studio_u_ieu_kien_7_ngay = True`, `x_studio_ma_store_credit = KLR-SC-xxxx`, `x_studio_trang_thai_xu_ly = Đã cấp mã`, có note chatter | - | Chụp ảnh bản ghi Odoo |
| 9 | Chạy script B7 test > 7 ngày | bản ghi mẫu, force ngày yêu cầu > 7 ngày từ date_order | `x_studio_u_ieu_kien_7_ngay = False`, `x_studio_trang_thai_xu_ly = Từ chối`, không sinh mã, ghi note lý do | - | Xác nhận logic từ chối |

## 5. Kết quả tự động hóa (chạy qua các test trên)

| Kịch bản | Điều kiện | Kết quả `x_studio_u_ieu_kien_7_ngay` | Kết quả `x_studio_trang_thai_xu_ly` | Sinh mã `KLR-SC-xxxx` | Ghi chatter |
|----------|-----------|--------------------------------------|--------------------------------------|------------------------|-------------|
| Đủ điều kiện | ≤ 7 ngày + có mã vận đơn | True | `Đã cấp mã` | Có | Có |
| Quá 7 ngày | > 7 ngày | False | `Từ chối` | Không | Có (lý do) |
| Chưa có mã vận đơn | ≤ 7 ngày nhưng không có mã vận đơn | False | `Từ chối` | Không | Có (lý do) |

## 6. Lưu ý khi chụp ảnh báo cáo

- B2.4: Skin Quiz → crm.lead trên Odoo (description đủ loại da, vấn đề, routine).
- B6.3: sale.order trên Odoo với `client_order_ref = WC-<order_id>`, `_kleer_odoo_sync_status = synced`.
- B7: Bản ghi `x_yeu_cau_oi_tra_store` có `x_studio_ma_store_credit = KLR-SC-xxxx`, trạng thái `Đã cấp mã`, note chatter xác nhận.
