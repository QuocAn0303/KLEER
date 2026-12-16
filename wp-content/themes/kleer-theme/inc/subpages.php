<?php
declare(strict_types=1);
namespace KleerTheme;
defined('ABSPATH') || exit;

// Run once after theme setup; never flush rewrites on every request.
add_action('init', static function (): void {
    if (get_option('kleer_subpages_ready_v4') === 'yes') {
        return;
    }
    foreach (['shop' => 'Sản phẩm', 'quiz' => 'Chẩn đoán da sinh học', 'about' => 'Về chúng tôi', 'contact' => 'Liên hệ & Đổi trả 7 ngày'] as $slug => $title) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        $id = $page ? $page->ID : wp_insert_post(['post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish', 'post_type' => 'page'], true);
        if (is_wp_error($id) || !$id) {
            return; // Retry rather than marking an incomplete setup as ready.
        }
        if ($page && $page->post_status !== 'publish') {
            if (is_wp_error(wp_update_post(['ID' => $id, 'post_status' => 'publish'], true))) {
                return;
            }
        }
        if ($slug === 'shop' && !get_option('woocommerce_shop_page_id')) {
            update_option('woocommerce_shop_page_id', (int) $id);
        }
        if ((int) get_option('page_on_front') === (int) $id) {
            update_option('page_on_front', 0);
            update_option('show_on_front', 'posts');
        }
    }
    if (!get_option('permalink_structure')) {
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure('/%postname%/');
    }
    add_rewrite_rule('^product/?$', 'index.php?post_type=product', 'top');
    flush_rewrite_rules(false);
    update_option('kleer_subpages_ready_v4', 'yes');
}, 30);

add_action('init', static function (): void {
    add_rewrite_rule('^product/?$', 'index.php?post_type=product', 'top');
}, 10);

// Independent migration so existing installations also receive legal & policy pages (no 404 footer links).
add_action('init', static function (): void {
    if (get_option('kleer_legal_pages_ready_v1') === 'yes') {
        return;
    }
    $legalPages = [
        'chinh-sach-giao-hang' => 'Chính sách giao hàng',
        'chinh-sach-bao-mat' => 'Tiêu chuẩn riêng tư & Chính sách bảo mật',
        'dieu-khoan' => 'Điều khoản sử dụng công thức',
    ];
    $createdAny = false;
    foreach ($legalPages as $slug => $title) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if (!$page) {
            $id = wp_insert_post([
                'post_title' => $title,
                'post_name' => $slug,
                'post_status' => 'publish',
                'post_type' => 'page',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ], true);
            if (is_wp_error($id) || !$id) {
                return;
            }
            $createdAny = true;
        }
    }
    if ($createdAny) {
        flush_rewrite_rules(false);
    }
    update_option('kleer_legal_pages_ready_v1', 'yes');
}, 31);

add_filter('template_include', static function (string $template): string {
<<<<<<< HEAD
    foreach (['quiz', 'about', 'contact', 'chinh-sach-giao-hang', 'chinh-sach-bao-mat', 'dieu-khoan', 'doi-tra'] as $slug) {
        if (is_page($slug)) {
            $candidate = get_template_directory() . '/page-' . $slug . '.php';
            if (file_exists($candidate)) {
                return $candidate;
            }
        }
    }
    return $template;
}, 1000);

add_action('init', static function (): void {
    if (get_option('kleer_returns_page_ready_v1') === 'yes') return;
    if (!get_page_by_path('doi-tra', OBJECT, 'page')) {
        $id = wp_insert_post(['post_title' => 'Đổi trả & Store Credit', 'post_name' => 'doi-tra', 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed'], true);
        if (is_wp_error($id) || !$id) return;
        flush_rewrite_rules(false);
    }
    update_option('kleer_returns_page_ready_v1', 'yes');
}, 32);

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style('kleer-subpages', get_template_directory_uri() . '/assets/css/subpages.css', ['kleer-global'], (string) filemtime(__DIR__ . '/../assets/css/subpages.css'));
    if (is_page(['chinh-sach-giao-hang', 'chinh-sach-bao-mat', 'dieu-khoan'])) {
        wp_enqueue_style('kleer-shipping-policy', get_template_directory_uri() . '/assets/css/shipping-policy.css', ['kleer-global'], (string) filemtime(__DIR__ . '/../assets/css/shipping-policy.css'));
    }
    if (is_page('quiz')) {
        wp_enqueue_style('kleer-homepage-style', get_template_directory_uri() . '/assets/css/home.css', ['kleer-global'], (string) filemtime(__DIR__ . '/../assets/css/home.css'));
    }
    wp_enqueue_script('kleer-subpages', get_template_directory_uri() . '/assets/js/subpages.js', [], (string) filemtime(__DIR__ . '/../assets/js/subpages.js'), true);
}, 30);

function product_card(\WC_Product $product): void
{
    if (!class_exists('\\Kleer\\Support\\ProductCardPresenter')) {
        return;
    }
    $item = \Kleer\Support\ProductCardPresenter::present($product);
    get_template_part('template-parts/apple-product-card', null, ['item' => $item, 'product' => $product]);
}
