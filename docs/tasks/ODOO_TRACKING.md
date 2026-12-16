# Theo dõi Odoo KLEER và ghi nhận cải thiện Aduu

## Phạm vi

- Ngày bắt đầu: 12/12/2026 (Asia/Saigon).
- Database: https://edu-uit-crm-aurafarming.odoo.com/odoo
- Thành viên: AN (trưởng nhóm), Hiếu, Mây, Phát. AN và Phát có quyền truy cập KLEER.
- Mục đích: lưu tiến độ đã kiểm tra trên Odoo, việc tiếp theo và ghi nhận có thể tham khảo khi cải thiện Aduu.
- Cách làm: AN tự thao tác; trợ lý đọc màn hình và hướng dẫn. Phần cá nhân C1–C8 do mỗi thành viên tự thực hiện bằng user của mình.
- Không lưu mật khẩu, API key, token hoặc URL webhook trong file này.

## Phân công đã thống nhất

| Người | Công việc chính |
| --- | --- |
| AN | A1–A4, điều phối A9; B1, B3, B10; nghiệm thu và duyệt hồ sơ nộp. |
| Hiếu | A7; B5, B9: automation, Postman, n8n, Telegram và kiểm thử. |
| Phát | A8, A6a; B6, B7: tích hợp KLEER–Odoo, model Studio và script đổi trả. |
| Mây | A5, A6b–c; B2, B4, B8; tổng hợp video và bộ file B11–B12. |
| Cả 4 | Tự làm đủ C1–C8, viết và trình bày phần được giao, xử lý dữ liệu của mình cho A9. |

## Nhật ký xác minh

| Ngày | Hạng mục | Kết quả quan sát | Trạng thái |
| --- | --- | --- | --- |
| 12/12/2026 | Đăng nhập | AN tự đăng nhập được. Trang Home hiển thị các app Contacts, CRM, Sales, Dashboards, Invoicing, Employees, Calendar, Apps, Settings. Chưa xác minh các app không xuất hiện trong danh sách. | Đã xác minh |
| 12/12/2026 | Tên tài khoản | Mở lại My Preferences sau khi AN báo đã lưu: tên hiển thị Lê Nguyễn Quốc An. | Đã xác minh |
| 12/12/2026 | Email trường | Quan sát trực tiếp hồ sơ: email thuộc miền gm.uit.edu.vn. Không chép địa chỉ đầy đủ vào nhật ký. | Đã xác minh |
| 12/12/2026 | Avatar | Ảnh đại diện đã có, quan sát bằng ảnh chụp màn hình. | Đã xác minh |
| 12/12/2026 | Chữ ký email | Email Signature hiển thị Lê Nguyễn Quốc An sau khi mở lại hồ sơ. | Đã xác minh |
| 12/12/2026 | Múi giờ | Tab Calendar trong My Preferences hiển thị Asia/Saigon. Asia/Saigon là tên múi giờ tương đương Asia/Ho_Chi_Minh; AN xác nhận danh sách chỉ có Saigon. | Đã xác minh |
| 12/12/2026 | Ngôn ngữ | Hồ sơ AN đang dùng English (US). Đề nhóm cần ít nhất một user dùng Tiếng Việt; chưa kiểm tra các user khác. | Chưa xác minh toàn nhóm |

Tên, avatar và chữ ký hoàn tất không đồng nghĩa hoàn tất C1: còn dữ liệu công ty/người liên hệ và các tiêu chí khác của C1.

## Việc tiếp theo của AN

1. Múi giờ Asia/Saigon đã được xác minh; giữ nguyên.
2. Kiểm tra ngôn ngữ Tiếng Việt của ít nhất một user nhóm.
3. Rà cấu hình công ty, user, phòng ban, sales team, pipeline và sản phẩm cho A1–A2/A4; không coi trạng thái trên bảng phân công là bằng chứng database đã đạt.
4. Kiểm tra tên database với GV: URL hiện bắt đầu bằng edu-uit-crm-, trong khi đề nhóm yêu cầu bắt đầu bằng uit-crm-. Chưa tự đổi hoặc tạo lại database.
5. Tiếp tục C1–C8 bằng user AN khi dữ liệu nền sẵn sàng.

## Ghi nhận để cải thiện Aduu

Các mục dưới đây là giả thuyết cải tiến rút ra từ việc dùng Odoo, chưa phải lỗi đã xác minh trên Aduu và chưa phải yêu cầu triển khai được duyệt.

| Quan sát trên Odoo | Hướng tham khảo cho Aduu | Cách kiểm chứng khi rà Aduu |
| --- | --- | --- |
| Múi giờ nằm trong tab Calendar của My Preferences, tách khỏi ngôn ngữ và chữ ký. | Làm rõ vị trí cấu hình múi giờ, ngôn ngữ và chữ ký trong hồ sơ người dùng. | Kiểm tra người mới có tự tìm và lưu được ba thiết lập này hay không. |
| Odoo hiển thị Asia/Saigon trong khi tài liệu môn học ghi Asia/Ho_Chi_Minh. | Hiển thị tên múi giờ dễ hiểu kèm UTC offset; xử lý tên tương đương khi đối chiếu cấu hình. | Kiểm tra dữ liệu múi giờ thực tế và cách hiển thị/đối chiếu trên Aduu trước khi quyết định đổi. |
| Khi mở hồ sơ, trạng thái giao diện có lúc xuất hiện dữ liệu cũ thoáng qua rồi cập nhật tên và chữ ký đã lưu. | Thể hiện trạng thái đang tải rõ ràng và tránh hiển thị dữ liệu hồ sơ cũ trong lúc chờ đọc lại. | Kiểm thử mở lại hồ sơ sau khi lưu và khi mạng chậm trên Aduu. |
| AN cần hướng dẫn từng bước và xác nhận sau khi lưu để biết việc nào đã xong. | Hỗ trợ xác nhận lưu rõ ràng và chỉ ra những thông tin hồ sơ còn thiếu. | Quan sát thông báo sau lưu và khả năng đọc lại giá trị đã lưu trên Aduu. |

## Quy ước cập nhật

- Cập nhật file này sau các lượt kiểm tra Odoo tiếp theo trong chat này.
- Tách rõ: AN báo đã làm, trợ lý quan sát đã xác minh, và nội dung chưa kiểm tra.
- Ghi thay đổi thực tế, kết quả kiểm tra và việc tiếp theo. Không tự chấm đạt toàn mục từ một phần thao tác.
- Ghi nhận Aduu phải có nguồn quan sát; chưa kiểm tra trên Aduu thì giữ là đề xuất.


## Kiểm tra A1 tiếp theo

- 12/12/2026: Công ty KLEER có logo, địa chỉ và tiền tệ VND; AN sửa thành phố thành Thành phố Hồ Chí Minh, giao diện đã hiển thị giá trị sau lưu. Công ty có timezone Asia/Ho_Chi_Minh.
- Danh sách Departments hiện có Chăm sóc khách hàng (1), hai mục Marketing (mỗi mục 1) và Administration (0). Cần xác minh hai mục Marketing và phòng Kinh doanh; chưa kết luận A1c đạt. Danh sách Employees hiển thị 3 nhân viên, chưa xác minh đầy đủ bốn thành viên.


- Kiểm tra hai phòng Marketing: một phòng có Ksor H' Mây (Marketing Specialist), phòng còn lại có Mệ Gu Mi (Sales Specialist). Hai phòng là bản ghi riêng; chưa xác định danh tính người thứ hai và chưa thay đổi phân công.


- AN xác nhận Mệ Gu Mi là Phát và yêu cầu gộp phòng. Đã chuyển Phát vào phòng Marketing của Mây; danh sách hiển thị 2 nhân viên. Phòng Marketing trùng còn 0 nhân viên đã được lưu trữ (Archive), có thể khôi phục. Chưa xác minh hoàn tất A1c vì còn cần kiểm tra phòng ban thứ ba có nhân viên.


## Nhật ký trải nghiệm ERP — tham khảo cho Aduu

Mục tiêu: ghi lại trải nghiệm sử dụng thực tế theo hành trình, cách thông tin nối giữa các màn hình và đề xuất giữ, cải thiện hoặc bỏ khi thiết kế Aduu. Đây là nhận xét về Odoo và ý tưởng cần đối chiếu; chưa khẳng định Aduu đang có hay thiếu chức năng nào.

| Màn hình / luồng | Thông tin và thao tác quan sát được | Giữ cho Aduu | Cải thiện / tránh | Tình trạng kiểm chứng |
| --- | --- | --- | --- | --- |
| Trang chính → ứng dụng | Trang chính hiển thị CRM, Sales, Contacts, Employees, Invoicing, Calendar và Dashboards; chọn ứng dụng để vào phân hệ. | Lối vào phân hệ rõ ràng, tên theo nghiệp vụ. | Không chỉ dựa vào danh sách ứng dụng: bổ sung đường dẫn theo công việc đang làm và liên kết về hồ sơ liên quan. | Đã quan sát danh sách; chưa kiểm tra điều hướng liên phân hệ. |
| Hồ sơ cá nhân → Calendar | My Preferences chứa tên, email, avatar, chữ ký; múi giờ ở tab Calendar. Lưu rồi mở lại để kiểm tra. | Cho người dùng tự quản lý hồ sơ, chữ ký, múi giờ; lưu được và đọc lại. | Làm vị trí thiết lập dễ tìm, hiển thị tên múi giờ quen thuộc và trạng thái lưu rõ ràng. | Đã quan sát và mở lại; chưa kiểm tra Aduu. |
| Settings → Companies → hồ sơ công ty | Settings hiển thị tóm tắt công ty; Update Info mở hồ sơ có logo, tên, địa chỉ, tiền tệ và múi giờ. | Từ cấu hình chung đi thẳng đến hồ sơ công ty; giữ thông tin nhận diện tập trung. | Kiểm tra lỗi nhập địa chỉ, phân biệt dòng địa chỉ và thành phố; tránh lặp hoặc sai chính tả hiển thị. | Đã xem hồ sơ và xác minh giá trị sau lưu; chưa kiểm tra cơ chế validate. |
| Employees → Departments → nhân viên → Work | Danh sách phòng hiện số nhân viên và người quản lý. Chọn số nhân viên mở danh sách đã lọc; hồ sơ Work cho chọn Department. | Liên kết phòng ban với danh sách nhân viên, người quản lý và hồ sơ nhân viên; điều hướng hai chiều dễ hiểu. | Cảnh báo tên phòng trùng và làm rõ phòng quản lý so với phòng thực tế của nhân viên; tên giống nhau khó chọn đúng bản ghi. | Đã quan sát luồng, chuyển một nhân viên và kiểm tra số lượng; chưa đánh giá Aduu. |
| Hồ sơ nhân viên → thay đổi và lưu trữ | Hồ sơ có lịch sử chatter. Phòng trùng sau khi chuyển nhân viên có thể Archive; danh sách mặc định không còn hiện. | Lưu lịch sử thay đổi quan trọng và cho phép khôi phục bản ghi lưu trữ. | Trước khi lưu trữ, cho thấy nhân viên và các liên kết còn phụ thuộc; không dựa riêng vào số nhân viên để kết luận không còn dữ liệu liên quan. | Đã quan sát lịch sử và thao tác Archive; chưa kiểm tra toàn bộ liên kết khác. |

### Theo dõi sự liên tục thông tin trong các lượt tiếp theo

Khi thực hiện CRM, Sales, Helpdesk và báo cáo, ghi theo mẫu: điểm bắt đầu → dữ liệu nhập → chứng từ hoặc màn hình tiếp theo → dữ liệu được chuyển → thao tác phải nhập lại → kiểm tra lưu, trạng thái, phân quyền và lịch sử → quyết định giữ/cải thiện/bỏ cho Aduu. Chỉ ghi luồng đã thực sự quan sát; ghi rõ trường hợp chưa kiểm thử.

### Trạng thái A1 lúc kiểm tra mới nhất

Danh sách hiển thị Marketing 2 nhân viên, Chăm sóc khách hàng 1, KINH DOANH có Phát ở vị trí quản lý nhưng số Employees là 0, Administration 0. Trường quản lý và số nhân viên là hai thông tin khác nhau; hiện mới thấy hai phòng có nhân viên, chưa kết luận A1c đạt. AN báo đã xong nhưng cần kiểm tra lại chỉ tiêu này.

- Kiểm tra Department: KINH DOANH xuất hiện trong danh sách chọn trên hồ sơ Phát. Phòng có Parent Department là Administration và Manager là Phát; hồ sơ nhân viên của Phát vẫn thuộc Marketing. Đặt Manager không tự gắn Department. Chưa kiểm thử lưu chuyển sang KINH DOANH do AN đã yêu cầu giữ Phát và Mây cùng Marketing; cần chốt người thuộc KINH DOANH.
- Trải nghiệm ERP: cần phân biệt người quản lý phòng và nhân viên thuộc phòng; khi chọn manager ngoài phòng, gợi ý giải thích số nhân viên không đổi và hướng dẫn gắn phòng, tránh ngầm chuyển nhân sự.


- AN đồng ý thuộc Kinh doanh. Đã tạo hồ sơ nhân viên Lê Nguyễn Quốc An, liên kết user AN và chọn Administration / KINH DOANH. Kiểm tra sau lưu: Kinh doanh 1, Marketing 2, Chăm sóc khách hàng 1; đủ số phòng có nhân viên theo A1c. Phát vẫn là quản lý phòng Kinh doanh nhưng hồ sơ nhân viên thuộc Marketing.


- Rà A2: có sales team Sales (leader AN, thành viên AN và Phát, alias info) và Marketing (leader Mây, 2 thành viên, alias marketing). Chưa xác minh Invoicing Target và toàn bộ quyền/ngôn ngữ. Pipeline đang hiển thị 6 stage, gồm 2 tên mới Tư vấn giải pháp và Đàm phán; cần kiểm tra đầy đủ stages ở cấu hình trước khi kết luận tiêu chí 3 tên mới.
- Trải nghiệm ERP: màn hình Sales Team phân biệt leader, members, alias; cần giúp người dùng thấy rõ chỉ tiêu và điều hướng cấu hình ngay từ danh sách. Pipeline hiển thị trạng thái, giá trị và hoạt động trên một bảng; cần phân biệt bản ghi thật và dữ liệu mẫu trước khi đưa vào báo cáo.


## Cập nhật kiểm tra A1–A2

- Đã kiểm tra danh sách 6 stage ban đầu: chỉ có 2 tên mới. Đã tạo stage “Đã gửi báo giá” và kéo về sau bước tư vấn/Proposition. Stage không đánh dấu Won, áp dụng chung các team. Cần kiểm tra quy trình cuối cùng cùng nhóm để tránh trùng nghĩa với Proposition.
- Có 5 tag CRM; có 5 lý do thất bại tiếng Việt ngoài 3 lý do tiếng Anh có sẵn. Chưa kiểm tra lịch sử tạo từng lý do nhưng các tên tiếng Việt phù hợp yêu cầu case.
- Phát có quyền Sales User: All Documents; Mây có User: Own Documents Only. AN có Sales Administrator. User Mây, Phát và một user khác hiển thị Tiếng Việt. Có 4 user nội bộ; chưa xác minh giảng viên được mời hay chưa và chưa xác minh timezone/avatar của tất cả thành viên.
- Sales Settings: Discounts đã bật. CRM team Sales và Marketing đã bật Leads; chưa kiểm tra mọi cài đặt còn lại của CRM.
- Chưa thấy Invoicing Target trên form hoặc thẻ của hai sales team; chưa kết luận có hay không, cần kiểm tra tính khả dụng và cấu hình theo phiên bản Odoo. Chưa kiểm tra template tài liệu.
- Ghi nhận Aduu: form tạo stage tự đặt vị trí gần đầu, cần chủ động kéo đúng thứ tự; trải nghiệm nên cho chọn vị trí ngay lúc tạo và chỉ ra tác động đến quy trình đang dùng. Màn hình Sales Team cho thấy leader, alias và members nhưng không thấy chỉ tiêu; cần đặt mục tiêu gần dữ liệu nhóm để dễ kiểm tra. Đây là đề xuất, chưa kiểm chứng trong Aduu.

## Rà soát ngày 12/12/2026: A1–A2 và báo cáo

- A1a: tên KLEER, logo, đường, thành phố, VND đã thấy trên công ty. A1b: bốn user hiển thị avatar; timezone lần lượt Asia/Ho_Chi_Minh hoặc Asia/Saigon và ít nhất 3 user tiếng Việt. A1c: ba phòng có nhân viên. A1d: Phát có All Documents; Mây có Own Documents. A1e: Document Layout dùng màu xanh #2c5c34, logo KLEER. Đã sửa địa chỉ tùy chỉnh trên mẫu in, cần mở lại để xác minh lưu.
- A2: có hai team với leader, ít nhất 2 members và alias; 7 stage với 3 tên mới; 5 tag; 5 lý do tiếng Việt ngoài các lý do mặc định. Chưa nhìn thấy hoặc xác minh Invoicing Target > 0 của cả hai team, vì vậy chưa đánh dấu hoàn tất A2a. Cần xác minh thứ tự stage sau kéo và nội dung A1–A2 tại thời điểm chấm.
- Đã cài Helpdesk và Studio từ danh mục Apps; trang Apps sau cài không còn nút Install cho hai ứng dụng. CRM, Sales, Contacts, Calendar, Employees, Invoicing, Dashboards đã xuất hiện.
- Báo cáo Google Docs ban đầu là template trống không theo mẫu B1–B10 quy định; đã thêm bản thảo B1–B10 dựa trên brief và kế hoạch, đánh dấu các kết quả chưa triển khai là đang chờ, không khẳng định minh chứng đã có. Chưa hoàn thành định dạng heading/mục lục, sơ đồ BPMN, bảng dữ liệu, kết quả test và minh chứng; chưa phù hợp làm bản nộp cuối.
- Điều kiện ngoài A1–A2: chưa thấy user giảng viên trong bốn user nội bộ; chưa có email GV, không tự mời. Tên database hiện bắt đầu edu-uit-crm- thay vì uit-crm- theo đề, cần nhóm hỏi GV.

## Cập nhật chỉ tiêu nhóm bán hàng ngày 12/12/2026

- Studio trên biểu mẫu Sales Team: danh sách Existing Fields không hiển thị trường Invoicing Target; đã thêm trường số `Chỉ tiêu doanh thu hóa đơn/tháng (VND)` vào biểu mẫu dùng chung. Hai nhóm Sales và Marketing đã nhập 50.000.000 đồng/tháng; đây là chỉ tiêu kế hoạch giả định, có thể điều chỉnh theo quyết định nhóm. Đã chuyển qua lại giữa hai hồ sơ để kiểm tra giá trị hiển thị.
- Trường Studio lưu chỉ tiêu thủ công; không tự tính hóa đơn thực tế hoặc tỷ lệ hoàn thành. Theo phản hồi của giảng viên, sử dụng chức năng tương đương khi phiên bản không có chức năng gốc; việc chấm tương đương do giảng viên xác nhận.
- Trải nghiệm Aduu: giữ thông tin chỉ tiêu cạnh trưởng nhóm và alias; cải thiện bằng trường tiền tệ rõ kỳ áp dụng, so sánh tự động với doanh thu hóa đơn thực tế và hiển thị tiến độ, thay vì chỉ lưu một con số không gắn kỳ.
- Google Docs đã được biên tập lại theo văn phong báo cáo, có phần A1–A2 và mô tả rõ những nội dung B còn đề xuất/chưa kiểm thử. Cần hoàn thiện minh chứng, mục lục và các kết quả thực tế trước khi nộp.
