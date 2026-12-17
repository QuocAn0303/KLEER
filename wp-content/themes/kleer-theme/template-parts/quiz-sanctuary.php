<?php
/**
 * Khung Chẩn đoán da 6 câu dùng chung (Trang chủ & trang /quiz/).
 * Toàn bộ câu hỏi được render bởi assets/js/quiz.js để chuyển cảnh mờ dần.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<section id="quiz-sanctuary-sec" class="quiz-sanctuary-sec">
    <div class="container">
        <div class="quiz-sanctuary-frame" id="quiz-sanctuary">
            <div class="quiz-leaves-canvas" id="quiz-leaves" aria-hidden="true"></div>

            <div class="quiz-sanctuary__inner">
                <p class="quiz-sanctuary__eyebrow">CHẨN ĐOÁN DA · 6 CÂU HỎI</p>
                <h2 class="quiz-sanctuary__title">Làn da của bạn đang cần gì?</h2>
                <p class="quiz-sanctuary__desc">Sáu câu hỏi ngắn để nhận phác đồ chăm sóc da unisex tối giản, khoa học, kèm danh sách sản phẩm gợi ý từ chuyên gia KLEER.</p>
                <ul class="quiz-sanctuary__meta" aria-label="Thông tin bài chẩn đoán">
                    <li>6 câu hỏi</li>
                    <li>Khoảng 2 phút</li>
                    <li>Cá nhân hóa theo ngân sách</li>
                </ul>

                <div class="quiz-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="quiz-progress-track">
                    <div class="quiz-progress-fill" id="quiz-progress-fill"></div>
                </div>

                <span class="quiz-step-count" id="quiz-step-count">Câu 1/6</span>

                <div
                    class="quiz-stage-transition"
                    id="quiz-stage"
                    aria-live="polite"
                ></div>

                <div class="quiz-result" id="quiz-result" aria-live="polite" hidden></div>

                <div class="quiz-lead-capture" id="quiz-lead-capture" hidden>
                    <p class="quiz-lead-capture__title">Nhận phác đồ &amp; tư vấn riêng từ chuyên gia KLEER (tùy chọn)</p>
                    <div class="quiz-lead-capture__grid">
                        <label class="quiz-lead-capture__field">
                            <span>Họ tên</span>
                            <input type="text" id="quiz-lead-name" maxlength="120" autocomplete="name" placeholder="Nguyễn Văn A">
                        </label>
                        <label class="quiz-lead-capture__field">
                            <span>Số điện thoại</span>
                            <input type="tel" id="quiz-lead-phone" maxlength="20" autocomplete="tel" placeholder="0901 234 567">
                        </label>
                        <label class="quiz-lead-capture__field">
                            <span>Email (tùy chọn)</span>
                            <input type="email" id="quiz-lead-email" maxlength="150" autocomplete="email" placeholder="email@example.com">
                        </label>
                    </div>
                </div>

                <label class="quiz-consent" for="quiz-policy-consent">
                    <input type="checkbox" id="quiz-policy-consent" name="policy_accepted">
                    <span>Tôi đồng ý với Chính sách bảo mật của KLEER để nhận phác đồ da cá nhân hóa. KLEER không chia sẻ dữ liệu làn da của bạn cho bên thứ ba.</span>
                </label>

                <p class="quiz-note" id="quiz-note"></p>
            </div>
        </div>
    </div>
</section>
