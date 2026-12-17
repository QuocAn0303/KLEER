<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Đồng bộ đơn hàng WooCommerce sang Odoo Sales Order qua JSON-2 API (A8b + A8c).
 *
 * - Customer Reference: WC-<order_id> (chống tạo trùng đơn).
 * - Khách hàng: tìm res.partner theo email trước, chưa có mới tạo mới (không trùng email).
 * - Sản phẩm: khớp product.product theo default_code = SKU.
 */
final class OdooOrderSyncService
{
    private const DEFAULT_TEAM_ID = 1;
    private const META_SYNC_STATUS = '_kleer_odoo_sync_status';
    private const META_ODOO_ORDER_ID = '_kleer_odoo_order_id';

    private OdooClient $client;
    private int $teamId;

    /** @var array<int, bool> */
    private array $queuedOrderIds = [];

    private bool $hooksRegistered = false;

    public function __construct(?OdooClient $client = null, ?int $teamId = null)
    {
        $this->client = $client ?? new OdooClient();

        $resolvedTeamId = $teamId;
        if ($resolvedTeamId === null) {
            $rawTeam = OdooClient::readConfigValue('KLEER_ODOO_TEAM_ID');
            $resolvedTeamId = ($rawTeam !== null && is_numeric($rawTeam)) ? (int) $rawTeam : self::DEFAULT_TEAM_ID;
        }
        $this->teamId = max(1, $resolvedTeamId);
    }

    public function register(): void
    {
        if ($this->hooksRegistered || !function_exists('add_action')) {
            return;
        }
        $this->hooksRegistered = true;

        add_action('woocommerce_checkout_order_processed', [$this, 'queueOrderFromArg'], 25, 1);
        add_action('woocommerce_store_api_checkout_order_processed', [$this, 'queueOrderFromArg'], 25, 1);
        add_action('woocommerce_order_status_changed', [$this, 'queueOrderFromArg'], 25, 1);
        add_action('shutdown', [$this, 'flushQueuedOrders'], 25);

        if (function_exists('add_filter')) {
            add_filter('woocommerce_order_actions', [$this, 'registerOrderAction'], 10, 2);
        }
        add_action('woocommerce_order_action_kleer_sync_odoo', [$this, 'handleManualOrderAction'], 10, 1);
    }

    /**
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public function registerOrderAction(array $actions, mixed $order = null): array
    {
        $actions['kleer_sync_odoo'] = 'Đồng bộ đơn sang Odoo CRM';
        return $actions;
    }

    public function handleManualOrderAction(mixed $order): void
    {
        $result = $this->syncOrder($order);

        if (is_object($order) && method_exists($order, 'add_order_note')) {
            if (!empty($result['sent'])) {
                $note = !empty($result['duplicate'])
                    ? 'Odoo CRM đã có đơn bán ' . ($result['clientOrderRef'] ?? '') . ' trước đó.'
                    : 'Đã đồng bộ đơn sang Odoo CRM (' . ($result['clientOrderRef'] ?? '') . ').';
                $order->add_order_note($note);
            } else {
                $order->add_order_note('Chưa đồng bộ được đơn sang Odoo CRM (' . (string) ($result['reason'] ?? 'unknown') . ').');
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

    public function flushQueuedOrders(): void
    {
        if ($this->queuedOrderIds === []) {
            return;
        }

        $orderIds = array_keys($this->queuedOrderIds);
        $this->queuedOrderIds = [];

        foreach ($orderIds as $orderId) {
            $this->syncOrder($orderId);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function syncOrder(mixed $orderOrId): array
    {
        if (!$this->client->isConfigured()) {
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $order = $this->resolveOrder($orderOrId);
        if ($order === null) {
            return ['sent' => false, 'reason' => 'order_not_found'];
        }

        $orderId = method_exists($order, 'get_id') ? (int) $order->get_id() : 0;
        if ($orderId <= 0) {
            return ['sent' => false, 'reason' => 'invalid_order_id'];
        }

        $rawStatus = method_exists($order, 'get_status') ? (string) $order->get_status() : '';
        $status = (string) preg_replace('/^wc-/', '', strtolower(trim($rawStatus)));
        if ($status === 'checkout-draft') {
            return ['sent' => false, 'reason' => 'draft_order'];
        }

        $clientOrderRef = 'WC-' . $orderId;

        $existingOrderId = $this->findOrderByRef($clientOrderRef);
        if ($existingOrderId !== null) {
            $result = [
                'sent' => true,
                'duplicate' => true,
                'clientOrderRef' => $clientOrderRef,
                'odooOrderId' => $existingOrderId,
            ];
            $this->persistSyncMeta($order, $result);
            return $result;
        }

        $email = $this->extractEmail($order);
        if ($email === '') {
            $this->client->log('warning', 'Bỏ qua đồng bộ đơn sang Odoo vì thiếu email khách hàng.', ['orderId' => $orderId]);
            return ['sent' => false, 'reason' => 'missing_email'];
        }

        $items = $this->extractItems($order);
        if ($items === []) {
            return ['sent' => false, 'reason' => 'no_items'];
        }

        $skuMap = $this->findProductIdsBySkus(array_column($items, 'sku'));
        $orderLines = [];
        foreach ($items as $item) {
            $odooProductId = $skuMap[$item['sku']] ?? null;
            if ($odooProductId === null) {
                $this->client->log('warning', 'Không tìm thấy SKU trên Odoo: ' . $item['sku'], ['orderId' => $orderId]);
                continue;
            }

            $orderLines[] = [0, 0, [
                'product_id' => $odooProductId,
                'product_uom_qty' => $item['quantity'],
                'price_unit' => $item['unitPrice'],
            ]];
        }

        if ($orderLines === []) {
            $result = ['sent' => false, 'reason' => 'no_matching_skus'];
            $this->persistSyncMeta($order, $result);
            return $result;
        }

        $customerName = $this->extractCustomerName($order, $orderId);
        $phone = $this->extractPhone($order);
        $partnerId = $this->client->findOrCreatePartner($customerName, $email, $phone);
        if ($partnerId === null) {
            $result = ['sent' => false, 'reason' => 'partner_error'];
            $this->persistSyncMeta($order, $result);
            return $result;
        }

        $created = $this->client->call('sale.order', 'create', [
            'vals_list' => [[
                'partner_id' => $partnerId,
                'client_order_ref' => $clientOrderRef,
                'team_id' => $this->teamId,
                'order_line' => $orderLines,
            ]],
        ]);

        if (empty($created['ok'])) {
            $result = ['sent' => false, 'reason' => $created['reason'] ?? 'order_create_failed'];
            $this->persistSyncMeta($order, $result);
            return $result;
        }

        $result = [
            'sent' => true,
            'duplicate' => false,
            'clientOrderRef' => $clientOrderRef,
            'partnerId' => $partnerId,
            'odooOrderId' => OdooClient::extractCreatedId($created['data'] ?? null),
            'lineCount' => count($orderLines),
        ];
        $this->persistSyncMeta($order, $result);
        return $result;
    }

    private function findOrderByRef(string $clientOrderRef): ?int
    {
        $res = $this->client->call('sale.order', 'search_read', [
            'domain' => [['client_order_ref', '=', $clientOrderRef]],
            'fields' => ['id'],
            'limit' => 1,
        ]);

        if (empty($res['ok']) || empty($res['data'][0]['id'])) {
            return null;
        }

        return (int) $res['data'][0]['id'];
    }

    /**
     * @param list<string> $skus
     * @return array<string, int>
     */
    private function findProductIdsBySkus(array $skus): array
    {
        $uniqueSkus = array_values(array_unique(array_filter($skus, static fn (string $s): bool => $s !== '')));
        if ($uniqueSkus === []) {
            return [];
        }

        $res = $this->client->call('product.product', 'search_read', [
            'domain' => [['default_code', 'in', $uniqueSkus]],
            'fields' => ['id', 'default_code'],
            'limit' => count($uniqueSkus),
        ]);

        if (empty($res['ok']) || !is_array($res['data'] ?? null)) {
            return [];
        }

        $map = [];
        foreach ($res['data'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = trim((string) ($row['default_code'] ?? ''));
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($code !== '' && $id > 0) {
                $map[$code] = $id;
            }
        }

        return $map;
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

    private function extractEmail(object $order): string
    {
        $raw = method_exists($order, 'get_billing_email') ? (string) $order->get_billing_email() : '';
        return OdooClient::normalizeEmail($raw);
    }

    private function extractCustomerName(object $order, int $orderId): string
    {
        $first = method_exists($order, 'get_billing_first_name') ? (string) $order->get_billing_first_name() : '';
        $last = method_exists($order, 'get_billing_last_name') ? (string) $order->get_billing_last_name() : '';
        $fullName = trim($first . ' ' . $last);

        return $fullName !== '' ? $fullName : ('Khách hàng KLEER #' . $orderId);
    }

    private function extractPhone(object $order): string
    {
        $billing = method_exists($order, 'get_billing_phone') ? (string) $order->get_billing_phone() : '';
        $phone = LeadWebhookService::normalizePhone($billing);
        if ($phone !== '') {
            return $phone;
        }

        $shipping = method_exists($order, 'get_shipping_phone') ? (string) $order->get_shipping_phone() : '';
        return LeadWebhookService::normalizePhone($shipping);
    }

    /**
     * @return list<array{sku: string, quantity: int, unitPrice: float}>
     */
    private function extractItems(object $order): array
    {
        $rawItems = method_exists($order, 'get_items') ? $order->get_items('line_item') : [];
        if (!is_iterable($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $item) {
            if (!is_object($item)) {
                continue;
            }
            $qty = method_exists($item, 'get_quantity') ? (int) $item->get_quantity() : 0;
            if ($qty <= 0) {
                continue;
            }

            $product = method_exists($item, 'get_product') ? $item->get_product() : null;
            $sku = (is_object($product) && method_exists($product, 'get_sku'))
                ? trim((string) $product->get_sku())
                : '';

            if ($sku === '') {
                continue;
            }

            $lineTotal = method_exists($item, 'get_total') ? (float) $item->get_total() : 0.0;
            $lineTax = method_exists($item, 'get_total_tax') ? (float) $item->get_total_tax() : 0.0;
            $unitPrice = round(max(0.0, ($lineTotal + $lineTax) / $qty), 2);

            $items[] = [
                'sku' => $sku,
                'quantity' => $qty,
                'unitPrice' => $unitPrice,
            ];
        }

        return $items;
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
            $order->update_meta_data(self::META_SYNC_STATUS, 'synced');
            if (!empty($result['odooOrderId'])) {
                $order->update_meta_data(self::META_ODOO_ORDER_ID, (string) $result['odooOrderId']);
            }
        } else {
            $order->update_meta_data(self::META_SYNC_STATUS, 'failed:' . (string) ($result['reason'] ?? 'unknown'));
        }

        // Chỉ lưu meta để tránh kích hoạt lại hook woocommerce_order_status_changed.
        $order->save_meta_data();
    }
}
