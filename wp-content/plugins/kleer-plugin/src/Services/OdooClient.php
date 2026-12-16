<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Client gọi Odoo JSON-2 API (/json/2/<model>/<method>) và Webhook URL (fail-open).
 *
 * Layer: Services (Outbound Integration)
 */
final class OdooClient
{
    private const DEFAULT_TIMEOUT_SECONDS = 15;

    private string $baseUrl;
    private string $apiKey;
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
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?int $timeoutSeconds = null,
        ?callable $httpPost = null,
        ?callable $logger = null
    ) {
        $resolvedUrl = $baseUrl ?? self::readConfigValue('KLEER_ODOO_URL') ?? '';
        $resolvedKey = $apiKey ?? self::readConfigValue('KLEER_ODOO_API_KEY') ?? '';
        $resolvedTimeout = $timeoutSeconds;

        if ($resolvedTimeout === null) {
            $rawTimeout = self::readConfigValue('KLEER_ODOO_TIMEOUT');
            $resolvedTimeout = ($rawTimeout !== null && is_numeric($rawTimeout))
                ? (int) $rawTimeout
                : self::DEFAULT_TIMEOUT_SECONDS;
        }

        $this->baseUrl = rtrim(trim($resolvedUrl), '/');
        $this->apiKey = trim($resolvedKey);
        $this->timeoutSeconds = max(1, min(20, $resolvedTimeout));
        $this->httpPost = $httpPost;
        $this->logger = $logger;
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '';
    }

    public function json2Endpoint(string $model, string $method): string
    {
        return $this->baseUrl . '/json/2/' . ltrim($model, '/') . '/' . ltrim($method, '/');
    }

    /**
     * Gọi Odoo JSON-2 API: POST /json/2/<model>/<method>.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function call(string $model, string $method, array $payload): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'reason' => 'not_configured'];
        }

        return $this->postJson(
            $this->json2Endpoint($model, $method),
            $payload,
            ['Authorization' => 'bearer ' . $this->apiKey]
        );
    }

    /**
     * Gửi JSON payload tới URL webhook (ví dụ Odoo On webhook).
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function postWebhook(string $webhookUrl, array $payload): array
    {
        $url = trim($webhookUrl);
        if ($url === '') {
            return ['ok' => false, 'reason' => 'not_configured'];
        }

        return $this->postJson($url, $payload);
    }

    /**
     * Tìm khách hàng trên Odoo theo email (không phân biệt hoa thường) để tránh tạo trùng.
     */
    public function findPartnerByEmail(string $email): ?int
    {
        $normalized = self::normalizeEmail($email);
        if ($normalized === '') {
            return null;
        }

        $res = $this->call('res.partner', 'search_read', [
            'domain' => [['email', '=ilike', $normalized]],
            'fields' => ['id', 'email'],
            'limit' => 1,
        ]);

        if (empty($res['ok']) || !is_array($res['data'] ?? null) || empty($res['data'][0]['id'])) {
            return null;
        }

        return (int) $res['data'][0]['id'];
    }

    /**
     * Tìm res.partner theo email; nếu chưa có thì tạo mới. Trả về ID hoặc null nếu lỗi.
     */
    public function findOrCreatePartner(string $name, string $email, string $phone = ''): ?int
    {
        $normalized = self::normalizeEmail($email);
        if ($normalized === '') {
            return null;
        }

        $existingId = $this->findPartnerByEmail($normalized);
        if ($existingId !== null && $existingId > 0) {
            return $existingId;
        }

        $vals = [
            'name' => trim($name) !== '' ? trim($name) : $normalized,
            'email' => $normalized,
        ];
        if (trim($phone) !== '') {
            $vals['phone'] = trim($phone);
        }

        $created = $this->call('res.partner', 'create', ['vals_list' => [$vals]]);
        if (empty($created['ok'])) {
            return null;
        }

        return self::extractCreatedId($created['data'] ?? null);
    }

    public static function extractCreatedId(mixed $data): ?int
    {
        if (is_int($data) || (is_string($data) && is_numeric($data))) {
            $id = (int) $data;
            return $id > 0 ? $id : null;
        }

        if (is_array($data) && isset($data[0]) && is_numeric($data[0])) {
            $id = (int) $data[0];
            return $id > 0 ? $id : null;
        }

        return null;
    }

    public static function normalizeEmail(string $email): string
    {
        $trimmed = strtolower(trim($email));
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            return '';
        }

        return $trimmed;
    }

    public static function readConfigValue(string $name): ?string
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

    /**
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger !== null) {
            ($this->logger)($level, $message, $context);
            return;
        }

        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, array_merge($context, ['source' => 'kleer-odoo']));
            return;
        }

        if ($level === 'error' || $level === 'warning') {
            error_log('[kleer-odoo][' . $level . '] ' . $message);
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    private function postJson(string $url, array $payload, array $extraHeaders = []): array
    {
        $encoded = function_exists('wp_json_encode')
            ? wp_json_encode($payload, JSON_UNESCAPED_UNICODE)
            : json_encode($payload, JSON_UNESCAPED_UNICODE);

        if (!is_string($encoded) || $encoded === '') {
            $this->log('error', 'Không mã hóa được JSON payload gửi sang Odoo.');
            return ['ok' => false, 'reason' => 'encode_error'];
        }

        $args = [
            'method' => 'POST',
            'timeout' => $this->timeoutSeconds,
            'headers' => array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $extraHeaders
            ),
            'body' => $encoded,
        ];

        try {
            $response = $this->dispatchPost($url, $args);
        } catch (\Throwable $e) {
            $this->log('error', 'Exception khi gọi Odoo: ' . $e->getMessage());
            return ['ok' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
        }

        if (function_exists('is_wp_error') && is_wp_error($response)) {
            $msg = method_exists($response, 'get_error_message') ? $response->get_error_message() : 'WP_Error';
            $this->log('error', 'Lỗi kết nối Odoo: ' . $msg);
            return ['ok' => false, 'reason' => 'transport_error', 'error' => $msg];
        }

        $status = $this->extractStatusCode($response);
        $rawBody = $this->extractBody($response);
        $decoded = json_decode($rawBody, true);

        if ($status >= 200 && $status < 300) {
            return [
                'ok' => true,
                'status' => $status,
                'data' => $decoded !== null ? $decoded : $rawBody,
            ];
        }

        $this->log('error', sprintf('Odoo API trả HTTP %d.', $status), [
            'status' => $status,
            'endpoint' => self::redactEndpoint($url),
            'response' => $rawBody,
        ]);

        return [
            'ok' => false,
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
            // Tránh treo DNS/TCP IPv6 trên Docker Desktop khi gọi ra Odoo Cloud.
            if (function_exists('add_action') && function_exists('remove_action') && defined('CURL_IPRESOLVE_V4')) {
                $forceIpv4 = static function (mixed $handle): void {
                    if (function_exists('curl_setopt')) {
                        curl_setopt($handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                    }
                };
                add_action('http_api_curl', $forceIpv4, 10, 1);
                try {
                    return wp_remote_post($url, $args);
                } finally {
                    remove_action('http_api_curl', $forceIpv4, 10);
                }
            }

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

    private static function redactEndpoint(string $url): string
    {
        // Tránh ghi UUID bí mật của webhook vào file log.
        return str_contains($url, '/web/hook/') ? '/web/hook/[redacted]' : $url;
    }
}
