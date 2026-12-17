<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Đẩy Lead từ form tư vấn KLEER (/contact/) và Skin Quiz sang Odoo CRM (A8a + A7e).
 *
 * Ưu tiên gọi rule On webhook (/web/hook/...) để thỏa đồng thời A7e và A8a;
 * fallback sang JSON-2 crm.lead/create nếu chỉ cấu hình API key.
 */
final class OdooLeadWebhookService
{
    private const DEFAULT_TEAM_ID = 1;
    private const SOURCE_NAME = 'Website WordPress';
    private const SOURCE_QUIZ = 'Skin Quiz';

    private OdooClient $client;
    private string $webhookUrl;
    private int $teamId;

    /** @var array<string, int|null> */
    private array $sourceIdCache = [];

    public function __construct(
        ?OdooClient $client = null,
        ?string $webhookUrl = null,
        ?int $teamId = null
    ) {
        $this->client = $client ?? new OdooClient();
        $this->webhookUrl = trim($webhookUrl ?? OdooClient::readConfigValue('KLEER_ODOO_LEAD_WEBHOOK_URL') ?? '');

        $resolvedTeamId = $teamId;
        if ($resolvedTeamId === null) {
            $rawTeam = OdooClient::readConfigValue('KLEER_ODOO_TEAM_ID');
            $resolvedTeamId = ($rawTeam !== null && is_numeric($rawTeam)) ? (int) $rawTeam : self::DEFAULT_TEAM_ID;
        }
        $this->teamId = max(1, $resolvedTeamId);
    }

    public function isConfigured(): bool
    {
        return $this->webhookUrl !== '' || $this->client->isConfigured();
    }

    /**
     * Gửi Lead từ form liên hệ sang Odoo CRM.
     *
     * @param array<string, string> $fields
     * @return array<string, mixed>
     */
    public function sendContactLead(array $fields): array
    {
        if (!$this->isConfigured()) {
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $name = trim((string) ($fields['name'] ?? ''));
        $email = OdooClient::normalizeEmail((string) ($fields['email'] ?? ''));
        $phone = LeadWebhookService::normalizePhone((string) ($fields['phone'] ?? ''));
        $skin = trim((string) ($fields['skin'] ?? ''));
        $message = trim((string) ($fields['message'] ?? ''));

        if ($name === '' || ($email === '' && $phone === '')) {
            return ['sent' => false, 'reason' => 'incomplete_lead'];
        }

        $description = $this->buildDescription($skin, $message);
        $leadTitle = 'Tư vấn da: ' . $name;

        return $this->dispatchLead(
            $leadTitle,
            $name,
            $email,
            $phone,
            $description,
            self::SOURCE_NAME
        );
    }

    /**
     * Gửi Lead từ kết quả Skin Quiz sang Odoo CRM.
     *
     * @param array<string, mixed> $lead
     * @param array<string, mixed> $quizResult
     * @return array<string, mixed>
     */
    public function sendQuizLead(array $lead, array $quizResult): array
    {
        if (!$this->isConfigured()) {
            return ['sent' => false, 'reason' => 'not_configured'];
        }

        $name = trim((string) ($lead['full_name'] ?? $lead['fullName'] ?? ''));
        $phone = LeadWebhookService::normalizePhone((string) ($lead['phone'] ?? ''));
        $email = OdooClient::normalizeEmail((string) ($lead['email'] ?? ''));

        if ($name === '' && $phone === '' && $email === '') {
            return ['sent' => false, 'reason' => 'incomplete_lead'];
        }

        $identity = $name !== '' ? $name : ($phone !== '' ? $phone : $email);
        $leadTitle = 'Skin Quiz: ' . $identity;
        $description = $this->buildQuizDescription($name, $phone, $email, $quizResult);

        return $this->dispatchLead(
            $leadTitle,
            $name,
            $email,
            $phone,
            $description,
            self::SOURCE_QUIZ
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function dispatchLead(
        string $leadTitle,
        string $name,
        string $email,
        string $phone,
        string $description,
        string $sourceName
    ): array {
        $sourceId = $this->ensureSourceId($sourceName);

        if ($this->webhookUrl !== '') {
            $payload = [
                'name' => $leadTitle,
                'contact_name' => $name,
                'email_from' => $email,
                'phone' => $phone,
                'description' => $description,
                'team_id' => $this->teamId,
            ];
            if ($sourceId !== null) {
                $payload['source_id'] = $sourceId;
            }

            $res = $this->client->postWebhook($this->webhookUrl, $payload);

            if (!empty($res['ok'])) {
                return ['sent' => true, 'channel' => 'webhook', 'status' => $res['status'] ?? 200];
            }

            if (!$this->client->isConfigured()) {
                return ['sent' => false, 'reason' => $res['reason'] ?? 'webhook_failed'];
            }
        }

        return $this->createLeadViaJson2($leadTitle, $name, $email, $phone, $description, $sourceName, $sourceId);
    }

    /**
     * @return array<string, mixed>
     */
    private function createLeadViaJson2(
        string $leadTitle,
        string $name,
        string $email,
        string $phone,
        string $description,
        string $sourceName,
        ?int $sourceId = null
    ): array {
        $vals = [
            'name' => $leadTitle,
            'contact_name' => $name,
            'email_from' => $email,
            'phone' => $phone,
            'description' => $description,
            'team_id' => $this->teamId,
            'type' => 'lead',
        ];

        $sourceId = $sourceId ?? $this->ensureSourceId($sourceName);
        if ($sourceId !== null) {
            $vals['source_id'] = $sourceId;
        }

        if ($email !== '') {
            $partnerId = $this->client->findPartnerByEmail($email);
            if ($partnerId !== null) {
                $vals['partner_id'] = $partnerId;
            }
        }

        $res = $this->client->call('crm.lead', 'create', ['vals_list' => [$vals]]);
        if (empty($res['ok'])) {
            return ['sent' => false, 'reason' => $res['reason'] ?? 'json2_failed'];
        }

        return [
            'sent' => true,
            'channel' => 'json2',
            'leadId' => OdooClient::extractCreatedId($res['data'] ?? null),
        ];
    }

    private function ensureSourceId(string $sourceName): ?int
    {
        if (!$this->client->isConfigured() || trim($sourceName) === '') {
            return null;
        }

        if (array_key_exists($sourceName, $this->sourceIdCache)) {
            return $this->sourceIdCache[$sourceName];
        }

        $res = $this->client->call('utm.source', 'search_read', [
            'domain' => [['name', '=', $sourceName]],
            'fields' => ['id'],
            'limit' => 1,
        ]);

        if (!empty($res['ok']) && !empty($res['data'][0]['id'])) {
            $this->sourceIdCache[$sourceName] = (int) $res['data'][0]['id'];
            return $this->sourceIdCache[$sourceName];
        }

        $created = $this->client->call('utm.source', 'create', [
            'vals_list' => [['name' => $sourceName]],
        ]);
        if (!empty($created['ok'])) {
            $createdId = OdooClient::extractCreatedId($created['data'] ?? null);
            if ($createdId !== null) {
                $this->sourceIdCache[$sourceName] = $createdId;
                return $createdId;
            }
        }

        $this->sourceIdCache[$sourceName] = null;
        return null;
    }

    private function buildDescription(string $skin, string $message): string
    {
        $lines = [];
        if ($skin !== '') {
            $lines[] = 'Loại da hiện tại: ' . $skin;
        }
        if ($message !== '') {
            $lines[] = 'Nhu cầu tư vấn: ' . $message;
        }

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $quizResult
     */
    private function buildQuizDescription(string $name, string $phone, string $email, array $quizResult): string
    {
        $data = is_array($quizResult['data'] ?? null) ? $quizResult['data'] : [];
        $profile = is_array($data['skin_profile'] ?? null) ? $data['skin_profile'] : [];

        $lines = [];
        if ($name !== '') {
            $lines[] = 'Họ tên: ' . $name;
        }
        if ($phone !== '') {
            $lines[] = 'Số điện thoại: ' . $phone;
        }
        if ($email !== '') {
            $lines[] = 'Email: ' . $email;
        }

        $profileLabel = trim((string) ($profile['label'] ?? ''));
        $profileCode = trim((string) ($profile['code'] ?? ''));
        $primaryType = trim((string) ($profile['primary_type'] ?? ''));
        $skinText = $profileLabel !== '' ? $profileLabel : ($profileCode !== '' ? $profileCode : $primaryType);
        if ($skinText !== '') {
            $suffix = ($profileCode !== '' && $profileCode !== $skinText) ? ' (' . $profileCode . ')' : '';
            $lines[] = 'Loại da: ' . $skinText . $suffix;
        }

        $primaryConcern = trim((string) ($profile['primary_concern'] ?? ''));
        if ($primaryConcern !== '') {
            $lines[] = 'Vấn đề da chính: ' . $this->concernLabel($primaryConcern);
        }

        $concerns = is_array($profile['concerns'] ?? null) ? $profile['concerns'] : [];
        $concernLabels = [];
        foreach ($concerns as $concern) {
            $label = trim((string) $concern);
            if ($label !== '') {
                $concernLabels[] = $label;
            }
        }
        if ($concernLabels !== []) {
            $lines[] = 'Vấn đề da ghi nhận: ' . implode(', ', array_values(array_unique($concernLabels)));
        }

        if (array_key_exists('is_sensitive', $profile)) {
            $lines[] = 'Da nhạy cảm: ' . (!empty($profile['is_sensitive']) ? 'Có' : 'Không');
        }

        $products = is_array($data['recommended_products'] ?? null) ? $data['recommended_products'] : [];
        $selectedSteps = is_array($data['routine_steps_selected'] ?? null) ? $data['routine_steps_selected'] : [];
        $stepCount = $selectedSteps !== [] ? count($selectedSteps) : count($products);
        $requested = isset($data['routine_steps_requested']) ? (int) $data['routine_steps_requested'] : 0;
        $stepsLine = 'Số bước routine: ' . $stepCount;
        if ($requested > 0) {
            $stepsLine .= ' (yêu cầu ' . $requested . ')';
        }
        $lines[] = $stepsLine;

        if ($products !== []) {
            $lines[] = 'Sản phẩm / routine gợi ý:';
            $index = 1;
            foreach ($products as $product) {
                if (!is_array($product)) {
                    continue;
                }
                $productName = trim((string) ($product['name'] ?? ''));
                if ($productName === '') {
                    continue;
                }
                $step = trim((string) ($product['routine_step'] ?? ''));
                $stepLabel = $step !== '' ? $this->stepLabel($step) : 'Bước';
                $price = isset($product['price']) ? (int) $product['price'] : 0;
                $priceText = $price > 0 ? ' - ' . number_format($price, 0, ',', '.') . 'đ' : '';
                $lines[] = $index . '. ' . $stepLabel . ': ' . $productName . $priceText;
                $index++;
            }
        } else {
            $lines[] = 'Sản phẩm / routine gợi ý: (không có)';
        }

        $version = trim((string) ($data['version'] ?? ''));
        if ($version !== '') {
            $lines[] = 'Phiên bản quiz: ' . $version;
        }

        return implode("\n", $lines);
    }

    private function concernLabel(string $key): string
    {
        $labels = [
            'acne' => 'Mụn',
            'dark_spots' => 'Thâm nám / sạm',
            'hydration' => 'Thiếu ẩm',
            'aging' => 'Lão hóa',
            'pores' => 'Lỗ chân lông to',
            'none' => 'Không có',
        ];

        return $labels[$key] ?? $key;
    }

    private function stepLabel(string $step): string
    {
        $labels = [
            'makeup_remover' => 'Tẩy trang',
            'cleanser' => 'Sữa rửa mặt',
            'toner' => 'Toner',
            'serum' => 'Serum',
            'treatment' => 'Treatment',
            'moisturizer' => 'Dưỡng ẩm',
            'sunscreen' => 'Chống nắng',
        ];

        return $labels[$step] ?? $step;
    }
}
