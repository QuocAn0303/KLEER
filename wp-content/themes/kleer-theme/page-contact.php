<?php defined('ABSPATH') || exit; get_header(); ?>
<main class="container kleer-subpage">
<h1 class="apple-two-tone-heading">Liên hệ &amp; Hỗ trợ. <span>Tư vấn chăm sóc da và tiếp nhận đổi trả trong 7 ngày.</span></h1>
<?php
$notices = ['contact_sent' => 'Yêu cầu tư vấn đã được gửi. KLEER sẽ liên hệ qua thông tin bạn cung cấp.', 'contact_error' => 'Chưa gửi được yêu cầu. Kiểm tra thông tin hoặc thử lại sau ít phút.', 'credit_received' => 'Đã nhận thông tin đổi trả. Nếu đơn hàng hợp lệ, yêu cầu sẽ được chuyển cho bộ phận hỗ trợ xét duyệt. Store Credit chỉ được cấp sau khi duyệt.'];
$notice = isset($_GET['kleer_notice']) && is_string($_GET['kleer_notice']) ? sanitize_key($_GET['kleer_notice']) : '';
if (isset($notices[$notice])): ?><p class="contact-notice" role="status"><?php echo esc_html($notices[$notice]); ?></p><?php endif; ?>
<div class="contact-grid">
<section class="subpage-panel"><h2>Gửi yêu cầu tư vấn làn da</h2>
<form class="contact-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
<input type="hidden" name="action" value="kleer_contact"><?php wp_nonce_field('kleer_contact'); ?>
<label>Họ tên<input name="name" required maxlength="120" autocomplete="name"></label>
<label>Số điện thoại<input name="phone" type="tel" required minlength="8" maxlength="20" autocomplete="tel" placeholder="0901 234 567"></label>
<label>Email (tùy chọn)<input name="email" type="email" maxlength="150" autocomplete="email" placeholder="email@example.com"></label>
<label>Loại da hiện tại<select name="skin"><option>Chưa xác định</option><?php $terms = get_terms(['taxonomy' => 'pa_skin_type', 'hide_empty' => false]); if (!is_wp_error($terms)): foreach ($terms as $term): ?><option><?php echo esc_html($term->name); ?></option><?php endforeach; endif; ?></select></label>
<label>Nội dung cần tư vấn<textarea name="message" required maxlength="5000"></textarea></label>
<button class="btn" type="submit">Gửi yêu cầu tư vấn</button></form></section>
<?php get_template_part('template-parts/return-request'); ?>
</div></main>
<?php get_footer(); ?>
