<?php

declare(strict_types=1);

namespace KleerTheme;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Trang đăng nhập / tạo tài khoản bằng Email/Gmail hoặc số điện thoại.
 *
 * - Tạo trang /dang-nhap/ tự động (migration một lần).
 * - Đăng nhập bằng email hoặc số điện thoại Việt Nam + mật khẩu.
 * - Đăng ký tài khoản bằng email hoặc số điện thoại (lưu meta kleer_phone + billing_phone).
 * - Tùy chọn đăng nhập bằng Google OAuth khi cấu hình KLEER_GOOGLE_CLIENT_ID / KLEER_GOOGLE_CLIENT_SECRET.
 */

const KLEER_AUTH_PAGE_SLUG = 'dang-nhap';

/* -------------------------------------------------------------------------
 * Trang & tài nguyên
 * ---------------------------------------------------------------------- */

add_action('init', static function (): void {
    if (get_option('kleer_auth_page_ready_v1') === 'yes') {
        return;
    }

    $page = get_page_by_path(KLEER_AUTH_PAGE_SLUG, OBJECT, 'page');
    if ($page instanceof \WP_Post) {
        if ($page->post_status !== 'publish') {
            if (is_wp_error(wp_update_post(['ID' => (int) $page->ID, 'post_status' => 'publish'], true))) {
                return;
            }
        }
    } else {
        $pageId = wp_insert_post([
            'post_title'     => 'Đăng nhập & Tạo tài khoản',
            'post_name'      => KLEER_AUTH_PAGE_SLUG,
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'post_content'   => '',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        ], true);

        if (is_wp_error($pageId) || !$pageId) {
            return;
        }

        flush_rewrite_rules(false);
    }

    if (get_option('woocommerce_enable_myaccount_registration') !== 'yes') {
        update_option('woocommerce_enable_myaccount_registration', 'yes');
    }

    update_option('kleer_auth_page_ready_v1', 'yes');
}, 33);

add_filter('template_include', static function (string $template): string {
    if (is_page(KLEER_AUTH_PAGE_SLUG)) {
        $candidate = get_template_directory() . '/page-' . KLEER_AUTH_PAGE_SLUG . '.php';
        if (file_exists($candidate)) {
            return $candidate;
        }
    }

    return $template;
}, 1001);

add_action('wp_enqueue_scripts', static function (): void {
    if (!is_page(KLEER_AUTH_PAGE_SLUG)) {
        return;
    }

    $cssPath = get_template_directory() . '/assets/css/auth.css';
    $jsPath  = get_template_directory() . '/assets/js/auth.js';

    wp_enqueue_style(
        'kleer-auth',
        get_template_directory_uri() . '/assets/css/auth.css',
        ['kleer-global', 'kleer-subpages'],
        file_exists($cssPath) ? (string) filemtime($cssPath) : KLEER_THEME_VERSION
    );

    wp_enqueue_script(
        'kleer-auth',
        get_template_directory_uri() . '/assets/js/auth.js',
        [],
        file_exists($jsPath) ? (string) filemtime($jsPath) : KLEER_THEME_VERSION,
        true
    );
}, 35);

add_action('template_redirect', static function (): void {
    if (!is_page(KLEER_AUTH_PAGE_SLUG) || !is_user_logged_in()) {
        return;
    }

    $redirectTo = '';
    if (isset($_GET['redirect_to']) && is_string($_GET['redirect_to'])) {
        $redirectTo = kleer_auth_sanitize_redirect((string) wp_unslash($_GET['redirect_to']), '');
    }

    wp_safe_redirect($redirectTo !== '' ? $redirectTo : kleer_auth_default_redirect());
    exit;
});

/* -------------------------------------------------------------------------
 * Helper dùng chung
 * ---------------------------------------------------------------------- */

function kleer_auth_page_url(): string
{
    return home_url('/' . KLEER_AUTH_PAGE_SLUG . '/');
}

function kleer_auth_default_redirect(): string
{
    if (function_exists('wc_get_page_permalink')) {
        $url = wc_get_page_permalink('myaccount');
        if (is_string($url) && $url !== '') {
            return $url;
        }
    }

    return home_url('/my-account/');
}

/**
 * Chỉ cho phép redirect về chính site và không quay lại trang đăng nhập.
 */
function kleer_auth_sanitize_redirect(string $raw, string $fallback = ''): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return $fallback;
    }

    $target = wp_validate_redirect(esc_url_raw($raw), '');
    if ($target === '') {
        return $fallback;
    }

    $homeHost   = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $targetHost = wp_parse_url($target, PHP_URL_HOST);
    if (is_string($targetHost) && $targetHost !== '' && $targetHost !== $homeHost) {
        return $fallback;
    }

    $targetPath = (string) (wp_parse_url($target, PHP_URL_PATH) ?: '');
    $authPath   = (string) (wp_parse_url(kleer_auth_page_url(), PHP_URL_PATH) ?: '/' . KLEER_AUTH_PAGE_SLUG . '/');
    if (rtrim($targetPath, '/') === rtrim($authPath, '/')) {
        return $fallback;
    }

    return $target;
}

function kleer_auth_post_raw(string $key): string
{
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
        return '';
    }

    return (string) wp_unslash($_POST[$key]);
}

function kleer_auth_post_string(string $key): string
{
    return trim(sanitize_text_field(kleer_auth_post_raw($key)));
}

function kleer_auth_get_string(string $key): string
{
    if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
        return '';
    }

    return trim(sanitize_text_field((string) wp_unslash($_GET[$key])));
}

function kleer_auth_client_ip(): string
{
    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

    return $ip !== '' ? sanitize_text_field($ip) : 'unknown';
}

/* -------------------------------------------------------------------------
 * Nhận diện Email / Số điện thoại
 * ---------------------------------------------------------------------- */

/**
 * Chuẩn hóa số điện thoại Việt Nam về dạng 0xxxxxxxxx.
 * Hỗ trợ +84/84, khoảng trắng, dấu chấm, gạch nối, ngoặc đơn.
 */
function kleer_auth_normalize_phone(string $raw): string
{
    $digits = preg_replace('/[\s.\-()]+/u', '', trim($raw));
    if (!is_string($digits) || $digits === '') {
        return '';
    }

    if (str_starts_with($digits, '+84')) {
        $digits = '0' . substr($digits, 3);
    } elseif (str_starts_with($digits, '84')) {
        $digits = '0' . substr($digits, 2);
    }

    if (preg_match('/^(0(?:3|5|7|8|9)\d{8}|02\d{9})$/', $digits) === 1) {
        return $digits;
    }

    return '';
}

/**
 * @return array{type: string, value: string}
 */
function kleer_auth_detect_identifier(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return ['type' => 'invalid', 'value' => ''];
    }

    if (str_contains($raw, '@')) {
        $email = strtolower((string) sanitize_email($raw));
        if ($email !== '' && is_email($email)) {
            return ['type' => 'email', 'value' => $email];
        }

        return ['type' => 'invalid', 'value' => ''];
    }

    $phone = kleer_auth_normalize_phone($raw);
    if ($phone !== '') {
        return ['type' => 'phone', 'value' => $phone];
    }

    return ['type' => 'invalid', 'value' => ''];
}

/**
 * @return list<string>
 */
function kleer_auth_phone_variants(string $phone): array
{
    $variants = [$phone];
    if (str_starts_with($phone, '0')) {
        $rest       = substr($phone, 1);
        $variants[] = '+84' . $rest;
        $variants[] = '84' . $rest;
    }

    return array_values(array_unique($variants));
}

function kleer_auth_find_user_by_phone(string $phone): ?\WP_User
{
    foreach (kleer_auth_phone_variants($phone) as $candidate) {
        $user = get_user_by('login', $candidate);
        if ($user instanceof \WP_User) {
            return $user;
        }
    }

    $variants = kleer_auth_phone_variants($phone);
    $users    = get_users([
        'number'     => 1,
        'orderby'    => 'ID',
        'order'      => 'ASC',
        'fields'     => 'all',
        'meta_query' => [
            'relation' => 'OR',
            [
                'key'     => 'kleer_phone',
                'value'   => $variants,
                'compare' => 'IN',
            ],
            [
                'key'     => 'billing_phone',
                'value'   => $variants,
                'compare' => 'IN',
            ],
        ],
    ]);

    if (is_array($users) && isset($users[0]) && $users[0] instanceof \WP_User) {
        return $users[0];
    }

    return null;
}

function kleer_auth_find_user(string $type, string $value): ?\WP_User
{
    if ($type === 'email') {
        $user = get_user_by('email', $value);

        return $user instanceof \WP_User ? $user : null;
    }

    if ($type === 'phone') {
        return kleer_auth_find_user_by_phone($value);
    }

    return null;
}

/**
 * Cho phép đăng nhập bằng số điện thoại ở mọi form WordPress/WooCommerce
 * (kể cả form đăng nhập mặc định của WooCommerce tại /my-account/).
 */
add_filter('authenticate', __NAMESPACE__ . '\\kleer_auth_authenticate_phone', 25, 3);
function kleer_auth_authenticate_phone(mixed $user, mixed $username, mixed $password): mixed
{
    if (
        $user instanceof \WP_User
        || !is_string($username)
        || $username === ''
        || !is_string($password)
        || $password === ''
    ) {
        return $user;
    }

    $identifier = kleer_auth_detect_identifier($username);
    if ($identifier['type'] !== 'phone') {
        return $user;
    }

    $found = kleer_auth_find_user_by_phone($identifier['value']);
    if (!$found instanceof \WP_User) {
        return $user;
    }

    if (wp_check_password($password, $found->user_pass, $found->ID)) {
        return $found;
    }

    return new \WP_Error(
        'invalid_credentials',
        __('Email/số điện thoại hoặc mật khẩu không đúng. Vui lòng thử lại.', 'kleer-theme')
    );
}

/* -------------------------------------------------------------------------
 * Rate limit & thông báo
 * ---------------------------------------------------------------------- */

function kleer_auth_rate_key(string $bucket, string $ip): string
{
    return 'kleer_auth_rl_' . substr(hash('sha256', $bucket . '|' . $ip), 0, 32);
}

function kleer_auth_rate_allow(string $bucket, string $ip, int $max, int $window): bool
{
    $key   = kleer_auth_rate_key($bucket, $ip);
    $count = (int) get_transient($key);
    if ($count >= $max) {
        return false;
    }

    set_transient($key, $count + 1, $window);

    return true;
}

function kleer_auth_rate_clear(string $bucket, string $ip): void
{
    delete_transient(kleer_auth_rate_key($bucket, $ip));
}

function kleer_auth_error_message(string $code): string
{
    $messages = [
        'security_error'         => 'Phiên làm việc đã hết hạn. Vui lòng thử lại.',
        'rate_limited'           => 'Bạn đã thử quá nhiều lần. Vui lòng chờ ít phút rồi thử lại.',
        'missing_fields'         => 'Vui lòng nhập đầy đủ thông tin bắt buộc.',
        'invalid_identifier'     => 'Vui lòng nhập email/Gmail hoặc số điện thoại Việt Nam hợp lệ.',
        'invalid_credentials'    => 'Email/Gmail, số điện thoại hoặc mật khẩu không đúng. Vui lòng thử lại.',
        'invalid_name'           => 'Vui lòng nhập họ và tên hợp lệ (từ 2 đến 100 ký tự).',
        'weak_password'          => 'Mật khẩu cần có ít nhất 8 ký tự.',
        'password_mismatch'      => 'Mật khẩu xác nhận không khớp. Vui lòng nhập lại.',
        'terms_required'         => 'Vui lòng đồng ý với Điều khoản sử dụng và Chính sách bảo mật.',
        'account_exists'         => 'Email hoặc số điện thoại này đã được đăng ký. Hãy đăng nhập hoặc dùng thông tin khác.',
        'registration_failed'    => 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau.',
        'google_not_configured'  => 'Đăng nhập bằng Google chưa được cấu hình cho cửa hàng.',
        'google_cancelled'       => 'Bạn đã hủy đăng nhập bằng Google.',
        'google_session_expired' => 'Phiên đăng nhập Google đã hết hạn. Vui lòng thử lại.',
        'google_failed'          => 'Không thể xác thực tài khoản Google. Vui lòng thử lại.',
    ];

    return $messages[$code] ?? 'Đã có lỗi xảy ra. Vui lòng thử lại.';
}

function kleer_auth_notice_message(string $code): string
{
    $messages = [
        'logged_out' => 'Bạn đã đăng xuất khỏi tài khoản.',
    ];

    return $messages[$code] ?? '';
}

/**
 * Lưu lỗi (và dữ liệu form cũ, trừ mật khẩu) vào transient một lần rồi quay lại trang đăng nhập.
 *
 * @param array<string, string> $old
 */
function kleer_auth_fail(string $tab, string $error, array $old = [], string $redirectTo = ''): void
{
    $tab  = $tab === 'register' ? 'register' : 'login';
    $args = ['tab' => $tab];

    if ($old !== []) {
        $token   = wp_generate_password(24, false, false);
        $payload = array_merge($old, [
            'tab'         => $tab,
            'error'       => $error,
            'redirect_to' => $redirectTo,
        ]);
        set_transient('kleer_auth_state_' . $token, $payload, 10 * MINUTE_IN_SECONDS);
        $args['state'] = $token;
    } else {
        $args['auth_error'] = $error;
        if ($redirectTo !== '') {
            $args['redirect_to'] = $redirectTo;
        }
    }

    wp_safe_redirect(add_query_arg($args, kleer_auth_page_url()));
    exit;
}

/**
 * @return array{tab: string, error: string, notice: string, identifier: string, full_name: string, redirect_to: string}
 */
function kleer_auth_pull_state(): array
{
    $state = [
        'tab'         => '',
        'error'       => '',
        'notice'      => '',
        'identifier'  => '',
        'full_name'   => '',
        'redirect_to' => '',
    ];

    $token = preg_replace('/[^A-Za-z0-9]/', '', kleer_auth_get_string('state')) ?? '';
    if ($token !== '') {
        $stored = get_transient('kleer_auth_state_' . $token);
        if (is_array($stored)) {
            foreach (['tab', 'error', 'notice', 'identifier', 'full_name', 'redirect_to'] as $key) {
                if (isset($stored[$key]) && is_string($stored[$key])) {
                    $state[$key] = $stored[$key];
                }
            }
            delete_transient('kleer_auth_state_' . $token);
        }
    }

    $tab = kleer_auth_get_string('tab');
    if ($tab === 'register') {
        $state['tab'] = 'register';
    } elseif ($tab === 'login' && $state['tab'] === '') {
        $state['tab'] = 'login';
    }

    $error = kleer_auth_get_string('auth_error');
    if ($error !== '') {
        $state['error'] = $error;
    }

    $notice = kleer_auth_get_string('auth_notice');
    if ($notice !== '') {
        $state['notice'] = $notice;
    }

    if (isset($_GET['redirect_to']) && is_string($_GET['redirect_to'])) {
        $validated = kleer_auth_sanitize_redirect((string) wp_unslash($_GET['redirect_to']), '');
        if ($validated !== '') {
            $state['redirect_to'] = $validated;
        }
    }

    $state['error']       = sanitize_key((string) $state['error']);
    $state['notice']      = sanitize_key((string) $state['notice']);
    $state['identifier']  = sanitize_text_field((string) $state['identifier']);
    $state['full_name']   = sanitize_text_field((string) $state['full_name']);
    $state['redirect_to'] = kleer_auth_sanitize_redirect((string) $state['redirect_to'], '');

    return $state;
}

/* -------------------------------------------------------------------------
 * Tạo tài khoản
 * ---------------------------------------------------------------------- */

/**
 * @return array{first_name: string, last_name: string}
 */
function kleer_auth_split_name(string $fullName): array
{
    $parts = preg_split('/\s+/u', trim($fullName));
    if (!is_array($parts) || $parts === []) {
        return ['first_name' => '', 'last_name' => ''];
    }

    if (count($parts) === 1) {
        return ['first_name' => (string) $parts[0], 'last_name' => ''];
    }

    $lastName  = (string) array_pop($parts);
    $firstName = implode(' ', $parts);

    return ['first_name' => $firstName, 'last_name' => $lastName];
}

function kleer_auth_unique_login(string $base): string
{
    $clean = sanitize_user($base, true);
    if ($clean === '') {
        $clean = 'kleer_customer';
    }
    if (strlen($clean) > 50) {
        $clean = substr($clean, 0, 50);
    }

    $candidate = $clean;
    $suffix    = 2;
    while (username_exists($candidate)) {
        $candidate = $clean . $suffix;
        $suffix++;
    }

    return $candidate;
}

function kleer_auth_phone_placeholder_email(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    $base   = 'phone-' . ($digits !== '' ? $digits : 'user');
    $domain = 'phone.kleer.local';
    $email  = $base . '@' . $domain;
    $suffix = 1;

    while (email_exists($email)) {
        $suffix++;
        $email = $base . '-' . $suffix . '@' . $domain;
    }

    return $email;
}

/**
 * Không điền sẵn email nội bộ của tài khoản đăng ký bằng SĐT vào form thanh toán.
 * Khách sẽ tự nhập email nhận đơn hàng thật khi đặt hàng.
 */
add_filter('woocommerce_checkout_get_value', static function (mixed $value, mixed $input): mixed {
    if (
        $input === 'billing_email'
        && is_string($value)
        && str_ends_with(strtolower($value), '@phone.kleer.local')
    ) {
        return '';
    }

    return $value;
}, 10, 2);

/**
 * @param array<string, mixed> $args
 */
function kleer_auth_create_customer(array $args): int|\WP_Error
{
    $fullName  = trim((string) ($args['full_name'] ?? ''));
    $email     = strtolower(trim((string) ($args['email'] ?? '')));
    $phone     = (string) ($args['phone'] ?? '');
    $password  = (string) ($args['password'] ?? '');
    $loginBase = (string) ($args['user_login'] ?? $email);
    $name      = kleer_auth_split_name($fullName);
    $role      = get_role('customer') instanceof \WP_Role ? 'customer' : (string) get_option('default_role', 'subscriber');

    $userdata = [
        'user_login'   => kleer_auth_unique_login($loginBase),
        'user_pass'    => $password,
        'user_email'   => $email,
        'display_name' => $fullName !== '' ? $fullName : $loginBase,
        'nickname'     => $fullName !== '' ? $fullName : $loginBase,
        'first_name'   => $name['first_name'],
        'last_name'    => $name['last_name'],
        'role'         => $role,
    ];

    $userId = wp_insert_user($userdata);
    if (is_wp_error($userId)) {
        return $userId;
    }

    $userId = (int) $userId;
    update_user_meta($userId, 'billing_first_name', $name['first_name']);
    update_user_meta($userId, 'billing_last_name', $name['last_name']);

    if ($phone !== '') {
        update_user_meta($userId, 'kleer_phone', $phone);
        update_user_meta($userId, 'billing_phone', $phone);
    }

    update_user_meta($userId, 'kleer_account_type', (string) ($args['account_type'] ?? 'email'));

    if (!empty($args['google_sub'])) {
        update_user_meta($userId, 'kleer_google_sub', (string) $args['google_sub']);
    }

    return $userId;
}

function kleer_auth_log_in_user(\WP_User $user, bool $remember = true): void
{
    wp_clear_auth_cookie();
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, $remember, is_ssl());
    do_action('wp_login', $user->user_login, $user);
}

/* -------------------------------------------------------------------------
 * Xử lý form Đăng nhập
 * ---------------------------------------------------------------------- */

add_action('admin_post_nopriv_kleer_auth_login', __NAMESPACE__ . '\\kleer_auth_handle_login');
add_action('admin_post_kleer_auth_login', __NAMESPACE__ . '\\kleer_auth_handle_login');
function kleer_auth_handle_login(): void
{
    $identifierRaw = kleer_auth_post_string('identifier');
    $redirectRaw   = kleer_auth_post_string('redirect_to');
    $redirectTo    = kleer_auth_sanitize_redirect($redirectRaw, kleer_auth_default_redirect());
    $old           = ['identifier' => $identifierRaw];

    $nonce = kleer_auth_post_string('_wpnonce');
    if (!wp_verify_nonce($nonce, 'kleer_auth_login')) {
        kleer_auth_fail('login', 'security_error', $old, $redirectRaw);
    }

    $password = kleer_auth_post_raw('password');
    $remember = kleer_auth_post_raw('remember') !== '';
    $ip       = kleer_auth_client_ip();

    if (!kleer_auth_rate_allow('login', $ip, 10, 10 * MINUTE_IN_SECONDS)) {
        kleer_auth_fail('login', 'rate_limited', $old, $redirectRaw);
    }

    if ($identifierRaw === '' || $password === '') {
        kleer_auth_fail('login', 'missing_fields', $old, $redirectRaw);
    }

    $identifier = kleer_auth_detect_identifier($identifierRaw);
    if ($identifier['type'] === 'invalid') {
        kleer_auth_fail('login', 'invalid_identifier', $old, $redirectRaw);
    }

    $found = kleer_auth_find_user($identifier['type'], $identifier['value']);
    if (!$found instanceof \WP_User) {
        kleer_auth_fail('login', 'invalid_credentials', $old, $redirectRaw);
    }

    $signedIn = wp_signon([
        'user_login'    => $found->user_login,
        'user_password' => $password,
        'remember'      => $remember,
    ]);

    if (is_wp_error($signedIn) || !$signedIn instanceof \WP_User) {
        kleer_auth_fail('login', 'invalid_credentials', $old, $redirectRaw);
    }

    kleer_auth_rate_clear('login', $ip);
    wp_set_current_user($signedIn->ID);
    wp_safe_redirect($redirectTo);
    exit;
}

/* -------------------------------------------------------------------------
 * Xử lý form Đăng ký
 * ---------------------------------------------------------------------- */

add_action('admin_post_nopriv_kleer_auth_register', __NAMESPACE__ . '\\kleer_auth_handle_register');
add_action('admin_post_kleer_auth_register', __NAMESPACE__ . '\\kleer_auth_handle_register');
function kleer_auth_handle_register(): void
{
    $fullName      = kleer_auth_post_string('full_name');
    $identifierRaw = kleer_auth_post_string('identifier');
    $redirectRaw   = kleer_auth_post_string('redirect_to');
    $redirectTo    = kleer_auth_sanitize_redirect($redirectRaw, kleer_auth_default_redirect());
    $old           = ['full_name' => $fullName, 'identifier' => $identifierRaw];

    $nonce = kleer_auth_post_string('_wpnonce');
    if (!wp_verify_nonce($nonce, 'kleer_auth_register')) {
        kleer_auth_fail('register', 'security_error', $old, $redirectRaw);
    }

    $password = kleer_auth_post_raw('password');
    $confirm  = kleer_auth_post_raw('password_confirm');
    $ip       = kleer_auth_client_ip();

    if (!kleer_auth_rate_allow('register', $ip, 5, 15 * MINUTE_IN_SECONDS)) {
        kleer_auth_fail('register', 'rate_limited', $old, $redirectRaw);
    }

    if ($fullName === '' || $identifierRaw === '' || $password === '' || $confirm === '') {
        kleer_auth_fail('register', 'missing_fields', $old, $redirectRaw);
    }

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
        kleer_auth_fail('register', 'invalid_name', $old, $redirectRaw);
    }

    if (strlen($password) < 8) {
        kleer_auth_fail('register', 'weak_password', $old, $redirectRaw);
    }

    if (!hash_equals($password, $confirm)) {
        kleer_auth_fail('register', 'password_mismatch', $old, $redirectRaw);
    }

    if (kleer_auth_post_raw('terms') === '') {
        kleer_auth_fail('register', 'terms_required', $old, $redirectRaw);
    }

    $identifier = kleer_auth_detect_identifier($identifierRaw);
    if ($identifier['type'] === 'invalid') {
        kleer_auth_fail('register', 'invalid_identifier', $old, $redirectRaw);
    }

    if ($identifier['type'] === 'email') {
        $email = $identifier['value'];
        if (str_ends_with($email, '@phone.kleer.local')) {
            kleer_auth_fail('register', 'invalid_identifier', $old, $redirectRaw);
        }
        if (email_exists($email) || username_exists($email)) {
            kleer_auth_fail('register', 'account_exists', $old, $redirectRaw);
        }
        $phone       = '';
        $loginBase   = $email;
        $accountType = 'email';
    } else {
        $phone = $identifier['value'];
        if (kleer_auth_find_user_by_phone($phone) instanceof \WP_User) {
            kleer_auth_fail('register', 'account_exists', $old, $redirectRaw);
        }
        $email       = kleer_auth_phone_placeholder_email($phone);
        $loginBase   = $phone;
        $accountType = 'phone';
    }

    $userId = kleer_auth_create_customer([
        'full_name'    => $fullName,
        'email'        => $email,
        'phone'        => $phone,
        'password'     => $password,
        'user_login'   => $loginBase,
        'account_type' => $accountType,
    ]);

    if (is_wp_error($userId)) {
        $code     = $userId->get_error_code();
        $mapped   = in_array($code, ['existing_user_email', 'existing_user_login'], true) ? 'account_exists' : 'registration_failed';
        kleer_auth_fail('register', $mapped, $old, $redirectRaw);
    }

    $user = get_userdata((int) $userId);
    if (!$user instanceof \WP_User) {
        kleer_auth_fail('register', 'registration_failed', $old, $redirectRaw);
    }

    kleer_auth_log_in_user($user, true);

    if (function_exists('wc_add_notice') && function_exists('WC') && WC()->session) {
        wc_add_notice('Tạo tài khoản thành công. Chào mừng bạn đến với KLEER!', 'success');
    }

    wp_safe_redirect($redirectTo);
    exit;
}

/* -------------------------------------------------------------------------
 * Đăng nhập Google OAuth (tùy chọn)
 * ---------------------------------------------------------------------- */

/**
 * @return array{client_id: string, client_secret: string, enabled: bool}
 */
function kleer_auth_google_config(): array
{
    $read = static function (string $constant, string $env, string $option): string {
        if (defined($constant)) {
            $value = constant($constant);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        $envValue = getenv($env);
        if (is_string($envValue) && trim($envValue) !== '') {
            return trim($envValue);
        }

        $optionValue = get_option($option, '');

        return is_string($optionValue) ? trim($optionValue) : '';
    };

    $clientId     = $read('KLEER_GOOGLE_CLIENT_ID', 'KLEER_GOOGLE_CLIENT_ID', 'kleer_google_client_id');
    $clientSecret = $read('KLEER_GOOGLE_CLIENT_SECRET', 'KLEER_GOOGLE_CLIENT_SECRET', 'kleer_google_client_secret');

    return [
        'client_id'     => $clientId,
        'client_secret' => $clientSecret,
        'enabled'       => $clientId !== '' && $clientSecret !== '',
    ];
}

function kleer_auth_google_redirect_uri(): string
{
    return admin_url('admin-post.php?action=kleer_google_callback');
}

function kleer_auth_google_start_url(string $redirectTo = ''): string
{
    $args = [
        'action'   => 'kleer_google_login',
        '_wpnonce' => wp_create_nonce('kleer_google_login'),
    ];
    if ($redirectTo !== '') {
        $args['redirect_to'] = $redirectTo;
    }

    return add_query_arg($args, admin_url('admin-post.php'));
}

add_action('admin_post_nopriv_kleer_google_login', __NAMESPACE__ . '\\kleer_auth_google_login');
add_action('admin_post_kleer_google_login', __NAMESPACE__ . '\\kleer_auth_google_login');
function kleer_auth_google_login(): void
{
    $config = kleer_auth_google_config();
    if (!$config['enabled']) {
        kleer_auth_fail('login', 'google_not_configured');
    }

    $nonce = kleer_auth_get_string('_wpnonce');
    if (!wp_verify_nonce($nonce, 'kleer_google_login')) {
        kleer_auth_fail('login', 'security_error');
    }

    $redirectRaw = '';
    if (isset($_GET['redirect_to']) && is_string($_GET['redirect_to'])) {
        $redirectRaw = (string) wp_unslash($_GET['redirect_to']);
    }
    $redirectTo = kleer_auth_sanitize_redirect($redirectRaw, kleer_auth_default_redirect());

    $state = wp_generate_password(32, false, false);
    set_transient('kleer_google_state_' . $state, [
        'redirect_to' => $redirectTo,
        'created_at'  => time(),
    ], 10 * MINUTE_IN_SECONDS);

    $authUrl = add_query_arg([
        'client_id'     => $config['client_id'],
        'redirect_uri'  => kleer_auth_google_redirect_uri(),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
        'access_type'   => 'online',
    ], 'https://accounts.google.com/o/oauth2/v2/auth');

    wp_redirect($authUrl);
    exit;
}

add_action('admin_post_nopriv_kleer_google_callback', __NAMESPACE__ . '\\kleer_auth_google_callback');
add_action('admin_post_kleer_google_callback', __NAMESPACE__ . '\\kleer_auth_google_callback');
function kleer_auth_google_callback(): void
{
    $config = kleer_auth_google_config();
    if (!$config['enabled']) {
        kleer_auth_fail('login', 'google_not_configured');
    }

    $state = preg_replace('/[^A-Za-z0-9]/', '', kleer_auth_get_string('state')) ?? '';
    if ($state === '') {
        kleer_auth_fail('login', 'google_session_expired');
    }

    $stored = get_transient('kleer_google_state_' . $state);
    if (!is_array($stored)) {
        kleer_auth_fail('login', 'google_session_expired');
    }
    delete_transient('kleer_google_state_' . $state);

    $redirectTo = kleer_auth_sanitize_redirect((string) ($stored['redirect_to'] ?? ''), kleer_auth_default_redirect());

    if (isset($_GET['error']) && is_string($_GET['error']) && $_GET['error'] !== '') {
        kleer_auth_fail('login', 'google_cancelled', [], $redirectTo);
    }

    $code = kleer_auth_get_string('code');
    if ($code === '') {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $tokenResponse = wp_remote_post('https://oauth2.googleapis.com/token', [
        'timeout' => 15,
        'body'    => [
            'code'          => $code,
            'client_id'     => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri'  => kleer_auth_google_redirect_uri(),
            'grant_type'    => 'authorization_code',
        ],
    ]);

    if (is_wp_error($tokenResponse) || (int) wp_remote_retrieve_response_code($tokenResponse) !== 200) {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $tokenData = json_decode((string) wp_remote_retrieve_body($tokenResponse), true);
    $idToken   = is_array($tokenData) && isset($tokenData['id_token']) && is_string($tokenData['id_token'])
        ? $tokenData['id_token']
        : '';

    if ($idToken === '') {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $verifyResponse = wp_remote_get(
        add_query_arg('id_token', $idToken, 'https://oauth2.googleapis.com/tokeninfo'),
        ['timeout' => 15]
    );

    if (is_wp_error($verifyResponse) || (int) wp_remote_retrieve_response_code($verifyResponse) !== 200) {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $profile = json_decode((string) wp_remote_retrieve_body($verifyResponse), true);
    if (!is_array($profile)) {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $email    = isset($profile['email']) && is_string($profile['email']) ? strtolower(trim($profile['email'])) : '';
    $issuer   = isset($profile['iss']) && is_string($profile['iss']) ? $profile['iss'] : '';
    $audience = isset($profile['aud']) && is_string($profile['aud']) ? $profile['aud'] : '';
    $expires  = isset($profile['exp']) ? (int) $profile['exp'] : 0;
    $verified = $profile['email_verified'] ?? false;
    $isVerified = $verified === true || $verified === 'true' || $verified === 1 || $verified === '1';

    if (
        $email === ''
        || !is_email($email)
        || !in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)
        || $audience !== $config['client_id']
        || $expires <= time()
        || !$isVerified
    ) {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    $sub      = isset($profile['sub']) && is_string($profile['sub']) ? $profile['sub'] : '';
    $fullName = isset($profile['name']) && is_string($profile['name']) ? sanitize_text_field($profile['name']) : '';
    if ($fullName === '') {
        $fullName = $email;
    }

    $user = get_user_by('email', $email);
    if (!$user instanceof \WP_User) {
        $userId = kleer_auth_create_customer([
            'full_name'    => $fullName,
            'email'        => $email,
            'phone'        => '',
            'password'     => wp_generate_password(32, true, true),
            'user_login'   => $email,
            'account_type' => 'google',
            'google_sub'   => $sub,
        ]);

        if (is_wp_error($userId)) {
            kleer_auth_fail('login', 'google_failed', [], $redirectTo);
        }

        $user = get_userdata((int) $userId);
    } elseif ($sub !== '' && get_user_meta($user->ID, 'kleer_google_sub', true) === '') {
        update_user_meta($user->ID, 'kleer_google_sub', $sub);
    }

    if (!$user instanceof \WP_User) {
        kleer_auth_fail('login', 'google_failed', [], $redirectTo);
    }

    kleer_auth_log_in_user($user, true);
    wp_safe_redirect($redirectTo);
    exit;
}
