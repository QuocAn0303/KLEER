<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Idempotent WooCommerce Shipping Zones provisioner for KLEER (L06).
 *
 * Ensures fresh installations (including init-scripts/01-init.sql where shipping tables are empty)
 * automatically receive realistic Vietnam shipping zones & free-shipping thresholds:
 *  - Zone 1: Nội thành TP. Hồ Chí Minh (VN:SG) — Flat rate 20.000đ, Free shipping >= 500.000đ
 *  - Zone 2: Toàn quốc Việt Nam (VN)            — Flat rate 35.000đ, Free shipping >= 500.000đ
 *
 * Layer: Service / Domain
 */
final class ShippingZoneService
{
    public const OPTION_READY = 'kleer_shipping_zones_ready_v2';
    public const HCMC_FEE = '20000';
    public const NATIONWIDE_FEE = '35000';
    public const FREE_SHIPPING_MIN = '500000';

    public function register(): void
    {
        add_action('woocommerce_init', [$this, 'ensureDefaultZones'], 25);
    }

    public function ensureDefaultZones(): void
    {
        if (!function_exists('get_option') || get_option(self::OPTION_READY) === 'yes') {
            return;
        }

        if (!class_exists('WC_Shipping_Zones') || !class_exists('WC_Shipping_Zone')) {
            return;
        }

        $existing = \WC_Shipping_Zones::get_zones();
        if (!empty($existing)) {
            update_option(self::OPTION_READY, 'yes');
            return;
        }

        // Zone 1: Nội thành TP. Hồ Chí Minh (VN + dải mã bưu chính TP.HCM 70000-769999)
        $hcmc = new \WC_Shipping_Zone();
        $hcmc->set_zone_name('Nội thành TP. Hồ Chí Minh');
        $hcmc->set_zone_order(1);
        $hcmc->add_location('VN', 'country');
        $hcmc->add_location('70000...769999', 'postcode');
        $hcmc->save();

        $hcmcFlatId = $hcmc->add_shipping_method('flat_rate');
        if ($hcmcFlatId) {
            update_option('woocommerce_flat_rate_' . $hcmcFlatId . '_settings', [
                'title' => 'Giao hàng tiêu chuẩn (Nội thành TP.HCM)',
                'tax_status' => 'none',
                'cost' => self::HCMC_FEE,
            ]);
        }

        $hcmcFreeId = $hcmc->add_shipping_method('free_shipping');
        if ($hcmcFreeId) {
            update_option('woocommerce_free_shipping_' . $hcmcFreeId . '_settings', [
                'title' => 'Miễn phí vận chuyển (Đơn từ 500.000đ)',
                'requires' => 'min_amount',
                'min_amount' => self::FREE_SHIPPING_MIN,
                'ignore_discounts' => 'no',
            ]);
        }

        // Zone 2: Toàn quốc Việt Nam (VN)
        $vn = new \WC_Shipping_Zone();
        $vn->set_zone_name('Toàn quốc (Việt Nam)');
        $vn->set_zone_order(2);
        $vn->add_location('VN', 'country');
        $vn->save();

        $vnFlatId = $vn->add_shipping_method('flat_rate');
        if ($vnFlatId) {
            update_option('woocommerce_flat_rate_' . $vnFlatId . '_settings', [
                'title' => 'Giao hàng tiêu chuẩn toàn quốc (GHN / GHTK)',
                'tax_status' => 'none',
                'cost' => self::NATIONWIDE_FEE,
            ]);
        }

        $vnFreeId = $vn->add_shipping_method('free_shipping');
        if ($vnFreeId) {
            update_option('woocommerce_free_shipping_' . $vnFreeId . '_settings', [
                'title' => 'Miễn phí vận chuyển (Đơn từ 500.000đ)',
                'requires' => 'min_amount',
                'min_amount' => self::FREE_SHIPPING_MIN,
                'ignore_discounts' => 'no',
            ]);
        }

        update_option(self::OPTION_READY, 'yes');
    }
}
