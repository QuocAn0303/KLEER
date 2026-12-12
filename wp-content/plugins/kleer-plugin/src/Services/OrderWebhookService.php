<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Client đồng bộ đơn hàng WooCommerce sang Aduu ERP (POST /api/webhook/kleer-order).
 *
 * Layer: Services (Outbound Integration)
 * Security: Ký HMAC-SHA256 trên payload JSON gốc (timestamp + "." + rawBody) bằng X-Tenant-Key.
 * Boundary: Fail-open (không chặn luồng đặt hàng/cập nhật trạng thái khi Aduu gián đoạn),
 *           khử trùng nhiều hook trong cùng một request qua hàng đợi shutdown.
 */
final class OrderWebhookService
{
    private const DEFAULT_ADUU_URL = 'http://host.docker.internal:5173';
    private const DEFAULT_TIMEOUT_SECONDS = 4;
    private const WEBHOOK_PATH = '/api/webhook/kleer-order';

    /** @var list<string> */
    private const ALLOWED_STATUSES = [
        'pending',
        'processing',
        'on-hold',
        'completed',
        'cancelled',
        'refunded',
        'failed',
    ];

    private string $apiUrl;
    private string $tenantKey;
    private int $timeoutSeconds;

    /** @var callable(string, array<string, mixed>): mixed|null */
    private $httpPost;

    /** @var callable(string, array<string, mixed>): void|null */
    private $logger;

    /** @var array<int, bool> */
    private array $queuedOrderIds = [];

    private bool $hooksRegistered = false;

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

    public function register(): void
    {
        if ($this->hooksRegistered || !function_exists('add_action')) {
            return;
        }
        $this->hooksRegistered = true;

        add_action('woocommerce_checkout_order_processed', [$this, 'queueOrderFromArg'], 20, 1);
        add_action('woocommerce_store_api_checkout_order_processed', [$this, 'queueOrderFromArg'], 20, 1);
        add_action('woocommerce_order_status_changed', [$this, 'queueOrderFromArg'], 20, 1);
        add_action('woocommerce_order_refunded', [$this, 'queueOrderFromArg'], 20, 1);
        add_action('shutdown', [$this, 'flushQueuedOrders'], 20);

        if (function_exists('add_filter')) {
            add_filter('woocommerce_order_actions', [$this, 'registerOrderAction'], 10, 2);
        }
        add_action('woocommerce_order_action_kleer_sync_aduu', [$this, 'handleManualOrderAction'], 10, 1);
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
     * Đăng ký Order Action thủ công trong trang quản trị đơn WooCommerce.
     *
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public function registerOrderAction(array $actions, mixed $order = null): array
    {
        $actions['kleer_sync_aduu'] = 'Đồng bộ đơn sang Aduu CRM';
        return $actions;
    }

    /**
     * Thực thi ngay khi quản trị viên chọn "Đồng bộ đơn sang Aduu CRM".
     */
    public function handleManualOrderAction(mixed $order): void
    {
        $result = $this->syncOrder($order, true);

        if (is_object($order) && method_exists($order, 'add_order_note')) {
            if (!empty($result['sent'])) {
                $statusText = !empty($result['duplicate'])
                    ? 'Aduu CRM đã ghi nhận bản chụp đơn này trước đó (duplicate).'
                    : (!empty($result['stale'])
                        ? 'Aduu CRM giữ bản mới hơn hiện có (stale).'
                        : 'Đã đồng bộ đơn sang Aduu CRM thành công.');
                $order->add_order_note($statusText);
            } else {
                $reason = (string) ($result['reason'] ?? 'unknown');
                $order->add_order_note('Không thể đồng bộ đơn sang Aduu CRM (' . $reason . ').');
            }
        }
    }

    public function queueOrderFromArg(mixed $orderOrId): void
    {
        $orderId = 0;
        if (is_object($orderOrId) && method_exists($orderOrId, 'get_id')) {
            $orderId = (int) $orderOrId->get_id();
        } elseif (is_numeric($orderOrId)) {
            $orderId = (int) $orderOrId;
        }

        if ($orderId > 0) {
            $this->queuedOrderIds[$orderId] = true;
        }
    }

    /**
     * @return list<int>
     */
    public function getQueuedOrderIds(): array
    {
        return array_keys($this->queuedOrderIds);
    }

    public function flushQueuedOrders(): void
    {
        if ($this->queuedOrderIds === []) {
            return;
        }

        $orderIds = array_keys($this->queuedOrderIds);
        $this->queuedOrderIds = [];

        foreach ($orderIds as $orderId) {
            $this->syncOrder($orderId, false);
        }
    }

    /**
     * Đồng bộ một đơn hàng sang Aduu ERP (fail-open).
     *
     * @return array<string, mixed>
     */
    public function syncOrder(mixed $orderOrId, bool $forceFreshUpdatedAt = false, ?int $timestamp = null): array
    {
        if (!$this->isConfigured()) {
            $this->log('info', 'Bỏ qua đồng bộ đơn Aduu: chưa cấu hình KLEER_ADUU_TENANT_KEY hoặc KLEER_ADUU_API_URL.');
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $order = $this->resolveOrder($orderOrId);
        if ($order === null) {
            $this->log('warning', 'Không tìm thấy đơn WooCommerce để đồng bộ sang Aduu.', [
                'order' => is_scalar($orderOrId) ? (string) $orderOrId : gettype($orderOrId),
            ]);
            return ['sent' => false, 'reason' => 'order_not_found'];
        }

        $built = $this->buildOrderPayload($order, $forceFreshUpdatedAt);
        if (isset($built['skipReason'])) {
            return ['sent' => false, 'reason' => $built['skipReason']];
        }

        $result = $this->sendOrderPayload($built['payload'], $timestamp);
        if (isset($built['stateHash'])) {
            $result['stateHash'] = $built['stateHash'];
        }
        $this->persistSyncMeta($order, $result);

        return $result;
    }

    /**
     * Dựng payload chuẩn Zod schema của Aduu từ một WC_Order (hoặc mock order object).
     *
     * @return array{payload: array<string, mixed>}|array{skipReason: string}
     */
    public function buildOrderPayload(object $order, bool $forceFreshUpdatedAt = false): array
    {
        $orderId = method_exists($order, 'get_id') ? (int) $order->get_id() : 0;
        if ($orderId <= 0) {
            return ['skipReason' => 'invalid_order_id'];
        }

        $rawStatus = method_exists($order, 'get_status') ? (string) $order->get_status() : '';
        $status = (string) preg_replace('/^wc-/', '', strtolower(trim($rawStatus)));

        if ($status === 'checkout-draft') {
            return ['skipReason' => 'draft_order'];
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $this->log('info', 'Bỏ qua đơn có trạng thái ngoài phạm vi đồng bộ Aduu.', [
                'orderId' => $orderId,
                'status' => $status,
            ]);
            return ['skipReason' => 'unsupported_status'];
        }

        $currency = method_exists($order, 'get_currency') ? strtoupper(trim((string) $order->get_currency())) : '';
        if ($currency !== 'VND') {
            $this->log('warning', 'Bỏ qua đồng bộ đơn Aduu vì tiền tệ không phải VND.', [
                'orderId' => $orderId,
                'currency' => $currency,
            ]);
            return ['skipReason' => 'unsupported_currency'];
        }

        $billingPhone = method_exists($order, 'get_billing_phone') ? (string) $order->get_billing_phone() : '';
        $shippingPhone = method_exists($order, 'get_shipping_phone') ? (string) $order->get_shipping_phone() : '';
        $phone = LeadWebhookService::normalizePhone($billingPhone);
        if ($phone === '' && $shippingPhone !== '') {
            $phone = LeadWebhookService::normalizePhone($shippingPhone);
        }

        if ($phone === '') {
            $this->log('warning', 'Bỏ qua đồng bộ đơn Aduu vì thiếu SĐT hợp lệ (8-15 số).', [
                'orderId' => $orderId,
            ]);
            return ['skipReason' => 'invalid_phone'];
        }

        $name = $this->extractCustomerName($order, $orderId);
        $email = $this->extractCustomerEmail($order);
        $items = $this->extractOrderItems($order);

        if ($items === []) {
            $this->log('warning', 'Bỏ qua đồng bộ đơn Aduu vì đơn không có sản phẩm hợp lệ.', [
                'orderId' => $orderId,
            ]);
            return ['skipReason' => 'no_items'];
        }

        $total = method_exists($order, 'get_total') ? round(max(0.0, (float) $order->get_total()), 2) : 0.0;
        $refunded = method_exists($order, 'get_total_refunded') ? round(max(0.0, (float) $order->get_total_refunded()), 2) : 0.0;
        if ($refunded > $total) {
            $refunded = $total;
        }

        $nowSeconds = time();
        $orderedTs = $this->extractTimestamp($order, 'get_date_created') ?? $nowSeconds;
        $modifiedTs = $this->extractTimestamp($order, 'get_date_modified') ?? $orderedTs;
        $updatedTs = max($orderedTs, $modifiedTs);

        if ($forceFreshUpdatedAt && $nowSeconds > $updatedTs) {
            $updatedTs = $nowSeconds;
        }

        $completedAt = null;
        $completedTs = $this->extractTimestamp($order, 'get_date_completed');
        if ($status === 'completed' || $completedTs !== null) {
            $resolvedCompleted = max($orderedTs, $completedTs ?? $updatedTs);
            $completedAt = self::formatUtc($resolvedCompleted);
            $updatedTs = max($updatedTs, $resolvedCompleted);
        }

        $orderedAt = self::formatUtc($orderedTs);
        $stateWithoutUpdatedAt = [
            'id' => (string) $orderId,
            'status' => $status,
            'currency' => 'VND',
            'total' => $total,
            'refunded' => $refunded,
            'orderedAt' => $orderedAt,
            'completedAt' => $completedAt,
            'customer' => [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
            ],
            'items' => $items,
        ];
        $stateJson = json_encode($stateWithoutUpdatedAt, JSON_UNESCAPED_UNICODE);
        $stateHash = hash('sha256', is_string($stateJson) ? $stateJson : (string) $orderId);

        $lastSyncedIso = method_exists($order, 'get_meta') ? (string) $order->get_meta('_kleer_aduu_last_updated_at') : '';
        $lastStateHash = method_exists($order, 'get_meta') ? (string) $order->get_meta('_kleer_aduu_last_state_hash') : '';

        if (!$forceFreshUpdatedAt && $lastStateHash !== '' && hash_equals($lastStateHash, $stateHash) && $lastSyncedIso !== '') {
            $updatedAtString = $lastSyncedIso;
        } else {
            // Nếu trạng thái/giá trị thay đổi trong cùng 1 giây sau lần sync trước, nâng ms nhẹ để không bị đánh dấu stale.
            $millis = 0;
            $lastSyncedFloat = self::parseIsoToFloat($lastSyncedIso);
            if ($lastSyncedFloat !== null && (float) $updatedTs <= $lastSyncedFloat) {
                $nowFloat = microtime(true);
                $nextFloat = max($nowFloat, $lastSyncedFloat + 0.001);
                $updatedTs = (int) floor($nextFloat);
                $millis = (int) round(($nextFloat - $updatedTs) * 1000);
                if ($millis >= 1000) {
                    $updatedTs += 1;
                    $millis -= 1000;
                }
            }
            $updatedAtString = self::formatUtc($updatedTs, $millis);
        }

        $orderData = [
            'id' => (string) $orderId,
            'status' => $status,
            'currency' => 'VND',
            'total' => $total,
            'refunded' => $refunded,
            'updatedAt' => $updatedAtString,
            'orderedAt' => $orderedAt,
            'completedAt' => $completedAt,
            'customer' => $stateWithoutUpdatedAt['customer'],
            'items' => $items,
        ];

        $snapshotJson = json_encode($orderData, JSON_UNESCAPED_UNICODE);
        $snapshotHash = substr(hash('sha256', is_string($snapshotJson) ? $snapshotJson : (string) $orderId), 0, 24);

        return [
            'stateHash' => $stateHash,
            'payload' => [
                'eventId' => 'kleer-order-' . $orderId . '-' . $snapshotHash,
                'order' => $orderData,
            ],
        ];
    }

    /**
     * Ký HMAC-SHA256 và gửi payload thô tới POST /api/webhook/kleer-order.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function sendOrderPayload(array $payload, ?int $timestamp = null): array
    {
        if (!$this->isConfigured()) {
            $this->log('info', 'Bỏ qua gửi đơn Aduu: chưa cấu hình KLEER_ADUU_TENANT_KEY hoặc KLEER_ADUU_API_URL.');
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $rawBody = function_exists('wp_json_encode')
            ? wp_json_encode($payload, JSON_UNESCAPED_UNICODE)
            : json_encode($payload, JSON_UNESCAPED_UNICODE);

        if (!is_string($rawBody) || $rawBody === '') {
            $this->log('error', 'Không mã hóa được JSON payload đơn hàng gửi sang Aduu.');
            return ['sent' => false, 'reason' => 'encode_error'];
        }

        $ts = $timestamp ?? time();
        $timestampStr = (string) $ts;
        $signature = self::signRawBody($rawBody, $timestampStr, $this->tenantKey);

        $headers = [
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Tenant-Key' => $this->tenantKey,
            'X-Kleer-Timestamp' => $timestampStr,
            'X-Kleer-Signature' => $signature,
        ];

        $args = [
            'method' => 'POST',
            'timeout' => $this->timeoutSeconds,
            'headers' => $headers,
            'body' => $rawBody,
        ];

        try {
            $response = $this->dispatchPost($this->endpointUrl(), $args);
        } catch (\Throwable $e) {
            $this->log('error', 'Exception khi gọi Aduu webhook đơn hàng: ' . $e->getMessage());
            return ['sent' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
        }

        if (function_exists('is_wp_error') && is_wp_error($response)) {
            $msg = method_exists($response, 'get_error_message') ? $response->get_error_message() : 'WP_Error';
            $this->log('error', 'Lỗi kết nối Aduu webhook đơn hàng: ' . $msg);
            return ['sent' => false, 'reason' => 'transport_error', 'error' => $msg];
        }

        $status = $this->extractStatusCode($response);
        $responseBody = $this->extractBody($response);
        $decoded = json_decode($responseBody, true);

        if ($status >= 200 && $status < 300) {
            return [
                'sent' => true,
                'status' => $status,
                'duplicate' => (bool) ($decoded['data']['duplicate'] ?? false),
                'stale' => (bool) ($decoded['data']['stale'] ?? false),
                'aduuOrderId' => $decoded['data']['id'] ?? null,
                'aduuCustomerId' => $decoded['data']['customerId'] ?? null,
                'updatedAt' => $payload['order']['updatedAt'] ?? null,
            ];
        }

        $this->log('error', sprintf('Aduu webhook đơn hàng trả HTTP %d.', $status), [
            'status' => $status,
            'response' => $responseBody,
            'orderId' => $payload['order']['id'] ?? null,
        ]);

        return [
            'sent' => false,
            'status' => $status,
            'reason' => 'http_error',
            'body' => is_array($decoded) ? $decoded : $responseBody,
        ];
    }

    /**
     * Ký HMAC-SHA256 đúng chuẩn Aduu: hmac_sha256(timestamp + "." + rawBody, tenantKey).
     */
    public static function signRawBody(string $rawBody, string $timestamp, string $secret): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    }

    private function resolveOrder(mixed $orderOrId): ?object
    {
        if (is_object($orderOrId) && method_exists($orderOrId, 'get_id')) {
            return $orderOrId;
        }

        if (is_numeric($orderOrId) && (int) $orderOrId > 0 && function_exists('wc_get_order')) {
            $order = wc_get_order((int) $orderOrId);
            return is_object($order) ? $order : null;
        }

        return null;
    }

    private function extractCustomerName(object $order, int $orderId): string
    {
        $first = method_exists($order, 'get_billing_first_name') ? (string) $order->get_billing_first_name() : '';
        $last = method_exists($order, 'get_billing_last_name') ? (string) $order->get_billing_last_name() : '';
        $fullName = trim($first . ' ' . $last);

        if ($fullName === '') {
            $shipFirst = method_exists($order, 'get_shipping_first_name') ? (string) $order->get_shipping_first_name() : '';
            $shipLast = method_exists($order, 'get_shipping_last_name') ? (string) $order->get_shipping_last_name() : '';
            $fullName = trim($shipFirst . ' ' . $shipLast);
        }

        if ($fullName === '') {
            $fullName = 'Khách hàng KLEER #' . $orderId;
        }

        return self::truncate($fullName, 150);
    }

    private function extractCustomerEmail(object $order): ?string
    {
        $email = method_exists($order, 'get_billing_email') ? trim((string) $order->get_billing_email()) : '';
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return $email;
        }

        return null;
    }

    /**
     * @return list<array{sku: string, name: string, quantity: int, total: float}>
     */
    private function extractOrderItems(object $order): array
    {
        $rawItems = method_exists($order, 'get_items') ? $order->get_items('line_item') : [];
        if (!is_iterable($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $itemId => $item) {
            if (!is_object($item)) {
                continue;
            }

            $qty = method_exists($item, 'get_quantity') ? (int) $item->get_quantity() : 0;
            if ($qty <= 0) {
                continue;
            }
            if ($qty > 100000) {
                $qty = 100000;
            }

            $productId = method_exists($item, 'get_product_id') ? (int) $item->get_product_id() : 0;
            $product = method_exists($item, 'get_product') ? $item->get_product() : null;

            $sku = '';
            if (is_object($product) && method_exists($product, 'get_sku')) {
                $sku = trim((string) $product->get_sku());
            }
            if ($sku === '') {
                $sku = $productId > 0 ? ('WC-' . $productId) : ('ITEM-' . (string) $itemId);
            }

            $name = method_exists($item, 'get_name') ? trim((string) $item->get_name()) : '';
            if ($name === '') {
                $name = 'Sản phẩm #' . ($productId > 0 ? $productId : (string) $itemId);
            }

            $lineTotal = method_exists($item, 'get_total') ? (float) $item->get_total() : 0.0;
            $lineTax = method_exists($item, 'get_total_tax') ? (float) $item->get_total_tax() : 0.0;
            $total = round(max(0.0, $lineTotal + $lineTax), 2);

            $items[] = [
                'sku' => self::truncate($sku, 100),
                'name' => self::truncate($name, 200),
                'quantity' => $qty,
                'total' => $total,
            ];

            if (count($items) >= 200) {
                break;
            }
        }

        return $items;
    }

    private function extractTimestamp(object $order, string $method): ?int
    {
        if (!method_exists($order, $method)) {
            return null;
        }

        $dt = $order->{$method}();
        if (is_object($dt) && method_exists($dt, 'getTimestamp')) {
            return (int) $dt->getTimestamp();
        }
        if ($dt instanceof \DateTimeInterface) {
            return $dt->getTimestamp();
        }

        return null;
    }

    /**
     * @param array<string, mixed> $result
     */
    private function persistSyncMeta(object $order, array $result): void
    {
        if (!method_exists($order, 'update_meta_data') || !method_exists($order, 'save_meta_data')) {
            return;
        }

        if (!empty($result['sent'])) {
            $order->update_meta_data('_kleer_aduu_sync_status', 'synced');
            $order->update_meta_data('_kleer_aduu_synced_at', (string) time());
            if (!empty($result['updatedAt'])) {
                $order->update_meta_data('_kleer_aduu_last_updated_at', (string) $result['updatedAt']);
            }
            if (!empty($result['stateHash'])) {
                $order->update_meta_data('_kleer_aduu_last_state_hash', (string) $result['stateHash']);
            }
            if (!empty($result['aduuOrderId'])) {
                $order->update_meta_data('_kleer_aduu_order_id', (string) $result['aduuOrderId']);
            }
            if (!empty($result['aduuCustomerId'])) {
                $order->update_meta_data('_kleer_aduu_customer_id', (string) $result['aduuCustomerId']);
            }
        } else {
            $order->update_meta_data('_kleer_aduu_sync_status', 'failed:' . (string) ($result['reason'] ?? 'unknown'));
        }

        // Chỉ lưu meta để tránh re-trigger hook woocommerce_order_status_changed.
        $order->save_meta_data();
    }

    private static function formatUtc(int $timestamp, int $millis = 0): string
    {
        if ($millis > 0) {
            return gmdate('Y-m-d\TH:i:s', $timestamp) . sprintf('.%03dZ', $millis % 1000);
        }

        return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
    }

    private static function parseIsoToFloat(string $iso): ?float
    {
        $trimmed = trim($iso);
        if ($trimmed === '') {
            return null;
        }

        try {
            $dt = new \DateTimeImmutable($trimmed);
            return (float) $dt->format('U.u');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function truncate(string $value, int $maxLen): string
    {
        return function_exists('mb_substr')
            ? mb_substr($value, 0, $maxLen)
            : substr($value, 0, $maxLen);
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
            wc_get_logger()->log($level, $message, array_merge($context, ['source' => 'kleer-aduu-order']));
            return;
        }

        if ($level === 'error' || $level === 'warning') {
            error_log('[kleer-aduu-order][' . $level . '] ' . $message);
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
