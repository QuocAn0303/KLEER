<?php

declare(strict_types=1);

/**
 * Isolated test suite for CRM A8: KLEER WordPress & WooCommerce -> Odoo 20 JSON-2 & On webhook.
 *
 * Run via CLI: php wp-content/plugins/kleer-plugin/tests/run_odoo_a8_tests.php
 */

require __DIR__ . '/run_tests.php';

use Kleer\Config\QuizQuestions;
use Kleer\Controllers\SkinQuizController;
use Kleer\Services\ContactService;
use Kleer\Services\LeadWebhookService;
use Kleer\Services\OdooClient;
use Kleer\Services\OdooLeadWebhookService;
use Kleer\Services\OdooOrderSyncService;
use Kleer\Services\OdooStoreCreditService;
use Kleer\Services\QuizEngineService;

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

// 22.7 Skin Quiz lead payload: title, description, team_id & source_id
$quizLeadCalls = [];
$quizLeadClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (string $url, array $args) use (&$quizLeadCalls): array {
        $quizLeadCalls[] = ['url' => $url, 'body' => json_decode((string) $args['body'], true)];
        if (str_ends_with($url, '/json/2/utm.source/search_read')) {
            return ['response' => ['code' => 200], 'body' => json_encode([['id' => 9]])];
        }
        if ($url === 'https://odoo.test/web/hook/quiz-demo') {
            return ['response' => ['code' => 200], 'body' => '{"status":"ok"}'];
        }
        return ['response' => ['code' => 404], 'body' => '{}'];
    }
);
$quizOdooSvc = new OdooLeadWebhookService($quizLeadClient, 'https://odoo.test/web/hook/quiz-demo', 1);
$quizLeadResult = $quizOdooSvc->sendQuizLead(
    [
        'full_name' => 'Nguyễn Minh Demo [DEMO]',
        'phone' => '0909 000 123',
        'email' => 'DEMO.KLEER@example.com',
    ],
    [
        'status' => 'ok',
        'data' => [
            'version' => 'v4-draft',
            'skin_profile' => [
                'code' => 'oily_acne',
                'label' => 'Da dầu, mụn',
                'primary_type' => 'oily',
                'primary_concern' => 'acne',
                'is_sensitive' => false,
                'concerns' => ['Mụn', 'Lỗ chân lông to'],
            ],
            'routine_steps_requested' => 4,
            'routine_steps_selected' => ['cleanser', 'toner', 'moisturizer', 'sunscreen'],
            'recommended_products' => [
                ['name' => 'Sữa rửa mặt dịu nhẹ', 'routine_step' => 'cleanser', 'price' => 120000],
                ['name' => 'Toner cân bằng', 'routine_step' => 'toner', 'price' => 150000],
                ['name' => 'Dưỡng ẩm phục hồi', 'routine_step' => 'moisturizer', 'price' => 220000],
                ['name' => 'Chống nắng nâng tông', 'routine_step' => 'sunscreen', 'price' => 180000],
            ],
        ],
    ]
);
assert_true($quizLeadResult['sent'] === true && $quizLeadResult['channel'] === 'webhook', 'Quiz lead is sent via Odoo webhook');
$quizWebhookCall = null;
foreach ($quizLeadCalls as $call) {
    if ($call['url'] === 'https://odoo.test/web/hook/quiz-demo') {
        $quizWebhookCall = $call['body'];
    }
}
assert_true(is_array($quizWebhookCall), 'Quiz lead dispatches POST to Odoo webhook');
assert_true(($quizWebhookCall['name'] ?? '') === 'Skin Quiz: Nguyễn Minh Demo [DEMO]', 'Quiz lead title uses Skin Quiz prefix and customer identity');
assert_true(($quizWebhookCall['contact_name'] ?? '') === 'Nguyễn Minh Demo [DEMO]', 'Quiz lead preserves full name');
assert_true(($quizWebhookCall['phone'] ?? '') === '0909000123', 'Quiz lead normalizes phone');
assert_true(($quizWebhookCall['email_from'] ?? '') === 'demo.kleer@example.com', 'Quiz lead normalizes email');
assert_true((int) ($quizWebhookCall['team_id'] ?? 0) === 1, 'Quiz lead sets team_id');
assert_true((int) ($quizWebhookCall['source_id'] ?? 0) === 9, 'Quiz lead resolves and sets source_id');
$quizDescription = (string) ($quizWebhookCall['description'] ?? '');
assert_true(str_contains($quizDescription, 'Loại da: Da dầu, mụn'), 'Quiz lead description includes skin type label');
assert_true(str_contains($quizDescription, 'Vấn đề da chính: Mụn'), 'Quiz lead description includes primary concern');
assert_true(str_contains($quizDescription, 'Vấn đề da ghi nhận: Mụn, Lỗ chân lông to'), 'Quiz lead description includes concern list');
assert_true(str_contains($quizDescription, 'Số bước routine: 4 (yêu cầu 4)'), 'Quiz lead description includes routine step count');
assert_true(str_contains($quizDescription, 'Sữa rửa mặt: Sữa rửa mặt dịu nhẹ'), 'Quiz lead description includes routine product list');

// 22.8 SkinQuizController wiring + fail-open when Odoo errors
$controllerLeadCalls = [];
$controllerOdooClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (string $url, array $args) use (&$controllerLeadCalls): array {
        $controllerLeadCalls[] = ['url' => $url, 'body' => json_decode((string) $args['body'], true)];
        if (str_ends_with($url, '/json/2/utm.source/search_read')) {
            return ['response' => ['code' => 200], 'body' => json_encode([['id' => 9]])];
        }
        if (str_ends_with($url, '/json/2/crm.lead/create')) {
            return ['response' => ['code' => 200], 'body' => '[321]'];
        }
        return ['response' => ['code' => 404], 'body' => '{}'];
    }
);
$controller = new SkinQuizController(
    new QuizEngineService(QuizQuestions::getV4Catalog()),
    new LeadWebhookService('', ''),
    new OdooLeadWebhookService($controllerOdooClient, '', 1)
);
$v4LeadPayload = [
    'session_id' => '33333333-4444-4555-8666-777777777777',
    'consent' => ['policy_accepted' => true, 'marketing_opt_in' => false],
    'answers' => [
        ['question_id' => 'q1', 'answer' => '1C'],
        ['question_id' => 'q2', 'answer' => '2A'],
        ['question_id' => 'q3', 'answer' => '3D'],
        ['question_id' => 'q4', 'answer' => '4A'],
        ['question_id' => 'q5', 'answer' => '5C'],
        ['question_id' => 'q6', 'answer' => '6B'],
    ],
    'lead' => [
        'full_name' => 'Nguyễn Minh Demo [DEMO]',
        'phone' => '0909 000 123',
        'email' => 'demo.kleer@example.com',
    ],
];
$controllerResponse = $controller->handleSubmission(new WP_REST_Request(
    'POST',
    json_encode($v4LeadPayload, JSON_THROW_ON_ERROR),
    ['version' => 'v4']
));
assert_true($controllerResponse instanceof WP_REST_Response && $controllerResponse->get_status() === 200, 'SkinQuizController returns HTTP 200 with Odoo lead wiring');
$controllerCreateCall = null;
foreach ($controllerLeadCalls as $call) {
    if (str_ends_with($call['url'], '/json/2/crm.lead/create')) {
        $controllerCreateCall = $call['body'];
    }
}
assert_true(is_array($controllerCreateCall), 'SkinQuizController fallback calls crm.lead/create via JSON-2');
$controllerLeadVals = $controllerCreateCall['vals_list'][0] ?? [];
assert_true(($controllerLeadVals['name'] ?? '') === 'Skin Quiz: Nguyễn Minh Demo [DEMO]', 'Controller maps quiz lead title to Odoo');
assert_true((int) ($controllerLeadVals['team_id'] ?? 0) === 1, 'Controller maps quiz lead team_id');
assert_true((int) ($controllerLeadVals['source_id'] ?? 0) === 9, 'Controller maps quiz lead source_id');
assert_true(str_contains((string) ($controllerLeadVals['description'] ?? ''), 'Số bước routine:'), 'Controller maps routine step count into Odoo description');

$failClosedClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (): array {
        throw new \RuntimeException('Odoo timeout');
    }
);
$failOpenController = new SkinQuizController(
    new QuizEngineService(QuizQuestions::getV4Catalog()),
    new LeadWebhookService('', ''),
    new OdooLeadWebhookService($failClosedClient, 'https://odoo.test/web/hook/quiz-fail', 1)
);
$failOpenResponse = $failOpenController->handleSubmission(new WP_REST_Request(
    'POST',
    json_encode($v4LeadPayload, JSON_THROW_ON_ERROR),
    ['version' => 'v4']
));
assert_true($failOpenResponse instanceof WP_REST_Response && $failOpenResponse->get_status() === 200, 'SkinQuizController stays HTTP 200 when Odoo errors/timeouts (fail-open)');

// 22.9 OdooStoreCreditService: JSON-2 mapping cho Odoo Studio x_yeu_cau_oi_tra_store
$creditPayloadRecord = [
    'order_id' => 4321,
    'order_number' => '4321',
    'customer_name' => 'Nguyễn Minh Demo [DEMO]',
    'email' => 'DEMO.KLEER@example.com',
    'phone' => '0909 000 123',
    'reason' => 'Sản phẩm bị lỗi khi nhận hàng',
    'tracking' => 'DEMO-TRACK-4321',
    'amount' => 1234000,
    'currency' => 'VND',
    'status' => 'pending',
    'requested_at' => 1766000000,
];
$creditCalls = [];
$creditClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (string $url, array $args) use (&$creditCalls): array {
        $body = json_decode((string) $args['body'], true);
        $creditCalls[] = ['url' => $url, 'body' => $body];
        if (str_ends_with($url, '/json/2/res.partner/search_read')) {
            $email = (string) ($body['domain'][0][2] ?? '');
            if ($email === 'demo.kleer@example.com') {
                return ['response' => ['code' => 200], 'body' => json_encode([['id' => 98, 'email' => 'demo.kleer@example.com']])];
            }
            return ['response' => ['code' => 200], 'body' => '[]'];
        }
        if (str_ends_with($url, '/json/2/x_yeu_cau_oi_tra_store/create')) {
            return ['response' => ['code' => 200], 'body' => '[701]'];
        }
        return ['response' => ['code' => 404], 'body' => '{}'];
    }
);
$creditSvc = new OdooStoreCreditService($creditClient, 'x_yeu_cau_oi_tra_store');
$creditRes = $creditSvc->sendReturnRequest($creditPayloadRecord);
assert_true(
    $creditRes['sent'] === true
    && $creditRes['channel'] === 'json2'
    && $creditRes['recordId'] === 701
    && $creditRes['requestCode'] === 'SC-WC-4321',
    'Store Credit calls JSON-2 create and returns created record ID SC-WC-<order_id>'
);
$creditPartnerCall = $creditCalls[0] ?? [];
assert_true(str_ends_with($creditPartnerCall['url'], '/json/2/res.partner/search_read'), 'Store Credit looks up res.partner via JSON-2 first');
assert_true(
    ($creditPartnerCall['body']['domain'][0][0] ?? '') === 'email'
    && ($creditPartnerCall['body']['domain'][0][1] ?? '') === '=ilike'
    && ($creditPartnerCall['body']['domain'][0][2] ?? '') === 'demo.kleer@example.com',
    'Store Credit resolves res.partner by billing email with =ilike'
);
$creditCreateCall = $creditCalls[1] ?? [];
assert_true(
    str_ends_with($creditCreateCall['url'], '/json/2/x_yeu_cau_oi_tra_store/create'),
    'Store Credit posts to JSON-2 /x_yeu_cau_oi_tra_store/create'
);
$creditVals = $creditCreateCall['body']['vals_list'][0] ?? [];
assert_true(
    $creditVals === [
        'x_name' => 'SC-WC-4321',
        'x_studio_khach_hang' => 98,
        'x_studio_ma_on_hang_goc' => 'WC-4321',
        'x_studio_ma_van_on_tra_hang' => 'DEMO-TRACK-4321',
    ],
    'Store Credit maps exactly the 4 required Studio fields'
);

$missingPartnerCalls = [];
$missingPartnerClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (string $url) use (&$missingPartnerCalls): array {
        $missingPartnerCalls[] = $url;
        if (str_ends_with($url, '/json/2/res.partner/search_read')) {
            return ['response' => ['code' => 200], 'body' => '[]'];
        }
        return ['response' => ['code' => 200], 'body' => '[999]'];
    }
);
$missingPartnerRes = (new OdooStoreCreditService($missingPartnerClient, 'x_yeu_cau_oi_tra_store'))
    ->sendReturnRequest($creditPayloadRecord);
assert_true(
    $missingPartnerRes['sent'] === false && $missingPartnerRes['reason'] === 'partner_not_found',
    'Store Credit returns partner_not_found when no res.partner matches email'
);
assert_true(count($missingPartnerCalls) === 1, 'Store Credit does not create Odoo record when partner is missing');

$creditErrorClient = new OdooClient(
    'https://odoo.test',
    'test-api-key',
    8,
    static function (string $url): array {
        if (str_ends_with($url, '/json/2/res.partner/search_read')) {
            return ['response' => ['code' => 200], 'body' => '[{"id":98}]'];
        }
        return ['response' => ['code' => 500], 'body' => '{"error":"studio error"}'];
    }
);
$creditErrorRes = (new OdooStoreCreditService($creditErrorClient, 'x_yeu_cau_oi_tra_store'))
    ->sendReturnRequest($creditPayloadRecord);
assert_true(
    $creditErrorRes['sent'] === false && $creditErrorRes['reason'] === 'http_error',
    'Store Credit fails open with http_error when Odoo create fails'
);
assert_true(
    $creditSvc->sendReturnRequest(['order_id' => 4321, 'email' => 'demo.kleer@example.com', 'tracking' => ''])['reason'] === 'incomplete_request',
    'Store Credit rejects incomplete request before calling Odoo'
);

putenv('KLEER_ODOO_STORE_CREDIT_MODEL=x_env_credit');
$envCreditSvc = new OdooStoreCreditService($creditClient);
putenv('KLEER_ODOO_STORE_CREDIT_MODEL');
assert_true($envCreditSvc->modelName() === 'x_env_credit', 'Store Credit reads model name from environment/.env');
assert_true((new OdooStoreCreditService($creditClient, '../bad-model'))->modelName() === '', 'Store Credit rejects malformed model name');
assert_true((new OdooStoreCreditService(new OdooClient('', ''), 'x_yeu_cau_oi_tra_store'))->sendReturnRequest($creditPayloadRecord)['reason'] === 'not_configured', 'Store Credit returns not_configured when API credentials absent');
assert_true((new OdooStoreCreditService($creditClient, ''))->sendReturnRequest($creditPayloadRecord)['reason'] === 'not_configured', 'Store Credit returns not_configured when model absent');

echo "\nOdoo A8 Verification: {$tests} assertions, {$failures} failures.\n";
exit($failures > 0 ? 1 : 0);
