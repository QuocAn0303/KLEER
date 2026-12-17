<?php

declare(strict_types=1);

namespace Kleer;

use Kleer\Endpoints\HealthEndpoints;
use Kleer\Endpoints\SkinQuizEndpoints;
use Kleer\Services\CartComboService;
use Kleer\Services\CatalogFilterService;
use Kleer\Services\ContactService;
use Kleer\Services\HposService;
use Kleer\Services\InstantRefundService;
use Kleer\Services\OdooOrderSyncService;
use Kleer\Services\OrderWebhookService;
use Kleer\Services\ShippingZoneService;
use Kleer\Support\Cache\CacheInvalidation;
use Kleer\Support\Cache\KleerCache;
use Kleer\Support\Cache\WooCommerceCompatibility;
use Kleer\Support\Cors\CorsService;
use Kleer\Taxonomy\TaxonomyRegistry;

// Prevent direct file access (Security Case)
defined('ABSPATH') || exit;

/**
 * Main Plugin lifecycle orchestrator (Singleton).
 *
 * Manages plugin lifecycle, activation, deactivation, and service registration.
 */
final class Plugin
{
    private static ?Plugin $instance = null;

    private ?CorsService $corsService = null;

    private ?WooCommerceCompatibility $woocommerceCompatibility = null;

    private ?CacheInvalidation $cacheInvalidation = null;

    private ?TaxonomyRegistry $taxonomyRegistry = null;

    private ?CartComboService $cartComboService = null;

    private ?HposService $hposService = null;

    private ?InstantRefundService $instantRefundService = null;

    private ?OrderWebhookService $orderWebhookService = null;

    private ?OdooOrderSyncService $odooOrderSyncService = null;


    /**
     * Get the singleton instance of the plugin.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Private constructor to enforce singleton pattern.
     */
    private function __construct()
    {
    }

    /**
     * Prevent cloning of the singleton instance.
     */
    private function __clone()
    {
    }

    /**
     * Prevent unserialization of the singleton instance.
     *
     * @throws \Exception
     */
    public function __wakeup(): void
    {
        throw new \Exception('Cannot unserialize singleton');
    }

    /**
     * Plugin activation hook callback.
     * Enforces environment compatibility (PHP >= 8.2) and flushes rewrite rules.
     */
    public static function activate(): void
    {
        $minPhpVersion = defined('KLEER_MIN_PHP_VERSION') ? KLEER_MIN_PHP_VERSION : '8.2';

        if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
            if (!function_exists('deactivate_plugins') && defined('ABSPATH')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            if (function_exists('deactivate_plugins') && defined('KLEER_PLUGIN_FILE')) {
                deactivate_plugins(plugin_basename(KLEER_PLUGIN_FILE));
            }

            $errorMessage = sprintf(
                'KLEER Plugin yêu cầu phiên bản PHP tối thiểu là %s. Phiên bản hiện tại của máy chủ là %s. Vui lòng nâng cấp PHP để kích hoạt plugin.',
                $minPhpVersion,
                PHP_VERSION
            );

            if (function_exists('wp_die')) {
                wp_die(
                    esc_html($errorMessage),
                    esc_html__('Lỗi kích hoạt Plugin', 'kleer-plugin'),
                    ['back_link' => true]
                );
            }

            throw new \RuntimeException($errorMessage);
        }

        // Flush rewrite rules on activation (executed only once)
        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }
    }

    /**
     * Plugin deactivation hook callback.
     * Flushes rewrite rules and clears temporary transients/caches.
     */
    public static function deactivate(): void
    {
        // Flush rewrite rules upon deactivation
        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }

        // Clean up temporary cache or transient data
        if (function_exists('delete_transient')) {
            delete_transient('kleer_plugin_cache');
        }
    }

    /**
     * Register endpoints, services, and hooks with WordPress.
     */
    public function register(): void
    {
        $this->corsService = new CorsService();
        $this->corsService->register();

        $this->woocommerceCompatibility = new WooCommerceCompatibility();
        $this->woocommerceCompatibility->register();

        $this->cacheInvalidation = new CacheInvalidation(KleerCache::fromEnvironment());
        $this->cacheInvalidation->register();
        foreach (['set_object_terms', 'created_term', 'edited_term', 'delete_term'] as $hook) {
            add_action($hook, [$this->cacheInvalidation, 'invalidateProductCache']);
        }

        $this->taxonomyRegistry = new TaxonomyRegistry();
        $this->taxonomyRegistry->register();

        $this->cartComboService = new CartComboService();
        $this->cartComboService->register();

        $this->hposService = new HposService();
        $this->hposService->register();

        $this->instantRefundService = new InstantRefundService();
        $this->instantRefundService->register();

        (new ShippingZoneService())->register();

        (new CatalogFilterService())->register();
        (new ContactService())->register();
        (new InstantRefundService())->register();
        (new \Kleer\Services\ReturnRequestService())->register();
        (new \Kleer\Services\ProductIngredientsService())->register();

        $this->orderWebhookService = new OrderWebhookService();
        $this->orderWebhookService->register();

        $this->odooOrderSyncService = new OdooOrderSyncService();
        $this->odooOrderSyncService->register();

        (new HealthEndpoints())->register();
        (new SkinQuizEndpoints())->register();
    }

    /**
     * CORS handler dang active, dung chokiem thu va cho tien ich noi bo.
     */
    public function corsService(): ?CorsService
    {
        return $this->corsService;
    }

    public function woocommerceCompatibility(): ?WooCommerceCompatibility
    {
        return $this->woocommerceCompatibility;
    }

    public function cacheInvalidation(): ?CacheInvalidation
    {
        return $this->cacheInvalidation;
    }

    public function taxonomyRegistry(): ?TaxonomyRegistry
    {
        return $this->taxonomyRegistry;
    }

    public function cartComboService(): ?CartComboService
    {
        return $this->cartComboService;
    }

    public function hposService(): ?HposService
    {
        return $this->hposService;
    }

    public function instantRefundService(): ?InstantRefundService
    {
        return $this->instantRefundService;
    }

    public function orderWebhookService(): ?OrderWebhookService
    {
        return $this->orderWebhookService;
    }

    public function odooOrderSyncService(): ?OdooOrderSyncService
    {
        return $this->odooOrderSyncService;
    }
}
