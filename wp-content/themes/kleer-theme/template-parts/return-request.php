<?php defined('ABSPATH') || exit; ?>
<section class="subpage-panel" id="yeu-cau-doi-tra">
<h2>Yêu cầu đổi trả Store Credit</h2>
<p>Áp dụng cho đơn đã hoàn tất trong 7 ngày. Sau khi kiểm tra hàng hoàn và duyệt yêu cầu, KLEER cấp mã mua hàng bằng giá trị đơn gốc, dùng một lần với email đặt hàng.</p>
<form class="contact-form return-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
<input type="hidden" name="action" value="kleer_credit"><?php wp_nonce_field('kleer_credit'); ?>
<label>Mã đơn hàng<input name="order_id" type="number" min="1" required placeholder="Mã trên email xác nhận đơn"></label>
<label>Email đặt hàng<input name="email" type="email" required autocomplete="email" maxlength="150"></label>
<label>Lý do đổi trả<textarea name="reason" required minlength="5" maxlength="2000" placeholder="Sản phẩm cần trả và tình trạng hàng khi nhận"></textarea></label>
<label>Mã vận đơn trả hàng<input name="tracking" required minlength="4" maxlength="100"></label>
<button class="btn" type="submit">Gửi yêu cầu đổi trả</button>
</form>
<p>Yêu cầu được chuyển cho bộ phận hỗ trợ xét duyệt. Mã Store Credit được gửi qua email sau khi duyệt.</p>
</section>
