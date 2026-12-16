<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * Đẩy Lead từ form tư vấn KLEER (/contact/) sang Odoo CRM (A8a + A7e).
 *
 * Ưu tiên gọi rule On webhook (/web/hook/...) để thỏa đồng thời A7e và A8a;
 * fallback sang JSON-2 crm.lead/create nếu chỉ cấu hình API key.
 */
final class OdooLeadWebhookService
{
    private const DEFAULT_TEAM_ID = 1;
    private const SOURCE_NAME = 'Website WordPress';

    private OdooClient $client;
    private string $webhookUrl;
    private int $teamId;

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

        if ($this->webhookUrl !== '') {
            $res = $this->client->postWebhook($this->webhookUrl, [
                'name' => $leadTitle,
                'contact_name' => $name,
                'email_from' => $email,
                'phone' => $phone,
                'description' => $description,
                'team_id' => $this->teamId,
            ]);

            if (!empty($res['ok'])) {
                return ['sent' => true, 'channel' => 'webhook', 'status' => $res['status'] ?? 200];
            }

            if (!$this->client->isConfigured()) {
                return ['sent' => false, 'reason' => $res['reason'] ?? 'webhook_failed'];
            }
        }

        return $this->createLeadViaJson2($leadTitle, $name, $email, $phone, $description);
    }

    /**
     * @return array<string, mixed>
     */
    private function createLeadViaJson2(
        string $leadTitle,
        string $name,
        string $email,
        string $phone,
        string $description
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

        $sourceId = $this->findSourceId(self::SOURCE_NAME);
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

    private function findSourceId(string $sourceName): ?int
    {
        $res = $this->client->call('utm.source', 'search_read', [
            'domain' => [['name', '=', $sourceName]],
            'fields' => ['id'],
            'limit' => 1,
        ]);

        if (empty($res['ok']) || empty($res['data'][0]['id'])) {
            return null;
        }

        return (int) $res['data'][0]['id'];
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
}
