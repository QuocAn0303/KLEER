<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="kleer-main" class="container shipping-policy" tabindex="-1">
    <nav class="shipping-breadcrumb" aria-label="Đường dẫn">
        <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Tiêu chuẩn riêng tư &amp; Chính sách bảo mật</span>
    </nav>

    <header class="shipping-hero">
        <p class="shipping-eyebrow">KLEER · QUYỀN RIÊNG TƯ &amp; DỮ LIỆU</p>
        <h1>Tiêu chuẩn riêng tư<span>Minh bạch trong từng dữ liệu làn da.</span></h1>
        <p>Cam kết của KLEER về cách thu thập, xử lý và bảo vệ thông tin hồ sơ da cũng như dữ liệu đơn hàng của khách hàng.</p>
        <p class="shipping-updated">Cập nhật nội dung: <time datetime="2026-12-13">13/12/2026</time></p>
    </header>

    <div class="shipping-highlights" aria-label="Cam kết bảo mật cốt lõi">
        <div><span class="shipping-eyebrow">SKIN QUIZ</span><strong>Không lưu ép buộc</strong><p>Kết quả chẩn đoán da xử lý trực tiếp qua API, chỉ kích hoạt khi có đồng thuận.</p></div>
        <div><span class="shipping-eyebrow">THANH TOÁN</span><strong>Không lưu thẻ</strong><p>Giao dịch VNPay xác thực chữ ký HMAC-SHA512 trực tiếp trên cổng thanh toán.</p></div>
        <div><span class="shipping-eyebrow">ĐƠN HÀNG</span><strong>HPOS tách biệt</strong><p>Dữ liệu đơn hàng lưu trữ chuẩn hóa, chỉ dùng để giao nhận, hóa đơn và đổi trả.</p></div>
    </div>

    <div class="shipping-layout">
        <aside class="shipping-sidebar">
            <nav class="shipping-toc" aria-label="Mục lục chính sách bảo mật">
                <h2>Nội dung chính</h2>
                <a href="#pham-vi-du-lieu">Dữ liệu thu thập</a>
                <a href="#skin-quiz-consent">Dữ liệu Skin Quiz</a>
                <a href="#thanh-toan-bao-mat">Bảo mật thanh toán</a>
                <a href="#quyen-khach-hang">Quyền của khách hàng</a>
            </nav>
            <div class="shipping-help"><h2>Cần giải đáp bảo mật?</h2><p>Gửi yêu cầu tra cứu hoặc xóa thông tin cá nhân qua trang liên hệ của KLEER.</p><a href="<?php echo esc_url(home_url('/contact/')); ?>">Liên hệ KLEER</a></div>
        </aside>

        <article class="shipping-content" aria-label="Chi tiết chính sách bảo mật">
            <section id="pham-vi-du-lieu">
                <h2>Dữ liệu chúng tôi thu thập</h2>
                <p>Khi bạn đặt hàng trên KLEER, hệ thống chỉ thu thập các thông tin tối thiểu cần thiết cho việc giao hàng, xuất hóa đơn điện tử QR và hỗ trợ đổi trả trong 7 ngày: họ tên, email, số điện thoại và địa chỉ giao nhận tại Việt Nam.</p>
                <p>KLEER không bán, cho thuê hoặc chia sẻ thông tin cá nhân của khách hàng cho bên thứ ba phục vụ mục đích quảng cáo ngoài phạm vi vận chuyển và thanh toán đơn hàng.</p>
            </section>

            <section id="skin-quiz-consent">
                <h2>Dữ liệu bài chẩn đoán da (Skin Quiz)</h2>
                <p>Câu trả lời trắc nghiệm sinh lý da (loại da, vấn đề da ưu tiên, độ nhạy cảm và số bước dưỡng) chỉ được gửi tới máy chủ sau khi bạn xác nhận đồng thuận (<code>policy_accepted</code>) và được sử dụng duy nhất để tính toán phác đồ Routine tương thích.</p>
                <p>Phiên làm việc Skin Quiz được lưu tạm trên trình duyệt của bạn (<code>localStorage</code>) nhằm giữ tiến độ trả lời và có thể xóa bất cứ lúc nào.</p>
            </section>

            <section id="thanh-toan-bao-mat">
                <h2>An toàn giao dịch &amp; thanh toán</h2>
                <p>Mọi giao dịch trực tuyến qua VNPay Sandbox được ký xác thực bằng thuật toán <code>HMAC-SHA512</code>. KLEER tuyệt đối không lưu trữ số thẻ ngân hàng, mã CVV hay mã OTP trên hệ thống máy chủ.</p>
                <p>Mã hoàn tiền nhanh Store Credit (<code>KLR-CREDIT-...</code>) được ràng buộc cứng với email đặt hàng gốc và chỉ sử dụng một lần nhằm ngăn chặn chiếm dụng mã giảm giá.</p>
            </section>

            <section id="quyen-khach-hang">
                <h2>Quyền truy cập &amp; chỉnh sửa dữ liệu</h2>
                <p>Bạn có quyền xem lại lịch sử đơn hàng tại trang Tài khoản, yêu cầu cập nhật thông tin liên hệ hoặc yêu cầu xóa dữ liệu cá nhân không còn phục vụ nghĩa vụ giao dịch bằng cách liên hệ trực tiếp với KLEER.</p>
            </section>
        </article>
    </div>
</main>
<?php get_footer(); ?>
