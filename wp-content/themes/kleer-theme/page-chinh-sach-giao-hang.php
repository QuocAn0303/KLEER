<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="kleer-main" class="container shipping-policy" tabindex="-1">
    <nav class="shipping-breadcrumb" aria-label="Đường dẫn">
        <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Chính sách giao hàng</span>
    </nav>

    <header class="shipping-hero">
        <p class="shipping-eyebrow">KLEER · HỖ TRỢ MUA SẮM</p>
        <h1>Chính sách giao hàng<span>Chăm chút từng kiện hàng.</span></h1>
        <p>Những điều bạn cần biết từ lúc xác nhận đơn đến khi sản phẩm chăm sóc da đến tay bạn.</p>
        <p class="shipping-updated">Cập nhật nội dung: <time datetime="2026-11-29">29/11/2026</time></p>
    </header>

    <div class="shipping-highlights" aria-label="Thông tin giao hàng nổi bật">
        <div><span class="shipping-eyebrow">PHẠM VI</span><strong>Trong Việt Nam</strong><p>Theo khu vực được hỗ trợ khi đặt hàng.</p></div>
        <div><span class="shipping-eyebrow">THỜI GIAN DỰ KIẾN</span><strong>2–7 ngày làm việc</strong><p>Sau khi xác nhận đơn, tùy địa chỉ nhận.</p></div>
        <div><span class="shipping-eyebrow">PHÍ VẬN CHUYỂN</span><strong>Rõ trước khi đặt</strong><p>Kiểm tra mức phí ở bước thanh toán.</p></div>
    </div>

    <div class="shipping-layout">
        <aside class="shipping-sidebar">
            <nav class="shipping-toc" aria-label="Mục lục chính sách">
                <h2>Nội dung chính</h2>
                <a href="#pham-vi">Phạm vi &amp; xác nhận đơn</a>
                <a href="#thoi-gian">Thời gian giao hàng</a>
                <a href="#chi-phi">Phí vận chuyển</a>
                <a href="#nhan-hang">Kiểm tra &amp; nhận hàng</a>
                <a href="#su-co">Thay đổi đơn &amp; sự cố</a>
                <a href="#trach-nhiem">Trách nhiệm giao nhận</a>
                <a href="#cau-hoi">Câu hỏi thường gặp</a>
            </nav>
            <div class="shipping-help"><h2>Cần hỗ trợ đơn hàng?</h2><p>Chuẩn bị mã đơn và thông tin đặt hàng để KLEER kiểm tra nhanh hơn.</p><a href="<?php echo esc_url(home_url('/contact/')); ?>">Liên hệ KLEER</a></div>
        </aside>

        <article class="shipping-content" aria-label="Chi tiết chính sách giao hàng">
            <section id="pham-vi">
                <h2>Phạm vi &amp; xác nhận đơn</h2>
                <p>Chính sách áp dụng cho đơn mua trực tiếp trên website KLEER, giao đến địa chỉ trong Việt Nam được hỗ trợ tại bước thanh toán. KLEER chưa hỗ trợ giao quốc tế.</p>
                <p>Bạn vui lòng cung cấp đúng họ tên, số điện thoại và địa chỉ nhận hàng. Đơn được xử lý sau khi thông tin đặt hàng và điều kiện thanh toán được xác nhận. Nếu địa chỉ chưa thể phục vụ, KLEER sẽ liên hệ để thống nhất địa chỉ khác hoặc hủy đơn và hoàn khoản đã thanh toán cho phần chưa được cung cấp.</p>
            </section>

            <section id="thoi-gian">
                <h2>Thời gian giao hàng</h2>
                <p>Các mốc dưới đây là thời gian dự kiến sau khi đơn được xác nhận, không phải cam kết giao vào một thời điểm cố định.</p>
                <div class="shipping-table-wrap">
                    <table>
                        <caption>Thời gian dự kiến theo khu vực nhận hàng</caption>
                        <thead><tr><th scope="col">Khu vực</th><th scope="col">Dự kiến</th></tr></thead>
                        <tbody>
                            <tr><th scope="row">Nội thành TP. Hồ Chí Minh</th><td>2–3 ngày làm việc</td></tr>
                            <tr><th scope="row">Khu vực đô thị tại các tỉnh, thành khác</th><td>3–5 ngày làm việc</td></tr>
                            <tr><th scope="row">Vùng xa, hải đảo hoặc tuyến đặc thù</th><td>5–7 ngày làm việc, nếu tuyến hỗ trợ</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="shipping-note">Ngày làm việc được tính từ thứ Hai đến thứ Sáu, không gồm ngày lễ, Tết. Thời tiết, cao điểm đơn hàng hoặc điều kiện tuyến vận chuyển có thể làm thay đổi lịch dự kiến.</p>
                <p>Nếu giao trễ so với lịch đã thông báo, KLEER sẽ cập nhật nguyên nhân và lịch dự kiến mới qua thông tin liên hệ đặt hàng. Bạn có thể yêu cầu tiếp tục giao hoặc hủy phần đơn chưa nhận và hoàn số tiền tương ứng đã thanh toán.</p>
            </section>

            <section id="chi-phi">
                <h2>Phí vận chuyển</h2>
                <p>Phí phụ thuộc địa chỉ và phương thức vận chuyển đang áp dụng. Mức phí cùng tổng tiền phải được hiển thị tại bước thanh toán trước khi bạn xác nhận đặt hàng; ưu đãi miễn phí vận chuyển, nếu có, tuân theo điều kiện được công bố của từng chương trình.</p>
                <p>Nếu chưa có phương thức giao hàng hoặc mức phí cho địa chỉ của bạn, vui lòng liên hệ KLEER để được kiểm tra trước khi đặt. Mọi phụ phí hoặc phí giao lại cần được thông báo và có sự đồng ý của bạn trước khi thực hiện.</p>
            </section>

            <section id="nhan-hang">
                <h2>Kiểm tra &amp; nhận hàng</h2>
                <ul>
                    <li>Đối chiếu người nhận, mã đơn, số tiền cần thanh toán và tình trạng niêm phong bên ngoài trước khi nhận.</li>
                    <li>Nếu kiện hàng móp vỡ, rò rỉ hoặc có dấu hiệu bị mở, bạn có thể từ chối nhận; đề nghị người giao ghi nhận hiện trạng và liên hệ KLEER.</li>
                    <li>Việc mở kiện để kiểm tra tại chỗ thực hiện theo dịch vụ đã thống nhất với đơn vị vận chuyển. Không mở niêm phong sản phẩm hoặc dùng thử mỹ phẩm khi kiểm hàng.</li>
                    <li>Giữ bao bì, nhãn vận chuyển và ảnh sản phẩm nếu nhận thiếu, sai hoặc hư hỏng. Video mở kiện là bằng chứng hỗ trợ, không phải điều kiện duy nhất để tiếp nhận khiếu nại.</li>
                </ul>
                <p>Việc ký nhận kiện hàng không làm mất quyền phản ánh lỗi sản phẩm phát hiện sau đó. Bạn nên báo sớm để thuận tiện xác minh.</p>
            </section>

            <section id="su-co">
                <h2>Thay đổi đơn &amp; xử lý sự cố</h2>
                <h3>Đổi địa chỉ, hẹn lại hoặc hủy đơn</h3>
                <p>Liên hệ KLEER sớm và cung cấp mã đơn. Nếu đơn đã bàn giao vận chuyển, KLEER sẽ phối hợp kiểm tra khả năng thay đổi, lịch giao và chi phí phát sinh trước khi xác nhận với bạn. Nếu chưa thể nhận hàng, vui lòng thống nhất lịch giao lại; KLEER sẽ thông báo phương án xử lý nếu giao không thành công.</p>
                <h3>Giao sai, thiếu, hư hỏng hoặc thất lạc</h3>
                <p>KLEER tiếp nhận phản ánh, đối soát với đơn vị vận chuyển và thống nhất phương án giao bù, đổi hàng hoặc hoàn tiền cho phần bị ảnh hưởng. KLEER chịu chi phí khắc phục nếu lỗi thuộc KLEER hoặc quá trình vận chuyển; bạn không phải tự giải quyết với đơn vị giao hàng.</p>
                <p>Khi thống nhất hoàn tiền, KLEER sẽ thông báo số tiền, phương thức và ngày dự kiến hoàn theo phương thức thanh toán thực tế. Store Credit chỉ được sử dụng khi bạn đồng ý lựa chọn, không tự động thay cho khoản hoàn tiền.</p>
                <p>Gửi yêu cầu qua <a href="<?php echo esc_url(home_url('/contact/')); ?>">trang Liên hệ &amp; Hỗ trợ</a> kèm mã đơn, mô tả và bằng chứng hiện có. Chính sách này không giới hạn các quyền của người tiêu dùng theo pháp luật áp dụng.</p>
            </section>

            <section id="trach-nhiem">
                <h2>Trách nhiệm trong quá trình giao nhận</h2>
                <p><strong>KLEER:</strong> chuẩn bị đúng sản phẩm, đóng gói phù hợp với mỹ phẩm, cung cấp thông tin đơn và hóa đơn/chứng từ theo quy định; phối hợp xử lý giao trễ, mất hàng và khiếu nại đến khi có phương án giải quyết.</p>
                <p><strong>Đơn vị vận chuyển:</strong> bảo quản kiện hàng từ lúc nhận đến khi bàn giao, cập nhật tình trạng, lưu chứng từ giao nhận và thu đúng số tiền được xác nhận nếu đơn áp dụng thanh toán khi nhận hàng.</p>
                <p><strong>Người nhận:</strong> cung cấp thông tin chính xác, giữ liên lạc và phản hồi khi có bất thường. Thông tin cần thiết cho giao nhận chỉ được chia sẻ để thực hiện đơn hàng và xử lý vấn đề liên quan theo quy định áp dụng.</p>
            </section>

            <section id="cau-hoi" class="shipping-faq">
                <h2>Câu hỏi thường gặp</h2>
                <details><summary>Tôi xem tình trạng đơn hàng ở đâu?</summary><p>Nếu đã đăng nhập khi mua, bạn có thể xem đơn trong <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/')); ?>">tài khoản của mình</a>. Với đơn mua không đăng nhập hoặc cần tra cứu vận chuyển, hãy gửi mã đơn qua trang Liên hệ để KLEER kiểm tra.</p></details>
                <details><summary>Tôi có được thanh toán khi nhận hàng không?</summary><p>Bạn có thể chọn thanh toán khi nhận hàng (COD) nếu phương thức này xuất hiện ở bước thanh toán cho đơn của bạn. Số tiền thu hộ phải khớp với xác nhận đơn hàng.</p></details>
                <details><summary>Không có video mở hộp thì có được hỗ trợ không?</summary><p>Có. KLEER vẫn tiếp nhận phản ánh dựa trên mã đơn, ảnh chụp, bao bì và các thông tin có thể đối chiếu. Hãy giữ lại sản phẩm và chứng từ để hỗ trợ xác minh.</p></details>
            </section>

            <div class="shipping-contact"><div><h2>Đơn hàng của bạn cần được kiểm tra?</h2><p>KLEER sẵn sàng tiếp nhận thông tin và cùng bạn tìm phương án phù hợp.</p></div><a href="<?php echo esc_url(home_url('/contact/')); ?>">Gửi yêu cầu hỗ trợ</a></div>
        </article>
    </div>
</main>
<?php get_footer(); ?>
