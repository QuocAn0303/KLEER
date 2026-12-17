<?php

declare(strict_types=1);

/**
 * Isolated test suite for CRM A8: KLEER WordPress & WooCommerce -> Odoo 20 JSON-2 & On webhook.
 *
 * Run via CLI: php wp-content/plugins/kleer-plugin/tests/run_odoo_a8_tests.php
 */

require __DIR__ . '/run_tests.php';

use Kleer\Services\ContactService;
use Kleer\Services\LeadWebhookService;
use Kleer\Services\OdooClient;
use Kleer\Services\OdooLeadWebhookService;
use Kleer\Services\OdooOrderSyncService;

echo "\n22. Testing CRM A8 OdooClient, OdooLeadWebhookService & OdooOrderSyncService...\n";

final class MockA8OrderProduct
{
    public function __construct(private string $sku) {}
    public function get_sku(): string { return $this->sku; }
}

final class MockA8OrderItem
{
    private ?MockA8OrderProduct $product;
    public function __construct(
        private int $quantity,
        private float $total,
        string $sku
    ) {
        $this->product = new MockA8OrderProduct($sku);
    }
    public function get_quantity(): int { return $this->quantity; }
    public function get_total(): float { return $this->total; }
    public function get_total_tax(): float { return 0.0; }
    public function get_product(): ?MockA8OrderProduct { return $this->product; }
}

final class MockA8WcOrder
{
    public int $id;
    public string $status = 'processing';
    public string $billingFirst = 'Nguyễn';
    public string $billingLast = 'Minh Anh';
    public string $billingEmail = 'MinhAnh@Example.com';
    public string $billingPhone = '0901 234 567';
    /** @var list<MockA8OrderItem> */
    public array $items = [];
    /** @var array<string, string> */
    public array $meta = [];
    public bool $metaSaved = false;

    public function __construct(int $id)
    {
        $this->id = $id;
        $this->items = [
            new MockA8OrderItem(1, 260000.0, 'KLR-76A0C3A9'),
            new MockA8OrderItem(2, 702000.0, 'KLR-80292699'),
        ];
    }

    public function get_id(): int { return $this->id; }
    public function get_status(): string { return $this->status; }
    public function get_billing_first_name(): string { return $this->billingFirst; }
    public function get_billing_last_name(): string { return $this->billingLast; }
    public function get_billing_email(): string { return $this->billingEmail; }
    public function get_billing_phone(): string { return $this->billingPhone; }
    public function get_shipping_phone(): string { return ''; }
    /** @return list<MockA8OrderItem> */
    public function get_items(string $type = 'line_item'): array { return $this->items; }
    public function update_meta_data(string $key, string $val): void { $this->meta[$key] = $val; }
    public function save_meta_data(): void { $this->metaSaved = true; }
}

// 22.1 OdooClient configuration & JSON-2 endpoint
$unconfiguredClient = new OdooClient('', '');
assert_true(!$unconfiguredClient->isConfigured(), 'OdooClient isConfigured() is false when credentials missing');
$unconfRes = $unconfiguredClient->call('res.partner', 'search_read', []);
assert_true($unconfRes['ok'] === false && $unconfRes['reason'] === 'not_configured', 'Unconfigured OdooClient returns not_configured');

$capturedCalls = [];
$clientWithExistingPartner = new OdooClient(
    'https://edu-uit-crm-aurafarming.odoo.com/',
    'test-api-key',
    8,
    static function (string $url, array $args) use (&$capturedCalls): array {
        $capturedCalls[] = ['url' => $url, 'args' => $args];
        if (str_ends_with($url, '/json/2/res.partner/search_read')) {
            return ['response' => ['code' => 200], 'body' => json_encode([['id' => 42, 'email' => 'minhanh@example.com']])];
        }
        return ['response' => ['code' => 200], 'body' => '[]'];
    }
);

assert_true($clientWithExistingPartner->isConfigured(), 'OdooClient trims slash and isConfigured()');
assert_true(
    $clientWithExistingPartner->json2Endpoint('sale.order', 'create') === 'https://edu-uit-crm-aurafarming.odoo.com/json/2/sale.order/create',
    'json2Endpoint formats /json/2/<model>/<method>'
);

// 22.2 Partner deduplication: existing email reuses ID 42 without calling create
$partnerId = $clientWithExistingPartner->findOrCreatePartner('Nguyễn Minh Anh', 'MinhAnh@Example.com', '0901234567');
assert_true($partnerId === 42, 'findOrCreatePartner reuses existing partner ID by case-insensitive email');
assert_true(count($capturedCalls) === 1, 'findOrCreatePartner does not call create when partner exists');
assert_true(($capturedCalls[0]['args']['headers']['Authorization'] ?? '') === 'bearer test-api-key', 'Sends Authorization: bearer header');

// 22.3 OdooLeadWebhookService via On webhook URL & ContactService
$leadCalls = [];
$leadClient = new OdooClient('', '', 8, static function (string $url, array $args) use (&$leadCalls): array {
    $leadCalls[] = ['url' => $url, 'args' => $args];
    return ['response' => ['code' => 200], 'body' => '{"status":"ok"}'];
});
$odooLeadSvc = new OdooLeadWebhookService($leadClient, 'https://edu-uit-crm-aurafarming.odoo.com/web/hook/test-hook', 1);
$contactSvc = new ContactService(new LeadWebhookService('', ''), $odooLeadSvc);

$notice = $contactSvc->submit([
    'name' => 'Trần Thu Hà',
    'email' => 'ha.tran@example.com',
    'phone' => '0912 345 678',
    'skin' => 'Da dầu',
    'message' => 'Cần tư vấn routine trị mụn dịu nhẹ',
], '127.0.0.99');

assert_true($notice === 'contact_sent', 'ContactService returns contact_sent when Odoo webhook succeeds');
assert_true(count($leadCalls) === 1, 'ContactService dispatches 1 POST to Odoo On webhook URL');
$leadPayload = json_decode($leadCalls[0]['args']['body'], true);
assert_true($leadPayload['contact_name'] === 'Trần Thu Hà', 'Lead payload preserves contact_name');
assert_true($leadPayload['email_from'] === 'ha.tran@example.com', 'Lead payload normalizes email_from');
assert_true($leadPayload['phone'] === '0912345678', 'Lead payload normalizes phone');
assert_true((int) $leadPayload['team_id'] === 1, 'Lead payload sets team_id');
assert_true(str_contains($leadPayload['description'], 'Da dầu'), 'Lead payload includes skin type in description');

// 22.4 OdooOrderSyncService: new order with 2 SKUs creates partner (if missing) + sale.order WC-9901
$orderCalls = [];
$orderClient = new OdooClient(
    'https://edu-uit-crm-aurafarming.odoo.com',
    'test-api-key',
    8,
    static function (string $url, array $args) use (&$orderCalls): array {
        $orderCalls[] = ['url' => $url, 'body' => json_decode((string) $args['body'], true)];
        if (str_ends_with($url, '/json/2/sale.order/search_read')) {
            return ['response' => ['code' => 200], 'body' => '[]'];
        }
        if (str_ends_with($url, '/json/2/product.product/search_read')) {
            return ['response' => ['code' => 200], 'body' => json_encode([
                ['id' => 101, 'default_code' => 'KLR-76A0C3A9'],
                ['id' => 102, 'default_code' => 'KLR-80292699'],
            ])];
        }
        if (str_ends_with($url, '/json/2/res.partner/search_read')) {
            return ['response' => ['code' => 200], 'body' => '[]'];
        }
        if (str_ends_with($url, '/json/2/res.partner/create')) {
            return ['response' => ['code' => 200], 'body' => '[77]'];
        }
        if (str_ends_with($url, '/json/2/sale.order/create')) {
            return ['response' => ['code' => 200], 'body' => '[505]'];
        }
        return ['response' => ['code' => 404], 'body' => '{}'];
    }
);

$orderSync = new OdooOrderSyncService($orderClient, 1);
$mockOrder = new MockA8WcOrder(9901);
$syncRes = $orderSync->syncOrder($mockOrder);

assert_true($syncRes['sent'] === true && $syncRes['duplicate'] === false, 'syncOrder creates new sale.order on Odoo');
assert_true($syncRes['clientOrderRef'] === 'WC-9901', 'syncOrder sets Customer Reference WC-9901');
assert_true($syncRes['partnerId'] === 77, 'syncOrder attaches created partner ID 77');
assert_true($syncRes['odooOrderId'] === 505, 'syncOrder extracts created sale.order ID 505');
assert_true($syncRes['lineCount'] === 2, 'syncOrder maps both SKU order lines');
assert_true($mockOrder->metaSaved && $mockOrder->meta['_kleer_odoo_sync_status'] === 'synced', 'syncOrder persists _kleer_odoo_sync_status');

$createOrderCall = $orderCalls[count($orderCalls) - 1]['body']['vals_list'][0];
assert_true($createOrderCall['client_order_ref'] === 'WC-9901', 'sale.order payload uses client_order_ref WC-9901');
assert_true(count($createOrderCall['order_line']) === 2, 'sale.order payload contains 2 order lines');
assert_true($createOrderCall['order_line'][0][2]['product_id'] === 101, 'Line 1 matches Odoo product 101');
assert_true($createOrderCall['order_line'][1][2]['product_id'] === 102 && (float) $createOrderCall['order_line'][1][2]['price_unit'] === 351000.0, 'Line 2 matches Odoo product 102 and unit price');

// 22.5 Idempotency: re-syncing existing WC-9901 skips create
$dupOrderClient = new OdooClient(
    'https://edu-uit-crm-aurafarming.odoo.com',
    'test-api-key',
    8,
    static function (string $url): array {
        if (str_ends_with($url, '/json/2/sale.order/search_read')) {
            return ['response' => ['code' => 200], 'body' => json_encode([['id' => 505]])];
        }
        throw new \RuntimeException('Unexpected extra API call on duplicate WC-9901');
    }
);
$dupSync = (new OdooOrderSyncService($dupOrderClient, 1))->syncOrder($mockOrder);
assert_true($dupSync['sent'] === true && $dupSync['duplicate'] === true && $dupSync['odooOrderId'] === 505, 'Duplicate WC-9901 short-circuits cleanly');

// 22.6 Fail-open on transport error
$errClient = new OdooClient(
    'https://edu-uit-crm-aurafarming.odoo.com',
    'test-api-key',
    8,
    static fn () => new WP_Error('http_request_failed', 'Timeout')
);
$errSync = (new OdooOrderSyncService($errClient, 1))->syncOrder(new MockA8WcOrder(9902));
assert_true($errSync['sent'] === false && $errSync['reason'] === 'no_matching_skus', 'Fail-open on transport error without throwing');

echo "\nOdoo A8 Verification: {$tests} assertions, {$failures} failures.\n";
exit($failures > 0 ? 1 : 0);
