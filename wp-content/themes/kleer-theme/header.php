<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#kleer-main">Bỏ qua điều hướng</a>

<?php
$kleer_cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
$kleer_account_url = is_user_logged_in()
    ? ((function_exists('wc_get_page_id') && wc_get_page_id('myaccount') > 0)
        ? get_permalink(wc_get_page_id('myaccount'))
        : home_url('/my-account/'))
    : home_url('/dang-nhap/');
$kleer_account_label = is_user_logged_in() ? 'Tài khoản của bạn' : 'Đăng nhập / Đăng ký';
$kleer_cart_count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
?>
<header class="header" id="kleer-header">
    <div class="header__inner container">

        <a href="<?php echo esc_url(home_url('/')); ?>" class="header__brand">
            <span class="header__logo">KLEER</span>
            <svg class="header__leaf-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M20.5 3.5C20.5 3.5 13.5 3.5 8.5 8.5C3.5 13.5 2.5 21.5 2.5 21.5C2.5 21.5 10.5 20.5 15.5 15.5C20.5 10.5 20.5 3.5 20.5 3.5Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M2.5 21.5L11.5 12.5" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>

        <div class="header__search">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="11" cy="11" r="7" stroke="rgba(255,255,255,0.7)" stroke-width="2"/>
                <path d="M20 20L16 16" stroke="rgba(255,255,255,0.7)" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <label class="visuallyhidden" for="catalog-search-input">Tìm kiếm sản phẩm</label>
            <input type="search" id="catalog-search-input" class="search-input" placeholder="Tìm kiếm sản phẩm..." autocomplete="off">
        </div>

        <div class="header__right">
            <nav class="header__nav" id="kleer-navigation" aria-label="Điều hướng chính">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="nav-link <?php echo is_front_page() ? 'active' : ''; ?>">Trang chủ</a>
                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="nav-link">Sản phẩm</a>
                <a href="<?php echo esc_url(home_url('/quiz/')); ?>" class="nav-link">Chẩn đoán da</a>
                <a href="<?php echo esc_url(home_url('/about/')); ?>" class="nav-link">Về chúng tôi</a>
                <a href="<?php echo esc_url(home_url('/contact/')); ?>" class="nav-link">Liên hệ</a>
            </nav>

            <div class="header__icons">
                <button type="button" class="icon-holder header__menu-toggle" aria-expanded="false" aria-controls="kleer-navigation" aria-label="Mở menu điều hướng" hidden>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M4 8h16M4 16h16"/></svg>
                </button>
                <a href="<?php echo esc_url($kleer_cart_url); ?>" class="icon-holder" data-cart-open title="Giỏ hàng" aria-label="Mở giỏ hàng">
                    <svg class="icon-img icon-cart" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <span class="cart-badge" id="kleer-cart-count"<?php echo $kleer_cart_count > 0 ? '' : ' hidden'; ?>><?php echo esc_html((string) $kleer_cart_count); ?></span>
                </a>
                <a href="<?php echo esc_url($kleer_account_url); ?>" class="icon-holder" title="<?php echo esc_attr($kleer_account_label); ?>" aria-label="<?php echo esc_attr($kleer_account_label); ?>">
                    <svg class="icon-img icon-avatar" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
            </div>
        </div>

    </div>
</header>
