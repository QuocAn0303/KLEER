<?php defined('ABSPATH') || exit; get_header(); ?>
<main class="container kleer-subpage">
<h1 class="apple-two-tone-heading">Đổi trả & Store Credit. <span>Theo dõi yêu cầu của bạn.</span></h1>
<?php if (isset($_GET['kleer_notice']) && $_GET['kleer_notice'] === 'credit_received'): ?>
<p class="contact-notice" role="status">Đã nhận thông tin đổi trả. Nếu đơn hàng hợp lệ, yêu cầu sẽ được chuyển cho bộ phận hỗ trợ xét duyệt. Store Credit chỉ được cấp sau khi duyệt.</p>
<?php endif; ?>
<div class="contact-grid">
<?php get_template_part('template-parts/return-request'); ?>
<section class="subpage-panel"><h2>Các bước xử lý</h2><ol class="return-steps"><li><strong>Gửi yêu cầu</strong><p>Cung cấp mã đơn, email đặt hàng, lý do và mã vận đơn trả hàng.</p></li><li><strong>Kiểm tra & xét duyệt</strong><p>KLEER kiểm tra điều kiện đơn hàng và hàng hoàn. Kết quả được cập nhật trong tài khoản.</p></li><li><strong>Nhận Store Credit</strong><p>Yêu cầu được duyệt sẽ được cấp mã mua hàng một lần, gửi đến email đặt hàng.</p></li></ol><a class="btn" href="<?php echo esc_url(wc_get_page_permalink('myaccount') . 'orders/'); ?>">Xem đơn hàng của tôi</a></section>
</div>
<?php echo do_shortcode('[kleer_return_status]'); ?>
</main>
<?php get_footer(); ?>
