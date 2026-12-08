<?php

declare(strict_types=1);

/**
 * Isolated test suite for D2-03: KLEER -> Aduu ERP WooCommerce Order Webhook (HMAC-SHA256).
 *
 * Run via CLI: php wp-content/plugins/kleer-plugin/tests/run_order_webhook_tests.php
 */

require __DIR__ . '/run_tests.php';

use Kleer\Services\OrderWebhookService;

echo "\n21. Testing D2-03 OrderWebhookService (WooCommerce -> Aduu HMAC-SHA256)...\n";

final class MockOrderDate
{
    private int $timestamp;

    public function __construct(int $timestamp)
    {
        $this->timestamp = $timestamp;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }
}

final class MockProduct
{
    private string $sku;

    public function __construct(string $sku)
    {
        $this->sku = $sku;
    }

    public function get_sku(): string
    {
        return $this->sku;
    }
}

final class MockOrderItem
{
    private int $productId;
    private string $name;
    private int $quantity;
    private float $total;
    private float $tax;
    private ?MockProduct $product;

    public function __construct(
        int $productId,
        string $name,
        int $quantity,
        float $total,
        float $tax = 0.0,
        ?string $sku = ''
    ) {
        $this->productId = $productId;
        $this->name = $name;
        $this->quantity = $quantity;
        $this->total = $total;
        $this->tax = $tax;
        $this->product = $sku !== null ? new MockProduct($sku) : null;
    }

    public function get_product_id(): int { return $this->productId; }
    public function get_name(): string { return $this->name; }
    public function get_quantity(): int { return $this->quantity; }
    public function get_total(): float { return $this->total; }
    public function get_total_tax(): float { return $this->tax; }
    public function get_product(): ?MockProduct { return $this->product; }
}

final class MockWcOrder
{
    public int $id;
    public string $status = 'processing';
    public string $currency = 'VND';
    public float $total = 450000.0;
    public float $refunded = 0.0;
    public string $billingFirstName = 'Nguyễn';
    public string $billingLastName = 'Tấn Phát';
    public string $billingPhone = '0901 234 567';
    public string $billingEmail = 'phat@kleer.vn';
    public string $shippingFirstName = '';
    public string $shippingLastName = '';
    public string $shippingPhone = '';
    public ?MockOrderDate $dateCreated = null;
    public ?MockOrderDate $dateModified = null;
    public ?MockOrderDate $dateCompleted = null;

    /** @var array<int, MockOrderItem> */
    public array $items = [];

    /** @var array<string, string> */
    public array $meta = [];

    /** @var list<string> */
    public array $notes = [];

    public bool $metaSaved = false;

    public function __construct(int $id)
    {
        $this->id = $id;
        $this->dateCreated = new MockOrderDate(1764730000);
        $this->dateModified = new MockOrderDate(1764730100);
        $this->items = [
            101 => new MockOrderItem(55, 'Sữa rửa mặt dịu nhẹ KLEER 150ml', 1, 250000.0, 0.0, 'KLR-CLN-01'),
            102 => new MockOrderItem(88, 'Serum B5 phục hồi', 1, 200000.0, 0.0, ''),
        ];
    }

    public function get_id(): int { return $this->id; }
    public function get_status(): string { return $this->status; }
    public function get_currency(): string { return $this->currency; }
    public function get_total(): float { return $this->total; }
    public function get_total_refunded(): float { return $this->refunded; }
    public function get_billing_first_name(): string { return $this->billingFirstName; }
    public function get_billing_last_name(): string { return $this->billingLastName; }
    public function get_billing_phone(): string { return $this->billingPhone; }
    public function get_billing_email(): string { return $this->billingEmail; }
    public function get_shipping_first_name(): string { return $this->shippingFirstName; }
    public function get_shipping_last_name(): string { return $this->shippingLastName; }
    public function get_shipping_phone(): string { return $this->shippingPhone; }
    public function get_date_created(): ?MockOrderDate { return $this->dateCreated; }
    public function get_date_modified(): ?MockOrderDate { return $this->dateModified; }
    public function get_date_completed(): ?MockOrderDate { return $this->dateCompleted; }
    public function get_items(string $type = 'line_item'): array { return $this->items; }
    public function get_meta(string $key): string { return $this->meta[$key] ?? ''; }
    public function update_meta_data(string $key, mixed $val): void { $this->meta[$key] = (string) $val; }
    public function save_meta_data(): void { $this->metaSaved = true; }
    public function add_order_note(string $note): void { $this->notes[] = $note; }
}

// 21.1 Unconfigured service skips HTTP call cleanly
$calledWhenUnconfigured = false;
$unconfigured = new OrderWebhookService('http://host.docker.internal:5173', '', 4, static function () use (&$calledWhenUnconfigured) {
    $calledWhenUnconfigured = true;
    return ['response' => ['code' => 200], 'body' => '{}'];
});
assert_true(!$unconfigured->isConfigured(), 'OrderWebhookService isConfigured() is false when tenant key is empty');
$skipUnconfigured = $unconfigured->syncOrder(new MockWcOrder(1001));
assert_true($skipUnconfigured['sent'] === false && $skipUnconfigured['reason'] === 'not_configured', 'syncOrder returns not_configured when tenant key missing');
assert_true(!$calledWhenUnconfigured, 'HTTP transport is not called when unconfigured');

// 21.2 Environment configuration fallback
putenv('KLEER_ADUU_API_URL=http://aduu.local:5173/');
putenv('KLEER_ADUU_TENANT_KEY=secret-order-key-123');
$envOrderService = new OrderWebhookService();
assert_true($envOrderService->isConfigured(), 'OrderWebhookService reads env vars when constructor args omitted');
assert_true($envOrderService->endpointUrl() === 'http://aduu.local:5173/api/webhook/kleer-order', 'endpointUrl targets /api/webhook/kleer-order');
putenv('KLEER_ADUU_API_URL');
putenv('KLEER_ADUU_TENANT_KEY');

// 21.3 HMAC-SHA256 signing & payload correctness
$captured = [];
$logged = [];
$mockTransport = static function (string $url, array $args) use (&$captured): array {
    $captured[] = ['url' => $url, 'args' => $args];
    return [
        'response' => ['code' => 200],
        'body' => json_encode([
            'success' => true,
            'data' => [
                'id' => 'aduu-order-uuid-1',
                'customerId' => 'aduu-cust-uuid-1',
                'duplicate' => false,
            ],
        ]),
    ];
};
$mockLogger = static function (string $level, string $message, array $ctx) use (&$logged): void {
    $logged[] = compact('level', 'message', 'ctx');
};

$secretKey = 'bb977e8127fe5259e04106baf6c0d301f47a0fc573ca7b9f';
$service = new OrderWebhookService('http://host.docker.internal:5173', $secretKey, 4, $mockTransport, $mockLogger);

$order = new MockWcOrder(4021);
$order->status = 'wc-completed';
$order->dateCompleted = null; // Test fallback when completed order lacks explicit date_completed
$order->billingEmail = 'not-an-email'; // Test nullable email fallback

$fixedTs = 1764730200;
$res = $service->syncOrder($order, false, $fixedTs);

assert_true($res['sent'] === true && $res['aduuOrderId'] === 'aduu-order-uuid-1', 'syncOrder succeeds on HTTP 200');
assert_true(count($captured) === 1, 'Sends exactly 1 HTTP POST');

$req = $captured[0];
$headers = $req['args']['headers'];
$rawBody = $req['args']['body'];
$expectedSig = hash_hmac('sha256', $fixedTs . '.' . $rawBody, $secretKey);

assert_true($req['url'] === 'http://host.docker.internal:5173/api/webhook/kleer-order', 'Posts to /api/webhook/kleer-order');
assert_true(($headers['X-Tenant-Key'] ?? '') === $secretKey, 'Sends X-Tenant-Key header');
assert_true(($headers['X-Kleer-Timestamp'] ?? '') === (string) $fixedTs, 'Sends 10-digit X-Kleer-Timestamp header');
assert_true(($headers['X-Kleer-Signature'] ?? '') === $expectedSig, 'HMAC-SHA256 signature matches Aduu verifySignature(timestamp + "." + rawBody, key)');
assert_true(preg_match('/^[a-f0-9]{64}$/', $headers['X-Kleer-Signature'] ?? '') === 1, 'Signature is lowercase 64-char hex');

$decoded = json_decode($rawBody, true);
assert_true(strlen($decoded['eventId'] ?? '') >= 8 && strlen($decoded['eventId'] ?? '') <= 100, 'eventId satisfies min(8).max(100)');
assert_true($decoded['order']['id'] === '4021', 'order.id is numeric string');
assert_true($decoded['order']['status'] === 'completed', 'Strips wc- prefix from status');
assert_true($decoded['order']['currency'] === 'VND', 'Currency is VND');
assert_true((float) $decoded['order']['total'] === 450000.0 && (float) $decoded['order']['refunded'] === 0.0, 'Total and refunded mapped accurately');
assert_true(str_ends_with($decoded['order']['orderedAt'], 'Z') && str_ends_with($decoded['order']['updatedAt'], 'Z'), 'Timestamps use UTC Z suffix for Aduu Zod datetime()');
assert_true(is_string($decoded['order']['completedAt']) && str_ends_with($decoded['order']['completedAt'], 'Z'), 'Completed order always sets non-null completedAt');
assert_true($decoded['order']['customer']['name'] === 'Nguyễn Tấn Phát', 'Combines billing first and last name');
assert_true($decoded['order']['customer']['phone'] === '0901234567', 'Normalizes customer phone');
assert_true($decoded['order']['customer']['email'] === null, 'Invalid/empty email maps to null (not empty string)');
assert_true($decoded['order']['items'][0]['sku'] === 'KLR-CLN-01', 'Keeps existing product SKU');
assert_true($decoded['order']['items'][1]['sku'] === 'WC-88', 'Falls back empty SKU to WC-{productId}');
assert_true($order->metaSaved === true && ($order->meta['_kleer_aduu_sync_status'] ?? '') === 'synced', 'Persists sync metadata without re-triggering order save');

// 21.4 Shipping phone fallback & same-second monotonic updatedAt bump (including .ms strings)
$captured = [];
$order2 = new MockWcOrder(4022);
$order2->billingPhone = '';
$order2->shippingPhone = '+84 (912)-345-678';
$order2->billingEmail = 'customer@kleer.vn';
$futureModifiedTs = time() + 10;
$order2->dateModified = new MockOrderDate($futureModifiedTs);
$prevLastUpdatedAt = gmdate('Y-m-d\TH:i:s', $futureModifiedTs) . '.500Z';
$order2->meta['_kleer_aduu_last_updated_at'] = $prevLastUpdatedAt;

$res2 = $service->syncOrder($order2, false, $fixedTs);
assert_true($res2['sent'] === true, 'Falls back to shipping phone when billing phone missing');
$decoded2 = json_decode($captured[0]['args']['body'], true);
assert_true($decoded2['order']['customer']['phone'] === '+84912345678', 'Normalizes shipping phone');
assert_true($decoded2['order']['customer']['email'] === 'customer@kleer.vn', 'Preserves valid email');
$prevFloat = (float) (new \DateTimeImmutable($prevLastUpdatedAt))->format('U.u');
$newFloat = (float) (new \DateTimeImmutable($decoded2['order']['updatedAt']))->format('U.u');
assert_true($newFloat > $prevFloat, 'Bumps updatedAt when order modified in same second as previous sync');
assert_true($order2->meta['_kleer_aduu_last_updated_at'] === $decoded2['order']['updatedAt'], 'Updates _kleer_aduu_last_updated_at meta after sync');

// Re-syncing unchanged order preserves exact updatedAt & eventId for true idempotency
$captured = [];
$service->syncOrder($order2, false, $fixedTs);
$replayedDecoded = json_decode($captured[0]['args']['body'], true);
assert_true($replayedDecoded['eventId'] === $decoded2['eventId'], 'Re-syncing unchanged order keeps identical eventId');
assert_true($replayedDecoded['order']['updatedAt'] === $decoded2['order']['updatedAt'], 'Re-syncing unchanged order keeps identical updatedAt');

// 21.5 Skips invalid orders cleanly (checkout-draft, non-VND, missing phone, zero items)
$captured = [];
$draftOrder = new MockWcOrder(4023);
$draftOrder->status = 'checkout-draft';
assert_true($service->syncOrder($draftOrder)['reason'] === 'draft_order', 'Skips checkout-draft orders');

$usdOrder = new MockWcOrder(4024);
$usdOrder->currency = 'USD';
assert_true($service->syncOrder($usdOrder)['reason'] === 'unsupported_currency', 'Skips non-VND orders');

$noPhoneOrder = new MockWcOrder(4025);
$noPhoneOrder->billingPhone = '123';
$noPhoneOrder->shippingPhone = '';
assert_true($service->syncOrder($noPhoneOrder)['reason'] === 'invalid_phone', 'Skips orders without valid 8-15 digit phone');

$noItemsOrder = new MockWcOrder(4026);
$noItemsOrder->items = [];
assert_true($service->syncOrder($noItemsOrder)['reason'] === 'no_items', 'Skips orders without line items');
assert_true(count($captured) === 0, 'Zero HTTP requests sent for skipped orders');

// 21.6 Clamps refunded <= total and deterministic snapshot eventId
$refundOrder = new MockWcOrder(4027);
$refundOrder->status = 'refunded';
$refundOrder->total = 100000.0;
$refundOrder->refunded = 150000.0;
$builtA = $service->buildOrderPayload($refundOrder);
$builtB = $service->buildOrderPayload($refundOrder);
assert_true((float) $builtA['payload']['order']['refunded'] === 100000.0, 'Clamps refunded amount <= total');
assert_true($builtA['payload']['eventId'] === $builtB['payload']['eventId'], 'Identical snapshot yields identical eventId for idempotency');

$refundOrder->status = 'completed';
$builtC = $service->buildOrderPayload($refundOrder);
assert_true($builtA['payload']['eventId'] !== $builtC['payload']['eventId'], 'Changed order snapshot yields new eventId (prevents HTTP 409)');

// 21.7 In-request deduplication queue (queueOrderFromArg + flushQueuedOrders)
$captured = [];
$service->queueOrderFromArg(new MockWcOrder(4021));
$service->queueOrderFromArg(4021);
$service->queueOrderFromArg('4021');
$service->queueOrderFromArg(0);
assert_true($service->getQueuedOrderIds() === [4021], 'Deduplicates queued order IDs from WC_Order and scalar args');

// Flush clears queue and handles order_not_found fail-open when wc_get_order unavailable
$service->flushQueuedOrders();
assert_true($service->getQueuedOrderIds() === [], 'flushQueuedOrders drains queue');

// 21.8 Admin Order Action registration & manual sync note
$actions = $service->registerOrderAction(['send_order_details' => 'Send details'], $order);
assert_true(isset($actions['kleer_sync_aduu']), 'Registers kleer_sync_aduu Admin Order Action');

$captured = [];
$manualOrder = new MockWcOrder(4028);
$service->handleManualOrderAction($manualOrder);
assert_true(count($captured) === 1, 'Manual order action sends webhook immediately');
assert_true(count($manualOrder->notes) === 1 && str_contains($manualOrder->notes[0], 'thành công'), 'Manual order action appends concise order note');

// 21.9 Fail-open behavior on WP_Error, HTTP 401/500, and thrown exception
$wpErrService = new OrderWebhookService('http://host.docker.internal:5173', $secretKey, 4, static function () {
    return new WP_Error('http_request_failed', 'Connection refused');
}, $mockLogger);
$wpErrRes = $wpErrService->syncOrder(new MockWcOrder(4029));
assert_true($wpErrRes['sent'] === false && $wpErrRes['reason'] === 'transport_error', 'WP_Error returns fail-open transport_error');

$http500Service = new OrderWebhookService('http://host.docker.internal:5173', $secretKey, 4, static function () {
    return ['response' => ['code' => 401], 'body' => '{"success":false,"message":"Invalid signature"}'];
}, $mockLogger);
$httpErrOrder = new MockWcOrder(4030);
$httpErrRes = $http500Service->syncOrder($httpErrOrder);
assert_true($httpErrRes['sent'] === false && $httpErrRes['status'] === 401, 'HTTP 401 returns fail-open http_error');
assert_true(($httpErrOrder->meta['_kleer_aduu_sync_status'] ?? '') === 'failed:http_error', 'Persists failure status metadata on HTTP error');

$excService = new OrderWebhookService('http://host.docker.internal:5173', $secretKey, 4, static function () {
    throw new \RuntimeException('Socket timeout');
}, $mockLogger);
$excRes = $excService->syncOrder(new MockWcOrder(4031));
assert_true($excRes['sent'] === false && $excRes['reason'] === 'exception', 'Thrown exception is caught fail-open');

echo "\nOrder Webhook Verification: {$tests} assertions, {$failures} failures.\n";
exit($failures > 0 ? 1 : 0);
