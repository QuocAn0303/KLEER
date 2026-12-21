# KLEER — Báo cáo chụp ảnh giao diện cho slide 48–51

- **Thời điểm chạy:** 2026-12-20T17:55:45.417Z (00:55:45 21/12/2026)
- **Base URL:** `http://localhost:8082`
- **Viewport / DPR:** 1440×900 @2x
- **Trình duyệt:** Chrome headless tại `C:/Program Files/Google/Chrome/Application/chrome.exe`
- **Thư mục đầu ra:** `screenshots_slides_48_51/`
- **Kết quả:** 8/8 ảnh được chụp; 0 hạng mục bị bỏ qua theo chính sách xác thực nghiêm ngặt (không chụp trang lỗi/thiếu dữ liệu).
- **Chính sách xác thực:** mỗi trang/URL/selector/trạng thái được kiểm tra trước khi chụp. Nếu thiếu selector, thiếu dữ liệu mẫu, trang lỗi/404/blank hoặc không xác thực được trạng thái bắt buộc, script **không ghi file PNG** và ghi rõ lý do + cách khắc phục bên dưới. Các khoảng trống UI/dữ liệu đã được khắc phục trước khi chụp: nhãn CTA quiz có "Thêm 1 chạm", INCI Cocoon Bí Đao N7 nhập từ nguồn hãng, và 2 đơn kiểm thử riêng cho luồng đổi trả (không sửa đơn cũ #1043/#1044).

## Tổng quan

| # | Slide | Hạng mục | Trạng thái | File PNG | URL đã kiểm tra |
|---|-------|----------|------------|----------|-----------------|
| 1 | 4.3.7 | Skin Quiz result | ✅ Đã chụp | `4.3.7_skin_quiz_result.png` | `http://localhost:8082/quiz/` |
| 2 | 4.3.8 | Shop catalog + 4 bộ lọc da liễu | ✅ Đã chụp | `4.3.8_shop_catalog_filter.png` | `http://localhost:8082/shop/` |
| 3 | 4.3.13 | Cart combo -15% + cảnh báo xung đột hoạt chất | ✅ Đã chụp | `4.3.13_cart_combo_conflict.png` | `http://localhost:8082/cart/` |
| 4 | 4.3.10 | PDP hoạt chất mạnh + cảnh báo + bảng INCI đầy đủ | ✅ Đã chụp | `4.3.10_pdp_strong_active_warning.png` | `http://localhost:8082/product/tinh-chat-bi-dao-cocoon-lam-giam-mun-mo-tham-70ml/` |
| 5 | 4.3.14 | Checkout VN 2025 | ✅ Đã chụp | `4.3.14_checkout_vn2025.png` | `http://localhost:8082/checkout/` |
| 6 | 4.3.16 | Order detail khách hàng + box đổi trả Store Credit | ✅ Đã chụp | `4.3.16_order_detail_store_credit.png` | `http://localhost:8082/my-account/view-order/1053/` |
| 7 | 4.3.18 | Admin HPOS Orders list + status filters | ✅ Đã chụp | `4.3.18_admin_hpos_orders.png` | `http://localhost:8082/wp-admin/admin.php?page=wc-orders` |
| 8 | 4.3.21 | Admin HPOS order detail + Store Credit approval Meta Box | ✅ Đã chụp | `4.3.21_admin_hpos_detail_store_credit_metabox.png` | `http://localhost:8082/wp-admin/admin.php?page=wc-orders&action=edit&id=1054` |

## Chi tiết từng hạng mục

### 4.3.7 — Skin Quiz result

- **Yêu cầu:** Route quiz thực tế; tự động trả lời 6 câu; kết quả có hồ sơ da, routine 2–6 bước và nút "Thêm 1 chạm".
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.7_skin_quiz_result.png`
- **URL / trạng thái cuối:** `http://localhost:8082/quiz/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.7_skin_quiz_result.png` — PNG 2880×4162px, 3233 KB, fullPage=true
- **Ảnh WebP:** đã tải 2/2
- **Bằng chứng xác thực:**
  - Route `/skin-quiz/`: HTTP 404 (Page not found) → route đang dùng là `/quiz/`; `/quiz/`: HTTP 200, URL cuối: http://localhost:8082/quiz/.
  - Đã tự động chọn đáp án đầu tiên cho đủ 6/6 câu, tick đồng ý chính sách bảo mật và bấm xem kết quả.
  - Hồ sơ da hiển thị: "Da nhạy cảm (Mụn) Ưu tiên dịu nhẹ".
  - Routine gợi ý: 2 bước/sản phẩm (BƯỚC 1 LÀM SẠCH [Mini] Gel Rửa Mặt La Roche-Posay Dành Cho Da Dầu, Nhạy Cảm 50ml | BƯỚC 2 CHỐNG NẮNG Sữa Chống Nắng Bioré Nâng Tông Sáng Hồng 30ml Mọi loại da Glyc).
  - CTA/nút hiển thị trong #quiz-result: "Tất cả Mọi mức giá", "Tiết kiệm Đến 150.000đ", "Cân bằng 150.000đ – 350.000đ", "Cao cấp Trên 350.000đ", "THÊM 1 CHẠM — THÊM TRỌN BỘ VÀO GIỎ", "LÀM LẠI CHẨN ĐOÁN", "Xem tất cả sản phẩm".
  - Kiểm tra nút bắt buộc "Thêm 1 chạm": CÓ.
  - Đã chụp fullPage từ viewport 1440×900 @2x để thấy trọn hồ sơ da, routine và nút "Thêm 1 chạm" (PNG 2880×4162).

### 4.3.8 — Shop catalog + 4 bộ lọc da liễu

- **Yêu cầu:** /shop/ hiển thị đủ 4 trục lọc da liễu (loại da, vấn đề da, bước routine, hoạt chất/thương hiệu) và số đếm grid sản phẩm.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.8_shop_catalog_filter.png`
- **URL / trạng thái cuối:** `http://localhost:8082/shop/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.8_shop_catalog_filter.png` — PNG 2880×1800px, 619 KB, fullPage=false
- **Ảnh WebP:** đã tải 12/12
- **Bằng chứng xác thực:**
  - HTTP 200; URL http://localhost:8082/shop/; tiêu đề: "Cửa hàng KLEER. Khám phá trọn bộ công thức chăm sóc da theo từng bước sinh học.".
  - Các select trong form.catalog-toolbar: skin_type (5 lựa chọn), routine_step (6 lựa chọn), skin_concern (3 lựa chọn), active_ingredient (21 lựa chọn), sort (4 lựa chọn).
  - 4 trục bắt buộc: skin_type=5 lựa chọn; skin_concern=3 lựa chọn; routine_step=6 lựa chọn; active_ingredient=21 lựa chọn.
  - Dòng đếm trạng thái: "Hiển thị 12 / 46 công thức phù hợp" (12 / 46); số product card render: 12.
  - Đã chụp viewport 1440×900 @2x (PNG 2880×1800); WebP đã tải 12/12.

### 4.3.13 — Cart combo -15% + cảnh báo xung đột hoạt chất

- **Yêu cầu:** /cart/ có ≥3 sản phẩm khác bước routine, gồm cả AHA/BHA và Retinoid/Retinol; hiển thị Combo -15% và cảnh báo màu hổ phách #FFF3CD / #D97706.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.13_cart_combo_conflict.png`
- **URL / trạng thái cuối:** `http://localhost:8082/cart/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.13_cart_combo_conflict.png` — PNG 2880×1800px, 672 KB, fullPage=false
- **Ảnh WebP:** đã tải 6/6
- **Bằng chứng xác thực:**
  - Gọi AJAX `kleer_cart_mutate` op=add_bundle cho product_ids [809, 890, 739] (serum / moisturizer / toner) → HTTP 200, success=true, item_count=3.
  - Sản phẩm trong giỏ: #809 "Serum La Roche-Posay Giảm Mụn 3 Tác Động 30ml" (serum); #890 "Kem Dưỡng Hada Labo Sáng Da Chuyên Sâu, Giảm Thâm Sạm 50g" (moisturizer); #739 "[Mini] Nước Hoa Hồng Klairs Không Mùi Cho Da Nhạy Cảm 20ml" (toner); số bước routine khác nhau: 3 (serum, moisturizer, toner).
  - Combo từ API: discount_active=true, discount_label="Giảm 15% Combo Routine Unisex", discount_amount=172800; conflict.has_conflict=true.
  - Trang /cart/: HTTP 200; 3 dòng sản phẩm; phí/discount row: "Giảm 15% Combo Routine Unisex -₫172,800"; banner combo: "ĐÃ MỞ KHÓA ƯU ĐÃI -15% Giỏ hàng của bạn đã đủ 3 bước chu trình dưỡng da (serum • moisturizer • toner). Chiết khấu Giảm 15% Combo Routine Unisex đã được tự động áp dụng ở phần Tổng đơn!".
  - Cảnh báo cấp trang .kleer-ingredient-conflict-notice: "Cảnh báo xung đột hoạt chất: Giỏ hàng có cả AHA/BHA và Retinoid. Kiểm tra hướng dẫn sử dụng của từng sản phẩm trước khi kết hợp trong cùng routine. Bạn có thể điều chỉnh giỏ hàng trước khi thanh toán." (màu computed: {"bg":"rgb(255, 243, 224)","borderLeft":"rgb(255, 152, 0)"}).
  - Mở cart drawer ngay trên URL http://localhost:8082/cart/ (pathname /cart/): drawerOpen=true; 3 item (Serum La Roche-Posay Giảm Mụn 3 Tác Động 30ml ×1; Kem Dưỡng Hada Labo Sáng Da Chuyên Sâu, Giảm Thâm Sạm 50g ×1; [Mini] Nước Hoa Hồng Klairs Không Mùi Cho Da Nhạy Cảm 20ml ×1).
  - Discount row trong drawer: hidden=false, label="Giảm 15% Combo Routine Unisex (-15%)", amount="-172.800đ", tổng="979.200đ".
  - #kleer-cart-conflict: hidden=false, background=rgb(255, 243, 205), border=rgb(217, 119, 6) (khớp #FFF3CD/#D97706: true); nội dung: "Giỏ hàng có cả AHA/BHA và Retinoid. Kiểm tra hướng dẫn sử dụng của từng sản phẩm trước khi kết hợp trong cùng routine. Bạn có thể điều chỉnh giỏ hàng trước khi thanh toán.".
  - Ghi chú: notice cấp trang /cart/ dùng tông #fff3e0/#ff9800; đúng token #FFF3CD/#D97706 nằm ở .conflict-alert trong cart drawer (footer.php + global.css), nên ảnh được chụp với drawer mở trên /cart/ để đủ cả Combo -15% và màu cảnh báo chính xác.
  - Đã chụp viewport 1440×900 @2x (PNG 2880×1800); WebP đã tải 6/6.

### 4.3.10 — PDP hoạt chất mạnh + cảnh báo + bảng INCI đầy đủ

- **Yêu cầu:** PDP sản phẩm hoạt chất mạnh (BHA/AHA hoặc Retinol) hiển thị nhãn loại da, bảng Full INCI và hộp cảnh báo strong-active trên cùng trang.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.10_pdp_strong_active_warning.png`
- **URL / trạng thái cuối:** `http://localhost:8082/product/tinh-chat-bi-dao-cocoon-lam-giam-mun-mo-tham-70ml/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.10_pdp_strong_active_warning.png` — PNG 2880×5860px, 1321 KB, fullPage=true
- **Ảnh WebP:** đã tải 6/6
- **Bằng chứng xác thực:**
  - Đã kiểm tra 4 PDP strong-active (AHA/BHA hoặc Retinol/Retinoid) trên catalog hiện tại; 4 có .pdp-warning, 1 có .pdp-inci-table, 1 có đồng thời cảnh báo + INCI + nhãn loại da.
  - #957 `kem-chong-nang-loreal-x20-thoang-da-mong-nhe-50ml` (HTTP 200): nhãn loại da ✓, cảnh báo strong-active ✓, bảng INCI đầy đủ ✗, thông báo thiếu INCI ✓ — "Kem Chống Nắng L’Oreal X20 Thoáng Da Mỏng Nhẹ 50ml".
  - #890 `kem-duong-hada-labo-sang-da-chuyen-sau-giam-tham-sam-50g` (HTTP 200): nhãn loại da ✓, cảnh báo strong-active ✓, bảng INCI đầy đủ ✗, thông báo thiếu INCI ✓ — "Kem Dưỡng Hada Labo Sáng Da Chuyên Sâu, Giảm Thâm Sạm 50g".
  - #887 `kem-duong-am-bioderma-danh-cho-da-mun-nhay-cam-30ml` (HTTP 200): nhãn loại da ✓, cảnh báo strong-active ✓, bảng INCI đầy đủ ✗, thông báo thiếu INCI ✓ — "Kem Dưỡng Ẩm Bioderma Dành Cho Da Mụn, Nhạy Cảm 30ml".
  - #827 `tinh-chat-bi-dao-cocoon-lam-giam-mun-mo-tham-70ml` (HTTP 200): nhãn loại da ✓, cảnh báo strong-active ✓, bảng INCI đầy đủ ✓, thông báo thiếu INCI ✗ — "Tinh Chất Bí Đao Cocoon Làm Giảm Mụn, Mờ Thâm 70ml".
  - Sản phẩm đối chứng có INCI #739 `mini-nuoc-hoa-hong-klairs-khong-mui-cho-da-nhay-cam-20ml` (HTTP 200): "[Mini] Nước Hoa Hồng Klairs Không Mùi Cho Da Nhạy Cảm 20ml" — cảnh báo strong-active ✗, bảng INCI ✓ (Danh sách thành phần theo thứ tự công bố Aqua (Water), Butylene Glycol, Dimethyl Sulfone, Betaine, Caprylic/Capric Triglyceride, Disodium EDTA, Glycyrrhiza Glabra (Licorice) Root E).
  - Đã chụp fullPage PDP #827 (tinh-chat-bi-dao-cocoon-lam-giam-mun-mo-tham-70ml), PNG 2880×5860.

### 4.3.14 — Checkout VN 2025

- **Yêu cầu:** /checkout/ có giỏ khác rỗng: layout 2 cột, form 6 trường billing cốt lõi, địa danh 2 cấp 2025 (34 tỉnh & phường/xã/đặc khu), email chips, VietQR/COD và phí ship minh bạch.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.14_checkout_vn2025.png`
- **URL / trạng thái cuối:** `http://localhost:8082/checkout/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.14_checkout_vn2025.png` — PNG 2880×4250px, 644 KB, fullPage=true
- **Ảnh WebP:** đã tải 0/0
- **Bằng chứng xác thực:**
  - HTTP 200; URL http://localhost:8082/checkout/; giỏ khác rỗng: true. Order review: "PRODUCT SUBTOTAL Serum La Roche-Posay Giảm Mụn 3 Tác Động 30ml × 1 ₫936,000 Kem Dưỡng Hada Labo Sáng Da Chuyên Sâu, Giảm Thâm Sạm 50g × 1 ₫167,000 [Mini] Nước Hoa Hồng Klairs Không Mùi Cho Da Nhạy Cảm 20ml × 1 ₫49,000 Subtotal ₫1,152,000 Shipment Giao hàng tiêu chuẩn toàn quốc (GHN / GHTK): ₫35,000 Miễn phí vận chuyển (Đơn từ 500.000đ) Giảm 15% Combo Routine Unisex -₫172,800 Total ₫1,014,200 Chuyen khoan ngan hang (QR VietQR) Chuyen khoan qua so tai khoan cua KLEER. QR se hien o trang cam on don. Thanh toan khi nha...".
  - Layout: display=grid, grid-template-columns="677.266px 514.719px", bề rộng 2 cột chính=[677,515].
  - 6 trường billing cốt lõi: billing_first_name, billing_phone, billing_email, billing_state, billing_city, billing_address_1 (count=6); trường bị lược bỏ không hiển thị: true; ghi chú tùy chọn #order_comments=true.
  - Địa danh 2025: nhãn "1. Tỉnh / Thành phố (34 Tỉnh/Thành)" / "2. Phường / Xã / Đặc khu"; 34 tỉnh/thành (Thành phố Hồ Chí Minh, Thành phố Hà Nội, Tỉnh Khánh Hòa ... Tỉnh An Giang, Tỉnh Cà Mau); đang chọn "Thành phố Hồ Chí Minh"; dropdown phường/xã/đặc khu disabled=false, 168 lựa chọn, đang chọn "Phường Thủ Dầu Một" (Phường Thủ Dầu Một, Phường Phú Lợi, Phường Bình Dương...).
  - Email chips: @gmail.com, @icloud.com, @outlook.com, @yahoo.com; đủ 4.
  - Phương thức thanh toán: "Chuyen khoan ngan hang (QR VietQR) Chuyen khoan qua so tai khoan cua KLEER. QR se hien o trang cam on don." | "Thanh toan khi nhan hang (COD)"; VietQR=true, COD=true.
  - Phí vận chuyển minh bạch: "Shipment Giao hàng tiêu chuẩn toàn quốc (GHN / GHTK): ₫35,000 Miễn phí vận chuyển (Đơn từ 500.000đ)" (có Shipment + phí 35,000).
  - Trạng thái sau update_checkout: blockUI overlay hiển thị=0, nút Place order bật=true, phần tử đang focus=`billing_address_1` (giữ focus khi chụp để không kích hoạt viền lỗi required trên ô địa chỉ trống).
  - Đã chụp fullPage 1440×900 @2x (PNG 2880×4250); WebP đã tải 0/0.

### 4.3.16 — Order detail khách hàng + box đổi trả Store Credit

- **Yêu cầu:** Trang chi tiết đơn hàng khách hàng (Completed) hiển thị chi tiết đơn + box "Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit (3 bước)".
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.16_order_detail_store_credit.png`
- **URL / trạng thái cuối:** `http://localhost:8082/my-account/view-order/1053/`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.16_order_detail_store_credit.png` — PNG 2880×3538px, 458 KB, fullPage=true
- **Ảnh WebP:** đã tải 0/0
- **Bằng chứng xác thực:**
  - #1053 `/my-account/view-order/1053/`: HTTP 200; đăng nhập khách="demo.khach" (login form=false); order details=true; refund panel=true; heading="Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit (3 bước)"; form đổi trả=true; nội dung đủ điều kiện 7 ngày=true; trạng thái Completed=true; "Invalid order."=false.
  - Đã chụp fullPage đơn #1053 tại http://localhost:8082/my-account/view-order/1053/ (PNG 2880×3538); WebP đã tải 0/0.

### 4.3.18 — Admin HPOS Orders list + status filters

- **Yêu cầu:** /wp-admin/ → WooCommerce → Orders hiển thị bảng danh sách đơn HPOS và các bộ lọc trạng thái.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.18_admin_hpos_orders.png`
- **URL / trạng thái cuối:** `http://localhost:8082/wp-admin/admin.php?page=wc-orders`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.18_admin_hpos_orders.png` — PNG 2880×1800px, 257 KB, fullPage=false
- **Ảnh WebP:** đã tải 0/0
- **Bằng chứng xác thực:**
  - HTTP 200; URL http://localhost:8082/wp-admin/admin.php?page=wc-orders; title="Orders ‹ KLEER — WordPress"; heading="Orders"; đăng nhập admin: true (không có #loginform).
  - HPOS screen: body class chứa "woocommerce_page_wc-orders"=true; bảng `table.wp-list-table` có 6 dòng.
  - Status filter links: All (4) | Processing (2) | Completed (2).
  - Các đơn nhìn thấy: Preview #1054 Khách Demo 6 minutes ago Yêu cầu trả hàng ₫936,000 Unknown || Preview #1053 Khách Demo 6 minutes ago Completed ₫216,000 Unknown || Preview #1051 Nguyễn Minh Demo [DEMO] Dec 17, 2026 Processing ₫766,000 Unknown || Preview #1044 LêBron James Dec 1, 2026 Completed ₫59,000 Direct || Preview #1043 LêBron James Dec 1, 2026 Completed ₫331,000 Direct || Preview #1042 LêBron James Dec 1, 2026 Processing ₫29,000 Direct.
  - Đã chụp viewport 1440×900 @2x (PNG 2880×1800); WebP đã tải 0/0.
- **Ghi chú:**
  - Ghi chú: một số bundle JS của WP admin báo lỗi console không chặn hiển thị; trang trả HTTP 200, đã đăng nhập và bảng HPOS/filters render đầy đủ.

### 4.3.21 — Admin HPOS order detail + Store Credit approval Meta Box

- **Yêu cầu:** /wp-admin/ HPOS order detail hiển thị chi tiết đơn + Meta Box duyệt Store Credit trên cùng màn hình.
- **Trạng thái:** ✅ Đã chụp
- **File yêu cầu:** `4.3.21_admin_hpos_detail_store_credit_metabox.png`
- **URL / trạng thái cuối:** `http://localhost:8082/wp-admin/admin.php?page=wc-orders&action=edit&id=1054`
- **Ảnh đã tạo:** `screenshots_slides_48_51/4.3.21_admin_hpos_detail_store_credit_metabox.png` — PNG 2880×1800px, 345 KB, fullPage=false
- **Ảnh WebP:** đã tải 1/1
- **Bằng chứng xác thực:**
  - #1054 HPOS detail: HTTP 200; URL http://localhost:8082/wp-admin/admin.php?page=wc-orders&action=edit&id=1054; đăng nhập admin=true; order details=true ("Order #1054 details"); status="wc-return-requested"; order text="Order #1054 details Payment via Thanh toan khi nhan hang (COD). Paid on December 20, 2026 @ 5:49 pm General Date created: @ ‎ : Status: Pending payment Processing On hold Completed Yêu cầu trả hàng Chờ gửi trả hàng Cancelled Refunded Failed Draft Yêu cầu trả h...".
  - #1054 Meta Box: tồn tại #kleer_instant_refund_box=true, visible=true; title="KLEER – Đổi trả & Hoàn tiền nhanh Store Credit"; text="KLEER – Đổi trả & Hoàn tiền nhanh Store Credit Move up Move down Show or hide panel Trạng thái: return-requested Lý do: Sản phẩm bị hư hại / rò rỉ khi vận chuyển Mô tả khách: Hộp sản phẩm bị móp nhẹ ở góc khi nhận hàng, seal còn nguyên. Thời điểm gửi: 2026-12-20 17:50:01 UTC Duyệt trả hàng Từ chối"; emptyState=false; #kleer-return-admin-controls=true; nút duyệt/từ chối=["Duyệt trả hàng","Từ chối"].
  - Đã chụp viewport HPOS detail đơn #1054 (PNG 2880×1800).

## Ghi chú kỹ thuật & tái lập

- **Chạy lại một lệnh:** `node tools/capture_slides.js` (từ thư mục gốc repo, sau khi Docker stack đang chạy).
- **Biến môi trường hỗ trợ:** `BASE_URL` (mặc định đọc `KLEER_SITE_URL` trong `.env`, rồi `http://localhost:8082`), `WP_ADMIN_USER` / `WP_ADMIN_PASS` (mặc định local `admin` / `admin`), `WP_CUSTOMER_USER` / `WP_CUSTOMER_PASS` (tài khoản khách demo local `demo.khach` / `KleerDemo@2026`), `CHROME_PATH`.
- **Chờ ảnh:** trước mỗi ảnh script chờ `networkidle`, `document.fonts.ready`, ảnh lazy được chuyển `eager`, decode ảnh (gồm WebP) với timeout an toàn, rồi mới chụp.
- **Dọn file mục tiêu:** đầu mỗi lần chạy script chỉ xóa đúng 8 file PNG mục tiêu trong `screenshots_slides_48_51/` để tránh ảnh cũ gây hiểu nhầm; không đụng tới file khác.
- **Dữ liệu kiểm thử:** đơn hàng cũ #1043/#1044 không bị sửa. Hai đơn kiểm thử riêng được tạo cho ảnh: #1053 (Completed, tài khoản khách demo, còn hạn 7 ngày, dùng cho 4.3.16) và #1054 (Completed → gửi yêu cầu đổi trả qua UI khách hàng → trạng thái `return-requested`, dùng cho 4.3.21). Giỏ hàng được thêm qua AJAX công khai `kleer_cart_mutate` (op=`add_bundle`) trong phiên trình duyệt riêng, không ảnh hưởng dữ liệu bền vững. INCI Cocoon Bí Đao được nhập bằng `tools/import-product-inci.php` từ `data/product-inci-verified.json` (nguồn Cocoon chính thức).
- **Ghi chú admin:** WooCommerce/WP admin có thể phát sinh lỗi JS console của bundle WP/WooCommerce (ví dụ `moment is not defined`), nhưng trang HPOS trả HTTP 200 và bảng/filter/meta box render đầy đủ nên vẫn hợp lệ để chụp.
- **Ghi chú cart:** đúng cặp màu yêu cầu `#FFF3CD` / `#D97706` nằm ở `.conflict-alert` trong cart drawer (`#kleer-cart-conflict`), còn notice cấp trang `/cart/` dùng tông `#fff3e0` / `#ff9800`. Ảnh `4.3.13` được chụp tại URL `/cart/` với cart drawer mở để có đồng thời 3 sản phẩm, Combo −15% và cảnh báo đúng màu.

