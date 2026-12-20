<?php

defined('ABSPATH') || exit;

get_header();

$auth_state = function_exists('KleerTheme\\kleer_auth_pull_state') ? \KleerTheme\kleer_auth_pull_state() : [];

$active_tab     = ($auth_state['tab'] ?? '') === 'register' ? 'register' : 'login';
$error_code     = (string) ($auth_state['error'] ?? '');
$notice_code    = (string) ($auth_state['notice'] ?? '');
$error_message  = $error_code !== '' && function_exists('KleerTheme\\kleer_auth_error_message')
    ? \KleerTheme\kleer_auth_error_message($error_code)
    : '';
$notice_message = $notice_code !== '' && function_exists('KleerTheme\\kleer_auth_notice_message')
    ? \KleerTheme\kleer_auth_notice_message($notice_code)
    : '';

$redirect_to         = (string) ($auth_state['redirect_to'] ?? '');
$login_identifier    = $active_tab === 'login' ? (string) ($auth_state['identifier'] ?? '') : '';
$register_identifier = $active_tab === 'register' ? (string) ($auth_state['identifier'] ?? '') : '';
$register_name       = $active_tab === 'register' ? (string) ($auth_state['full_name'] ?? '') : '';

$auth_url = function_exists('KleerTheme\\kleer_auth_page_url')
    ? \KleerTheme\kleer_auth_page_url()
    : home_url('/dang-nhap/');

$account_url = function_exists('wc_get_page_permalink')
    ? wc_get_page_permalink('myaccount')
    : home_url('/my-account/');
if (!is_string($account_url) || $account_url === '') {
    $account_url = home_url('/my-account/');
}

if (function_exists('wc_get_endpoint_url') && function_exists('wc_get_page_permalink') && is_string(wc_get_page_permalink('myaccount')) && wc_get_page_permalink('myaccount') !== '') {
    $lost_password_url = wc_get_endpoint_url('lost-password', '', wc_get_page_permalink('myaccount'));
} else {
    $lost_password_url = wp_lostpassword_url($auth_url);
}

$google_config = function_exists('KleerTheme\\kleer_auth_google_config')
    ? \KleerTheme\kleer_auth_google_config()
    : ['enabled' => false];
$google_login_url = !empty($google_config['enabled']) && function_exists('KleerTheme\\kleer_auth_google_start_url')
    ? \KleerTheme\kleer_auth_google_start_url($redirect_to)
    : '';

$tab_link = static function (string $tab) use ($auth_url, $redirect_to): string {
    $args = $tab === 'register' ? ['tab' => 'register'] : [];
    if ($redirect_to !== '') {
        $args['redirect_to'] = $redirect_to;
    }

    return add_query_arg($args, $auth_url);
};
?>
<main id="kleer-main" class="kleer-auth">
    <div class="container kleer-auth__shell">
        <aside class="kleer-auth__visual" aria-label="Quyền lợi thành viên KLEER">
            <div class="kleer-auth__visual-glow" aria-hidden="true"></div>
            <div class="kleer-auth__brand">
                <span class="kleer-auth__brand-mark" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <path d="M20.5 3.5C20.5 3.5 13.5 3.5 8.5 8.5C3.5 13.5 2.5 21.5 2.5 21.5C2.5 21.5 10.5 20.5 15.5 15.5C20.5 10.5 20.5 3.5 20.5 3.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2.5 21.5L11.5 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>KLEER MEMBER</span>
            </div>

            <div class="kleer-auth__visual-copy">
                <p class="kleer-auth__eyebrow">Chăm sóc da tối giản, cá nhân hóa</p>
                <p class="kleer-auth__visual-title">Một tài khoản, trọn vẹn hành trình dưỡng da.</p>
                <p>Đăng nhập bằng <strong>Email/Gmail</strong> hoặc <strong>số điện thoại</strong> để lưu lại mọi bước chăm sóc da của bạn.</p>
            </div>

            <ul class="kleer-auth__benefits">
                <li>
                    <span class="kleer-auth__benefit-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </span>
                    <span>Lưu kết quả chẩn đoán da &amp; routine gợi ý</span>
                </li>
                <li>
                    <span class="kleer-auth__benefit-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96L12 12.01l8.73-5.05"/><path d="M12 22.08V12"/></svg>
                    </span>
                    <span>Theo dõi đơn hàng và lịch sử mua sắm</span>
                </li>
                <li>
                    <span class="kleer-auth__benefit-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V8H6a2 2 0 0 1 0-4h12v4"/><path d="M4 6v12a2 2 0 0 0 2 2h14v-4"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
                    </span>
                    <span>Nhận Store Credit khi đổi trả trong 7 ngày</span>
                </li>
                <li>
                    <span class="kleer-auth__benefit-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <span>Bảo mật tài khoản với mật khẩu riêng</span>
                </li>
            </ul>
        </aside>

        <section class="kleer-auth__card" aria-labelledby="kleer-auth-title">
            <header class="kleer-auth__header">
                <span class="kleer-auth__card-eyebrow">KLEER ACCOUNT</span>
                <h1 class="kleer-auth__title" id="kleer-auth-title">Tài khoản của bạn</h1>
                <p class="kleer-auth__subtitle">Đăng nhập hoặc tạo tài khoản bằng email/Gmail hay số điện thoại.</p>
            </header>

            <?php if ($error_message !== '') : ?>
                <div class="kleer-auth__alert kleer-auth__alert--error" role="alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    <span><?php echo esc_html($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($notice_message !== '') : ?>
                <div class="kleer-auth__alert kleer-auth__alert--success" role="status">
                    <span><?php echo esc_html($notice_message); ?></span>
                </div>
            <?php endif; ?>

            <div class="kleer-auth__tabs" role="tablist" aria-label="Đăng nhập hoặc tạo tài khoản">
                <a
                    id="kleer-tab-login"
                    href="<?php echo esc_url($tab_link('login')); ?>"
                    class="kleer-auth__tab<?php echo $active_tab === 'login' ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo $active_tab === 'login' ? 'true' : 'false'; ?>"
                    aria-controls="kleer-panel-login"
                    data-auth-tab="login"
                    tabindex="<?php echo $active_tab === 'login' ? '0' : '-1'; ?>"
                >Đăng nhập</a>
                <a
                    id="kleer-tab-register"
                    href="<?php echo esc_url($tab_link('register')); ?>"
                    class="kleer-auth__tab<?php echo $active_tab === 'register' ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo $active_tab === 'register' ? 'true' : 'false'; ?>"
                    aria-controls="kleer-panel-register"
                    data-auth-tab="register"
                    tabindex="<?php echo $active_tab === 'register' ? '0' : '-1'; ?>"
                >Tạo tài khoản</a>
            </div>

            <!-- Panel: Đăng nhập -->
            <div
                id="kleer-panel-login"
                class="kleer-auth__panel"
                role="tabpanel"
                aria-labelledby="kleer-tab-login"
                data-auth-panel="login"
                <?php echo $active_tab === 'login' ? '' : 'hidden'; ?>
            >
                <div class="kleer-auth__panel-head">
                    <h2 class="kleer-auth__panel-title">Chào mừng trở lại</h2>
                    <p class="kleer-auth__panel-desc">Nhập email/Gmail hoặc số điện thoại đã đăng ký và mật khẩu của bạn.</p>
                </div>

                <?php if ($google_login_url !== '') : ?>
                    <a class="kleer-auth__google" href="<?php echo esc_url($google_login_url); ?>" data-google-login>
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.94-2.91l-3.88-3c-1.08.72-2.45 1.16-4.06 1.16-3.13 0-5.78-2.11-6.73-4.96H1.26v3.09A12 12 0 0 0 12 24z"/>
                            <path fill="#FBBC05" d="M5.27 14.29A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.56.38-2.29V6.62H1.26A12 12 0 0 0 0 12c0 1.94.46 3.77 1.26 5.38l4.01-3.09z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.26 6.62l4.01 3.09C6.22 6.86 8.87 4.75 12 4.75z"/>
                        </svg>
                        <span>Tiếp tục với Google</span>
                    </a>
                    <div class="kleer-auth__divider"><span>hoặc</span></div>
                <?php endif; ?>

                <form class="kleer-auth__form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                    <input type="hidden" name="action" value="kleer_auth_login">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect_to); ?>">
                    <?php wp_nonce_field('kleer_auth_login'); ?>

                    <div class="kleer-auth__field">
                        <label for="kleer-login-identifier">Email hoặc số điện thoại</label>
                        <input
                            id="kleer-login-identifier"
                            class="kleer-auth__input"
                            name="identifier"
                            type="text"
                            value="<?php echo esc_attr($login_identifier); ?>"
                            placeholder="ban@gmail.com hoặc 0901 234 567"
                            maxlength="150"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                        >
                    </div>

                    <div class="kleer-auth__field">
                        <label for="kleer-login-password">Mật khẩu</label>
                        <div class="kleer-auth__password">
                            <input
                                id="kleer-login-password"
                                class="kleer-auth__input"
                                name="password"
                                type="password"
                                placeholder="Nhập mật khẩu"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="kleer-auth__toggle" data-password-toggle="kleer-login-password" aria-label="Hiện mật khẩu" aria-pressed="false">Hiện</button>
                        </div>
                    </div>

                    <div class="kleer-auth__row">
                        <label class="kleer-auth__check">
                            <input type="checkbox" name="remember" value="1">
                            <span>Ghi nhớ đăng nhập</span>
                        </label>
                        <a class="kleer-auth__link" href="<?php echo esc_url($lost_password_url); ?>">Quên mật khẩu?</a>
                    </div>

                    <button class="btn kleer-auth__submit" type="submit">Đăng nhập</button>
                </form>

                <p class="kleer-auth__switch">
                    Chưa có tài khoản?
                    <a href="<?php echo esc_url($tab_link('register')); ?>" data-auth-tab="register">Tạo tài khoản ngay</a>
                </p>
            </div>

            <!-- Panel: Đăng ký -->
            <div
                id="kleer-panel-register"
                class="kleer-auth__panel"
                role="tabpanel"
                aria-labelledby="kleer-tab-register"
                data-auth-panel="register"
                <?php echo $active_tab === 'register' ? '' : 'hidden'; ?>
            >
                <div class="kleer-auth__panel-head">
                    <h2 class="kleer-auth__panel-title">Tạo tài khoản mới</h2>
                    <p class="kleer-auth__panel-desc">Chỉ mất vài giây với email/Gmail hoặc số điện thoại của bạn.</p>
                </div>

                <?php if ($google_login_url !== '') : ?>
                    <a class="kleer-auth__google" href="<?php echo esc_url($google_login_url); ?>" data-google-login>
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.94-2.91l-3.88-3c-1.08.72-2.45 1.16-4.06 1.16-3.13 0-5.78-2.11-6.73-4.96H1.26v3.09A12 12 0 0 0 12 24z"/>
                            <path fill="#FBBC05" d="M5.27 14.29A7.2 7.2 0 0 1 4.89 12c0-.79.14-1.56.38-2.29V6.62H1.26A12 12 0 0 0 0 12c0 1.94.46 3.77 1.26 5.38l4.01-3.09z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.26 6.62l4.01 3.09C6.22 6.86 8.87 4.75 12 4.75z"/>
                        </svg>
                        <span>Đăng ký nhanh với Google</span>
                    </a>
                    <div class="kleer-auth__divider"><span>hoặc</span></div>
                <?php endif; ?>

                <form class="kleer-auth__form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                    <input type="hidden" name="action" value="kleer_auth_register">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect_to); ?>">
                    <?php wp_nonce_field('kleer_auth_register'); ?>

                    <div class="kleer-auth__field">
                        <label for="kleer-register-name">Họ và tên</label>
                        <input
                            id="kleer-register-name"
                            class="kleer-auth__input"
                            name="full_name"
                            type="text"
                            value="<?php echo esc_attr($register_name); ?>"
                            placeholder="VD: Nguyễn Văn A"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="kleer-auth__field">
                        <label for="kleer-register-identifier">Email hoặc số điện thoại</label>
                        <input
                            id="kleer-register-identifier"
                            class="kleer-auth__input"
                            name="identifier"
                            type="text"
                            value="<?php echo esc_attr($register_identifier); ?>"
                            placeholder="ban@gmail.com hoặc 0901 234 567"
                            maxlength="150"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-describedby="kleer-register-identifier-hint"
                            data-identifier-input
                            required
                        >
                        <p class="kleer-auth__hint" id="kleer-register-identifier-hint" data-identifier-hint>
                            Dùng Gmail/email hoặc số điện thoại Việt Nam để đăng nhập về sau.
                        </p>
                    </div>

                    <div class="kleer-auth__field">
                        <label for="kleer-register-password">Mật khẩu</label>
                        <div class="kleer-auth__password">
                            <input
                                id="kleer-register-password"
                                class="kleer-auth__input"
                                name="password"
                                type="password"
                                placeholder="Ít nhất 8 ký tự"
                                minlength="8"
                                autocomplete="new-password"
                                aria-describedby="kleer-register-password-hint"
                                data-password-input
                                required
                            >
                            <button type="button" class="kleer-auth__toggle" data-password-toggle="kleer-register-password" aria-label="Hiện mật khẩu" aria-pressed="false">Hiện</button>
                        </div>
                        <div class="kleer-auth__strength" data-password-strength data-strength-level="0" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <p class="kleer-auth__hint" id="kleer-register-password-hint" data-password-strength-label>Tối thiểu 8 ký tự.</p>
                    </div>

                    <div class="kleer-auth__field">
                        <label for="kleer-register-password-confirm">Xác nhận mật khẩu</label>
                        <div class="kleer-auth__password">
                            <input
                                id="kleer-register-password-confirm"
                                class="kleer-auth__input"
                                name="password_confirm"
                                type="password"
                                placeholder="Nhập lại mật khẩu"
                                minlength="8"
                                autocomplete="new-password"
                                aria-describedby="kleer-register-password-match"
                                data-password-confirm
                                required
                            >
                            <button type="button" class="kleer-auth__toggle" data-password-toggle="kleer-register-password-confirm" aria-label="Hiện mật khẩu" aria-pressed="false">Hiện</button>
                        </div>
                        <p class="kleer-auth__hint kleer-auth__hint--error" id="kleer-register-password-match" data-password-match hidden>Mật khẩu xác nhận chưa khớp.</p>
                    </div>

                    <label class="kleer-auth__check kleer-auth__terms">
                        <input type="checkbox" name="terms" value="1" required>
                        <span>
                            Tôi đồng ý với
                            <a href="<?php echo esc_url(home_url('/dieu-khoan/')); ?>" target="_blank" rel="noopener">Điều khoản sử dụng</a>
                            và
                            <a href="<?php echo esc_url(home_url('/chinh-sach-bao-mat/')); ?>" target="_blank" rel="noopener">Chính sách bảo mật</a>.
                        </span>
                    </label>

                    <button class="btn kleer-auth__submit" type="submit">Tạo tài khoản</button>
                </form>

                <p class="kleer-auth__switch">
                    Đã có tài khoản?
                    <a href="<?php echo esc_url($tab_link('login')); ?>" data-auth-tab="login">Đăng nhập ngay</a>
                </p>
            </div>

            <p class="kleer-auth__account-link">
                <a href="<?php echo esc_url($account_url); ?>">Đi đến trang tài khoản của tôi →</a>
            </p>
        </section>
    </div>
</main>
<?php
get_footer();
