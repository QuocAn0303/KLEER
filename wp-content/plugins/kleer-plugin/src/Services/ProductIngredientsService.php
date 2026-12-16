<?php
declare(strict_types=1);
namespace Kleer\Services;
defined('ABSPATH') || exit;

final class ProductIngredientsService
{
    public function register(): void
    {
        add_action('woocommerce_product_options_general_product_data', [$this, 'fields']);
        add_action('woocommerce_admin_process_product_object', [$this, 'save']);
    }
    public function fields(): void
    {
        echo '<div class="options_group">';
        woocommerce_wp_textarea_input(['id' => '_kleer_inci_list', 'label' => 'Thành phần INCI đầy đủ', 'description' => 'Chép đúng danh sách từ bao bì hoặc nguồn chính thức, giữ nguyên thứ tự. Không thay bằng danh sách hoạt chất nổi bật.', 'desc_tip' => true]);
        woocommerce_wp_text_input(['id' => '_kleer_inci_source', 'label' => 'Nguồn thành phần', 'type' => 'url', 'description' => 'Đường dẫn sản phẩm của hãng / nguồn đã xác minh.']);
        echo '</div>';
    }
    public function save($product): void
    {
        if (!current_user_can('edit_post', $product->get_id())) return;
        if (isset($_POST['_kleer_inci_list']) && is_string($_POST['_kleer_inci_list'])) $product->update_meta_data('_kleer_inci_list', sanitize_textarea_field(wp_unslash($_POST['_kleer_inci_list'])));
        if (isset($_POST['_kleer_inci_source']) && is_string($_POST['_kleer_inci_source'])) $product->update_meta_data('_kleer_inci_source', esc_url_raw(wp_unslash($_POST['_kleer_inci_source'])));
    }
}
