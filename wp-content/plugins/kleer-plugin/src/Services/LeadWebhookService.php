<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Client gửi Lead tự động từ KLEER sang Aduu ERP (POST /api/webhook/crm-lead).
 *
 * Layer: Services (Outbound Integration)
 * Boundary: Fail-open (không chặn trải nghiệm khách hàng khi Aduu tạm thời gián đoạn),
 *           tách HTTP transport qua callable để dễ unit test độc lập không cần WordPress DB.
 */
final class LeadWebhookService
{
    private const DEFAULT_ADUU_URL = 'http://host.docker.internal:5173';
    private const DEFAULT_TIMEOUT_SECONDS = 4;
    private const WEBHOOK_PATH = '/api/webhook/crm-lead';

    private string $apiUrl;
    private string $tenantKey;
    private int $timeoutSeconds;

    /** @var callable(string, array<string, mixed>): mixed|null */
    private $httpPost;

    /** @var callable(string, array<string, mixed>): void|null */
    private $logger;

    /**
     * @param callable(string, array<string, mixed>): mixed|null $httpPost
     * @param callable(string, array<string, mixed>): void|null $logger
     */
    public function __construct(
        ?string $apiUrl = null,
        ?string $tenantKey = null,
        ?int $timeoutSeconds = null,
        ?callable $httpPost = null,
        ?callable $logger = null
    ) {
        $resolvedUrl = $apiUrl ?? self::readConfigValue('KLEER_ADUU_API_URL') ?? self::DEFAULT_ADUU_URL;
        $resolvedKey = $tenantKey ?? self::readConfigValue('KLEER_ADUU_TENANT_KEY') ?? '';
        $resolvedTimeout = $timeoutSeconds;

        if ($resolvedTimeout === null) {
            $rawTimeout = self::readConfigValue('KLEER_ADUU_TIMEOUT');
            $resolvedTimeout = ($rawTimeout !== null && is_numeric($rawTimeout))
                ? (int) $rawTimeout
                : self::DEFAULT_TIMEOUT_SECONDS;
        }

        $this->apiUrl = rtrim(trim($resolvedUrl), '/');
        $this->tenantKey = trim($resolvedKey);
        $this->timeoutSeconds = max(1, min(15, $resolvedTimeout));
        $this->httpPost = $httpPost;
        $this->logger = $logger;
    }

    public function isConfigured(): bool
    {
        return $this->apiUrl !== '' && $this->tenantKey !== '';
    }

    public function endpointUrl(): string
    {
        return $this->apiUrl . self::WEBHOOK_PATH;
    }

    /**
     * Chuẩn hóa SĐT theo ràng buộc Aduu Zod (8..15 ký tự).
     * Trả về chuỗi rỗng nếu không hợp lệ.
     */
    public static function normalizePhone(string $phone): string
    {
        $stripped = preg_replace('/[\s.\-()]+/', '', trim($phone));
        if (!is_string($stripped) || $stripped === '') {
            return '';
        }

        if (!preg_match('/^\+?[0-9]{8,15}$/', $stripped)) {
            return '';
        }

        if (strlen($stripped) < 8 || strlen($stripped) > 15) {
            return '';
        }

        return $stripped;
    }

    /**
     * Gửi Lead phát sinh từ kết quả Skin Quiz.
     *
     * @param array<string, mixed> $leadInput
     * @param array<string, mixed> $quizResult
     * @return array<string, mixed>
     */
    public function sendSkinQuizLead(array $leadInput, array $quizResult, string $sessionId): array
    {
        $fullName = trim((string) ($leadInput['full_name'] ?? $leadInput['fullName'] ?? ''));
        $phone = self::normalizePhone((string) ($leadInput['phone'] ?? ''));
        $email = trim((string) ($leadInput['email'] ?? ''));

        if ($fullName === '' || $phone === '') {
            return ['sent' => false, 'reason' => 'incomplete_lead'];
        }

        $data = is_array($quizResult['data'] ?? null) ? $quizResult['data'] : [];
        $profileLabel = trim((string) ($data['skin_profile']['label'] ?? ''));
        $products = is_array($data['recommended_products'] ?? null) ? $data['recommended_products'] : [];
        $productNames = [];
        foreach ($products as $product) {
            if (is_array($product) && !empty($product['name'])) {
                $productNames[] = trim((string) $product['name']);
            }
        }

        $interestParts = [];
        if ($profileLabel !== '') {
            $interestParts[] = 'Hồ sơ da: ' . $profileLabel;
        }
        if ($productNames !== []) {
            $interestParts[] = 'Routine gợi ý: ' . implode(', ', array_slice($productNames, 0, 6));
        }
        $productInterest = implode(' | ', $interestParts);

        $idempotencyKey = 'kleer-quiz-' . substr(hash('sha256', $sessionId . '|' . $phone), 0, 24);

        return $this->sendLead([
            'source' => 'kleer_skin_quiz',
            'fullName' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'productInterest' => $productInterest,
        ], $idempotencyKey);
    }

    /**
     * Gửi Lead phát sinh từ Form liên hệ (/contact/).
     *
     * @param array<string, string> $fields
     * @return array<string, mixed>
     */
    public function sendContactLead(array $fields): array
    {
        $fullName = trim((string) ($fields['name'] ?? ''));
        $phone = self::normalizePhone((string) ($fields['phone'] ?? ''));
        $email = trim((string) ($fields['email'] ?? ''));
        $skin = trim((string) ($fields['skin'] ?? ''));
        $message = trim((string) ($fields['message'] ?? ''));

        if ($fullName === '' || $phone === '') {
            return ['sent' => false, 'reason' => 'incomplete_lead'];
        }

        $interestParts = [];
        if ($skin !== '') {
            $interestParts[] = 'Loại da: ' . $skin;
        }
        if ($message !== '') {
            $condensed = preg_replace('/\s+/', ' ', $message);
            $condensedStr = is_string($condensed) ? $condensed : $message;
            $shortMessage = function_exists('mb_substr')
                ? mb_substr($condensedStr, 0, 200)
                : substr($condensedStr, 0, 200);
            $interestParts[] = 'Tư vấn: ' . $shortMessage;
        }

        $idempotencyKey = 'kleer-contact-' . substr(hash('sha256', $phone . '|' . $skin . '|' . $message), 0, 24);

        return $this->sendLead([
            'source' => 'kleer_contact_form',
            'fullName' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'productInterest' => implode(' | ', $interestParts),
        ], $idempotencyKey);
    }

    /**
     * Gửi payload thô tới POST /api/webhook/crm-lead (fail-open).
     *
     * @param array<string, mixed> $lead
     * @return array<string, mixed>
     */
    public function sendLead(array $lead, ?string $idempotencyKey = null): array
    {
        if (!$this->isConfigured()) {
            $this->log('info', 'Bỏ qua gửi lead Aduu: chưa cấu hình KLEER_ADUU_TENANT_KEY hoặc KLEER_ADUU_API_URL.');
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $source = trim((string) ($lead['source'] ?? ''));
        $fullName = trim((string) ($lead['fullName'] ?? ''));
        $phone = self::normalizePhone((string) ($lead['phone'] ?? ''));

        if ($source === '' || $fullName === '' || $phone === '') {
            $this->log('warning', 'Payload lead không hợp lệ (thiếu source, fullName hoặc phone 8-15 số).', [
                'source' => $source,
            ]);
            return ['sent' => false, 'reason' => 'invalid_payload'];
        }

        $payload = [
            'source' => $source,
            'fullName' => $fullName,
            'phone' => $phone,
        ];

        $email = trim((string) ($lead['email'] ?? ''));
        // Aduu Zod schema dùng z.string().email().optional().nullable() — tuyệt đối không gửi chuỗi rỗng "".
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $payload['email'] = $email;
        }

        $productInterest = trim((string) ($lead['productInterest'] ?? ''));
        if ($productInterest !== '') {
            $payload['productInterest'] = function_exists('mb_substr')
                ? mb_substr($productInterest, 0, 500)
                : substr($productInterest, 0, 500);
        }

        $campaignId = trim((string) ($lead['campaignId'] ?? ''));
        if ($campaignId !== '') {
            $payload['campaignId'] = $campaignId;
        }

        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Tenant-Key' => $this->tenantKey,
        ];

        if (is_string($idempotencyKey)) {
            $trimmedKey = trim($idempotencyKey);
            $len = strlen($trimmedKey);
            if ($len >= 8 && $len <= 200) {
                $headers['Idempotency-Key'] = $trimmedKey;
            }
        }

        $encodedBody = function_exists('wp_json_encode')
            ? wp_json_encode($payload, JSON_UNESCAPED_UNICODE)
            : json_encode($payload, JSON_UNESCAPED_UNICODE);

        if (!is_string($encodedBody)) {
            $this->log('error', 'Không mã hóa được JSON payload gửi sang Aduu.');
            return ['sent' => false, 'reason' => 'encode_error'];
        }

        $args = [
            'method' => 'POST',
            'timeout' => $this->timeoutSeconds,
            'headers' => $headers,
            'body' => $encodedBody,
        ];

        try {
            $response = $this->dispatchPost($this->endpointUrl(), $args);
        } catch (\Throwable $e) {
            $this->log('error', 'Exception khi gọi Aduu webhook lead: ' . $e->getMessage());
            return ['sent' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
        }

        if (function_exists('is_wp_error') && is_wp_error($response)) {
            $msg = method_exists($response, 'get_error_message') ? $response->get_error_message() : 'WP_Error';
            $this->log('error', 'Lỗi kết nối Aduu webhook lead: ' . $msg);
            return ['sent' => false, 'reason' => 'transport_error', 'error' => $msg];
        }

        $status = $this->extractStatusCode($response);
        $rawBody = $this->extractBody($response);
        $decoded = json_decode($rawBody, true);

        if ($status >= 200 && $status < 300) {
            return [
                'sent' => true,
                'status' => $status,
                'duplicate' => (bool) ($decoded['data']['duplicate'] ?? false),
                'leadId' => $decoded['data']['leadId'] ?? null,
            ];
        }

        $this->log('error', sprintf('Aduu webhook lead trả HTTP %d.', $status), [
            'status' => $status,
            'response' => $rawBody,
        ]);

        return [
            'sent' => false,
            'status' => $status,
            'reason' => 'http_error',
            'body' => is_array($decoded) ? $decoded : $rawBody,
        ];
    }

    /**
     * @param array<string, mixed> $args
     */
    private function dispatchPost(string $url, array $args): mixed
    {
        if ($this->httpPost !== null) {
            return ($this->httpPost)($url, $args);
        }

        if (function_exists('wp_remote_post')) {
            return wp_remote_post($url, $args);
        }

        throw new \RuntimeException('Không có hàm wp_remote_post hoặc HTTP transport thay thế.');
    }

    private function extractStatusCode(mixed $response): int
    {
        if (function_exists('wp_remote_retrieve_response_code')) {
            return (int) wp_remote_retrieve_response_code($response);
        }

        if (is_array($response)) {
            return (int) ($response['response']['code'] ?? $response['status'] ?? 0);
        }

        return 0;
    }

    private function extractBody(mixed $response): string
    {
        if (function_exists('wp_remote_retrieve_body')) {
            return (string) wp_remote_retrieve_body($response);
        }

        if (is_array($response)) {
            return (string) ($response['body'] ?? '');
        }

        return '';
    }

    /**
     * @param array<string, mixed> $context
     */
    private function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger !== null) {
            ($this->logger)($level, $message, $context);
            return;
        }

        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, array_merge($context, ['source' => 'kleer-aduu-lead']));
            return;
        }

        if ($level === 'error' || $level === 'warning') {
            error_log('[kleer-aduu-lead][' . $level . '] ' . $message);
        }
    }

    private static function readConfigValue(string $name): ?string
    {
        if (defined($name)) {
            $val = constant($name);
            return is_scalar($val) ? (string) $val : null;
        }

        $env = getenv($name);
        if (is_string($env)) {
            return $env;
        }

        if (isset($_ENV[$name]) && is_scalar($_ENV[$name])) {
            return (string) $_ENV[$name];
        }

        if (isset($_SERVER[$name]) && is_scalar($_SERVER[$name])) {
            return (string) $_SERVER[$name];
        }

        return null;
    }
}
