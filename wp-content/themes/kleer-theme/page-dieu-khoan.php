<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="kleer-main" class="container shipping-policy" tabindex="-1">
    <nav class="shipping-breadcrumb" aria-label="Đường dẫn">
        <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Điều khoản sử dụng công thức</span>
    </nav>

    <header class="shipping-hero">
        <p class="shipping-eyebrow">KLEER · ĐIỀU KHOẢN SỬ DỤNG</p>
        <h1>Điều khoản sử dụng<span>Rõ ràng về tư vấn da liễu, khuyến mãi và đổi trả.</span></h1>
        <p>Các nguyên tắc áp dụng khi bạn sử dụng công cụ Skin Quiz, cảnh báo hoạt chất INCI và thực hiện giao dịch trên KLEER.</p>
        <p class="shipping-updated">Cập nhật nội dung: <time datetime="2026-12-13">13/12/2026</time></p>
    </header>

    <div class="shipping-highlights" aria-label="Tóm tắt điều khoản">
        <div><span class="shipping-eyebrow">TƯ VẤN ROUTINE</span><strong>Tham khảo khoa học</strong><p>Dựa trên bảng thành phần INCI, không thay thế chẩn đoán y khoa chuyên sâu.</p></div>
        <div><span class="shipping-eyebrow">COMBO ROUTINE</span><strong>Giảm tự động 15%</strong><p>Áp dụng khi giỏ hàng có từ 3 bước dưỡng da khác nhau trở lên.</p></div>
        <div><span class="shipping-eyebrow">ĐỔI TRẢ 7 NGÀY</span><strong>Store Credit 100%</strong><p>Quy trình 3 bước minh bạch, phát hành mã hoàn tiền ngay khi có mã vận đơn trả.</p></div>
    </div>

    <div class="shipping-layout">
        <aside class="shipping-sidebar">
            <nav class="shipping-toc" aria-label="Mục lục điều khoản">
                <h2>Nội dung chính</h2>
                <a href="#tu-van-inci">Tư vấn Skin Quiz &amp; INCI</a>
                <a href="#combo-uu-dai">Ưu đãi Combo Routine 15%</a>
                <a href="#doi-tra-hoan-tien">Đổi trả &amp; Store Credit</a>
                <a href="#thanh-toan-don-hang">Đặt hàng &amp; thanh toán</a>
            </nav>
            <div class="shipping-help"><h2>Cần hỗ trợ thêm?</h2><p>Đội ngũ KLEER sẵn sàng giải thích chi tiết về thành phần và chính sách mua hàng.</p><a href="<?php echo esc_url(home_url('/contact/')); ?>">Liên hệ KLEER</a></div>
        </aside>

        <article class="shipping-content" aria-label="Chi tiết điều khoản sử dụng">
            <section id="tu-van-inci">
                <h2>1. Giới hạn tư vấn Skin Quiz &amp; Cảnh báo xung đột hoạt chất</h2>
                <p>Hệ thống Skin Quiz và bộ quét cảnh báo xung đột hoạt chất (ví dụ: AHA/BHA kết hợp Retinoids hoặc Vitamin C mạnh) được xây dựng dựa trên danh pháp thành phần quốc tế INCI nhằm hỗ trợ bạn lựa chọn sản phẩm an toàn hơn.</p>
                <p>Gợi ý từ hệ thống mang tính tham khảo chăm sóc da hàng ngày và không thay thế chỉ định điều trị của bác sĩ da liễu đối với các bệnh lý da nghiêm trọng.</p>
            </section>

            <section id="combo-uu-dai">
                <h2>2. Quy định chiết khấu 15% Combo Routine</h2>
                <p>Chiết khấu tự động <strong>15% Combo Routine</strong> được áp dụng ngay tại giỏ hàng khi đơn hàng có tối thiểu <strong>3 bước chăm sóc da khác nhau</strong> thuộc danh mục chuẩn của KLEER (Tẩy trang, Sữa rửa mặt, Toner, Serum/Treatment, Dưỡng ẩm, Chống nắng).</p>
                <p>Khi khách hàng điều chỉnh giảm số bước xuống dưới 3 bước, mức chiết khấu combo sẽ tự động thu hồi tương ứng trước khi xác nhận đơn.</p>
            </section>

            <section id="doi-tra-hoan-tien">
                <h2>3. Chính sách đổi trả 7 ngày &amp; Hoàn tiền nhanh Store Credit</h2>
                <p>Đơn hàng đã hoàn tất (<code>Completed</code>) trong vòng <strong>7 ngày</strong> có thể gửi yêu cầu đổi trả trực tiếp tại trang Chi tiết đơn hàng. Sau khi Quản trị viên KLEER duyệt yêu cầu và bạn cung cấp mã vận đơn gửi trả hợp lệ (tối thiểu 6 ký tự), hệ thống tự động phát hành ngay mã <strong>Store Credit trị giá 100% đơn hàng</strong>.</p>
                <p>Mã Store Credit chỉ sử dụng một lần cho đúng địa chỉ email đã đặt đơn gốc và không quy đổi thành tiền mặt ngoài phạm vi quy định.</p>
            </section>

            <section id="thanh-toan-don-hang">
                <h2>4. Xác nhận đơn hàng &amp; thanh toán</h2>
                <p>KLEER hỗ trợ thanh toán khi nhận hàng (COD), chuyển khoản ngân hàng qua mã VietQR động chuẩn NAPAS 247 và cổng thanh toán trực tuyến VNPay Sandbox. Hóa đơn điện tử kèm mã QR tra cứu sẽ được gửi tự động về email đặt hàng sau khi ghi nhận đơn.</p>
            </section>
        </article>
    </div>
</main>
<?php get_footer(); ?>
