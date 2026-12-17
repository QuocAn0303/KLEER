<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Gửi yêu cầu đổi trả / Store Credit từ WooCommerce sang Odoo Studio qua JSON-2 (fail-open).
 *
 * Model lấy từ .env để không hardcode:
 *   KLEER_ODOO_STORE_CREDIT_MODEL = x_yeu_cau_oi_tra_store
 *
 * Mapping bắt buộc khi tạo bản ghi:
 *   x_name                       = mã yêu cầu tự sinh (SC-WC-<order_id>)
 *   x_studio_khach_hang          = ID res.partner tìm theo email đặt hàng (=ilike)
 *   x_studio_ma_on_hang_goc      = WC-<order_id>
 *   x_studio_ma_van_on_tra_hang  = mã vận đơn trả hàng từ form
 */
final class OdooStoreCreditService
{
    public const ENV_MODEL = 'KLEER_ODOO_STORE_CREDIT_MODEL';

    private OdooClient $client;
    private string $model;

    public function __construct(
        ?OdooClient $client = null,
        ?string $model = null
    ) {
        $this->client = $client ?? new OdooClient();

        $rawModel = trim($model ?? OdooClient::readConfigValue(self::ENV_MODEL) ?? '');
        $this->model = preg_match('/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)?$/', $rawModel) === 1
            ? $rawModel
            : '';
    }

    public function isConfigured(): bool
    {
        return $this->model !== '' && $this->client->isConfigured();
    }

    public function modelName(): string
    {
        return $this->model;
    }

    public static function buildRequestCode(int $orderId): string
    {
        if ($orderId > 0) {
            return 'SC-WC-' . $orderId;
        }

        try {
            $suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } catch (\Throwable $e) {
            $suffix = strtoupper(substr(md5(uniqid('kleer-sc-', true)), 0, 6));
        }

        return 'SC-' . gmdate('Y') . '-' . $suffix;
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public function sendReturnRequest(array $record): array
    {
        if (!$this->isConfigured()) {
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $orderId = (int) ($record['order_id'] ?? 0);
        $email = OdooClient::normalizeEmail((string) ($record['email'] ?? ''));
        $tracking = trim((string) ($record['tracking'] ?? ''));

        if ($orderId <= 0 || $email === '' || $tracking === '') {
            return ['sent' => false, 'reason' => 'incomplete_request'];
        }

        $partnerId = $this->client->findPartnerByEmail($email);
        if ($partnerId === null || $partnerId <= 0) {
            $this->client->log(
                'warning',
                'Không tìm thấy res.partner theo email để tạo Store Credit trên Odoo: ' . $email
            );
            return ['sent' => false, 'reason' => 'partner_not_found'];
        }

        $requestCode = self::buildRequestCode($orderId);
        $vals = [
            'x_name' => $requestCode,
            'x_studio_khach_hang' => $partnerId,
            'x_studio_ma_on_hang_goc' => 'WC-' . $orderId,
            'x_studio_ma_van_on_tra_hang' => $tracking,
        ];

        $res = $this->client->call($this->model, 'create', [
            'vals_list' => [$vals],
        ]);

        if (empty($res['ok'])) {
            return ['sent' => false, 'reason' => $res['reason'] ?? 'json2_failed'];
        }

        return [
            'sent' => true,
            'channel' => 'json2',
            'recordId' => OdooClient::extractCreatedId($res['data'] ?? null),
            'model' => $this->model,
            'requestCode' => $requestCode,
            'partnerId' => $partnerId,
        ];
    }
}
