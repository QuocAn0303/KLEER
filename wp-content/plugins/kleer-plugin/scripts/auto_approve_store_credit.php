<?php

declare(strict_types=1);

/**
 * KLEER - Script tự động duyệt Store Credit trong vòng 7 ngày (Phụ lục A, Việc 3).
 *
 * Chạy CLI: php scripts/auto_approve_store_credit.php
 *
 * Logic:
 *  - Đọc danh sách bản ghi x_yeu_cau_oi_tra_store chưa xử lý (trang_thai_xu_ly chua 'Da cap ma').
 *  - Tra cứu sale.order theo x_studio_ma_on_hang_goc (client_order_ref / name).
 *  - Neu (ngay yeu cau - date_order) <= 7 ngay va co ma van don tra hang:
 *      + x_studio_u_ieu_kien_7_ngay = True
 *      + Neu x_studio_ma_store_credit trong: sinh ma KLR-SC-<4 ky tu/so>
 *      + x_studio_trang_thai_xu_ly = 'Da cap ma'
 *      + Ghi log note chatter (mail.message)
 *  - Neu qua 7 ngay: x_studio_u_ieu_kien_7_ngay = False, khong cap ma, ghi log ly do tu choi.
 *
 * Toan bo secret (URL, API key) doc tu bien moi truong, KHONG hardcode.
 */

if (PHP_SAPI !== 'cli' && !defined('ABSPATH')) {
    exit;
}

require_once dirname(__DIR__, 4) . '/wp-load.php';

use Kleer\Services\OdooClient;
use Kleer\Services\OdooStoreCreditService;

final class KleerAutoApproveStoreCredit
{
    private OdooClient $client;

    public function __construct(?OdooClient $client = null)
    {
        $this->client = $client ?? new OdooClient();
    }

    public function run(): void
    {
        if (!$this->client->isConfigured()) {
            fwrite(STDERR, '[KLEER-AUTO-APPROVE] Chua cau hinh KLEER_ODOO_URL/KLEER_ODOO_API_KEY. Bo qua.\n');
            exit(1);
        }

        $model = OdooClient::readConfigValue('KLEER_ODOO_STORE_CREDIT_MODEL') ?? 'x_yeu_cau_oi_tra_store';
        $today = gmdate('Y-m-d');

        // 1. Lay danh sach ban ghi chua xu ly (trang_thai_xu_ly khac 'Da cap ma')
        $records = $this->fetchPendingRecords($model);
        if ($records === []) {
            echo "[KLEER-AUTO-APPROVE] Khong co ban ghi can xu ly.\n";
            return;
        }

        $processed = 0;
        $approved = 0;
        $rejected = 0;
        $errors = 0;

        foreach ($records as $record) {
            $id = (int) ($record['id'] ?? 0);
            $maDonHang = trim((string) ($record['x_studio_ma_on_hang_goc'] ?? ''));
            $maVanDon = trim((string) ($record['x_studio_ma_van_on_tra_hang'] ?? ''));
            $ngayYeuCau = trim((string) ($record['create_date'] ?? $today));
            $daCapDieuKien = (bool) ($record['x_studio_u_ieu_kien_7_ngay'] ?? false);
            $daCoMa = trim((string) ($record['x_studio_ma_store_credit'] ?? ''));

            if ($daCapDieuKien && $daCoMa !== '') {
                continue; // Da xu ly roi
            }

            // 2. Tra cue sale.order theo ma don hang (client_order_ref hoac name)
            $orderId = $this->findSaleOrderByReference($maDonHang);
            if ($orderId === null) {
                $this->postNote($model, $id, 'Khong tim thay don hang goc (' . esc_html($maDonHang) . ') tren Odoo. Bo qua.');
                $errors++;
                continue;
            }

            // 3. Lay date_order cua sale.order
            $orderDate = $this->getOrderDate($orderId);
            if ($orderDate === null) {
                $this->postNote($model, $id, 'Khong lay duoc ngay don hang (#' . $orderId . '). Bo qua.');
                $errors++;
                continue;
            }

            // 4. Tinh khoang cach ngay
            $diffDays = $this->daysBetween($orderDate, $ngayYeuCau);
            $coVanDon = $maVanDon !== '';

            if ($diffDays <= 7 && $coVanDon) {
                // DU DIEN KIEN: cap nhat trang thai
                $vals = [
                    'x_studio_u_ieu_kien_7_ngay' => true,
                    'x_studio_trang_thai_xu_ly' => 'Đã cấp mã',
                ];
                if ($daCoMa === '') {
                    $vals['x_studio_ma_store_credit'] = $this->generateStoreCreditCode();
                }

                $res = $this->client->call($model, 'write', [
                    'ids' => [$id],
                    'vals' => $vals,
                ]);

                if (empty($res['ok'])) {
                    $this->postNote($model, $id, 'Loi cap nhat Odoo: ' . (string) ($res['reason'] ?? 'unknown'));
                    $errors++;
                    continue;
                }

                $note = 'KLEER B7 – Da duyet tu dong (7 ngay). Don hang #' . $orderId . ' (' . $maDonHang . '), khoang cach ' . $diffDays . ' ngay, van don: ' . $maVanDon . '.';
                if ($daCoMa === '') {
                    $note .= ' Ma Store Credit: ' . $vals['x_studio_ma_store_credit'];
                }
                $this->postNote($model, $id, $note);
                $approved++;
            } else {
                // QUA 7 NGAY HOAC CHUA CO VAN DON: khong cap ma
                $vals = [
                    'x_studio_u_ieu_kien_7_ngay' => false,
                    'x_studio_trang_thai_xu_ly' => 'Từ chối',
                ];
                $res = $this->client->call($model, 'write', [
                    'ids' => [$id],
                    'vals' => $vals,
                ]);

                if (empty($res['ok'])) {
                    $this->postNote($model, $id, 'Loi cap nhat Odoo: ' . (string) ($res['reason'] ?? 'unknown'));
                    $errors++;
                    continue;
                }

                $lyDo = $diffDays > 7 ? 'Qua han 7 ngay (' . $diffDays . ' ngay)' : 'Chua co ma van don tra hang';
                $this->postNote($model, $id, 'KLEER B7 – Tu choi cap ma Store Credit. Ly do: ' . $lyDo . '. Don hang #' . $orderId . ' (' . $maDonHang . ').');
                $rejected++;
            }

            $processed++;
        }

        echo sprintf(
            "[KLEER-AUTO-APPROVE] Hoan tat. Xu ly: %d, Da cap ma: %d, Tu choi: %d, Loi: %d.\n",
            $processed, $approved, $rejected, $errors
        );
    }

    /**
     * Lay danh sach ban ghi x_yeu_cau_oi_tra_store chua xu ly.
     *
     * @return list<array<string, mixed>>
     */
    private function fetchPendingRecords(string $model): array
    {
        $domain = [
            '|',
            ['x_studio_trang_thai_xu_ly', '!=', 'Đã cấp mã'],
            ['x_studio_trang_thai_xu_ly', '=', false],
        ];

        $res = $this->client->call($model, 'search_read', [
            'domain' => $domain,
            'fields' => [
                'id',
                'x_studio_ma_on_hang_goc',
                'x_studio_ma_van_on_tra_hang',
                'x_studio_u_ieu_kien_7_ngay',
                'x_studio_ma_store_credit',
                'create_date',
            ],
            'limit' => 100,
        ]);

        if (empty($res['ok']) || !is_array($res['data'] ?? null)) {
            return [];
        }

        return $res['data'];
    }

    /**
     * Tim sale.order theo client_order_ref (WC-<order_id>) hoac name.
     *
     * @return int|null
     */
    private function findSaleOrderByReference(string $reference): ?int
    {
        if ($reference === '') {
            return null;
        }

        $refs = [$reference];
        $wcRef = 'WC-' . $reference;
        if ($wcRef !== $reference) {
            $refs[] = $wcRef;
        }

        $domain = ['|', ['client_order_ref', '=', $refs[0]], ['name', '=', $refs[0]]];
        if (count($refs) > 1) {
            $domain = ['|', '|', ['client_order_ref', '=', $refs[0]], ['client_order_ref', '=', $refs[1]], ['name', '=', $refs[0]]];
        }

        $res = $this->client->call('sale.order', 'search_read', [
            'domain' => $domain,
            'fields' => ['id', 'client_order_ref', 'name', 'date_order'],
            'limit' => 1,
        ]);

        if (!empty($res['ok']) && !empty($res['data'][0]['id'])) {
            return (int) $res['data'][0]['id'];
        }

        return null;
    }

    /**
     * Lay date_order cua sale.order.
     *
     * @return string|null
     */
    private function getOrderDate(int $orderId): ?string
    {
        $res = $this->client->call('sale.order', 'read', [
            'ids' => [$orderId],
            'fields' => ['date_order'],
        ]);

        if (!empty($res['ok']) && is_array($res['data'][0] ?? null)) {
            $date = (string) ($res['data'][0]['date_order'] ?? '');
            if ($date !== '') {
                return $date;
            }
        }

        return null;
    }

    /**
     * Tinh khoang cach ngay giua hai chuoi ngay (lay phan date).
     */
    private function daysBetween(string $date1, string $date2): int
    {
        $d1 = new \DateTime(substr($date1, 0, 10));
        $d2 = new \DateTime(substr($date2, 0, 10));
        return (int) abs($d2->getTimestamp() - $d1->getTimestamp()) / 86400;
    }

    /**
     * Sinh ma Store Credit duy nhất: KLR-SC-<4 ky tu/so>.
     */
    private function generateStoreCreditCode(): string
    {
        try {
            $suffix = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        } catch (\Throwable $e) {
            $suffix = strtoupper(substr(md5(uniqid('kleer-sc-', true)), 0, 4));
        }
        return 'KLR-SC-' . $suffix;
    }

    /**
     * Ghi note chatter len ban ghi x_yeu_cau_oi_tra_store qua mail.message/create.
     */
    private function postNote(string $model, int $recordId, string $body): void
    {
        $this->client->call('mail.message', 'create', [
            'vals_list' => [
                [
                    'model' => $model,
                    'res_id' => $recordId,
                    'body' => $body,
                    'message_type' => 'comment',
                    'subtype_xmlid' => 'mail.mt_comment',
                ],
            ],
        ]);
    }
}

$auto = new KleerAutoApproveStoreCredit();
$auto->run();
