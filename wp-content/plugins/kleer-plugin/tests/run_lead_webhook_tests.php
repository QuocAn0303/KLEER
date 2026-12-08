<?php

declare(strict_types=1);

/**
 * Isolated test suite for D2-02: KLEER -> Aduu ERP Lead Webhook integration.
 *
 * Run via CLI: php wp-content/plugins/kleer-plugin/tests/run_lead_webhook_tests.php
 */

require __DIR__ . '/run_tests.php';

use Kleer\Config\QuizQuestions;
use Kleer\Controllers\SkinQuizController;
use Kleer\Services\ContactService;
use Kleer\Services\LeadWebhookService;
use Kleer\Services\QuizEngineService;
use Kleer\Support\Validation\JsonSchema;

echo "\n20. Testing D2-02 LeadWebhookService, SkinQuiz & ContactService integration...\n";

// 20.1 Phone normalization (Aduu Zod requires 8..15 chars)
assert_true(LeadWebhookService::normalizePhone('0901 234 567') === '0901234567', 'normalizePhone strips spaces');
assert_true(LeadWebhookService::normalizePhone('+84 (901)-234-567') === '+84901234567', 'normalizePhone strips parens and dashes');
assert_true(LeadWebhookService::normalizePhone('1234567') === '', 'normalizePhone rejects <8 chars');
assert_true(LeadWebhookService::normalizePhone('0123456789012345') === '', 'normalizePhone rejects >15 chars');
assert_true(LeadWebhookService::normalizePhone('abc9012345') === '', 'normalizePhone rejects non-digits');

// 20.2 Unconfigured service skips HTTP call cleanly
$calledWhenUnconfigured = false;
$unconfigured = new LeadWebhookService('http://host.docker.internal:4000', '', 4, static function () use (&$calledWhenUnconfigured) {
    $calledWhenUnconfigured = true;
    return ['response' => ['code' => 201], 'body' => '{}'];
});
assert_true(!$unconfigured->isConfigured(), 'isConfigured() is false when tenant key is empty');
$skipResult = $unconfigured->sendLead(['source' => 'kleer_skin_quiz', 'fullName' => 'An', 'phone' => '0901234567']);
assert_true($skipResult['sent'] === false && $skipResult['reason'] === 'not_configured', 'sendLead returns not_configured when tenant key missing');
assert_true(!$calledWhenUnconfigured, 'HTTP transport is not called when tenant key is missing');

// 20.3 Environment variable configuration fallback
putenv('KLEER_ADUU_API_URL=http://aduu.local:4000/');
putenv('KLEER_ADUU_TENANT_KEY=env-tenant-key-123');
$envService = new LeadWebhookService();
assert_true($envService->isConfigured(), 'LeadWebhookService reads env vars when constructor args omitted');
assert_true($envService->endpointUrl() === 'http://aduu.local:4000/api/webhook/crm-lead', 'endpointUrl trims trailing slash');
putenv('KLEER_ADUU_API_URL');
putenv('KLEER_ADUU_TENANT_KEY');

// 20.4 Payload formatting, headers, and email omission
$capturedRequests = [];
$loggedEvents = [];
$mockTransport = static function (string $url, array $args) use (&$capturedRequests): array {
    $capturedRequests[] = ['url' => $url, 'args' => $args];
    return [
        'response' => ['code' => 201],
        'body' => json_encode(['success' => true, 'data' => ['leadId' => 'lead-uuid-1', 'isNew' => true]]),
    ];
};
$mockLogger = static function (string $level, string $message, array $ctx) use (&$loggedEvents): void {
    $loggedEvents[] = compact('level', 'message', 'ctx');
};

$webhook = new LeadWebhookService('http://host.docker.internal:4000', 'tenant-key-abc', 4, $mockTransport, $mockLogger);
$resNoEmail = $webhook->sendLead([
    'source' => 'kleer_contact_form',
    'fullName' => 'Nguyễn Văn A',
    'phone' => '0901 234 567',
    'email' => '',
    'productInterest' => 'Da dầu mụn',
], 'short');
assert_true($resNoEmail['sent'] === true && $resNoEmail['leadId'] === 'lead-uuid-1', 'sendLead succeeds on HTTP 201');
$lastReq = $capturedRequests[0];
assert_true($lastReq['url'] === 'http://host.docker.internal:4000/api/webhook/crm-lead', 'Targets /api/webhook/crm-lead');
assert_true(($lastReq['args']['headers']['X-Tenant-Key'] ?? '') === 'tenant-key-abc', 'Sends X-Tenant-Key header');
assert_true(!isset($lastReq['args']['headers']['Idempotency-Key']), 'Omits Idempotency-Key shorter than 8 chars');
$decodedSent = json_decode($lastReq['args']['body'], true);
assert_true(!array_key_exists('email', $decodedSent), 'Omits empty email so Aduu Zod validation never fails');
assert_true($decodedSent['phone'] === '0901234567', 'Sends normalized phone');

// 20.5 Idempotency duplicate (HTTP 200)
$dupWebhook = new LeadWebhookService('http://host.docker.internal:4000', 'tenant-key-abc', 4, static function (): array {
    return [
        'response' => ['code' => 200],
        'body' => json_encode(['success' => true, 'data' => ['leadId' => 'lead-uuid-1', 'duplicate' => true]]),
    ];
});
$dupRes = $dupWebhook->sendLead(['source' => 'kleer_skin_quiz', 'fullName' => 'An', 'phone' => '0901234567'], 'kleer-quiz-12345678');
assert_true($dupRes['sent'] === true && $dupRes['duplicate'] === true, 'Handles HTTP 200 idempotent duplicate cleanly');

// 20.6 Fail-open behavior on WP_Error, HTTP 500, and thrown exception
$wpErrWebhook = new LeadWebhookService('http://host.docker.internal:4000', 'k', 4, static function () {
    return new WP_Error('http_request_failed', 'Connection refused');
}, $mockLogger);
$wpErrRes = $wpErrWebhook->sendLead(['source' => 'kleer_skin_quiz', 'fullName' => 'An', 'phone' => '0901234567']);
assert_true($wpErrRes['sent'] === false && $wpErrRes['reason'] === 'transport_error', 'WP_Error returns fail-open transport_error');

$excWebhook = new LeadWebhookService('http://host.docker.internal:4000', 'k', 4, static function () {
    throw new \RuntimeException('Socket timeout');
}, $mockLogger);
$excRes = $excWebhook->sendLead(['source' => 'kleer_skin_quiz', 'fullName' => 'An', 'phone' => '0901234567']);
assert_true($excRes['sent'] === false && $excRes['reason'] === 'exception', 'Thrown exception is caught fail-open');

// 20.7 SkinQuizController: backward compatibility (no lead) + optional lead webhook
$quizCaptured = [];
$quizWebhook = new LeadWebhookService('http://host.docker.internal:4000', 'k-quiz', 4, static function (string $url, array $args) use (&$quizCaptured): array {
    $quizCaptured[] = $args;
    return ['response' => ['code' => 201], 'body' => json_encode(['data' => ['leadId' => 'l-quiz-1']])];
});
$v4QuizController = new SkinQuizController(new QuizEngineService(QuizQuestions::getV4Catalog()), $quizWebhook);

$v4NoLeadReq = new WP_REST_Request('POST', json_encode($v4Payload, JSON_THROW_ON_ERROR), ['version' => 'v4']);
$v4NoLeadRes = $v4QuizController->handleSubmission($v4NoLeadReq);
assert_true($v4NoLeadRes instanceof WP_REST_Response && $v4NoLeadRes->get_status() === 200, 'Quiz without lead field still returns HTTP 200');
assert_true(count($quizCaptured) === 0, 'Quiz without lead field does not call Aduu webhook');

$v4WithLeadPayload = $v4Payload;
$v4WithLeadPayload['lead'] = [
    'full_name' => 'Lê Minh Phát',
    'phone' => '0909 112 233',
    'email' => 'phat@kleer.vn',
];
$v4WithLeadReq = new WP_REST_Request('POST', json_encode($v4WithLeadPayload, JSON_THROW_ON_ERROR), ['version' => 'v4']);
$v4WithLeadRes = $v4QuizController->handleSubmission($v4WithLeadReq);
assert_true($v4WithLeadRes instanceof WP_REST_Response && $v4WithLeadRes->get_status() === 200, 'Quiz with optional lead field returns HTTP 200');
assert_true(count($quizCaptured) === 1, 'Quiz with lead field triggers Aduu webhook once');
$quizLeadBody = json_decode($quizCaptured[0]['body'], true);
assert_true($quizLeadBody['source'] === 'kleer_skin_quiz', 'Quiz lead uses source kleer_skin_quiz');
assert_true($quizLeadBody['fullName'] === 'Lê Minh Phát', 'Quiz lead maps fullName');
assert_true($quizLeadBody['phone'] === '0909112233', 'Quiz lead normalizes phone');
assert_true($quizLeadBody['email'] === 'phat@kleer.vn', 'Quiz lead includes valid email');
assert_true(str_contains($quizLeadBody['productInterest'], 'Hồ sơ da:'), 'Quiz lead includes skin profile in productInterest');
assert_true(str_starts_with($quizCaptured[0]['headers']['Idempotency-Key'] ?? '', 'kleer-quiz-'), 'Quiz lead sends kleer-quiz-* Idempotency-Key');

// Even when Aduu fails (HTTP 500), Quiz MUST still return HTTP 200
$failingQuizController = new SkinQuizController(
    new QuizEngineService(QuizQuestions::getV4Catalog()),
    new LeadWebhookService('http://host.docker.internal:4000', 'k-quiz', 4, static fn () => ['response' => ['code' => 500], 'body' => 'err'], $mockLogger)
);
$failQuizRes = $failingQuizController->handleSubmission($v4WithLeadReq);
assert_true($failQuizRes instanceof WP_REST_Response && $failQuizRes->get_status() === 200, 'Quiz still returns HTTP 200 when Aduu fails (fail-open)');

// Invalid lead object in Quiz payload is rejected with HTTP 400
$badLeadPayload = $v4Payload;
$badLeadPayload['lead'] = ['full_name' => 'Thiếu SĐT'];
$badLeadRes = $v4QuizController->handleSubmission(new WP_REST_Request('POST', json_encode($badLeadPayload, JSON_THROW_ON_ERROR), ['version' => 'v4']));
assert_true(is_wp_error($badLeadRes) && $badLeadRes->get_error_data()['status'] === 400, 'Quiz rejects malformed lead object with HTTP 400');

// 20.8 ContactService: sends LeadWebhookService + handles validation & fail-open
$contactCaptured = [];
$contactWebhook = new LeadWebhookService('http://host.docker.internal:4000', 'k-contact', 4, static function (string $url, array $args) use (&$contactCaptured): array {
    $contactCaptured[] = $args;
    return ['response' => ['code' => 201], 'body' => json_encode(['data' => ['leadId' => 'l-contact-1']])];
});
$contactService = new ContactService($contactWebhook);

$badContactNotice = $contactService->submit([
    'name' => 'Trần Thị Mây',
    'phone' => '123',
    'email' => '',
    'skin' => 'Da dầu',
    'message' => 'Cần tư vấn',
], '127.0.0.1');
assert_true($badContactNotice === 'contact_error', 'ContactService rejects invalid phone');
assert_true(count($contactCaptured) === 0, 'Invalid contact form does not call Aduu webhook');

$goodContactNotice = $contactService->submit([
    'name' => 'Trần Thị Mây',
    'phone' => '0912 345 678',
    'email' => '',
    'skin' => 'Da hỗn hợp',
    'message' => 'Mình muốn tư vấn serum trị thâm dịu nhẹ.',
], '127.0.0.2');
assert_true($goodContactNotice === 'contact_sent', 'ContactService returns contact_sent when webhook succeeds');
assert_true(count($contactCaptured) === 1, 'ContactService dispatches Aduu lead webhook');
$contactLeadBody = json_decode($contactCaptured[0]['body'], true);
assert_true($contactLeadBody['source'] === 'kleer_contact_form', 'Contact lead uses source kleer_contact_form');
assert_true($contactLeadBody['phone'] === '0912345678', 'Contact lead normalizes phone');
assert_true(!array_key_exists('email', $contactLeadBody), 'Contact lead omits empty email');
assert_true(str_contains($contactLeadBody['productInterest'], 'Da hỗn hợp'), 'Contact lead includes skin type in productInterest');
assert_true(str_starts_with($contactCaptured[0]['headers']['Idempotency-Key'] ?? '', 'kleer-contact-'), 'Contact lead sends kleer-contact-* Idempotency-Key');

echo "\nLead Webhook Verification: {$tests} assertions, {$failures} failures.\n";
exit($failures > 0 ? 1 : 0);
