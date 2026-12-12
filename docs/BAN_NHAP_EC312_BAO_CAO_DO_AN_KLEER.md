# ĐỒ ÁN MÔN HỌC: THIẾT KẾ HỆ THỐNG THƯƠNG MẠI ĐIỆN TỬ (EC312)

---

## TRANG BÌA (COVER PAGE)

* **Trường:** Đại học Công nghệ Thông tin – ĐHQG TP.HCM (UIT)
* **Khoa:** Hệ thống Thông tin
* **Tên môn học:** Thiết kế Hệ thống Thương mại Điện tử (EC312)
* **Tên đề tài:** **Thiết kế Hệ thống Thương mại Điện tử Kinh doanh Sản phẩm Chăm sóc Da – KLEER**
* **Giảng viên hướng dẫn:** **ThS. Trình Trọng Tín**
* **Học kỳ / Năm học:** Học kỳ 1 – Năm học 2026–2027
* **Ngày nộp:** .../12/2026
* **Link Demo / Video chạy thử:** *(Đính kèm link Video Demo 5–7 phút trên Google Drive / YouTube và/hoặc URL triển khai)*

---

## THÔNG TIN NHÓM & PHÂN CÔNG NHIỆM VỤ (TEAM INFORMATION)

| STT | Họ và Tên | MSSV | Vai trò dự án (Role) | Phần phụ trách trong Báo cáo & Hệ thống |
| :-: | :--- | :---: | :--- | :--- |
| **1** | **Nguyễn Tấn Phát** | *(Điền MSSV)* | Nhóm trưởng (PO & BA) | Phụ trách **Chương 1** (Giới thiệu), **Chương 2** (Phân tích yêu cầu & Khảo sát), **Mục 3.2** (Use Case Tổng thể `L00`), **Chương 5** (Demo & Báo cáo), **Chương 6**, **Chương 7**, **Phụ lục** & Tổng hợp Báo cáo. |
| **2** | **Lê Nguyễn Quốc An** | *(Điền MSSV)* | Scrum Master & DevOps | Phụ trách **Chương 4** (Thiết kế hệ thống: 4.1 Kiến trúc 3-Tier & Microkernel OOP, 4.2 Thiết kế CSDL 3NF & WooCommerce HPOS, 4.3 Thiết kế UI/UX tổng thể) & Hạ tầng Docker/Redis/CI-CD (`L09`). |
| **3** | **Bùi Hiếu Nhân** | *(Điền MSSV)* | Plugin Dev 1 (Backend Quiz, REST) | Phụ trách **Chương 3 – Chức năng 1:** *Tư vấn Routine (Skin Quiz v4 & REST API `L01`)* (Mục 3.1.1 $\rightarrow$ 3.6.1). |
| **4** | **Lâm Trúc Uyên** | *(Điền MSSV)* | Theme Dev 1 (Catalog, UI) | Phụ trách **Chương 3 – Chức năng 2:** *Danh mục Sản phẩm (Catalog, PDP & Bộ lọc AJAX `L02`)* (Mục 3.1.2 $\rightarrow$ 3.6.2). |
| **5** | **Huỳnh Ngọc Nhã Uyên** | *(Điền MSSV)* | Theme Dev 2 (Cart/Quiz UX) | Phụ trách **Chương 3 – Chức năng 3:** *Giỏ hàng Thông minh (1-Click Routine 15% & Cảnh báo xung đột hoạt chất `L03`)* (Mục 3.1.3 $\rightarrow$ 3.6.3). |
| **6** | **Trần Ngọc Minh Tuyền** | *(Điền MSSV)* | Integration Dev (Payment, Mail, API) | Phụ trách **Chương 3 – Chức năng 4:** *Thanh toán Trực tuyến (COD, VietQR, VNPay Sandbox `L04`)* (Mục 3.1.4 $\rightarrow$ 3.6.4) & Tự động hóa REST API Postman/Newman (`L10`). |
| **7** | **Nguyễn Minh Trí** | *(Điền MSSV)* | Plugin Dev 2 (HPOS, Data) | Phụ trách **Chương 3 – Chức năng 5:** *Xử lý Đơn hàng (HPOS Fulfillment & Email Hóa đơn QR `L05`)* (Mục 3.1.5 $\rightarrow$ 3.6.5). |
| **8** | **Nguyễn Ngọc Thảo Uyên** | *(Điền MSSV)* | QA & Automation | Phụ trách **Chương 3 – Chức năng 6:** *Hoàn tiền Store Credit (Đổi trả 7 ngày & Hoàn tiền nhanh 3 bước `L07`)* (Mục 3.1.6 $\rightarrow$ 3.6.6) & Kiểm thử tự động E2E/RPA (`L02`/`L03`/`L10`). |

> *Ghi chú phân công:* Theo khung môn học EC312, 6 thành viên trực tiếp đảm nhận 6 chức năng cốt lõi độc lập trong Chương 3 (mỗi thành viên phụ trách trọn bộ 5 biểu đồ UML 2.5 + đặc tả Use Case cho 1 chức năng), 1 thành viên phụ trách kiến trúc/CSDL/UI-UX/DevOps (Chương 4) và Nhóm trưởng tổng hợp yêu cầu, Use Case tổng thể, kịch bản Demo End-to-End và hoàn thiện báo cáo.

---

## 1. GIỚI THIỆU (INTRODUCTION)
*(Phụ trách: Nguyễn Tấn Phát)*

### 1.1. Lý do chọn đề tài & Bối cảnh thị trường
Thị trường thương mại điện tử (TMĐT) ngành hàng Chăm sóc da (Skincare) tại Việt Nam đang tăng trưởng mạnh mẽ với sự tham gia của nhóm khách hàng trẻ (Gen Z quan tâm chăm sóc da theo khoa học thành phần và nhân viên văn phòng bận rộn). Tuy nhiên, quá trình chuyển đổi từ người truy cập thành người mua hàng trên các website mỹ phẩm độc lập hiện đối mặt với **4 rào cản cốt lõi**:

1. **Rào cản nhận thức về thành phần hóa mỹ phẩm (Ingredient Literacy Barrier):** Các sản phẩm chăm sóc da hiện đại được công bố theo danh pháp quốc tế INCI (*International Nomenclature of Cosmetic Ingredients*) với nhiều hoạt chất chuyên sâu (*AHA, BHA, Retinoids, Niacinamide, Vitamin C...*). Người tiêu dùng phổ thông khó tự xác định hoạt chất nào phù hợp với loại da và ngưỡng nhạy cảm của bản thân.
2. **Trải nghiệm mua sắm dàn trải kiểu "Siêu thị danh mục" (Catalog-First Overload):** Hầu hết các sàn TMĐT tổng hợp chỉ lọc theo Thương hiệu, Danh mục hoặc Giá. Khi khách hàng có bài toán cụ thể (*"Da dầu, nhạy cảm, đang có mụn ẩn cần phối chu trình những bước nào?"*), mô hình danh mục truyền thống không đưa ra được phác đồ trọn gói.
3. **Rủi ro kích ứng do xung đột hoạt chất khi tự phối sản phẩm:** Khi tự mua lẻ nhiều sản phẩm từ các thương hiệu khác nhau trong cùng một giỏ hàng, khách hàng dễ kết hợp nhầm các nhóm hoạt chất đối kháng hoặc gây quá tải màng ẩm khi dùng chung thời điểm (điển hình là *AHA/BHA* kết hợp trực tiếp với *Retinoids*).
4. **Rào cản niềm tin đối với nền tảng TMĐT mới (Trust & After-Sales Deficit):** Với website bán lẻ mới ra mắt, khách hàng thường e ngại tư vấn thiếu căn cứ khoa học và quy trình đổi trả/hoàn tiền kéo dài khi sản phẩm lỗi vận chuyển hoặc gây kích ứng.

Xuất phát từ thực tiễn đó, nhóm lựa chọn đề tài **“Thiết kế Hệ thống Thương mại Điện tử Kinh doanh Sản phẩm Chăm sóc Da – KLEER”**. KLEER được xây dựng theo mô hình **Bán hàng có định hướng (Guided Selling)** kết hợp thương mại điện tử B2C: dẫn dắt khách hàng từ bước chẩn đoán da qua **Skin Quiz v4**, thiết lập **Routine cá nhân hóa**, bảo vệ an toàn qua **Cảnh báo xung đột hoạt chất**, tối ưu giá trị đơn hàng bằng **Chiết khấu tự động 15% Combo Routine**, đến cơ chế hậu mãi **Hoàn tiền nhanh Store Credit 3 bước** và tự động hóa quản trị bằng **RPA**.

* **Đối tượng người dùng mục tiêu:**
  * **Khách hàng cuối (End Users):** Gen Z (18–27 tuổi) và nhân viên văn phòng (24–35 tuổi) cần mua mỹ phẩm chính hãng an toàn, tiết kiệm thời gian chọn Routine.
  * **Quản trị viên cửa hàng (Store Admin):** Quản lý danh mục 513 SKU theo 4 trục thuộc tính da liễu, xử lý đơn hàng trên WooCommerce HPOS, xét duyệt đổi trả 3 bước và vận hành tác vụ tự động RPA.
  * **Đội ngũ phát triển & vận hành (Developer / DevOps):** Triển khai, giám sát hiệu năng Redis/HPOS và mở rộng module plugin theo kiến trúc Microkernel OOP.

### 1.2. Hệ thống Nguồn Tham chiếu Thực tế (Reference Framework)
Mọi quy trình nghiệp vụ của KLEER được thiết kế dựa trên **4 nguồn tham chiếu thực tế** đã vận hành thành công trong nước và quốc tế:

| STT | Nguồn tham chiếu (Reference) | Cấp độ tham chiếu | Phạm vi ứng dụng và tùy biến vào hệ thống KLEER |
| :-: | :--- | :--- | :--- |
| **1** | **Curology** (`curology.com`) | Hệ thống đã số hóa (Quốc tế) | Tham chiếu quy trình **Consultation Skin Quiz**: Cấu trúc bộ câu hỏi khảo sát sinh lý da, vấn đề da ưu tiên, độ nhạy cảm và thói quen chống nắng để đề xuất phác đồ cá nhân hóa (tùy biến ma trận v4 phù hợp khí hậu Việt Nam). |
| **2** | **INCIDecoder** (`incidecoder.com`) | Cơ sở dữ liệu khoa học thành phần | Tham chiếu chuẩn phân loại hoạt chất **INCI**, cờ hoạt chất mạnh (`_kleer_strong_active`) và quy tắc tương tác hoạt chất để xây dựng **4 trục Taxonomy** và **Cảnh báo xung đột hoạt chất** trong giỏ hàng. |
| **3** | **Hasaki Beauty & Clinic** (`hasaki.vn`) | Hệ thống bán lẻ mỹ phẩm tại VN | Tham chiếu cấu trúc **Catalog/PDP**, quy trình **Order Fulfillment**, nguồn dữ liệu thực tế **513 SKU** và khung **Chính sách đổi trả mỹ phẩm** tại Việt Nam. |
| **4** | **Shopee Việt Nam** (`help.shopee.vn`) | Sàn TMĐT đã số hóa | Tham chiếu quy trình **Trả hàng & Hoàn tiền ngay (Instant Refund 3 bước)** vào Số dư/Store Credit ngay khi bàn giao vận đơn trả hàng, giải quyết rào cản niềm tin và giữ dòng tiền trong hệ sinh thái. |

### 1.3. Mục tiêu nghiên cứu (Theo 3 cấp độ chuẩn học phần EC312)
* **Mục tiêu tổng quát:** Nghiên cứu, phân tích, thiết kế và triển khai nguyên mẫu hoàn chỉnh cho hệ thống TMĐT B2C ngành chăm sóc da **KLEER**, đáp ứng yêu cầu thực tiễn về tư vấn cá nhân hóa, an toàn thành phần, hiệu năng lưu trữ, bảo mật giao dịch và trải nghiệm người dùng.
* **Mục tiêu cụ thể (Phân tầng theo 3 cấp độ):**
  1. **Mức độ Cơ bản (Basic Level – Phân tích & Thiết kế Hệ thống):**
     * Khảo sát và phân tích yêu cầu người dùng, xác định đầy đủ 10 yêu cầu chức năng (`FR-01` $\rightarrow$ `FR-10`) và 6 nhóm yêu cầu phi chức năng (`NFR-01` $\rightarrow$ `NFR-06`).
     * Mô hình hóa trọn vẹn 6 chức năng cốt lõi bằng đủ **5 loại biểu đồ UML 2.5**: *Activity Diagram, Use Case Diagram (kèm Use Case Tổng thể & Đặc tả 8 trường), Class Diagram, Sequence Diagram, và State Machine Diagram*.
     * Thiết kế CSDL quan hệ chuẩn hóa **3NF** (8 bảng luận lý) kèm ánh xạ vật lý sang **WooCommerce HPOS**, thiết kế giao diện UI/UX (Desktop/Mobile + Admin Dashboard + Logic điều hướng) và kiến trúc hệ thống **3-Tier + Layered OOP**.
  2. **Mức độ Ứng dụng (Applied Level – Phát triển & Kiểm thử Prototype):**
     * Xây dựng nguyên mẫu web chạy thật đóng gói bằng **Docker Compose** (7 container: `nginx`, `php:8.2-fpm`, `mariadb:10.11`, `redis`, `cron`, `mailpit`, `phpmyadmin`) với kho dữ liệu thật **513 SKU** và 100% mã nguồn giao diện tùy biến (`kleer-theme`, không dùng Page Builder).
     * Ứng dụng **kiến trúc Microkernel (Plugin-based)** chuẩn PSR-4 (`kleer-plugin`, `kleer-payments`, `kleer-mailer`), tích hợp đa cổng thanh toán (**COD, VietQR EMVCo/NAPAS 247, VNPay Sandbox HMAC-SHA512**), vùng vận chuyển nội địa (**Shipping Zones**), quản lý đơn **HPOS**, hóa đơn HTML QR qua SMTP và hoàn tiền nhanh **Store Credit 3 bước**.
     * Thực hiện kiểm thử tự động toàn diện (280+ PHP CLI unit tests, 513/513 kiểm tra toàn vẹn dữ liệu, kiểm thử Redis thật và kiểm thử E2E trên trình duyệt).
  3. **Mức độ Nâng cao (Advanced / Research Level – Đổi mới Sáng tạo & Tự động hóa):**
     * Ứng dụng **hệ thống gợi ý cá nhân hóa (Personalized Recommendation Engine)** qua thuật toán Skin Quiz v4 có cơ chế lọc hoạt chất mạnh cho da nhạy cảm và **Safe Fallback**, kết hợp **Cảnh báo xung đột hoạt chất INCI** tự động trên giỏ hàng.
     * Tích hợp **RPA (Robotic Process Automation) & API Automation (`L10`)** bằng **Selenium WebDriver** kết hợp **WooCommerce REST API v3 (Postman / Newman – 40 assertions)** để tự động hóa 3 quy trình quản trị lặp lại (cập nhật hoàn tất đơn hàng, xóa sản phẩm mẫu, cập nhật tồn kho hàng loạt).
     * Phân tích, so sánh 6 mô hình kiến trúc TMĐT (*Monolithic, Layered, Tiered, Microservices, Microkernel, Cloud/SaaS*) và đối chiếu mô hình kinh doanh KLEER với *Shopee, Hasaki, Curology*.

### 1.4. Phạm vi hệ thống (System Scope)
* **Trong phạm vi (In-Scope):**
  * **Chức năng 1 (`L01` – Tư vấn Routine):** Trắc nghiệm chẩn đoán da SPA 6 câu hỏi (`v4`), REST API `/wp-json/kleer/v1/skin-quiz`, thuật toán chấm điểm trọng số, lọc hoạt chất mạnh cho da nhạy cảm và cơ chế Safe Fallback.
  * **Chức năng 2 (`L02` – Danh mục Sản phẩm):** Kho 513 SKU chính hãng, trang Cửa hàng lọc đa tiêu chí (Loại da, Vấn đề da, Bước Routine, Hoạt chất, Giá, Tìm kiếm), trang Chi tiết sản phẩm (PDP) kèm bảng thành phần INCI và gợi ý bổ sung không xung đột.
  * **Chức năng 3 (`L03` – Giỏ hàng Thông minh):** 1-Click Add trọn bộ Routine, ngăn kéo giỏ hàng Liquid Glass, tự động giảm **15% Combo Routine** khi có $\ge 3$ bước dưỡng khác nhau, và cảnh báo xung đột hoạt chất (*AHA/BHA* + *Retinoids*).
  * **Chức năng 4 (`L04` – Thanh toán Trực tuyến & Vận chuyển `L06`):** Form Checkout tinh gọn 6 trường + bộ chọn địa giới hành chính Việt Nam 2 cấp (34 Tỉnh/Thành – Phường/Xã), 2 vùng vận chuyển (Nội thành TP.HCM `20.000₫` / Toàn quốc `35.000₫` / Freeship từ `500.000₫`), và 3 phương thức thanh toán (**COD, VietQR động, VNPay Sandbox HMAC-SHA512**).
  * **Chức năng 5 (`L05` – Xử lý Đơn hàng):** Lưu trữ đơn trên 4 bảng phẳng **WooCommerce HPOS**, tự động trừ/hoàn tồn kho, gửi Email hóa đơn HTML đính kèm mã QR tra cứu qua SMTP (`kleer-mailer`), và các trang chính sách pháp lý Footer (Giao hàng, Bảo mật, Điều khoản).
  * **Chức năng 6 (`L07` – Hoàn tiền Store Credit):** Đổi trả 7 ngày & Hoàn tiền nhanh **3 bước** (`Return Requested` $\rightarrow$ Admin duyệt trên HPOS Meta Box `Return Approved` $\rightarrow$ Khách nhập mã vận đơn $\rightarrow$ `Refunded` + phát hành ngay `WC_Coupon` 100% giá trị đơn + gửi Email HTML Store Credit).
  * **Tự động hóa Quản trị (`L10` – RPA & REST API):** Tự động hóa thao tác quản trị qua Selenium và Postman/Newman (WooCommerce REST API v3 OAuth 1.0a).
  * *(Ghi chú phạm vi tài khoản & quản trị cơ bản:* Các chức năng Đăng ký/Đăng nhập, Hồ sơ khách hàng, Quản trị người dùng và phân quyền RBAC được kế thừa từ lõi bảo mật chuẩn của WordPress/WooCommerce nhằm tập trung nguồn lực mô hình hóa sâu 6 luồng nghiệp vụ đặc thù ngành Skincare).*
* **Ngoài phạm vi (Out-of-Scope):**
  * Kết nối Webhook thời gian thực với hãng vận chuyển thứ ba (GHN/GHTK) và Nhánh 2 hoàn tiền mặt qua ngân hàng/VNPay Refund API (được trình bày tại Chương 6 – Hướng phát triển).

### 1.5. Cấu trúc báo cáo
Báo cáo gồm 7 chương và 3 phụ lục theo đúng cấu trúc chuẩn của học phần EC312:
* **Chương 1 – Giới thiệu:** Lý do chọn đề tài, 4 nguồn tham chiếu thực tế, mục tiêu nghiên cứu 3 cấp độ và phạm vi hệ thống.
* **Chương 2 – Phân tích yêu cầu:** Mô tả bài toán, Lean Canvas, SWOT, khảo sát nhu cầu người dùng thực tế, 10 yêu cầu chức năng (FR) và 6 yêu cầu phi chức năng (NFR).
* **Chương 3 – Mô hình hóa hệ thống:** Hệ thống hóa đầy đủ 5 loại biểu đồ UML 2.5 (*Activity, Use Case tổng thể & đặc tả 8 trường, Class, Sequence, State Machine*) cho **6 chức năng cốt lõi**.
* **Chương 4 – Thiết kế hệ thống:** So sánh 6 mô hình kiến trúc, thiết kế 3-Tier Docker & Layered OOP, thiết kế CSDL 2 tầng (3NF + HPOS) và thiết kế UI/UX (Sitemap, 6 màn hình khách hàng + 2 màn hình Admin).
* **Chương 5 – Demo & Báo cáo kết quả thực nghiệm:** Chuẩn hóa kho 513 SKU, kịch bản Demo End-to-End 7 luồng (gồm cả RPA `L10`) và bảng tổng hợp kết quả kiểm thử thực tế.
* **Chương 6 – Kết luận và hướng phát triển:** Tổng kết kết quả, điểm sáng tạo, so sánh KLEER với Shopee/Hasaki/Curology và 4 hướng mở rộng.
* **Chương 7 – Tài liệu tham khảo & Phụ lục:** Danh mục trích dẫn chuẩn `[1]`–`[10]`, Danh mục REST/AJAX Endpoints (Phụ lục A), Checklist bàn giao sơ đồ (Phụ lục B) và Nhật ký làm việc nhóm (Phụ lục C).

---

## 2. PHÂN TÍCH YÊU CẦU (REQUIREMENT ANALYSIS)
*(Phụ trách: Nguyễn Tấn Phát)*

### 2.1. Mô tả bài toán & Phân tích mô hình kinh doanh

#### 2.1.1. Mô tả bài toán nghiệp vụ
Hệ thống **KLEER** vận hành theo mô hình **TMĐT B2C** chuyên doanh mỹ phẩm chăm sóc da chính hãng với hai hành trình mua sắm liên thông:
1. **Hành trình Tư vấn Cá nhân hóa (Guided Journey):** Khách hàng trả lời bài **Skin Quiz v4** gồm 6 câu hỏi sinh lý da (tham chiếu *Curology*). Hệ thống chấm điểm xác định hồ sơ da (*Loại da, Vấn đề ưu tiên, Ngưỡng nhạy cảm*), tự động loại trừ hoạt chất mạnh nếu da nhạy cảm và trả về **Routine 2–6 bước** kèm nút **"Thêm trọn bộ vào giỏ hàng" (1-Click Add)** để nhận ưu đãi **giảm ngay 15% Combo Routine**.
2. **Hành trình Tự chọn (Self-Discovery Journey):** Khách hàng có kinh nghiệm skincare sử dụng **Bộ lọc Catalog đa tiêu chí** (*Loại da, Vấn đề da, Bước Routine, Hoạt chất INCI, Khoảng giá*) để chọn sản phẩm lẻ. Ngay tại giỏ hàng, bộ quét **Cảnh báo xung đột hoạt chất** (tham chiếu *INCIDecoder*) tự động phát hiện và cảnh báo mềm nếu giỏ hàng chứa đồng thời *AHA/BHA* và *Retinoids*.

Tại bước **Checkout**, khách hàng điền form tinh gọn 6 trường (tích hợp địa giới hành chính Việt Nam 2 cấp 2025), xem phí ship tự động theo vùng (Nội thành TP.HCM / Toàn quốc / Freeship từ `500.000₫`) và chọn **COD**, **VietQR** hoặc **VNPay Sandbox**. Đơn hàng được lưu trực tiếp vào bảng phẳng **WooCommerce HPOS**, tự động trừ kho và gửi **Email hóa đơn HTML đính kèm mã QR** qua `kleer-mailer`. Trong vòng **7 ngày** kể từ khi đơn `Completed`, khách hàng có thể thực hiện quy trình **Đổi trả & Hoàn tiền nhanh Store Credit 3 bước** (tham chiếu *Shopee*): gửi yêu cầu trên trang đơn hàng $\rightarrow$ Admin duyệt trên HPOS Meta Box $\rightarrow$ khách nhập mã vận đơn trả hàng để nhận ngay mã **Store Credit 100%** qua giao diện và Email.

#### 2.1.2. Mô hình Kinh doanh Lean Canvas
| Khối (Block) | Nội dung chi tiết tại KLEER |
| :--- | :--- |
| **1. Vấn đề (Problems)** | • Khách hàng không biết đọc bảng thành phần INCI để chọn đúng sản phẩm cho loại da.<br>• Mua lẻ nhiều món dễ gặp xung đột hoạt chất gây kích ứng (AHA/BHA + Retinol).<br>• Thiếu niềm tin vào website mỹ phẩm mới; ngại thủ tục hoàn tiền lâu khi đổi trả.<br>• Hiện tượng *Showrooming*: Xem tư vấn một nơi nhưng sang sàn TMĐT mua lẻ từng món. |
| **2. Phân khúc khách hàng (Customer Segments)** | • **Gen Z (18–27 tuổi):** Quan tâm chăm sóc da khoa học (*Skintellectuals*), ưu tiên trải nghiệm nhanh gọn trên di động.<br>• **Nhân viên văn phòng bận rộn (24–35 tuổi):** Cần một chu trình (Routine) trọn gói an toàn, tiết kiệm thời gian nghiên cứu từng chất. |
| **3. Giải pháp giá trị độc tôn (Unique Value Proposition)** | *"Chuyên gia thiết kế Routine chăm sóc da cá nhân hóa & an toàn hoạt chất chỉ trong 60 giây – Mua trọn bộ tiết kiệm 15%, hoàn tiền Store Credit tức thì."* |
| **4. Giải pháp (Solutions)** | • **Skin Quiz Engine v4 (Ref: Curology):** Chẩn đoán loại da & đề xuất phác đồ tự động.<br>• **Ingredient Conflict Guard (Ref: INCIDecoder):** Cảnh báo hoạt chất đối kháng ngay trong giỏ hàng.<br>• **Dynamic Routine Bundling:** Giảm ngay 15% khi mua đủ từ $\ge 3$ bước Routine.<br>• **Instant Store Credit Refund 3 bước (Ref: Shopee):** Cấp mã hoàn tiền 100% ngay khi nhập mã vận đơn trả hàng. |
| **5. Kênh tiếp cận (Channels)** | • Website TMĐT Responsive (Desktop & Mobile Web SPA Quiz).<br>• Hệ thống Email giao dịch tự động (HTML Invoice QR & Store Credit Email). |
| **6. Dòng doanh thu (Revenue Streams)** | • Doanh thu bán lẻ sản phẩm chăm sóc da chính hãng (B2C – 513 SKU).<br>• Gia tăng giá trị đơn hàng trung bình (**AOV**) nhờ bán gói Combo Routine 3–6 món. |
| **7. Cơ cấu chi phí (Cost Structure)** | • Hạ tầng triển khai container Docker Compose (Nginx, PHP-FPM, MariaDB, Redis).<br>• Chiết khấu Combo Routine 15%, chương trình Freeship từ `500.000₫` và phí cổng thanh toán. |
| **8. Chỉ số đo lường chính (Key Metrics)** | • *Quiz Completion Rate*, *1-Click Routine Conversion Rate*, *AOV*, và *Store Credit Retention Rate*. |
| **9. Lợi thế cạnh tranh (Unfair Advantage)** | • Dữ liệu 513 SKU chuẩn hóa 100% theo 4 trục Taxonomy da liễu kết hợp thuật toán Safe Fallback không bao giờ trả kết quả rỗng và RPA tự động vận hành quản trị. |

#### 2.1.3. Phân tích Ma trận SWOT & 4 Chiến lược Hành động
| Phân tích nội tại & môi trường | Điểm mạnh (Strengths – S) | Điểm yếu (Weaknesses – W) |
| :--- | :--- | :--- |
| **Yếu tố nội tại** | • **S1:** Skin Quiz v4 tư vấn cá nhân hóa có cơ sở khoa học (Ref: Curology).<br>• **S2:** Cảnh báo xung đột hoạt chất tự động dựa trên chuẩn INCIDecoder.<br>• **S3:** Kiến trúc HPOS + Redis Object Cache tối ưu tốc độ phản hồi ($< 200\text{ ms}$ lọc AJAX, $< 300\text{ ms}$ Quiz API).<br>• **S4:** Chiết khấu tự động 15% Combo Routine tăng AOV và chống Showrooming. | • **W1:** Thương hiệu mới, độ nhận diện ban đầu thấp hơn chuỗi bán lẻ lâu năm.<br>• **W2:** Danh mục chọn lọc (`513 SKU`) nhỏ hơn siêu thị mỹ phẩm đại trà.<br>• **W3:** Chưa có hệ thống cửa hàng vật lý để khách thử mẫu trực tiếp. |
| **Cơ hội (Opportunities – O)**<br>• **O1:** Xu hướng *Skintellectual* (chăm sóc da theo thành phần) tăng mạnh tại Việt Nam.<br>• **O2:** Thanh toán không tiền mặt (VietQR, VNPay) phổ cập rộng rãi.<br>• **O3:** Người mua ưu tiên nền tảng có chính sách đổi trả nhanh, minh bạch. | **Chiến lược S – O:**<br>• Đẩy mạnh **Skin Quiz** & **Bảng thành phần INCI** làm phễu thu hút nhóm khách hàng trẻ yêu skincare khoa học (S1, S2 + O1).<br>• Kết hợp **1-Click Add Routine** với **VietQR/VNPay** rút ngắn tối đa phễu mua hàng trên di động (S3, S4 + O2). | **Chiến lược W – O:**<br>• Xóa rào cản thương hiệu mới và không có cửa hàng vật lý bằng chính sách **Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit 3 bước** (W1, W3 + O3).<br>• Tập trung tuyển chọn 513 SKU phủ đều 6 bước Routine chất lượng cao (W2 + O1). |
| **Thách thức (Threats – T)**<br>• **T1:** Cạnh tranh giá từ sàn TMĐT lớn (Shopee, TikTok Shop) & chuỗi Hasaki.<br>• **T2:** Rủi ro *Showrooming* (làm Quiz ở KLEER nhưng mua lẻ nơi khác).<br>• **T3:** Rủi ro gian lận đổi trả/hoàn tiền trực tuyến. | **Chiến lược S – T:**<br>• Chống *Showrooming* (T2) bằng **giảm tự động 15% khi mua đủ $\ge 3$ bước Routine** + Freeship đơn từ `500.000₫`, giúp mua trọn bộ trên KLEER kinh tế hơn mua lẻ nhiều shop (S4 + T1, T2). | **Chiến lược W – T:**<br>• Phòng ngừa gian lận hoàn tiền (T3) bằng **Admin duyệt Bước 2** trên HPOS Meta Box, giới hạn thời hạn 7 ngày, xác thực định dạng mã vận đơn trả hàng và hoàn tiền dưới dạng **Store Credit khóa theo email** (W1 + T3). |

---

### 2.2. Khảo sát Nhu cầu Người dùng Thực tế (User Needs Survey)
*(Đáp ứng tiêu chí 1 của Rubric EC312 – nhóm thực hiện khảo sát nhanh qua Google Form đối với sinh viên đại học & nhân viên văn phòng độ tuổi 18–35 có thói quen mua mỹ phẩm trực tuyến, quy mô mẫu dự kiến $N \ge 40$ người).*

#### 2.2.1. Thiết kế Bảng câu hỏi Khảo sát Cốt lõi
| STT | Câu hỏi khảo sát | Mục tiêu ánh xạ sang Yêu cầu Hệ thống |
| :-: | :--- | :--- |
| **Q1** | Bạn thường gặp khó khăn nào nhất khi tự mua sản phẩm skincare online? *(Không biết đọc bảng INCI / Không rõ loại da / Sợ phối sai hoạt chất gây kích ứng / Mất thời gian tìm từng bước)* | Xác thực bài toán dẫn tới **`FR-01`**, **`FR-02`**, **`FR-03`** |
| **Q2** | Bạn đã từng bị kích ứng, châm chích hoặc nổi mụn do vô tình dùng chung các hoạt chất mạnh (như AHA/BHA cùng Retinol) chưa? | Xác thực nhu cầu **`FR-07`** (Cảnh báo xung đột hoạt chất) |
| **Q3** | Bạn có sẵn sàng làm bài trắc nghiệm da ngắn (~60 giây) để nhận gợi ý trọn bộ Routine 2–6 bước phù hợp loại da không? | Xác thực nhu cầu **`FR-01`**, **`FR-02`**, **`FR-05`** |
| **Q4** | Nếu mua trọn bộ từ 3 bước dưỡng da trở lên và được giảm tự động 15% kèm Freeship, mức độ ảnh hưởng tới quyết định mua ngay của bạn là bao nhiêu? | Xác thực chiến lược chống Showrooming (**`FR-06`**) |
| **Q5** | Khi mua mỹ phẩm trên một website mới, yếu tố nào giúp bạn yên tâm đặt hàng nhất? *(Thanh toán COD / Mã VietQR hoặc VNPay minh bạch / Hóa đơn điện tử QR / Chính sách đổi trả 7 ngày hoàn tiền nhanh)* | Xác thực nhu cầu **`FR-08`**, **`FR-09`**, **`FR-10`** |
| **Q6** | Nếu sản phẩm giao sai hoặc gây kích ứng, bạn có ưu tiên phương án nhận ngay mã **Store Credit 100%** ngay khi gửi trả hàng để mua sản phẩm thay thế thay vì chờ 7–14 ngày hoàn tiền ngân hàng không? | Xác thực giá trị nghiệp vụ **`FR-10`** (Instant Store Credit) |

#### 2.2.2. Tổng hợp Kết quả Khảo sát & Định hướng Thiết kế
* **[VỊ TRÍ CHÈN HÌNH 2.1 – 2.3 TRÊN GOOGLE DOCS]:** *(Chèn 3 biểu đồ cột/tròn xuất trực tiếp từ Google Forms sau khi thu thập $N \ge 40$ phản hồi: Biểu đồ 2.1 – Khó khăn khi chọn mỹ phẩm online; Biểu đồ 2.2 – Mức độ quan tâm Skin Quiz & Cảnh báo xung đột hoạt chất; Biểu đồ 2.3 – Kỳ vọng về thanh toán & đổi trả nhanh Store Credit).*
* **Kết luận từ khảo sát:** Các rào cản lớn nhất của người mua skincare trực tuyến tập trung vào (1) thiếu công cụ chẩn đoán loại da & lọc thành phần dễ hiểu, (2) lo ngại kích ứng khi tự phối hoạt chất, và (3) e ngại rủi ro đổi trả lâu. Kết quả khảo sát trực tiếp định hình 10 yêu cầu chức năng (FR) và 6 yêu cầu phi chức năng (NFR) dưới đây.

---

### 2.3. Các yêu cầu chức năng (Functional Requirements)

| Mã YC | Tên yêu cầu chức năng | Mô tả chi tiết nghiệp vụ | Chức năng Ch3 | Nguồn tham chiếu (REF) |
| :---: | :--- | :--- | :---: | :--- |
| **FR-01** | **Trắc nghiệm Chẩn đoán Da (Skin Quiz)** | Giao diện SPA 6 câu hỏi (`v4`) khảo sát độ dầu/khô, mức nhạy cảm, vấn đề da ưu tiên, độ dài Routine (2–6 bước), thói quen chống nắng/trang điểm và xác nhận đồng thuận (`policy_accepted`). | Chức năng 1 (`L01`) | **Curology** (`curology.com`) |
| **FR-02** | **Đề xuất Phác đồ Cá nhân hóa (Routine Engine)** | REST API `POST /wp-json/kleer/v1/skin-quiz` chấm điểm trọng số (hòa điểm: `sensitive > dry > combination > oily > normal`), lọc bỏ `_kleer_strong_active = 1` khi `sensitive >= 4`, và kích hoạt **Safe Fallback** (`_kleer_gentle_fallback = 1`) khi hết hàng. | Chức năng 1 (`L01`) | **Curology** & **INCIDecoder** |
| **FR-03** | **Khám phá Danh mục & Xem Chi tiết Sản phẩm (Catalog & PDP)** | Hiển thị danh mục **513 SKU** phân trang chuẩn UX, trang PDP hiển thị nhãn Taxonomy, bảng thành phần đầy đủ (Full INCI), cảnh báo hoạt chất mạnh và sản phẩm gợi ý bổ sung không xung đột. | Chức năng 2 (`L02`) | **Hasaki** (`hasaki.vn`) |
| **FR-04** | **Lọc Sản phẩm Đa tiêu chí (Catalog Multi-Filter & AJAX)** | Lọc kết hợp theo *Loại da (`pa_skin_type`)*, *Vấn đề da (`pa_skin_concern`)*, *Bước Routine (`pa_routine_step`)*, *Hoạt chất (`pa_active_ingredient`)*, *Sắp xếp*, *Tìm kiếm* và *Khoảng giá*, đồng bộ URL. | Chức năng 2 (`L02`) | **Hasaki** & **INCIDecoder** |
| **FR-05** | **Thêm nhanh Trọn bộ Routine vào Giỏ (1-Click Routine to Cart)** | Thêm đồng loạt 2–6 sản phẩm từ kết quả Quiz vào giỏ WooCommerce qua AJAX (`kleer_add_routine_to_cart` / `kleer_cart_mutate`), cập nhật ngăn kéo giỏ hàng Liquid Glass không tải lại trang. | Chức năng 3 (`L03`) | **Curology** |
| **FR-06** | **Chiết khấu Tự động Combo Routine 15% (Dynamic Bundle Discount)** | Tự động đếm số bước `pa_routine_step` khác nhau trong giỏ; khi đạt **$\ge 3$ bước**, tự động trừ phí âm **15%** (`Giảm 15% Combo Routine Unisex`); tự động gỡ nếu giảm xuống $< 3$ bước. | Chức năng 3 (`L03`) | Guided Bundling |
| **FR-07** | **Cảnh báo Xung đột Hoạt chất (Ingredient Conflict Warning)** | Quét thuộc tính `pa_active_ingredient` & metadata hoạt chất của toàn bộ sản phẩm trong giỏ; hiển thị cảnh báo mềm tại ngăn kéo giỏ hàng, `/cart/` và `/checkout/` khi phát hiện đồng thời **AHA/BHA** và **Retinoids**. | Chức năng 3 (`L03`) | **INCIDecoder** (`incidecoder.com`) |
| **FR-08** | **Đặt hàng, Tính phí Vận chuyển & Thanh toán Đa kênh** | Form Checkout tinh gọn 6 trường + chọn địa giới VN 2 cấp 2025, tính phí ship theo 2 vùng (TP.HCM `20.000₫` / Toàn quốc `35.000₫` / Freeship $\ge 500.000₫$) và 3 cổng thanh toán: **COD**, **VietQR EMVCo/NAPAS 247**, **VNPay Sandbox (`HMAC-SHA512`)**. | Chức năng 4 (`L04`, `L06`) | **Hasaki**, **VNPay**, **Napas VietQR** |
| **FR-09** | **Quản lý Vòng đời Đơn hàng HPOS & Hóa đơn Điện tử QR** | Lưu đơn trên 4 bảng phẳng **WooCommerce HPOS**, tự động trừ/hoàn tồn kho, gửi Email hóa đơn HTML nhúng thumbnail & mã QR PNG qua SMTP (`kleer-mailer`), hỗ trợ tự động hóa quản trị RPA (`L10`). | Chức năng 5 (`L05`, `L10`) | **Hasaki** & **WooCommerce HPOS** |
| **FR-10** | **Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit (3-Step Instant Refund)** | Đơn `Completed` $\le 7$ ngày $\rightarrow$ Bước 1: Khách gửi yêu cầu (`wc-return-requested`) $\rightarrow$ Bước 2: Admin duyệt trên HPOS Meta Box (`wc-return-approved`) $\rightarrow$ Bước 3: Khách nhập mã vận đơn trả ($\ge 6$ ký tự) $\rightarrow$ Tự động chuyển `refunded`, cấp ngay `WC_Coupon` 100% (`KLR-CREDIT-{ID}-{HASH}`) và gửi Email HTML Store Credit. | Chức năng 6 (`L07`) | **Shopee** (`help.shopee.vn`) & **Hasaki** |

---

### 2.4. Các yêu cầu phi chức năng (Non-Functional Requirements)

| Mã YC | Nhóm tiêu chí | Mô tả chi tiết & Chỉ số đo lường (SLA / Metric) |
| :---: | :--- | :--- |
| **NFR-01** | **Hiệu năng (Performance)** | • API Skin Quiz (`POST /wp-json/kleer/v1/skin-quiz`): **$< 300\text{ ms}$**.<br>• Bộ lọc sản phẩm AJAX: **$< 200\text{ ms}$**.<br>• Bật **WooCommerce HPOS** + **Redis External Object Cache** (`wp-content/object-cache.php` đầy đủ `wp_cache_init()` / `wp_cache_*()`, `wp_using_ext_object_cache() === true`). |
| **NFR-02** | **Bảo mật (Security)** | • Xác thực CSRF bằng **WordPress Nonce** (`wp_verify_nonce`) cho AJAX giỏ hàng, form đổi trả và nút duyệt Admin.<br>• Ký xác thực giao dịch VNPay bằng **`HMAC-SHA512`** + khóa chống xử lý trùng IPN nguyên tử (`INSERT IGNORE`).<br>• Mã **Store Credit** khóa cứng `email_restrictions`, `usage_limit = 1`, `individual_use = true`; kiểm tra Origin/CORS whitelist cho REST API. |
| **NFR-03** | **Độ tin cậy & An toàn lỗi (Reliability)** | • **Safe Fallback** của Skin Quiz bảo đảm không trả phác đồ rỗng; **JSON Schema Validation** (`quiz-submission.schema.json`) chặn payload sai ngay tại Controller.<br>• Idempotency trên cả `issueStoreCreditCoupon()` và `Order_Email::send()` / `send_store_credit_email()` chống tạo trùng coupon/email. |
| **NFR-04** | **Khả năng bảo trì & Mở rộng (Maintainability)** | • Chuẩn **PHP 8.2 `strict_types=1`**, kiến trúc phân tầng **OOP PSR-4** (`Kleer\`), tách biệt hoàn toàn Theme (`kleer-theme`) và 3 Plugin (`kleer-plugin`, `kleer-payments`, `kleer-mailer`); không sửa core WordPress/WooCommerce. |
| **NFR-05** | **Khả năng tương thích & UX (Usability / Responsive)** | • Giao diện **Mobile-First Responsive** (Desktop $1440\text{px}$ & Mobile $375\text{px}$), font tự host `Be Vietnam Pro`, ảnh sản phẩm `.webp` tỷ lệ $1:1$ ($\le 120\text{ KB}$/ảnh); đầy đủ các trang pháp lý Footer không có liên kết 404. |
| **NFR-06** | **Tính đồng nhất môi trường (Portability & CI/CD)** | • Đóng gói hoàn chỉnh bằng **Docker Compose** (7 container: `nginx`, `php:8.2-fpm`, `mariadb:10.11`, `redis`, `cron`, `mailpit`, `phpmyadmin`), kèm GitHub Actions CI kiểm thử tự động & quét bảo mật Trivy/TruffleHog. |

---

## 3. MÔ HÌNH HÓA HỆ THỐNG (SYSTEM MODELING)

Toàn bộ Chương 3 được mô hình hóa đồng bộ theo chuẩn **UML 2.5** trên công cụ **Draw.io** (`.drawio` + xuất ảnh `.png` nền trắng 300 DPI) cho **6 Chức năng cốt lõi** của KLEER:

### Bảng phân công 6 Chức năng Cốt lõi trong Chương 3

| Mã Chức năng | Tên Chức năng Nghiệp vụ | Thành viên phụ trách | Nguồn Reference đối chiếu |
| :---: | :--- | :--- | :--- |
| **Chức năng 1** | **Tư vấn Routine (`L01`)** | **Bùi Hiếu Nhân** | **Curology** (`curology.com`) & **INCIDecoder** |
| **Chức năng 2** | **Danh mục Sản phẩm (`L02`)** | **Lâm Trúc Uyên** | **Hasaki Beauty & Clinic** (`hasaki.vn`) & **INCIDecoder** |
| **Chức năng 3** | **Giỏ hàng Thông minh (`L03`)** | **Huỳnh Ngọc Nhã Uyên** | **INCIDecoder** & `CartComboService.php` |
| **Chức năng 4** | **Thanh toán Trực tuyến (`L04`)** | **Trần Ngọc Minh Tuyền** | **Hasaki.vn**, **VNPay Sandbox (`HMAC-SHA512`)** & **Napas VietQR** |
| **Chức năng 5** | **Xử lý Đơn hàng (`L05`)** | **Nguyễn Minh Trí** | **Hasaki.vn** & **WooCommerce HPOS** |
| **Chức năng 6** | **Hoàn tiền Store Credit (`L07`)** | **Nguyễn Ngọc Thảo Uyên** | **Shopee Việt Nam** (`help.shopee.vn`) & **Hasaki.vn** |

---

### 3.1. Biểu đồ hoạt động (Activity Diagram)

#### 3.1.1. Activity Diagram – Chức năng 1: Tư vấn Routine (`L01`)
* **Phụ trách:** Bùi Hiếu Nhân — **File:** `L01_Activity_Quiz_Routine.drawio` / `.png`
* **3 Swimlanes (`Khách hàng`, `QuizSPA (quiz.js)`, `Backend (SkinQuizController & QuizEngineService)`):**
  1. Khách hàng truy cập `/quiz/`, trả lời 6 câu hỏi (`Q1`–`Q6`) và tick xác nhận đồng thuận (`policy_accepted = true`) $\rightarrow$ `quiz.js` sinh `session_id` (UUID v4) gửi `POST /wp-json/kleer/v1/skin-quiz` kèm header `X-WP-Nonce` / `X-KLEER-Session`.
  2. `SkinQuizController` xác thực JSON Schema (`quiz-submission.schema.json`) và Origin/Nonce: nếu lỗi trả về `HTTP 400 / 403`.
  3. `QuizEngineService` tính điểm `skin_type` (ưu tiên hòa điểm: `sensitive > dry > combination > oily > normal`), bật cờ nhạy cảm khi `sensitive >= 4`, xác định danh sách bước theo `Q5` và quy tắc `Q6 = 6C` (loại `sunscreen`/`makeup_remover` nếu không dùng và vấn đề không phải `dark_spots`/`aging`).
  4. Với từng bước Routine: lọc sản phẩm còn hàng, loại `has_strong_actives` (`_kleer_strong_active = 1`) khi nhạy cảm, xếp hạng ứng viên; nếu không có sản phẩm khớp thì kích hoạt **Safe Fallback** (`_kleer_gentle_fallback = 1`) hoặc ghi nhận `missing_steps` / ném `HTTP 503` nếu kho rỗng hoàn toàn.
* **[VỊ TRÍ CHÈN HÌNH 3.1.1]:** `![Hình 3.1.1 - Activity Diagram Chức năng 1: Tư vấn Routine](L01_Activity_Quiz_Routine.png)`

#### 3.1.2. Activity Diagram – Chức năng 2: Danh mục Sản phẩm (`L02`)
* **Phụ trách:** Lâm Trúc Uyên — **File:** `L02_Activity_Catalog_Filter.drawio` / `.png`
* **3 Swimlanes (`Khách hàng`, `Giao diện Catalog (archive-product.php / catalog-filter.js)`, `Backend (CatalogFilterService / WP_Query & KleerCache)`):**
  1. Khách hàng vào `/shop/` (có thể xem thẳng lưới sản phẩm phân trang hoặc chọn tổ hợp lọc: `pa_skin_type`, `pa_skin_concern`, `pa_routine_step`, `pa_active_ingredient`, từ khóa, sắp xếp, khoảng giá).
  2. Giao diện đồng bộ tham số URL và truy vấn dữ liệu (lọc GET phân trang trên `/shop/` hoặc AJAX `kleer_filter_products` trên kệ trang chủ).
  3. Backend kiểm tra đệm Redis (`KleerCache`), nếu cache miss thì chạy truy vấn `WP_Query` (`tax_query` + `meta_query`), lưu đệm và trả danh sách sản phẩm; khách chọn sản phẩm để xem PDP với đầy đủ nhãn da liễu, bảng thành phần INCI và gợi ý cùng Routine không xung đột.
* **[VỊ TRÍ CHÈN HÌNH 3.1.2]:** `![Hình 3.1.2 - Activity Diagram Chức năng 2: Danh mục Sản phẩm](L02_Activity_Catalog_Filter.png)`

#### 3.1.3. Activity Diagram – Chức năng 3: Giỏ hàng Thông minh (`L03`)
* **Phụ trách:** Huỳnh Ngọc Nhã Uyên — **File:** `L03_Activity_Cart_Combo_Conflict.drawio` / `.png`
* **Swimlanes (`Khách hàng`, `Frontend (routine-cart.js)`, `Backend (CartComboService & WC_Cart)`):**
  1. Khách hàng bấm **1-Click Add Routine** từ kết quả Quiz (`kleer_add_routine_to_cart`) hoặc thêm/cập nhật số lượng sản phẩm lẻ (`kleer_cart_mutate`).
  2. `CartComboService` xác thực CSRF Nonce (trả `HTTP 403` nếu sai) và kiểm tra tồn kho từng sản phẩm.
  3. **Nhánh Chiết khấu Combo:** Đếm số bước `pa_routine_step` khác nhau $\rightarrow$ Nếu $\ge 3$ bước: tự động thêm phí âm **`Giảm 15% Combo Routine Unisex` (`DISCOUNT_RATE = 0.15`)**; nếu $< 3$ bước: tự động gỡ chiết khấu.
  4. **Nhánh Cảnh báo Xung đột:** Quét hoạt chất trong giỏ (`scanIngredientConflicts` / `checkIngredientConflicts`) $\rightarrow$ Nếu có đồng thời nhóm **Acid (AHA/BHA)** và **Retinoids**: hiển thị cảnh báo da liễu mềm màu hổ phách (không chặn Checkout).
* **[VỊ TRÍ CHÈN HÌNH 3.1.3]:** `![Hình 3.1.3 - Activity Diagram Chức năng 3: Giỏ hàng Thông minh](L03_Activity_Cart_Combo_Conflict.png)`

#### 3.1.4. Activity Diagram – Chức năng 4: Thanh toán Trực tuyến (`L04`)
* **Phụ trách:** Trần Ngọc Minh Tuyền — **File:** `L04_Activity_Checkout_Payment.drawio` / `.png`
* **3 Swimlanes (`Khách hàng`, `Hệ thống KLEER (WC_Checkout & kleer-payments)`, `Cổng VNPay Sandbox`):**
  1. Khách hàng điền 6 trường giao nhận tinh gọn + chọn địa chỉ hành chính VN 2 cấp, xem phí ship tự động theo vùng (`ShippingZoneService`), chọn **COD**, **VietQR** hoặc **VNPay Sandbox** và bấm Đặt hàng.
  2. Hệ thống validate dữ liệu & định dạng SĐT Việt Nam phía Server, khởi tạo đơn `Pending payment`:
     * **COD:** Chuyển thẳng sang `Processing` $\rightarrow$ Trang Cảm ơn.
     * **VietQR:** Chuyển sang `On-hold` $\rightarrow$ `QR_Payload::build()` sinh chuỗi EMVCo/NAPAS 247 + CRC-16 hiển thị QR động trên trang Cảm ơn.
     * **VNPay Sandbox:** `VNPay_Signature::sign()` ký `HMAC-SHA512` với `vnp_TxnRef = {order_id}R{attempt}` $\rightarrow$ Redirect sang VNPay $\rightarrow$ Nhận **IPN Callback** (khóa nguyên tử DB, xác thực chữ ký + số tiền + `ResponseCode == '00' && TransactionStatus == '00'`) cập nhật đơn sang `Processing` (hoặc `Failed`/`Cancelled`), trong khi **Return URL** chỉ đọc trạng thái để hiển thị.
* **[VỊ TRÍ CHÈN HÌNH 3.1.4]:** `![Hình 3.1.4 - Activity Diagram Chức năng 4: Thanh toán Trực tuyến](L04_Activity_Checkout_Payment.png)`

#### 3.1.5. Activity Diagram – Chức năng 5: Xử lý Đơn hàng (`L05`)
* **Phụ trách:** Nguyễn Minh Trí — **File:** `L05_Activity_HPOS_Fulfillment_Mailer.drawio` / `.png`
* **3 Swimlanes (`Khách hàng`, `Hệ thống HPOS & Mailer (HposService & kleer-mailer)`, `Quản trị viên`):**
  1. Đơn hàng được lưu vào 4 bảng phẳng **WooCommerce HPOS** (`wp_wc_orders`, `wp_wc_order_addresses`, `wp_wc_order_operational_data`, `wp_wc_orders_meta`).
  2. Khi đơn vào `Processing` (hoặc `On-hold` với VietQR): nhánh song song (*Fork/Join*) thực hiện (a) tự động trừ tồn kho (`wc_reduce_stock_levels`) và (b) `Kleer_Mailer\Order_Email` kiểm tra cờ `_kleer_invoice_email_{stage}`, sinh mã QR PNG qua `QR_Encoder::png()` và gửi **Email hóa đơn HTML** qua SMTP.
  3. Quản trị viên đối soát đơn trên màn hình HPOS `wc-orders`, đóng gói giao vận và chuyển trạng thái đơn sang **`Completed`** (hoặc `Cancelled` để tự động hoàn tồn kho `restore_order_stock`).
* **[VỊ TRÍ CHÈN HÌNH 3.1.5]:** `![Hình 3.1.5 - Activity Diagram Chức năng 5: Xử lý Đơn hàng](L05_Activity_HPOS_Fulfillment_Mailer.png)`

#### 3.1.6. Activity Diagram – Chức năng 6: Hoàn tiền Store Credit (`L07`)
* **Phụ trách:** Nguyễn Ngọc Thảo Uyên — **File:** `L07_Activity_Instant_Store_Credit_Refund.drawio` / `.png`
* **3 Swimlanes (`Khách hàng`, `Quản trị viên`, `Hệ thống Hoàn tiền (InstantRefundService & kleer-mailer)`):**
  1. **Bước 1:** Với đơn `Completed` trong hạn $\le 7$ ngày, khách chọn lý do + mô tả trên trang Chi tiết đơn hàng $\rightarrow$ `InstantRefundService` kiểm tra quyền sở hữu, Nonce, hạn 7 ngày, lưu HPOS meta (`_kleer_return_reason`, `_kleer_return_description`, `_kleer_return_requested_at`) và chuyển đơn sang **`Return Requested`** (`wc-return-requested`).
  2. **Bước 2:** Quản trị viên kiểm tra yêu cầu tại Meta Box trên màn hình HPOS Order $\rightarrow$ Nếu từ chối: trả về `Completed` kèm lý do; nếu duyệt: chuyển đơn sang **`Return Approved`** (`wc-return-approved`), mở khóa form nhập mã vận đơn.
  3. **Bước 3:** Khách bàn giao hàng cho ĐVVC, nhập hãng vận chuyển & mã vận đơn ($\ge 6$ ký tự `[A-Za-z0-9-]`) $\rightarrow$ Nếu sai định dạng (`EF-02`) yêu cầu nhập lại; nếu hợp lệ: kích hoạt **Instant Refund** ngay lập tức (*Fork/Join*: phát hành `WC_Coupon` 100% `KLR-CREDIT-{ID}-{HASH}` khóa email dùng 1 lần + chuyển đơn sang **`Refunded`** + bắn hook `kleer_instant_refund_issued` gửi **Email HTML Store Credit** qua `kleer-mailer`).
* **[VỊ TRÍ CHÈN HÌNH 3.1.6]:** `![Hình 3.1.6 - Activity Diagram Chức năng 6: Hoàn tiền Store Credit](L07_Activity_Instant_Store_Credit_Refund.png)`

---

### 3.2. Biểu đồ Use Case tổng thể (Overall Use Case Diagram)
* **Phụ trách tổng hợp:** Nguyễn Tấn Phát — **File:** `docs/flows/L00_Overall_UseCase_Diagram/L00_Overall_UseCase_Diagram.drawio` (và `.png`).
* **Các Tác nhân (Actors):**
  1. **Khách hàng (Customer – Guest & Registered User):** Làm Skin Quiz, duyệt & lọc 513 SKU, quản lý giỏ hàng Routine Bundle 15%, đặt hàng & thanh toán (COD/VietQR/VNPay), tra cứu đơn hàng và thực hiện đổi trả 3 bước nhận Store Credit.
  2. **Quản trị viên (Store Admin):** Quản lý sản phẩm & 4 trục Taxonomy, quản lý & duyệt đơn hàng HPOS, xét duyệt yêu cầu đổi trả trên Meta Box và chạy tác vụ tự động hóa RPA (`L10`).
  3. **Cổng thanh toán VNPay Sandbox (External Payment Gateway):** Xử lý thanh toán thẻ/QR và phản hồi IPN/Return URL ký số `HMAC-SHA512`.
  4. **Hệ thống SMTP Mail Server (`kleer-mailer` / Mailpit):** Chuyển phát Email hóa đơn HTML QR và Email cấp mã Store Credit.
* **Các quan hệ `<<include>>` / `<<extend>>` / Generalization trọng tâm:**
  * *"Làm bài Skin Quiz"* `<<include>>` *"Chấm điểm da & Đề xuất Routine v4"*.
  * *"Quản lý Giỏ hàng"* `<<extend>>` *"Tự động giảm 15% Combo Routine"* (`[số bước >= 3]`) và `<<extend>>` *"Cảnh báo xung đột hoạt chất"* (`[có AHA/BHA + Retinoids]`).
  * *"Đặt hàng (Checkout)"* `<<include>>` *"Xác thực thông tin giao hàng & tính phí vận chuyển"*, tổng quát hóa tới 3 phương thức: *Thanh toán COD*, *Thanh toán VietQR*, *Thanh toán VNPay Sandbox*.
  * *"Nhập mã vận đơn gửi trả hàng"* `<<include>>` *"Phát hành Store Credit 100% & Gửi Email thông báo"*.
* **[VỊ TRÍ CHÈN HÌNH 3.2]:** `![Hình 3.2 - Biểu đồ Use Case tổng thể hệ thống KLEER](L00_Overall_UseCase_Diagram.png)`
* *(Các sơ đồ Use Case chi tiết từng chức năng `L01_UseCase` $\rightarrow$ `L07_UseCase` được đính kèm tương ứng trong từng mục 3.3.1 $\rightarrow$ 3.3.6).*

---

### 3.3. Đặc tả Use Case (Use Case Specifications – Đủ 8 trường chuẩn)

#### 3.3.1. Đặc tả Use Case – Chức năng 1: Tư vấn Routine (`UC-01`)
*(Phụ trách: Bùi Hiếu Nhân – Tham chiếu: **Curology** & **INCIDecoder**)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-01** (Tương ứng `FR-01`, `FR-02`) |
| **Use Case Name** | Thực hiện trắc nghiệm chẩn đoán da (Skin Quiz v4) và nhận đề xuất Routine cá nhân hóa |
| **Actors** | Khách hàng (Customer) |
| **Pre-conditions** | • Kho sản phẩm (513 SKU) đã được gắn đầy đủ 4 trục Taxonomy (`pa_skin_type`, `pa_skin_concern`, `pa_routine_step`, `pa_active_ingredient`) và cờ `_kleer_strong_active`, `_kleer_gentle_fallback`.<br>• Khách hàng truy cập trang `/quiz/`. |
| **Post-conditions** | • Hệ thống xác định hồ sơ da (*Loại da, Vấn đề ưu tiên, Cờ nhạy cảm*) và trả về phác đồ 2–6 sản phẩm tương thích kèm nút 1-Click Add Routine. |
| **Main Flow** | 1. Khách hàng truy cập `/quiz/` và trả lời lần lượt 6 câu hỏi (`Q1`–`Q3`: dầu/khô & nhạy cảm; `Q4`: vấn đề da; `Q5`: số bước 2–6; `Q6`: chống nắng/trang điểm), tick đồng thuận `policy_accepted = true`.<br>2. `quiz.js` gửi `POST /wp-json/kleer/v1/skin-quiz` kèm payload JSON và header bảo mật (`X-WP-Nonce` / `X-KLEER-Session`).<br>3. `SkinQuizController::handleSubmission()` xác thực CORS/Origin và kiểm tra payload qua `JsonSchema` (`quiz-submission.schema.json`).<br>4. `QuizEngineService::processSubmission()` chấm điểm `skin_type` (ưu tiên hòa điểm: `sensitive > dry > combination > oily > normal`), bật `is_sensitive = true` khi điểm nhạy cảm $\ge 4$.<br>5. Hệ thống xác định danh sách bước theo `Q5` và quy tắc `Q6`.<br>6. Với từng bước, `WooCommerceProductRepository` tải danh mục từ `KleerCache` (TTL 60s), lọc sản phẩm còn hàng, loại `_kleer_strong_active = 1` nếu da nhạy cảm, xếp hạng ứng viên tối ưu.<br>7. API trả về JSON kết quả; SPA hiển thị hồ sơ da và phác đồ Routine cá nhân hóa. |
| **Alternate Flow** | **AF-01 (Đáp án `Q6 = 6C` – không chống nắng & không trang điểm):** Nếu vấn đề `Q4` không phải `dark_spots` hay `aging`, hệ thống tự động loại `sunscreen` và `makeup_remover` khỏi chu trình.<br>**AF-02 (Safe Fallback):** Nếu bước Routine không tìm thấy SKU khớp chính xác hoặc hết hàng, hệ thống lấy sản phẩm lành tính dự phòng (`_kleer_gentle_fallback = 1`) và gắn cờ `fallback_used = true`. |
| **Exception Flow** | **EF-01 (Sai định dạng JSON / thiếu câu hỏi / chưa đồng thuận):** Trả về `HTTP 400 Bad Request` kèm chi tiết trường lỗi.<br>**EF-02 (Sai Origin / Nonce):** Trả về `HTTP 403 Forbidden`.<br>**EF-03 (WooCommerce không khả dụng / kho trống hoàn toàn):** Ném `RoutineUnavailableException`, trả `HTTP 503 Service Unavailable` kèm nút "Thử lại". |

#### 3.3.2. Đặc tả Use Case – Chức năng 2: Danh mục Sản phẩm (`UC-02`)
*(Phụ trách: Lâm Trúc Uyên – Tham chiếu: **Hasaki.vn** & **INCIDecoder**)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-02** (Tương ứng `FR-03`, `FR-04`) |
| **Use Case Name** | Duyệt danh mục 513 sản phẩm, lọc đa tiêu chí và xem chi tiết sản phẩm (PDP) kèm bảng thành phần INCI |
| **Actors** | Khách hàng (Customer) |
| **Pre-conditions** | • Kho 513 SKU đã import và gắn đủ Taxonomy.<br>• Khách hàng truy cập `/shop/` hoặc khu vực sản phẩm trang chủ. |
| **Post-conditions** | • Lưới sản phẩm hiển thị đúng tổ hợp bộ lọc; URL đồng bộ tham số truy vấn; trang PDP hiển thị đầy đủ thành phần INCI. |
| **Main Flow** | 1. Khách hàng truy cập `/shop/`, hệ thống hiển thị lưới sản phẩm phân trang và thanh bộ lọc đa tiêu chí.<br>2. Khách hàng chọn một hoặc nhiều bộ lọc: *Loại da*, *Vấn đề da*, *Bước Routine*, *Hoạt chất*, *Tìm kiếm* hoặc *Sắp xếp*.<br>3. Hệ thống thực thi truy vấn kết hợp `tax_query` (quan hệ `AND`) + `meta_query` (có hỗ trợ đệm Redis `CatalogFilterService` 300s trên kệ AJAX).<br>4. Danh sách sản phẩm phù hợp và số lượng kết quả được cập nhật tức thì.<br>5. Khách hàng bấm vào một sản phẩm để mở PDP (`single-product.php`), xem ảnh sản phẩm, nhãn loại da/bước dưỡng, bảng thành phần INCI, cảnh báo hoạt chất mạnh và danh sách sản phẩm gợi ý bổ sung không xung đột. |
| **Alternate Flow** | **AF-01 (Xem trực tiếp không lọc):** Khách duyệt thẳng lưới mặc định và chuyển trang phân trang (`pg`).<br>**AF-02 (Đặt lại bộ lọc):** Bấm "Xóa bộ lọc" để quay về danh sách mặc định ban đầu. |
| **Exception Flow** | **EF-01 (Không có sản phẩm khớp tổ hợp lọc quá hẹp):** Hiển thị trạng thái rỗng thân thiện kèm nút "Xóa bộ lọc" và gợi ý chuyển sang làm bài Skin Quiz. |

#### 3.3.3. Đặc tả Use Case – Chức năng 3: Giỏ hàng Thông minh (`UC-03`)
*(Phụ trách: Huỳnh Ngọc Nhã Uyên – Tham chiếu: **INCIDecoder** & `CartComboService.php`)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-03** (Tương ứng `FR-05`, `FR-06`, `FR-07`) |
| **Use Case Name** | Quản lý giỏ hàng, 1-Click Add Routine, tự động giảm 15% Combo và cảnh báo xung đột hoạt chất |
| **Actors** | Khách hàng (Customer) |
| **Pre-conditions** | • Khách hàng có sản phẩm đề xuất từ Skin Quiz hoặc chọn sản phẩm từ Catalog/PDP. |
| **Post-conditions** | • Giỏ hàng cập nhật chính xác, tự động trừ 15% nếu có $\ge 3$ bước Routine khác nhau và hiển thị cảnh báo nếu có hoạt chất xung đột. |
| **Main Flow** | 1. Khách hàng bấm **"Thêm trọn bộ Routine vào giỏ"** (1-Click Add) hoặc thêm/chỉnh số lượng sản phẩm lẻ.<br>2. Frontend (`routine-cart.js`) gửi AJAX (`kleer_add_routine_to_cart` / `kleer_cart_mutate`) kèm `product_ids` và CSRF `nonce`.<br>3. `CartComboService` kiểm tra Nonce, xác minh tồn kho và thêm sản phẩm vào `WC()->cart`.<br>4. Hook `woocommerce_cart_calculate_fees` đếm số bước `pa_routine_step` độc lập trong giỏ.<br>5. Nếu số bước $\ge 3$: tự động áp dụng khoản giảm giá âm **`Giảm 15% Combo Routine Unisex` (`DISCOUNT_RATE = 0.15`)**.<br>6. `scanIngredientConflicts()` / `checkIngredientConflicts()` quét hoạt chất trên toàn bộ giỏ hàng.<br>7. Ngăn kéo Liquid Glass và trang `/cart/` cập nhật tổng tiền, hiển thị banner trạng thái Combo 15% và nút tiến hành Checkout. |
| **Alternate Flow** | **AF-01 (Phát hiện xung đột `AHA/BHA` + `Retinoids`):** Hiển thị thẻ cảnh báo màu hổ phách (*Soft Advisory Warning*) khuyên dùng cách ngày/khác buổi, không khóa nút Thanh toán.<br>**AF-02 (Giảm số bước xuống $< 3$):** Tự động gỡ bỏ chiết khấu 15% và tính lại tổng tiền nguyên giá. |
| **Exception Flow** | **EF-01 (Nonce không hợp lệ / sản phẩm hết hàng):** Trả về JSON lỗi `HTTP 403 / 400` và thông báo trên giao diện. |

#### 3.3.4. Đặc tả Use Case – Chức năng 4: Thanh toán Trực tuyến (`UC-04`)
*(Phụ trách: Trần Ngọc Minh Tuyền – Tham chiếu: **Hasaki.vn**, **VNPay Sandbox** & **Napas VietQR**)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-04** (Tương ứng `FR-08`) |
| **Use Case Name** | Đặt hàng (Checkout), tính phí vận chuyển theo khu vực và thanh toán qua COD, VietQR hoặc VNPay Sandbox |
| **Actors** | Khách hàng (Customer), Cổng thanh toán VNPay Sandbox (External System) |
| **Pre-conditions** | • Giỏ hàng có ít nhất 1 sản phẩm còn tồn kho; 2 vùng vận chuyển (TP.HCM / Toàn quốc) đã được kích hoạt. |
| **Post-conditions** | • Đơn hàng mới được lưu vào HPOS kèm trạng thái tương ứng kết quả thanh toán. |
| **Main Flow** | 1. Khách hàng vào `/checkout/`, điền 6 trường giao nhận tinh gọn + chọn Tỉnh/Thành phố & Phường/Xã theo địa giới 2025.<br>2. Hệ thống tự động áp dụng phí ship (`20.000₫` TP.HCM, `35.000₫` Toàn quốc, hoặc Miễn phí vận chuyển khi đơn $\ge 500.000₫$).<br>3. Khách chọn phương thức **VNPay Sandbox** và bấm **Đặt hàng**.<br>4. Hệ thống validate form & regex SĐT Việt Nam phía Server, khởi tạo đơn hàng trạng thái `Pending payment`.<br>5. `VNPay_Gateway` gọi `VNPay_Signature::sign()` ký `HMAC-SHA512` (mã tham chiếu `vnp_TxnRef = {order_id}R{attempt}`) và chuyển hướng sang VNPay Sandbox.<br>6. Khách xác thực thẻ thử nghiệm + OTP trên cổng VNPay.<br>7. VNPay gọi **IPN Callback** (`woocommerce_api_kleer_vnpay_ipn`) và chuyển hướng trình duyệt về **Return URL**.<br>8. Hệ thống dùng khóa DB nguyên tử, xác thực `HMAC-SHA512`, đối chiếu số tiền và `ResponseCode == '00' && TransactionStatus == '00'`, gọi `$order->payment_complete()` chuyển đơn sang **`Processing`** và hiển thị trang Cảm ơn. |
| **Alternate Flow** | **AF-01 (Thanh toán khi nhận hàng – COD):** Đơn chuyển thẳng sang `Processing` và hiển thị trang Cảm ơn.<br>**AF-02 (Chuyển khoản ngân hàng – VietQR):** Đơn tạo ở trạng thái `On-hold`, `QR_Payload::build()` sinh mã QR động EMVCo/NAPAS 247 hiển thị trên trang Cảm ơn (`ThankYou_QR`). |
| **Exception Flow** | **EF-01 (Thiếu trường bắt buộc / sai SĐT hoặc Email):** Chặn đặt hàng, hiển thị lỗi đỏ rõ ràng tại trường vi phạm.<br>**EF-02 (Giao dịch VNPay thất bại / sai chữ ký):** Nếu chữ ký sai trả `RspCode=97` (không đổi trạng thái đơn); nếu giao dịch thất bại chuyển `Failed` và cho phép thanh toán lại; nếu khách hủy (mã 24) chuyển `Cancelled`. |

#### 3.3.5. Đặc tả Use Case – Chức năng 5: Xử lý Đơn hàng (`UC-05`)
*(Phụ trách: Nguyễn Minh Trí – Tham chiếu: **Hasaki.vn** & **WooCommerce HPOS**)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-05** (Tương ứng `FR-09`) |
| **Use Case Name** | Quản lý vòng đời đơn hàng trên bảng phẳng WooCommerce HPOS, đồng bộ tồn kho và gửi hóa đơn Email QR |
| **Actors** | Quản trị viên (Store Admin), Khách hàng (Customer), Hệ thống SMTP (`kleer-mailer`) |
| **Pre-conditions** | • `HposService` đã khai báo tương thích và bật WooCommerce HPOS (`wp_wc_orders*`).<br>• Đơn hàng đã được khởi tạo hợp lệ từ bước Checkout. |
| **Post-conditions** | • Trạng thái đơn hàng được đồng bộ trên 4 bảng phẳng HPOS; tồn kho được cập nhật chính xác; Email hóa đơn HTML đính kèm mã QR gửi đúng 1 lần tới khách hàng. |
| **Main Flow** | 1. Khi đơn hàng chuyển sang **`Processing`** (COD hoặc VNPay thành công), hệ thống ghi nhận vào bảng phẳng `wp_wc_orders` và `wp_wc_order_operational_data`.<br>2. WooCommerce tự động gọi `wc_reduce_stock_levels()` trừ số lượng tồn kho cho từng SKU.<br>3. Đồng thời, `Kleer_Mailer\Order_Email::on_processing()` kiểm tra meta `_kleer_invoice_email_processing` (idempotency), gọi `QR_Encoder::png()` tạo ảnh QR tra cứu đơn nhúng inline (`cid:kleer-order-qr`) kèm tối đa 6 thumbnail sản phẩm.<br>4. `Order_Email::send()` gửi **Email hóa đơn HTML** qua SMTP tới `billing_email` và ghi Order Note.<br>5. Quản trị viên mở màn hình HPOS `wc-orders`, kiểm tra thông tin giao hàng đầy đủ Tỉnh/Thành, đóng gói và duyệt chuyển trạng thái đơn sang **`Completed` (Đã hoàn thành)**. |
| **Alternate Flow** | **AF-01 (Đơn VietQR ở trạng thái `On-hold`):** `Order_Email::on_hold()` gửi email xác nhận chờ chuyển khoản kèm thông tin ngân hàng; sau khi Admin đối soát thành công sẽ duyệt sang `Processing` $\rightarrow$ `Completed`.<br>**AF-02 (Hủy đơn trước giao):** Khi đơn chuyển từ `On-hold` / `Processing` sang `Cancelled`, hệ thống tự động gọi `restore_order_stock()` hoàn kho. |
| **Exception Flow** | **EF-01 (Email khách không hợp lệ hoặc lỗi kết nối SMTP):** `SMTP_Config::log_failure()` ghi log chi tiết vào WooCommerce Logs (`source = kleer-mailer`) và ghi Order Note để Admin xử lý lại mà không làm gián đoạn quá trình lưu đơn. |

#### 3.3.6. Đặc tả Use Case – Chức năng 6: Hoàn tiền Store Credit (`UC-06`)
*(Phụ trách: Nguyễn Ngọc Thảo Uyên – Tham chiếu: **Shopee Instant Refund** & **Hasaki.vn**)*

| Mục (Field) | Nội dung đặc tả chi tiết |
| :--- | :--- |
| **Use Case ID** | **UC-06** (Tương ứng `FR-10`) |
| **Use Case Name** | Đổi trả trong 7 ngày và Hoàn tiền nhanh Store Credit 100% theo quy trình 3 bước chuẩn Shopee |
| **Actors** | Khách hàng (Customer), Quản trị viên (Store Admin), Hệ thống SMTP (`kleer-mailer`) |
| **Pre-conditions** | • Đơn hàng đang ở trạng thái **`Completed`** trong thời hạn **$\le 7$ ngày**, tổng tiền $> 0$ và chưa từng hoàn tiền. |
| **Post-conditions** | • Đơn hàng chuyển sang **`Refunded`**; 01 mã `WC_Coupon` (`KLR-CREDIT-{ORDER_ID}-{HASH}`) trị giá 100% đơn hàng được tạo (khóa email, dùng 1 lần) và gửi ngay qua Email HTML. |
| **Main Flow** | 1. **Bước 1 (Khách gửi yêu cầu):** Tại trang Chi tiết đơn hàng (`My Account` / `Order Received` kèm `order_key`), khách chọn lý do đổi trả, nhập mô tả và bấm *"Gửi yêu cầu Trả hàng / Hoàn tiền"*.<br>2. `InstantRefundService::handleCustomerReturnRequest()` xác thực Nonce, quyền sở hữu (`verifyOrderOwnership`) và hạn 7 ngày (`isEligibleForReturn`), lưu HPOS meta (`_kleer_return_reason`, `_kleer_return_description`, `_kleer_return_requested_at`) và chuyển đơn sang **`Return Requested`** (`wc-return-requested`).<br>3. **Bước 2 (Admin duyệt trên HPOS):** Quản trị viên xem thông tin tại Meta Box `#kleer_instant_refund_box` trên màn hình HPOS Order, nhập ghi chú và bấm **"Duyệt trả hàng"** $\rightarrow$ `handleAdminDecision()` chuyển đơn sang **`Return Approved`** (`wc-return-approved`).<br>4. Trang Chi tiết đơn hàng của khách tự động mở khóa biểu mẫu Bước 3.<br>5. **Bước 3 (Khách nhập mã vận đơn $\rightarrow$ Instant Refund):** Khách chọn ĐVVC (`SPX`, `GHN`, `GHTK`, `ViettelPost`...), nhập mã vận đơn hợp lệ (6–64 ký tự `[A-Za-z0-9-]`) và bấm xác nhận.<br>6. `handleReturnTrackingSubmitted()` dùng khóa chống trùng, lưu `_kleer_return_carrier` & `_kleer_return_tracking_code`, gọi `issueStoreCreditCoupon()` tạo `WC_Coupon` 100% giá trị đơn (idempotent), chuyển đơn sang **`Refunded`** và phát hook `kleer_instant_refund_issued`.<br>7. Card mã Store Credit hiển thị tức thì trên màn hình khách hàng, đồng thời `Order_Email::send_store_credit_email()` gửi Email HTML chứa mã `KLR-CREDIT-...` tới email đặt hàng. |
| **Alternate Flow** | **AF-01 (Quản trị viên từ chối yêu cầu ở Bước 2):** Admin bấm **"Từ chối"** kèm lý do $\rightarrow$ đơn quay về `Completed` và ghi Order Note minh bạch. |
| **Exception Flow** | **EF-01 (Đơn quá 7 ngày hoặc sai quyền sở hữu):** Ẩn biểu mẫu đổi trả và từ chối mọi request (`expired_window` / `forbidden`).<br>**EF-02 (Mã vận đơn rỗng, $< 6$ ký tự hoặc chứa ký tự đặc biệt):** `validateTrackingCode()` từ chối (`invalid_tracking`), giữ nguyên `return-approved`, không phát hành coupon. |

---

### 3.4. Biểu đồ lớp (Class Diagram)

Hệ thống tổ chức theo kiến trúc phân lớp OOP thực tế trong 3 plugin (`kleer-plugin`, `kleer-payments`, `kleer-mailer`), thể hiện đầy đủ quan hệ *Realization, Dependency, Association, Composition* và phân tách 4 nhóm *Endpoints/Controllers – Services – Repositories/Models – External/WooCommerce*:

1. **Chức năng 1 – Tư vấn Routine (Bùi Hiếu Nhân – `L01_Class_Diagram.drawio`):**
   * `Kleer\Endpoints\SkinQuizEndpoints` $\rightarrow$ `Kleer\Controllers\SkinQuizController` (`+handleSubmission()`, trait `ValidatesJsonPayload`, `JsonSchema`) $\rightarrow$ `Kleer\Services\QuizEngineService` (`+processSubmission()`, `QuizQuestions`) $\rightarrow$ `Kleer\Contracts\QuizProductRepositoryInterface` $\triangleleft--$ `Kleer\Repositories\WooCommerceProductRepository` & `RoutineProductRepository` $\rightarrow$ `Kleer\Models\Product`, `KleerCache`, `RoutineUnavailableException`.
   * **[VỊ TRÍ CHÈN HÌNH 3.4.1]:** `![Hình 3.4.1 - Class Diagram Chức năng 1: Tư vấn Routine](L01_Class_Diagram.png)`
2. **Chức năng 2 – Danh mục Sản phẩm (Lâm Trúc Uyên – `L02_Class_Diagram.drawio`):**
   * `Kleer\Taxonomy\TaxonomyRegistry`, `Kleer\Services\CatalogFilterService` (`+register()`, `+handleAjaxFilter()`), `Kleer\Repositories\WooCommerceProductRepository`, `Kleer\Support\Cache\KleerCache`, `Kleer\Support\Cache\CacheInvalidation`, `Kleer\Support\ProductCardPresenter`.
   * **[VỊ TRÍ CHÈN HÌNH 3.4.2]:** `![Hình 3.4.2 - Class Diagram Chức năng 2: Danh mục Sản phẩm](L02_Class_Diagram.png)`
3. **Chức năng 3 – Giỏ hàng Thông minh (Huỳnh Ngọc Nhã Uyên – `L03_Class_Diagram.drawio`):**
   * `Kleer\Services\CartComboService` (Hằng số `DISCOUNT_RATE = 0.15`, `ROUTINE_STEPS`, `ACID_GROUP_SLUGS`, `RETINOID_GROUP_SLUGS`; phương thức `+register()`, `+handleBulkAddRoutineAjax()`, `+handleCartMutateAjax()`, `+applyRoutineBundleDiscount()`, `+scanIngredientConflicts()`, `+checkIngredientConflicts()`, `+renderConflictNotice()`, `-removeExistingDiscount()`, `-productHasAcid()`, `-productHasRetinoid()`) tương tác với `WC_Cart` & `WC_Product`.
   * **[VỊ TRÍ CHÈN HÌNH 3.4.3]:** `![Hình 3.4.3 - Class Diagram Chức năng 3: Giỏ hàng Thông minh](L03_Class_Diagram.png)`
4. **Chức năng 4 – Thanh toán Trực tuyến (Trần Ngọc Minh Tuyền – `L04_Class_Diagram.drawio`):**
   * Namespace `Kleer_Payments`: `Gateways`, `VNPay_Gateway` *(extends `WC_Payment_Gateway`: `+process_payment()`, `+handle_return()`, `+process_ipn()`)*, `VNPay_Signature` (`+sign()`, `+verify()`), `Bank_Account`, `VietQR_Settings`, `QR_Payload` (`+build()`), `ThankYou_QR`, và `Kleer\Services\ShippingZoneService`.
   * **[VỊ TRÍ CHÈN HÌNH 3.4.4]:** `![Hình 3.4.4 - Class Diagram Chức năng 4: Thanh toán Trực tuyến](L04_Class_Diagram.png)`
5. **Chức năng 5 – Xử lý Đơn hàng (Nguyễn Minh Trí – `L05_Class_Diagram.drawio`):**
   * `Kleer\Services\HposService` (`+register()`, `+declareHposCompatibility()`, `+ensureHposConfiguration()`, `+isHposActive()`), `Kleer\Support\Cache\WooCommerceCompatibility`, `Kleer_Mailer\Order_Email` (`+on_processing()`, `+on_hold()`, `+send()`, `+build_data()`, `+render()`), `Kleer_Mailer\QR_Encoder` (`+png()`), `Kleer_Mailer\SMTP_Config` (`+configure()`), tương tác với `WC_Order` (HPOS).
   * **[VỊ TRÍ CHÈN HÌNH 3.4.5]:** `![Hình 3.4.5 - Class Diagram Chức năng 5: Xử lý Đơn hàng](L05_Class_Diagram.png)`
6. **Chức năng 6 – Hoàn tiền Store Credit (Nguyễn Ngọc Thảo Uyên – `L07_Class_Diagram.drawio`):**
   * `Kleer\Services\InstantRefundService` (`RETURN_WINDOW_DAYS = 7`, `STATUS_RETURN_REQUESTED`, `STATUS_RETURN_APPROVED`; `+registerCustomOrderStatuses()`, `+verifyOrderOwnership()`, `+isEligibleForReturn()`, `+validateTrackingCode()`, `+handleCustomerReturnRequest()`, `+handleAdminDecision()`, `+handleReturnTrackingSubmitted()`, `+issueStoreCreditCoupon()`, `+renderCustomerReturnPanel()`, `+renderAdminReturnMetaBox()`), `Kleer_Mailer\Order_Email` (`+on_store_credit_issued()`, `+send_store_credit_email()`), tương tác với `WC_Order` & `WC_Coupon`.
   * **[VỊ TRÍ CHÈN HÌNH 3.4.6]:** `![Hình 3.4.6 - Class Diagram Chức năng 6: Hoàn tiền Store Credit](L07_Class_Diagram.png)`

---

### 3.5. Biểu đồ trình tự (Sequence Diagram)

1. **3.5.1. Chức năng 1 – Tư vấn Routine (`L01_Sequence_Quiz_Routine.png`):** `Customer` $\rightarrow$ `QuizSPA` $\rightarrow$ `SkinQuizEndpoints` $\rightarrow$ `SkinQuizController` $\rightarrow$ `QuizEngineService` $\rightarrow$ `WooCommerceProductRepository` $\rightarrow$ `KleerCache / MariaDB`. Thể hiện khung `alt [Validation Failed -> 400]`, `[No Primary SKU -> Safe Fallback]`, và `[Catalog Empty -> 503]`.
   * **[VỊ TRÍ CHÈN HÌNH 3.5.1]:** `![Hình 3.5.1 - Sequence Diagram Chức năng 1](L01_Sequence_Quiz_Routine.png)`
2. **3.5.2. Chức năng 2 – Danh mục Sản phẩm (`L02_Sequence_Catalog_Filter.png`):** `Customer` $\rightarrow$ `CatalogUI` $\rightarrow$ `CatalogFilterService / WP_Query` $\rightarrow$ `KleerCache` $\rightarrow$ `MariaDB`. Thể hiện bước đồng bộ URL, cache hit/miss và truy vấn 4 Taxonomy.
   * **[VỊ TRÍ CHÈN HÌNH 3.5.2]:** `![Hình 3.5.2 - Sequence Diagram Chức năng 2](L02_Sequence_Catalog_Filter.png)`
3. **3.5.3. Chức năng 3 – Giỏ hàng Thông minh (`L03_Sequence_Cart_Combo_Conflict.png`):** `Customer` $\rightarrow$ `RoutineCartJS` $\rightarrow$ `CartComboService` $\rightarrow$ `WC_Cart` $\rightarrow$ `Taxonomy Store`. Tách rõ pha AJAX 1-Click Add (check Nonce + `loop` add items + tính phí 15%) và pha hiển thị `/cart/` (`opt [Has Acid AND Retinoid -> renderConflictNotice()]`).
   * **[VỊ TRÍ CHÈN HÌNH 3.5.3]:** `![Hình 3.5.3 - Sequence Diagram Chức năng 3](L03_Sequence_Cart_Combo_Conflict.png)`
4. **3.5.4. Chức năng 4 – Thanh toán Trực tuyến (`L04_Checkout_VNPay_Sequence.png`):** `Customer` $\rightarrow$ `CheckoutUI` $\rightarrow$ `WC_Checkout` $\rightarrow$ `VNPay_Gateway` $\rightarrow$ `VNPay_Signature` $\rightarrow$ `VNPay Sandbox` $\rightarrow$ `HPOS DB`. Phân tách rõ kênh **IPN** (nguồn sự thật duy nhất cập nhật đơn kèm khóa nguyên tử) và **Return URL** (chỉ đọc hiển thị).
   * **[VỊ TRÍ CHÈN HÌNH 3.5.4]:** `![Hình 3.5.4 - Sequence Diagram Chức năng 4](L04_Checkout_VNPay_Sequence.png)`
5. **3.5.5. Chức năng 5 – Xử lý Đơn hàng (`L05_Sequence_HPOS_Invoice_Email_Corrected_BW.png`):** `StoreAdmin` / `Checkout` $\rightarrow$ `WC_Order (HPOS)` $\rightarrow$ `StockManager` $\rightarrow$ `Order_Email` $\rightarrow$ `QR_Encoder` $\rightarrow$ `SMTP Server` $\rightarrow$ `Customer`.
   * **[VỊ TRÍ CHÈN HÌNH 3.5.5]:** `![Hình 3.5.5 - Sequence Diagram Chức năng 5](L05_Sequence_HPOS_Invoice_Email_Corrected_BW.png)`
6. **3.5.6. Chức năng 6 – Hoàn tiền Store Credit (`L07_Sequence_Instant_Store_Credit_Refund.png`):** `Customer` $\rightarrow$ `OrderDetailUI` $\rightarrow$ `StoreAdmin` $\rightarrow$ `InstantRefundService` $\rightarrow$ `WC_Order (HPOS)` $\rightarrow$ `WC_Coupon` $\rightarrow$ `Order_Email (SMTP)`. Thể hiện đầy đủ 3 bước + các khung `alt` cho `EF-01` (quá 7 ngày), `AF-01` (Admin từ chối) và `EF-02` (mã vận đơn sai định dạng).
   * **[VỊ TRÍ CHÈN HÌNH 3.5.6]:** `![Hình 3.5.6 - Sequence Diagram Chức năng 6](L07_Sequence_Instant_Store_Credit_Refund.png)`

---

### 3.6. Biểu đồ trạng thái (State Machine Diagram)

1. **3.6.1. Chức năng 1 – Đối tượng Phiên Chẩn đoán & Đề xuất Routine (`QuizRoutineSession`):** `[*]` $\rightarrow$ `Initialized` $\rightarrow$ `Answering (Q1..Q6)` $\rightarrow$ `ValidatingPayload` $\rightarrow$ `ScoringProfile` $\rightarrow$ `MatchingProducts` $\rightarrow$ (`RoutineCompleted` | `FallbackApplied` $\rightarrow$ `RoutineCompleted` | `Rejected / ServiceUnavailable`).
   * **[VỊ TRÍ CHÈN HÌNH 3.6.1]:** `![Hình 3.6.1 - State Machine Diagram QuizRoutineSession](L01_State_Quiz_Session.png)`
2. **3.6.2. Chức năng 2 – Đối tượng Bộ lọc Danh mục (`CatalogFilterState`):** `[*]` $\rightarrow$ `DefaultCatalog` $\rightarrow$ `FilteringAjax` $\rightarrow$ (`FilteredActive [count > 0]` | `EmptyResult [count == 0]`) $\leftrightarrow$ `DefaultCatalog [resetAllFilters]`.
   * **[VỊ TRÍ CHÈN HÌNH 3.6.2]:** `![Hình 3.6.2 - State Machine Diagram CatalogFilterState](L02_State_Catalog_Filter.png)`
3. **3.6.3. Chức năng 3 – Đối tượng Phiên Giỏ hàng (`CartSession`):** `[*]` $\rightarrow$ `EmptyCart` $\leftrightarrow$ `ActiveCart` (gồm 2 vùng trực giao: Trạng thái chiết khấu `StandardCart [<3 steps]` $\leftrightarrow$ `BundleDiscountApplied [>=3 steps]` và Trạng thái cảnh báo `NoConflict` $\leftrightarrow$ `ConflictWarningActive [Acid & Retinoid]`) $\rightarrow$ `ConvertedToOrder` $\rightarrow$ `[*]`.
   * **[VỊ TRÍ CHÈN HÌNH 3.6.3]:** `![Hình 3.6.3 - State Machine Diagram CartSession](L03_State_Cart_Session.png)`
4. **3.6.4. Chức năng 4 – Đối tượng Giao dịch Thanh toán (`PaymentTransaction`):** `[*]` $\rightarrow$ `Initiated` $\rightarrow$ (`COD_Confirmed` $\rightarrow$ `Paid` | `AwaitingBankTransfer [VietQR]` $\rightarrow$ `Paid` / `Cancelled` | `RedirectedToVNPay` $\rightarrow$ `VerifyingSignature` $\rightarrow$ `Paid [valid & 00/00]` / `PaymentFailed [retryable]` / `Cancelled [code 24]`).
   * **[VỊ TRÍ CHÈN HÌNH 3.6.4]:** `![Hình 3.6.4 - State Machine Diagram PaymentTransaction](L04_State_Payment_Transaction.png)`
5. **3.6.5. Chức năng 5 – Đối tượng Đơn hàng HPOS (`HposOrder`):** `[*]` $\rightarrow$ `Pending payment` $\rightarrow$ (`On-hold [VietQR]` $\rightarrow$ `Processing` | `Processing [COD/VNPay]` *entry / reduce_stock & send_invoice_qr*) $\rightarrow$ `Completed` (hoặc `Cancelled` / `Failed` với `[if stock reduced] / restore_stock`).
   * **[VỊ TRÍ CHÈN HÌNH 3.6.5]:** `![Hình 3.6.5 - State Machine Diagram HposOrder](L05_State_Machine_HposOrder_Corrected_BW.png)`
6. **3.6.6. Chức năng 6 – Đối tượng Hoàn tiền Store Credit (`InstantRefundLifecycle`):** `[*]` $\rightarrow$ `EligibleForReturn [Completed & <= 7 days]` (hoặc `ReturnWindowExpired [> 7 days]`) $\rightarrow$ `ReturnRequested [wc-return-requested]` $\rightarrow$ (`ReturnApproved [wc-return-approved]` | `ReturnRejected / Completed`) $\rightarrow$ `InstantRefunded [wc-refunded]` (*entry / issue WC_Coupon 100% & send HTML email*) $\rightarrow$ `StoreCreditRedeemed [usage_count == 1]` $\rightarrow$ `[*]`.
   * **[VỊ TRÍ CHÈN HÌNH 3.6.6]:** `![Hình 3.6.6 - State Machine Diagram InstantRefundLifecycle](L07_State_Instant_Refund.png)`

---

## 4. THIẾT KẾ HỆ THỐNG (SYSTEM DESIGN)
*(Phụ trách: Lê Nguyễn Quốc An)*

### 4.1. Kiến trúc hệ thống (System Architecture)

#### 4.1.1. So sánh 6 Mô hình Kiến trúc TMĐT & Lý do lựa chọn của KLEER
Để lựa chọn mô hình kiến trúc tối ưu cho quy mô B2C chuyên biệt ngành hàng chăm sóc da (~513 SKU, triển khai gọn bằng Docker Compose nhưng vẫn mở rộng linh hoạt từng tính năng), nhóm tiến hành so sánh 6 mô hình kiến trúc chuẩn trong hệ thống TMĐT:

| Kiến trúc | Mô tả (Description) | Ví dụ trong TMĐT | Đánh giá mức độ phù hợp với KLEER |
| :--- | :--- | :--- | :--- |
| **Monolithic** | Tất cả chức năng gói trong một ứng dụng duy nhất, gắn chặt giao diện và dữ liệu. | Website TMĐT nhỏ (PHP thuần, WordPress mặc định) | Quá chật hẹp khi cần tách riêng logic Skin Quiz, Payment và Mailer; khó kiểm thử đơn vị (Unit Test). |
| **Layered Architecture** | Phân tầng logic theo trách nhiệm: Presentation – Routing – Controller – Service – Repository – Data. | Shopee Web App (Frontend + Service Layer + DB) | **Áp dụng bên trong `kleer-plugin`** giúp cách ly nghiệp vụ khỏi WordPress hooks và chạy được 280+ CLI unit test không cần DB. |
| **Tiered Architecture (3-Tier)** | Tách tầng theo triển khai vật lý (Web Proxy / Application Server / Data & Cache Tier). | Hệ thống đặt hàng web + API server + DB | **Áp dụng ở tầng hạ tầng Docker Compose** (`nginx` $\rightarrow$ `php:8.2-fpm` $\rightarrow$ `mariadb:10.11` + `redis`). |
| **Microservices** | Mỗi dịch vụ độc lập hoàn toàn về runtime và cơ sở dữ liệu, giao tiếp qua API/Message Bus. | Shopify, Amazon, Tiki | Chi phí vận hành, đồng bộ giao dịch phân tán (Saga/2PC) vượt quá quy mô B2C giai đoạn đầu. |
| **Microkernel (Plugin-based)** | Lõi hệ thống tối giản, mở rộng toàn bộ tính năng nghiệp vụ qua các Plugin cắm rời độc lập. | Odoo E-commerce, Magento, WooCommerce | **Áp dụng ở tầng ứng dụng:** Nhân WordPress/WooCommerce + 3 plugin độc lập (`kleer-plugin`, `kleer-payments`, `kleer-mailer`) + 1 custom theme (`kleer-theme`). |
| **Cloud-based / SaaS** | Ứng dụng đa người thuê (Multi-tenant) triển khai hoàn toàn trên nền tảng đám mây. | Shopify Cloud, Salesforce Commerce Cloud | Định hướng mở rộng giai đoạn sau (nhiều cửa hàng mỹ phẩm cùng dùng chung nền tảng). |

*Bảng 4.1. So sánh 6 mô hình kiến trúc TMĐT và định hướng kết hợp của KLEER.*

**Kết luận lựa chọn:** KLEER kết hợp **3-Tier Deployment Architecture** (ở tầng vật lý Docker) + **Microkernel (Plugin-based) & Layered OOP Architecture** (ở tầng mã nguồn), đạt được đồng thời: tốc độ phát triển cao, bảo trì độc lập từng phân hệ, hiệu năng tốt nhờ HPOS + Redis và dễ dàng mở rộng lên Cloud/Microservices về sau.

#### 4.1.2. Kiến trúc Triển khai Vật lý 3 Tầng (3-Tier Docker Architecture)
* **File sơ đồ:** `L09_System_Architecture_3Tier.drawio` (và `.png`)
* **Tầng 1 – Presentation & Web Proxy Tier (`kleer-nginx` – Nginx 1.25 Alpine):** Reverse Proxy tiếp nhận HTTP/HTTPS, phục vụ trực tiếp tài nguyên tĩnh (`.webp`, CSS, JS, WOFF2 font `Be Vietnam Pro`) và chuyển tiếp request động qua FastCGI tới PHP-FPM; hỗ trợ cấu hình HTTPS TLS 1.2/1.3 + Let's Encrypt Certbot trong `deploy/nginx.https.conf.template`.
* **Tầng 2 – Application & Business Logic Tier (`kleer-php` – PHP 8.2-FPM + `kleer-cron`):** Vận hành nhân WordPress 6.x & WooCommerce 8.x cùng 4 module tự phát triển 100%:
  * `kleer-theme`: Giao diện thuần PHP Templates + CSS BEM + Vanilla JS ES6 (SPA Skin Quiz, Liquid Glass Cart Drawer, Checkout địa giới hành chính VN 2025, 3 trang chính sách Footer – không dùng Page Builder).
  * `kleer-plugin`: Tầng nghiệp vụ PSR-4 (`Kleer\`): `QuizEngineService`, `CatalogFilterService`, `CartComboService`, `ShippingZoneService`, `HposService`, `InstantRefundService`, `ContactService`, REST API `kleer/v1`.
  * `kleer-payments`: Plugin thanh toán độc lập (`VNPay_Gateway` HMAC-SHA512 + IPN lock, `QR_Payload` VietQR EMVCo/NAPAS 247, COD/BACS).
  * `kleer-mailer`: Plugin email giao dịch độc lập (`SMTP_Config`, `Order_Email` HTML Invoice QR & Store Credit Email, `QR_Encoder` thuần PHP), kết nối `kleer-mailpit` (SMTP test local) hoặc Gmail/SendGrid.
* **Tầng 3 – Data & Caching Tier (`kleer-mariadb` – MariaDB 10.11 & `kleer-redis` – Redis 7 Alpine):**
  * **MariaDB 10.11 (InnoDB):** Lưu trữ 513 SKU, Taxonomy và đơn hàng trên bảng phẳng **WooCommerce HPOS** (`wp_wc_orders*`).
  * **Redis 7 (`maxmemory 256mb`, `allkeys-lru`):** Kích hoạt trọn vẹn External Object Cache cho WordPress thông qua drop-in `wp-content/object-cache.php` (đủ bộ hàm thủ tục `wp_cache_init()` / `wp_cache_*()`, xác thực `wp_using_ext_object_cache() === true`) và bộ đệm chuyên biệt `KleerCache` cho Quiz/Catalog.
* **[VỊ TRÍ CHÈN HÌNH 4.1.1]:** `![Hình 4.1.1 - Sơ đồ Kiến trúc Vật lý 3-Tier trên Docker Compose](L09_System_Architecture_3Tier.png)`

#### 4.1.3. Kiến trúc Phân lớp Phần mềm trong `kleer-plugin` (Layered OOP Architecture)
* **File sơ đồ:** `L09_Layered_Plugin_Architecture.drawio` (và `.png`)
* **Dòng phụ thuộc một chiều:** `HTTP/AJAX Request -> Endpoints -> Controllers -> Services -> Contracts (Interfaces) <- Repositories -> Models / Database`

| Tầng kiến trúc (Layer) | Thư mục mã nguồn | Trách nhiệm cốt lõi (Responsibility) |
| :--- | :--- | :--- |
| **1. Presentation Layer** | `wp-content/themes/kleer-theme/` | Hiển thị giao diện HTML5/CSS BEM, SPA Skin Quiz (`quiz.js`), Catalog/PDP, Liquid Glass Drawer (`routine-cart.js`), Checkout địa giới VN 2025 (`checkout-ux.js`). |
| **2. Routing / Endpoint Layer** | `kleer-plugin/src/Endpoints/` | Đăng ký REST API namespace `kleer/v1` (`HealthEndpoints`, `SkinQuizEndpoints`), kiểm tra `permission_callback` & chính sách CORS (`CorsService`). |
| **3. Controller Layer** | `kleer-plugin/src/Controllers/` | Tiếp nhận `WP_REST_Request`, kiểm tra JSON Schema (`ValidatesJsonPayload` / `JsonSchema`), điều phối Service và trả `WP_REST_Response`. |
| **4. Service / Domain Layer** | `kleer-plugin/src/Services/` | Tập trung toàn bộ quy tắc kinh doanh: `QuizEngineService`, `CatalogFilterService`, `CartComboService`, `ShippingZoneService`, `HposService`, `InstantRefundService`, `ContactService`. |
| **5. Repository / Data Access Layer** | `kleer-plugin/src/Repositories/` | Hiện thực hóa `Contracts` (`QuizProductRepositoryInterface`), truy vấn sản phẩm/Taxonomy/HPOS kết hợp bộ nhớ đệm `KleerCache` và `CacheInvalidation`. |

* **[VỊ TRÍ CHÈN HÌNH 4.1.2]:** `![Hình 4.1.2 - Sơ đồ Kiến trúc Phân lớp OOP của KLEER Plugin](L09_Layered_Plugin_Architecture.png)`

---

### 4.2. Thiết kế cơ sở dữ liệu (Database Design)

Thiết kế CSDL của KLEER được tổ chức thành **2 tầng liên kết chặt chẽ**: (1) **ERD Luận lý chuẩn hóa 3NF** gồm 8 thực thể cốt lõi và (2) **Ánh xạ vật lý sang WooCommerce HPOS & WordPress Schema** trong MariaDB 10.11.

#### 4.2.1. Tầng 1: Mô hình ERD Luận lý Chuẩn hóa 3NF (Logical 3NF Schema)
* **File sơ đồ:** `L09_Database_ERD_3NF_and_HPOS.drawio` (và `.png`)
* **Giải trình tính chuẩn hóa (Normalization):**
  * **1NF:** Mọi thuộc tính trong 8 bảng đều là giá trị nguyên tố; thuộc tính đa trị (*Loại da, Vấn đề da, Hoạt chất INCI*) tách hoàn toàn sang bảng liên kết `Product_Taxonomies`.
  * **2NF:** Mọi thuộc tính không khóa trong bảng khóa ghép (`Product_Taxonomies`, `Order_Items`) phụ thuộc hàm đầy đủ vào toàn bộ khóa chính.
  * **3NF:** Không có phụ thuộc bắc cầu giữa các thuộc tính không khóa; khách hàng (`Users`), từ điển da liễu (`Taxonomy_Terms`), giao dịch thanh toán (`Payment_Transactions`) và mã hoàn tiền (`Store_Credits`) được tách độc lập. *(Lưu ý: Phiên làm việc Skin Quiz được thiết kế stateless trên phía máy chủ nhằm tối ưu tốc độ phản hồi và quyền riêng tư dữ liệu sinh học da).*

##### Đặc tả 8 Bảng Quan hệ Luận lý Cốt lõi của KLEER:

**1. Bảng `Users` (Khách hàng & Quản trị viên)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `user_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã định danh duy nhất của người dùng |
| `email` | `VARCHAR(100)` | UNIQUE, NOT NULL | Email đăng nhập & nhận hóa đơn / Store Credit |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Mật khẩu đã băm bảo mật |
| `full_name` | `VARCHAR(150)` | NOT NULL | Họ và tên người dùng |
| `phone` | `VARCHAR(20)` | NULL | Số điện thoại giao hàng |
| `role` | `ENUM('customer','admin')` | NOT NULL | Vai trò phân quyền RBAC |
| `created_at` | `DATETIME` | NOT NULL | Thời điểm tạo tài khoản |

**2. Bảng `Products` (Sản phẩm Chăm sóc Da – 513 SKU thực tế)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `product_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã định danh sản phẩm |
| `sku` | `VARCHAR(50)` | UNIQUE, NOT NULL | Mã SKU chuẩn hóa (`KLR-{hash8}`) |
| `product_name` | `VARCHAR(255)` | NOT NULL | Tên thương mại sản phẩm |
| `regular_price` | `DECIMAL(12,2)` | NOT NULL | Giá bán niêm yết (VNĐ) |
| `stock_quantity` | `INT` | NOT NULL, DEFAULT 0 | Số lượng tồn kho thực tế |
| `stock_status` | `ENUM('instock','outofstock')` | NOT NULL | Trạng thái còn/hết hàng |
| `full_inci_list` | `TEXT` | NULL | Bảng thành phần INCI đầy đủ |
| `is_strong_active` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Cờ hoạt chất mạnh (`_kleer_strong_active`) |
| `is_gentle_fallback` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Cờ sản phẩm lành tính dự phòng (`_kleer_gentle_fallback`) |

**3. Bảng `Taxonomy_Terms` (Từ điển Thuộc tính Da liễu & Hoạt chất)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `term_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã định danh giá trị thuộc tính |
| `taxonomy_group` | `VARCHAR(50)` | NOT NULL | Nhóm (`pa_skin_type`, `pa_skin_concern`, `pa_routine_step`, `pa_active_ingredient`, `pa_brand`) |
| `term_slug` | `VARCHAR(100)` | NOT NULL | Mã chuẩn hóa (`oily`, `sensitive`, `acne`, `cleanser`, `serum`, `retinol`, `bha`...) |
| `term_name` | `VARCHAR(150)` | NOT NULL | Tên hiển thị tiếng Việt |

**4. Bảng `Product_Taxonomies` (Bảng liên kết N–N Sản phẩm & Thuộc tính)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `product_id` | `BIGINT UNSIGNED` | **PK, FK1** (`Products.product_id`) | Mã sản phẩm |
| `term_id` | `BIGINT UNSIGNED` | **PK, FK2** (`Taxonomy_Terms.term_id`) | Mã thuộc tính da liễu / bước Routine / hoạt chất |

**5. Bảng `Orders` (Đơn hàng – Cấu trúc phẳng HPOS)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `order_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã đơn hàng |
| `customer_id` | `BIGINT UNSIGNED` | **FK** (`Users.user_id`), NULL | Mã tài khoản khách hàng (NULL nếu Guest Checkout) |
| `billing_email` | `VARCHAR(100)` | NOT NULL | Email nhận hóa đơn QR & Store Credit |
| `shipping_address` | `VARCHAR(500)` | NOT NULL | Địa chỉ giao hàng đầy đủ (Số nhà, Phường/Xã, Tỉnh/Thành) |
| `order_status` | `VARCHAR(40)` | NOT NULL | `pending`, `on-hold`, `processing`, `completed`, `cancelled`, `return-requested`, `return-approved`, `refunded` |
| `subtotal_amount` | `DECIMAL(12,2)` | NOT NULL | Tổng tiền hàng trước giảm giá |
| `bundle_discount_amount` | `DECIMAL(12,2)` | NOT NULL, DEFAULT 0 | Số tiền giảm **15% Combo Routine** ($\ge 3$ bước) |
| `shipping_fee` | `DECIMAL(12,2)` | NOT NULL, DEFAULT 0 | Phí vận chuyển theo vùng (`20.000₫` / `35.000₫` / `0₫`) |
| `total_amount` | `DECIMAL(12,2)` | NOT NULL | Tổng thanh toán cuối cùng |
| `return_reason` | `VARCHAR(255)` | NULL | Lý do đổi trả (`_kleer_return_reason`) |
| `return_tracking_code` | `VARCHAR(100)` | NULL | Mã vận đơn trả hàng (`_kleer_return_tracking_code`) |
| `created_at` | `DATETIME` | NOT NULL | Thời điểm tạo đơn |

**6. Bảng `Order_Items` (Chi tiết dòng sản phẩm trong Đơn hàng)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `order_item_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã dòng chi tiết đơn |
| `order_id` | `BIGINT UNSIGNED` | **FK1** (`Orders.order_id`) | Mã đơn hàng |
| `product_id` | `BIGINT UNSIGNED` | **FK2** (`Products.product_id`) | Mã sản phẩm |
| `quantity` | `INT UNSIGNED` | NOT NULL | Số lượng |
| `unit_price` | `DECIMAL(12,2)` | NOT NULL | Đơn giá tại thời điểm đặt |
| `line_total` | `DECIMAL(12,2)` | NOT NULL | Thành tiền dòng sản phẩm |

**7. Bảng `Payment_Transactions` (Giao dịch Thanh toán COD / VietQR / VNPay)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `transaction_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã giao dịch nội bộ |
| `order_id` | `BIGINT UNSIGNED` | **FK** (`Orders.order_id`) | Mã đơn hàng liên kết |
| `payment_method` | `ENUM('cod','vietqr','vnpay')` | NOT NULL | Phương thức thanh toán |
| `gateway_txn_ref` | `VARCHAR(100)` | NULL | Mã tham chiếu VNPay (`vnp_TransactionNo` / `vnp_TxnRef`) |
| `amount` | `DECIMAL(12,2)` | NOT NULL | Số tiền giao dịch |
| `signature_verified` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Cờ xác thực chữ ký `HMAC-SHA512` |
| `payment_status` | `ENUM('pending','paid','failed')` | NOT NULL | Trạng thái thanh toán |
| `paid_at` | `DATETIME` | NULL | Thời điểm xác nhận thanh toán |

**8. Bảng `Store_Credits` (Mã Hoàn tiền nhanh Store Credit – L07)**
| Tên trường (Field) | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :---: | :--- |
| `credit_id` | `BIGINT UNSIGNED` | **PK**, Auto Increment | Mã bản ghi Store Credit |
| `coupon_code` | `VARCHAR(64)` | UNIQUE, NOT NULL | Mã `KLR-CREDIT-{ORDER_ID}-{HASH}` |
| `source_order_id` | `BIGINT UNSIGNED` | **FK** (`Orders.order_id`), UNIQUE | Đơn hàng gốc phát sinh hoàn tiền |
| `customer_email` | `VARCHAR(100)` | NOT NULL | Email được phép sử dụng mã |
| `credit_amount` | `DECIMAL(12,2)` | NOT NULL | Mệnh giá hoàn tiền (= 100% tổng đơn gốc) |
| `is_redeemed` | `TINYINT(1)` | NOT NULL, DEFAULT 0 | Trạng thái đã sử dụng (`0` / `1`) |
| `issued_at` | `DATETIME` | NOT NULL | Thời điểm phát hành tức thì |

#### 4.2.2. Tầng 2: Bảng Ánh xạ Vật lý sang WooCommerce HPOS & WordPress Schema

| Bảng Luận lý 3NF | Bảng Vật lý trong MariaDB (WooCommerce HPOS / WP) | Cơ chế lưu trữ & Lợi ích hiệu năng |
| :--- | :--- | :--- |
| `Users` | `wp_users`, `wp_usermeta` | Lưu thông tin định danh, mật khẩu băm và phân quyền RBAC. |
| `Products` | `wp_posts` (`product`), `wp_wc_product_meta_lookup` | Bảng phẳng `wp_wc_product_meta_lookup` đánh chỉ mục trực tiếp `sku`, `min_price`, `stock_status`, `stock_quantity` cho toàn bộ 513 SKU. |
| `Taxonomy_Terms` & `Product_Taxonomies` | `wp_terms`, `wp_term_taxonomy`, `wp_term_relationships` | Hệ 3 bảng chuẩn hóa lưu 4 trục thuộc tính da liễu, có composite index `(object_id, term_taxonomy_id)`. |
| `Orders` & `Payment_Transactions` | **`wp_wc_orders`**, **`wp_wc_order_addresses`**, **`wp_wc_order_operational_data`**, **`wp_wc_orders_meta`** | **Kiến trúc HPOS:** Cách ly hoàn toàn đơn hàng khỏi `wp_posts`/`wp_postmeta`; lưu phẳng `status`, `total_amount`, `billing_email`, `payment_method`, `transaction_id` và toàn bộ metadata đổi trả `_kleer_return_*`. |
| `Order_Items` & Shipping | `wp_woocommerce_order_items`, `wp_wc_order_product_lookup`, `wp_woocommerce_shipping_zones*` | Lưu dòng sản phẩm, dòng chiết khấu âm `-15%` (`order_item_type='fee'`) và 2 vùng vận chuyển nội địa. |
| `Store_Credits` | `wp_posts` (`shop_coupon`), `wp_postmeta` | Lưu `WC_Coupon` với `discount_type='fixed_cart'`, `email_restrictions`, `usage_limit=1`, tương thích 100% Checkout. |

* **[VỊ TRÍ CHÈN HÌNH 4.2]:** `![Hình 4.2 - Sơ đồ ERD Luận lý 3NF và Ánh xạ Bảng phẳng WooCommerce HPOS](L09_Database_ERD_3NF_and_HPOS.png)`

---

### 4.3. Thiết kế giao diện, trải nghiệm người dùng (UI/UX Design)
*(Phụ trách tổng hợp: Lê Nguyễn Quốc An – Phối hợp cùng Lâm Trúc Uyên & Huỳnh Ngọc Nhã Uyên)*

#### 4.3.1. Hệ thống Quy chuẩn Thiết kế (Design System & Tokens)
* **Phong cách chủ đạo:** *Minimalist Clinical & Earthy Tone* — tối giản khoa học, ưu tiên độ dễ đọc khi khách hàng xem bảng thành phần INCI dài.
* **Bảng màu (Color Palette):**
  * Nền chính (*Background Primary*): Trắng kem ấm (`#FAF8F5`) giảm mỏi mắt.
  * Màu nhấn thương hiệu (*Brand Primary*): Xanh rêu đậm thảo mộc (`#2C4A3E`) tạo cảm giác chuẩn da liễu.
  * Màu cảnh báo xung đột hoạt chất (*Warning Banner*): Vàng hổ phách (`#FFF3CD`, viền `#D97706`) — cảnh báo rõ ràng nhưng thân thiện, không gây hoang mang.
* **Typography & Responsive:** Font không chân tiếng Việt tự host **`Be Vietnam Pro`** (WOFF2), chuẩn **Mobile-First Responsive** trên 2 kích thước chuẩn **Desktop ($1440\text{px}$)** và **Mobile ($375\text{px}$)**.

#### 4.3.2. Logic Điều hướng & Luồng Trải nghiệm Người dùng (Sitemap & User Navigation Flow)
```mermaid
flowchart LR
    Home["Trang chủ (/)"] --> Quiz["Skin Quiz SPA (/quiz/)"]
    Home --> Shop["Danh mục 513 SKU (/shop/)"]
    Home --> Legal["Chính sách Giao hàng / Bảo mật / Điều khoản"]
    Quiz -->|"1-Click Add Routine (-15%)"| Drawer["Ngăn kéo Giỏ hàng Liquid Glass"]
    Shop -->|"Lọc 4 trục Taxonomy"| PDP["Chi tiết SP & Bảng INCI (PDP)"]
    PDP -->|"Thêm vào giỏ"| Drawer
    Drawer --> Cart["Trang Giỏ hàng (/cart/) + Cảnh báo xung đột"]
    Cart --> Checkout["Thanh toán tinh gọn 6 trường (/checkout/)"]
    Checkout -->|"COD / VietQR / VNPay"| ThankYou["Xác nhận đơn (/order-received/) + Email QR"]
    ThankYou -->|"<= 7 ngày (Bước 1)"| ReturnReq["Yêu cầu Trả hàng"]
    ReturnReq -->|"Bước 2: Admin duyệt HPOS"| Admin["Admin Dashboard (wc-orders + Meta Box)"]
    Admin -->|"Bước 3: Nhập vận đơn trả"| Credit["Nhận ngay Store Credit 100% + Email HTML"]
    Credit -->|"Dán mã mua đơn mới"| Shop
```

#### 4.3.3. Danh mục 8 Màn hình Giao diện Cốt lõi (6 Màn hình Khách hàng + 2 Màn hình Admin Dashboard)
1. **Màn hình 1 – Trang chủ (`/`):** Hero Banner dẫn thẳng vào *Skin Quiz*, quy trình 3 bước chọn Routine và kệ sản phẩm lọc nhanh AJAX. *Ý tưởng UX:* Dẫn hướng trực diện vào giá trị cốt lõi Guided Selling ngay màn hình đầu tiên.
2. **Màn hình 2 – SPA Skin Quiz & Kết quả Routine (`/quiz/`):** Thanh tiến trình `1/6 -> 6/6`, thẻ câu hỏi dễ chạm trên mobile và màn hình kết quả hồ sơ da kèm nút **"Thêm trọn bộ vào giỏ hàng (Giảm 15%)"**.
3. **Màn hình 3 – Trang Danh mục (`/shop/`) & Bộ lọc Đa tiêu chí:** Lưới ảnh sản phẩm vuông $1:1$ (`.webp`) kèm bộ lọc 4 trục Taxonomy, tìm kiếm, sắp xếp và phân trang rõ ràng.
4. **Màn hình 4 – Trang Chi tiết Sản phẩm (PDP):** Hiển thị Badge loại da & bước Routine, hộp **Bảng thành phần INCI**, cảnh báo hoạt chất mạnh và khu vực gợi ý sản phẩm cùng chu trình không xung đột.
5. **Màn hình 5 – Ngăn kéo Liquid Glass & Trang Giỏ hàng (`/cart/`):** Thanh tiến trình 3 bước, banner trạng thái ưu đãi **Combo Routine -15%**, ô nhập mã giảm giá (`min-width: 220px`) và **Thẻ cảnh báo xung đột hoạt chất**.
6. **Màn hình 6 – Trang Thanh toán (`/checkout/`), VietQR & Panel Đổi trả 3 bước:** Form tinh gọn 6 trường, bộ chọn địa chỉ hành chính VN 2 cấp 2025, phí vận chuyển tự động, 3 cổng thanh toán tiếng Việt đầy đủ dấu và Box **Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit** trên trang chi tiết đơn hàng.
7. **Màn hình 7 – Admin Dashboard Đơn hàng HPOS (`wc-orders`) & Meta Box Duyệt Đổi trả:** Danh sách đơn hàng HPOS tốc độ cao, trang chi tiết đơn hàng đầy đủ địa chỉ Phường/Xã – Tỉnh/Thành, Order Notes tự động và Meta Box **`KLEER – Đổi trả & Hoàn tiền nhanh Store Credit`** với nút **"Duyệt trả hàng" / "Từ chối"**.
8. **Màn hình 8 – Admin Quản trị Sản phẩm 4 trục Taxonomy & Các trang Chính sách Footer (`/chinh-sach-giao-hang/`, `/chinh-sach-bao-mat/`, `/dieu-khoan/`):** Quản lý 513 SKU theo thuộc tính da liễu và hệ thống trang pháp lý minh bạch, chuẩn cấu trúc sidebar + mục lục dính.

* **[VỊ TRÍ CHÈN CÁC HÌNH UI/UX 4.3 TRÊN GOOGLE DOCS]:** *(Chèn 8 màn hình Desktop/Mobile & Admin Dashboard từ thư mục `4. THIẾT KẾ HỆ THỐNG/Danh mục 6 Màn hình Giao diện Cốt lõi/`).*

---

## 5. DEMO & BÁO CÁO KẾT QUẢ THỰC NGHIỆM (DEMO & REPORTING)
*(Phụ trách: Nguyễn Tấn Phát)*

### 5.1. Chuẩn hóa Kho Dữ liệu Thực tế (513 SKU từ Hasaki & INCIDecoder)
Thay vì dùng dữ liệu giả lập, nhóm xây dựng pipeline thu thập và chuẩn hóa **513 sản phẩm chăm sóc da chính hãng** (`data/woocommerce_500_skus.csv` + 513 ảnh `.webp` tại `data/images/products/`):
* **Định danh SKU tất định:** `KLR-{hash8}` (SHA-1 theo `thương_hiệu|tên_sản_phẩm|dung_tích`), bảo đảm không trùng lặp khi cập nhật.
* **Độ phủ 100% 6 bước Routine (`513/513 SKU`):** Tẩy trang (`makeup_remover`: **88**), Sữa rửa mặt (`cleanser`: **85**), Toner (`toner`: **86**), Tinh chất (`serum`: **88**), Dưỡng ẩm (`moisturizer`: **81**), Chống nắng (`sunscreen`: **85**).
* **Kiểm tra toàn vẹn dữ liệu (`data_integrity_test.py`):** **513/513 SKU PASS, 0 lỗi** giá bán hay thiếu ảnh `.webp`.

### 5.2. Kịch bản Demo End-to-End 7 Luồng (6 Chức năng Cốt lõi + RPA `L10`)
Hệ thống chạy thực tế trên **Docker Compose** (7 containers: `kleer-nginx`, `kleer-php`, `kleer-mariadb`, `kleer-redis`, `kleer-cron`, `kleer-mailpit`, `kleer-phpmyadmin`) tại `http://localhost:8082` và hộp thư SMTP test Mailpit tại `http://localhost:8025`:

1. **Kịch bản 1 – Tư vấn Skin Quiz v4 & Đề xuất Routine (`L01`):** Khách trả lời 6 câu hỏi (da dầu nhạy cảm, mụn, 4 bước) $\rightarrow$ API `/wp-json/kleer/v1/skin-quiz` phản hồi $< 150\text{ ms}$, tự loại `_kleer_strong_active = 1` và trả về phác đồ 4 bước lành tính.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.1]:** *(Chèn ảnh màn hình câu hỏi Quiz & kết quả Routine v4).*
2. **Kịch bản 2 – Duyệt Catalog 513 SKU, Bộ lọc đa tiêu chí & PDP INCI (`L02`):** Lọc kết hợp *Loại da + Bước Routine + Hoạt chất*, xem trang chi tiết sản phẩm đầy đủ bảng thành phần INCI và gợi ý cùng Routine không xung đột.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.2]:** *(Chèn ảnh `/shop/` đang lọc và trang PDP).*
3. **Kịch bản 3 – 1-Click Add Routine, Tự động Giảm 15% & Cảnh báo Xung đột (`L03`):** Thêm trọn bộ $\ge 3$ bước vào giỏ $\rightarrow$ tự động hiện dòng chiết khấu **`Giảm 15% Combo Routine Unisex`**; thêm đồng thời sản phẩm chứa *AHA/BHA* và *Retinol* $\rightarrow$ hiện Banner cảnh báo da liễu màu hổ phách.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.3]:** *(Chèn ảnh ngăn kéo Liquid Glass / trang `/cart/` có dòng giảm 15% và Banner cảnh báo).*
4. **Kịch bản 4 – Đặt hàng Checkout 6 trường, Tính phí Ship & Thanh toán COD / VietQR / VNPay (`L04`, `L06`):** Thử nghiệm thực tế đơn **`#1194`** và **`#1196`** (`[Mini] Sữa Rửa Mặt CeraVe 30ml` `25.000₫` + Phí ship toàn quốc `35.000₫` = **`60.000₫`**), chọn địa giới 2 cấp `Thành phố Hồ Chí Minh` $\rightarrow$ `Phường Bến Thành`, đặt hàng thành công qua COD/VietQR; đối với VNPay Sandbox kiểm tra tạo URL ký `HMAC-SHA512` và xử lý IPN.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.4]:** *(Chèn ảnh trang `/checkout/`, trang `order-received` đơn `#1196`, mã VietQR động và cổng VNPay).*
5. **Kịch bản 5 – Duyệt đơn hàng trên WooCommerce HPOS & Email Hóa đơn HTML QR (`L05`):** Mở hộp thư Mailpit (`http://localhost:8025`) thấy ngay email **`[KLEER Store] Xác nhận đơn hàng #1196`** đầy đủ sản phẩm, địa chỉ Tỉnh/Thành và **mã QR tra cứu**; đăng nhập Admin vào `wc-orders` thấy đơn `#1194`, duyệt chuyển từ `Processing` $\rightarrow$ **`Completed`** thành công.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.5]:** *(Chèn ảnh màn hình Admin HPOS duyệt đơn `#1194` và ảnh Email hóa đơn HTML QR trên Mailpit).*
6. **Kịch bản 6 – Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit 3 bước (`L07`):** Chạy thực tế End-to-End trên đơn **`#1194`**:
   * *Bước 1:* Khách chọn lý do *"Sản phẩm bị hư hại / rò rỉ khi vận chuyển"* trên trang đơn hàng $\rightarrow$ chuyển sang `Yêu cầu trả hàng` (`wc-return-requested`).
   * *Bước 2:* Admin vào Meta Box `#kleer_instant_refund_box` trên HPOS bấm **`Duyệt trả hàng`** $\rightarrow$ chuyển sang `Chờ gửi trả hàng` (`wc-return-approved`).
   * *Bước 3:* Khách chọn `SPX Express`, nhập mã vận đơn `SPXVN20261213` $\rightarrow$ đơn tự động chuyển `Refunded`, màn hình hiện ngay mã Store Credit **`KLR-CREDIT-1194-44ED8ABA`** trị giá **`60.000 ₫`** (100% đơn) và Mailpit nhận ngay email HTML **`[KLEER Store] Hoàn tiền nhanh 100% – Mã Store Credit cho đơn hàng #1194`**.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.6]:** *(Chèn chuỗi 3 ảnh: Bước 2 Admin duyệt Meta Box, Bước 3 Card mã `KLR-CREDIT-1194-44ED8ABA`, và Email HTML Store Credit trên Mailpit).*
7. **Kịch bản 7 – Tự động hóa Quản trị RPA & API Automation (`L10` – Điểm sáng tạo Nâng cao):**
   * Nhóm triển khai song song 2 giải pháp tự động hóa cho 3 nghiệp vụ quản trị lặp lại (*Hoàn tất đơn hàng*, *Xóa sản phẩm mẫu*, *Cập nhật số lượng tồn kho*):
     1. **RPA Giao diện bằng Selenium WebDriver** (`tools/automation/kleer_selenium_automation.py`): Tự động đăng nhập WP-Admin, điều hướng màn hình quản trị và thực thi 3 tác vụ không cần thao tác tay.
     2. **API Automation bằng WooCommerce REST API v3 + Postman/Newman** (`tools/automation/postman_collection_L10-G5-02.json`, xác thực **OAuth 1.0a HMAC-SHA256**): Chạy tuần tự **11 requests** (Setup $\rightarrow$ `PUT /orders/{id}` $\rightarrow$ `DELETE /products/{id}` $\rightarrow$ `PUT /products/{id}` tồn kho = 88 $\rightarrow$ Cleanup) đạt **40/40 assertions PASS** qua Newman CLI.
   * **[HÌNH CHỤP MÀN HÌNH DEMO 5.2.7]:** *(Chèn ảnh kết quả Postman Runner / Newman 11/11 requests, 40/40 assertions PASS và log chạy Selenium RPA).*

### 5.3. Tổng hợp Kết quả Kiểm thử Hệ thống (Testing Summary – Trung thực & Cập nhật mới nhất)

| Hạng mục / Bộ kiểm thử | Phạm vi & Số lượng Test | Kết quả thực tế ghi nhận | Trạng thái |
| :--- | :---: | :--- | :---: |
| **1. Kiến trúc Plugin, CORS, JSON Schema & Skin Quiz v4** (`run_tests.php`) | **259 Unit & Integration Tests** | Kiểm tra PSR-4, CORS whitelist, JSON Schema v4, ma trận Q1–Q6, lọc hoạt chất mạnh & Safe Fallback. | **259/259 PASS** |
| **2. Toàn vẹn Kho Dữ liệu 513 SKU & Ảnh WebP** (`data_integrity_test.py`) | **513 SKU × 513 Ảnh** | 100% đủ SKU, giá hợp lệ, ảnh `.webp` đọc được, **513/513 SKU** đủ `pa_routine_step`. | **513/513 PASS** |
| **3. Redis External Object Cache & `php.ini`** (`verify_cache.php`, `verify_php_ini.php`) | **13 Redis Checks + Live WP Check** | `wp_using_ext_object_cache() = true` (`KleerObjectCache`), `curl_exec` hoạt động, hit/miss/flush chuẩn trên `kleer-redis`. | **100% PASS** |
| **4. Đổi trả & Hoàn tiền nhanh Store Credit 3 bước** (`run_instant_refund_tests.php`, `run_credit_tests.php`) | **21 CLI Tests + Live E2E (`#1194`)** | Đạt cả 8/8 test 3 bước (`TC-IR-01`–`TC-IR-07`), 13/13 test tương thích ngược, và PASS trọn vẹn 4/4 bước trên trình duyệt + Mailpit. | **100% PASS** |
| **5. Đặt hàng E2E, Vận chuyển, HPOS, Mailer & Trang Pháp lý** (Live Browser + HTTP) | **Đơn `#1194`, `#1196` + 3 Trang Footer** | Đặt COD, tính ship `35.000₫`, duyệt đơn HPOS `Processing -> Completed`, gửi Email HTML QR qua Mailpit và 3 trang Footer trả HTTP `200`. | **100% PASS** |
| **6. Tự động hóa Quản trị RPA / REST API v3** (`L10-G5-02` Newman) | **11 Requests / 40 Assertions** | Thực thi đầy đủ 3 nghiệp vụ Admin qua OAuth 1.0a HMAC-SHA256, dọn sạch dữ liệu test sau khi chạy. | **40/40 PASS** |
| **7. Các điểm giới hạn ghi nhận minh bạch** (`L03` UAT & `L04` VNPay Sandbox) | **UAT L03 & QA L04** | Code VNPay HMAC-SHA512 + IPN lock đã qua unit test chữ ký (`test-vnpay-signature.php`), nhưng test trực tiếp trên Sandbox VNPay phụ thuộc tài khoản `TmnCode/HashSecret` kích hoạt ở môi trường ngoài (`code=72`); quy tắc cảnh báo xung đột hiện phủ cặp chính *AHA/BHA + Retinoids* (mở rộng thêm *Vitamin C + Retinol* ở giai đoạn sau). | **Đã ghi nhận & có phương án** |

---

## 6. KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN (CONCLUSION & FUTURE WORK)
*(Phụ trách: Nguyễn Tấn Phát)*

### 6.1. Kết quả đạt được & Điểm Sáng tạo Nổi bật
Đồ án **KLEER** đã hoàn thành trọn vẹn từ phân tích yêu cầu, mô hình hóa UML 2.5, thiết kế kiến trúc/CSDL/UI-UX cho tới triển khai nguyên mẫu chạy thật trên Docker Compose, nổi bật với **4 yếu tố sáng tạo cốt lõi**:
1. **Hệ thống Gợi ý Cá nhân hóa (Skin Quiz v4 Recommendation + Safe Fallback):** Giải quyết bài toán chọn mỹ phẩm theo sinh lý da và tự động bảo vệ da nhạy cảm bằng cờ `_kleer_strong_active`.
2. **Cảnh báo Xung đột Hoạt chất INCI tự động trên Giỏ hàng:** Ngăn ngừa rủi ro kích ứng khi phối sai *AHA/BHA + Retinoids*, kết hợp **Dynamic Bundle -15%** ($\ge 3$ bước) giúp tăng AOV và chống Showrooming.
3. **Đổi trả 7 ngày & Hoàn tiền nhanh Store Credit 3 bước chuẩn Shopee trên HPOS:** Cân bằng giữa trải nghiệm hoàn tiền tức thì cho khách và kiểm soát rủi ro gian lận cho cửa hàng.
4. **Tự động hóa Quản trị bằng RPA (`L10`):** Kết hợp **Selenium WebDriver** và **WooCommerce REST API v3 (Postman/Newman – 40 assertions)** giúp tự động hóa hoàn tất đơn hàng, quản lý sản phẩm và đồng bộ tồn kho.

### 6.2. Bảng đối chiếu & So sánh KLEER với các mô hình TMĐT hiện có

| Tiêu chí so sánh | Sàn TMĐT Tổng hợp (Shopee / Lazada) | Chuỗi Bán lẻ Mỹ phẩm (Hasaki.vn) | Nền tảng D2C Quốc tế (Curology.com) | Hệ thống TMĐT Chuyên biệt **KLEER** |
| :--- | :--- | :--- | :--- | :--- |
| **1. Định hướng mua sắm** | *Catalog-First:* Khách tự tìm từng món giữa hàng triệu sản phẩm. | *Catalog & Brand-First:* Phân loại tốt nhưng khách vẫn tự ghép bước dưỡng. | *Consultation-First (Đơn thương hiệu):* Chỉ bán 1 lọ kem pha chế riêng hãng. | **Guided Multi-Brand Routine:** Skin Quiz 60 giây trả trọn bộ 2–6 bước từ 513 SKU chính hãng đa thương hiệu. |
| **2. Kiểm soát an toàn hoạt chất** | Không có cảnh báo khi mua chung hoạt chất kỵ nhau. | Chỉ mô tả rời rạc tại từng trang sản phẩm. | Chuyên viên duyệt đơn thủ công cho công thức nội bộ. | **Tự động trên Giỏ hàng:** Quét `pa_active_ingredient` (chuẩn INCIDecoder) cảnh báo tức thì *AHA/BHA + Retinoids*. |
| **3. Bán gói & Chống Showrooming** | Mua lẻ nhiều shop tốn nhiều phí vận chuyển. | Khuyến mãi rời từng sản phẩm/hãng. | Mô hình Subscription box cố định. | **Dynamic Routine Bundling:** Giảm tự động **15%** khi đủ $\ge 3$ bước bất kỳ + 1-Click Add + Freeship $\ge 500.000₫$. |
| **4. Đổi trả & Hoàn tiền** | Hoàn tiền ngay vào ví ShopeePay khi đơn vị vận chuyển lấy hàng. | Đổi trả 30 ngày kiểm tra tại kho/cửa hàng. | Chỉ áp dụng tại thị trường Mỹ. | **Hoàn tiền nhanh Store Credit 3 bước:** Admin duyệt trên HPOS + cấp ngay mã **100%** khi nhập vận đơn trả hàng. |
| **5. Tự động hóa vận hành** | Hệ sinh thái riêng lớn. | ERP nội bộ riêng. | Quy trình phòng lab tự động. | **RPA kép (`L10`):** Selenium + WooCommerce REST API v3 (OAuth 1.0a, 40 assertions) dễ tích hợp ERP/CRM. |

### 6.3. Đề xuất hướng phát triển mở rộng (Future Work)
1. **Hoàn tiền Nhánh 2 (Standard Bank / VNPay Refund API):** Bổ sung lựa chọn hoàn tiền về tài khoản ngân hàng sau kiểm kho vật lý (`Warehouse QC Passed`) cho khách không có nhu cầu nhận Store Credit.
2. **Tích hợp Webhook Hãng Vận chuyển Thời gian thực (GHN / GHTK):** Tự động xác thực trạng thái *"Shipper đã lấy kiện hàng trả"* thay vì khách nhập mã vận đơn thủ công, và tự động cập nhật trạng thái giao hàng.
3. **Ứng dụng AI Thị giác Máy tính & AI Skincare Chatbot:** Kết hợp nhận diện vùng mụn/lỗ chân lông qua ảnh camera (mở rộng Skin Quiz) và trợ lý Chatbot AI tra cứu bảng thành phần INCI trực tiếp trên trang chủ.
4. **Mở rộng Rule Xung đột & Nhắc lịch Tái đặt hàng (Smart Replenishment):** Bổ sung cặp xung đột *Vitamin C nồng độ cao + Retinol/AHA*, tích hợp CRM/ERP Webhook (Aduu) và tự động gửi email nhắc mua lại sau 45–60 ngày theo dung tích sản phẩm.

---

## 7. TÀI LIỆU THAM KHẢO (REFERENCES)

[1] Kenneth C. Laudon, Carol Guercio Traver, *E-Commerce: Business, Technology, Society*, Pearson Education.  
[2] Object Management Group (OMG), *OMG Unified Modeling Language (OMG UML) Specification, Version 2.5.1*, truy cập tại: https://www.omg.org/spec/UML/  
[3] Curology Inc., *Personalized Skincare Consultation & Skin Quiz System*, truy cập tại: https://curology.com/  
[4] INCIDecoder, *Decode Ingredient Lists – Cosmetic Ingredients Science Database*, truy cập tại: https://incidecoder.com/  
[5] Hasaki Beauty & Clinic, *Hệ thống Danh mục Sản phẩm & Chính sách Đổi trả – Hoàn tiền*, truy cập tại: https://hasaki.vn/ và https://hotro.hasaki.vn/doi-tra-hoan-tien.html  
[6] Shopee Việt Nam, *Trung tâm Trợ giúp Shopee – Quy trình Trả hàng & Hoàn tiền ngay*, truy cập tại: https://help.shopee.vn/  
[7] WooCommerce Developer Documentation, *High-Performance Order Storage (HPOS) & WooCommerce REST API v3*, truy cập tại: https://developer.woocommerce.com/docs/hpos/ và https://woocommerce.github.io/woocommerce-rest-api-docs/  
[8] VNPay Developer Portal, *Tài liệu Kỹ thuật Tích hợp Cổng Thanh toán VNPay (HMAC-SHA512)*, truy cập tại: https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html  
[9] VietQR (NAPAS), *Tiêu chuẩn Kỹ thuật Mã QR Thanh toán Chuyển khoản Ngân hàng VietQR EMVCo*, truy cập tại: https://vietqr.net/  
[10] Selenium Project & Postman Learning Center, *WebDriver Automation & Newman CLI Collection Runner Documentation*, truy cập tại: https://www.selenium.dev/documentation/ và https://learning.postman.com/  

---

## PHỤ LỤC (APPENDIX)

### Phụ lục A: Danh mục REST API, AJAX & Action Endpoints của Hệ thống KLEER

| Phương thức & Endpoint / Action | Module xử lý | Mô tả chức năng |
| :--- | :--- | :--- |
| `GET /wp-json/kleer/v1/health` | `Kleer\Controllers\HealthController` | Kiểm tra trạng thái Plugin, kết nối DB, HPOS và Redis Cache. |
| `POST /wp-json/kleer/v1/skin-quiz` *(alias `/recommend`)* | `Kleer\Controllers\SkinQuizController` | Nhận payload Skin Quiz (`v1` / `v4`), validate JSON Schema và trả về Routine cá nhân hóa. |
| `POST /wp-admin/admin-ajax.php?action=kleer_filter_products` | `Kleer\Services\CatalogFilterService` | Lọc sản phẩm AJAX theo Taxonomy & khoảng giá có đệm Redis (300s). |
| `POST /wp-admin/admin-ajax.php?action=kleer_add_routine_to_cart` | `Kleer\Services\CartComboService` | Thêm đồng loạt trọn bộ Routine vào giỏ hàng (1-Click Add) kèm xác thực Nonce. |
| `POST /wp-admin/admin-ajax.php?action=kleer_cart_mutate` | `Kleer\Services\CartComboService` | Thao tác thêm/cập nhật số lượng/đọc trạng thái cho ngăn kéo Liquid Glass. |
| `GET/POST /?wc-api=kleer_vnpay_ipn` & `kleer_vnpay_return` | `Kleer_Payments\VNPay_Gateway` | Tiếp nhận IPN Callback (cập nhật đơn có khóa nguyên tử) & Return URL từ VNPay Sandbox. |
| `POST /wp-admin/admin-post.php?action=kleer_return_request` | `Kleer\Services\InstantRefundService` | Bước 1: Khách gửi yêu cầu đổi trả (đơn `completed` $\le 7$ ngày) $\rightarrow$ `wc-return-requested`. |
| `POST /wp-admin/admin-post.php?action=kleer_return_admin_decision` | `Kleer\Services\InstantRefundService` | Bước 2: Admin duyệt/từ chối trên HPOS Meta Box $\rightarrow$ `wc-return-approved` / `completed`. |
| `POST /wp-admin/admin-post.php?action=kleer_return_tracking` | `Kleer\Services\InstantRefundService` | Bước 3: Khách nhập mã vận đơn trả $\rightarrow$ `refunded` + phát hành Store Credit 100% + gửi Email. |
| `POST/PUT/DELETE /index.php?rest_route=/wc/v3/{orders,products}` | WooCommerce REST API v3 (`L10` RPA) | Tự động hóa 3 nghiệp vụ Admin qua Postman/Newman (OAuth 1.0a HMAC-SHA256, 40 assertions). |

### Phụ lục B: Danh sách Kiểm tra Bàn giao File Thiết kế (Submission Checklist)

| Thành viên phụ trách | Chương / Chức năng | Danh sách file thiết kế (`.drawio` + `.png`) | Trạng thái trên Drive |
| :--- | :--- | :--- | :---: |
| **Nguyễn Tấn Phát** | Mục 3.2 – Use Case Tổng thể | `L00_Overall_UseCase_Diagram.drawio` / `.png` | ⏳ Cần xuất `.png` & up lên Folder 3 |
| **Bùi Hiếu Nhân** | Chức năng 1 – Tư vấn Routine (`L01`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ✅ Đủ `.drawio` + `.png` *(cần đóng góp ý Feedback)* |
| **Lâm Trúc Uyên** | Chức năng 2 – Danh mục Sản phẩm (`L02`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ⚠️ Đủ file nhưng cần xuất lại `.png` **Light Mode** |
| **Huỳnh Ngọc Nhã Uyên** | Chức năng 3 – Giỏ hàng Thông minh (`L03`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ✅ Đủ `.drawio` + `.png` *(cần đóng góp ý Feedback)* |
| **Trần Ngọc Minh Tuyền** | Chức năng 4 – Thanh toán Trực tuyến (`L04`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ✅ Đủ `.drawio` + `.png` *(đồng bộ tên lớp)* |
| **Nguyễn Minh Trí** | Chức năng 5 – Xử lý Đơn hàng (`L05`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ✅ Đủ file `_Corrected_BW` *(chuẩn hóa tên `L05_*`)* |
| **Nguyễn Ngọc Thảo Uyên** | Chức năng 6 – Hoàn tiền Store Credit (`L07`) | 5 sơ đồ (`Activity`, `UseCase`, `Class`, `Sequence`, `State`) | ✅ Đủ `.drawio` + `.png` *(chỉnh layout Sequence/Class)* |
| **Lê Nguyễn Quốc An** | Chương 4 – Kiến trúc, ERD & UI/UX | `L09_System_Architecture_3Tier`, `L09_Layered_Plugin_Architecture`, `L09_Database_ERD_3NF_and_HPOS`, **8 màn hình UI/UX** | ⚠️ Cần xuất `.png` 3 sơ đồ & bổ sung ảnh thư mục UI/UX |

### Phụ lục C: Nhật ký Làm việc Nhóm (Team Work Log)

| Giai đoạn / Thời gian | Công việc chính thực hiện | Thành viên tham gia | Minh chứng bàn giao (Git / Drive) |
| :--- | :--- | :--- | :--- |
| **Tuần 1–2 (10/2026)** | Khởi tạo dự án KLEER, thiết lập môi trường Docker Compose (Nginx, PHP 8.2, MariaDB 10.11, Redis), kiến trúc PSR-4 `kleer-plugin`, thu thập & chuẩn hóa 513 SKU Hasaki/INCIDecoder. | Toàn nhóm (Đầu mối: Phát, Quốc An, Trí, Nhân) | `docker-compose.yml`, `Dockerfile.php`, `data/woocommerce_500_skus.csv`, `docs/KLEER_ECOMMERCE_SPECIFICATION.md` |
| **Tuần 3–4 (01/11 – 08/11/2026)** | Hoàn thiện thuật toán Skin Quiz v4 (`L01`), xây dựng giao diện `kleer-theme` (Homepage, Catalog/PDP `L02`), viết kiểm thử tự động Catalog (`L02-G7-01`) & CI/CD Docker/Trivy/TruffleHog. | Nhân, Trúc Uyên, Nhã Uyên, Thảo Uyên, Quốc An, Phát | PR `#10`–`#12`, `QuizEngineService.php`, `archive-product.php`, `tests/L02-catalog-product/` |
| **Tuần 5 (09/11 – 14/11/2026)** | Triển khai Giỏ hàng Combo 15% + Cảnh báo xung đột (`L03`), tối ưu Checkout 6 trường + địa giới VN 2025, hoàn thiện bộ Postman/Newman RPA (`L10-G5-02`: 40/40 assertions), viết đặc tả `IMPL_INSTANT_REFUND_SERVICE.md` & khung Báo cáo. | Nhã Uyên, Trúc Uyên, Minh Tuyền, Thảo Uyên, Phát | PR `#13`–`#14`, `CartComboService.php`, `cart-checkout-ux.php`, `tools/automation/postman_collection_L10-G5-02.json` |
| **Tuần 6 (15/11 – 29/11/2026)** | Vẽ trọn bộ 30 sơ đồ UML Chương 3 (6 chức năng × 5 sơ đồ) & 3 sơ đồ Chương 4 trên Draw.io; review chéo 6 file `Feedback`; kiểm thử thanh toán `L04`, tối ưu Fast Docker & trang Chính sách giao hàng. | Toàn bộ 8 thành viên | Drive Folder 3 & Folder 4, PR `#15`, `docs/flows/L04-checkout-payment/test-report.md` |
| **Tuần 7 (01/12 – 13/12/2026)** | Chuẩn hóa 100% `routine_step` cho 513/513 SKU; nâng cấp hoàn chỉnh **L07 Hoàn tiền nhanh Store Credit 3 bước** + tích hợp `kleer-mailer`; vá Redis `object-cache.php`, `HposService`, `ShippingZoneService`, 3 trang Footer (HTTP 200), nối Mailpit SMTP; kiểm thử E2E thành công trọn chuỗi đặt hàng (`#1194`, `#1196`) $\rightarrow$ duyệt đơn HPOS $\rightarrow$ hoàn tiền 3 bước (`KLR-CREDIT-1194-44ED8ABA`) & chuẩn hóa Báo cáo theo đúng Rubric/Template. | Phát, Quốc An & Toàn nhóm rà soát cuối kỳ | `InstantRefundService.php`, `object-cache.php`, `ShippingZoneService.php`, `run_instant_refund_tests.php` (8/8 PASS), `docs/BAN_NHAP_EC312_BAO_CAO_DO_AN_KLEER.md` |
