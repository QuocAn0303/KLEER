<?php
declare(strict_types=1);
namespace Kleer\Services;
defined('ABSPATH') || exit;

final class ContactService
{
    private LeadWebhookService $leadWebhookService;
    private OdooLeadWebhookService $odooLeadWebhookService;

    public function __construct(
        ?LeadWebhookService $leadWebhookService = null,
        ?OdooLeadWebhookService $odooLeadWebhookService = null
    ) {
        $this->leadWebhookService = $leadWebhookService ?? new LeadWebhookService();
        $this->odooLeadWebhookService = $odooLeadWebhookService ?? new OdooLeadWebhookService();
    }

    public function register(): void
    {
        add_action('admin_post_kleer_contact', [$this, 'handle']);
        add_action('admin_post_nopriv_kleer_contact', [$this, 'handle']);
    }

    public function handle(): void
    {
        check_admin_referer('kleer_contact');
        $notice = $this->submit($_POST, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        wp_safe_redirect(add_query_arg('kleer_notice', $notice, home_url('/contact/')));
        exit;
    }

    /**
     * Xử lý dữ liệu form liên hệ, gửi email quản trị và đồng bộ Lead sang Aduu CRM.
     *
     * @param array<string, mixed> $input
     */
    public function submit(array $input, string $remoteAddr = ''): string
    {
        $fields = [];
        foreach (['name', 'phone', 'email', 'skin', 'message'] as $key) {
            $raw = $input[$key] ?? '';
            if (!is_string($raw)) {
                $fields[$key] = '';
                continue;
            }
            $unslashed = function_exists('wp_unslash') ? wp_unslash($raw) : $raw;
            if ($key === 'email') {
                $fields[$key] = function_exists('sanitize_email')
                    ? sanitize_email($unslashed)
                    : filter_var(trim($unslashed), FILTER_SANITIZE_EMAIL);
            } else {
                $fields[$key] = function_exists('sanitize_textarea_field')
                    ? sanitize_textarea_field($unslashed)
                    : trim(strip_tags($unslashed));
            }
        }

        $normalizedPhone = LeadWebhookService::normalizePhone($fields['phone']);
        $fields['phone'] = $normalizedPhone;

        $emailValid = $fields['email'] === ''
            || (function_exists('is_email') ? (bool) is_email($fields['email']) : filter_var($fields['email'], FILTER_VALIDATE_EMAIL) !== false);

        $rateKey = 'kleer_contact_rate_' . hash('sha256', $remoteAddr);
        $rateLimited = function_exists('get_transient') && get_transient($rateKey);

        if (
            $fields['name'] === ''
            || $normalizedPhone === ''
            || !$emailValid
            || $fields['message'] === ''
            || strlen($fields['message']) > 10000
            || $rateLimited
        ) {
            return 'contact_error';
        }

        if (function_exists('set_transient')) {
            set_transient($rateKey, 1, defined('MINUTE_IN_SECONDS') ? MINUTE_IN_SECONDS : 60);
        }

        $mailSent = false;
        if (function_exists('wp_mail') && function_exists('get_option')) {
            $contactLine = $fields['email'] !== ''
                ? $normalizedPhone . ' / ' . $fields['email']
                : $normalizedPhone;
            $mailBody = implode("\n\n", array_map(
                static fn (string $label, string $value): string => $label . ': ' . $value,
                ['Họ tên', 'Liên hệ', 'Loại da', 'Nội dung'],
                [$fields['name'], $contactLine, $fields['skin'], $fields['message']]
            ));
            $mailSent = (bool) wp_mail(get_option('admin_email'), 'KLEER · Yêu cầu tư vấn làn da', $mailBody);
        }

        $leadResult = $this->leadWebhookService->sendContactLead($fields);
        $odooResult = $this->odooLeadWebhookService->sendContactLead($fields);

        return ($mailSent || !empty($leadResult['sent']) || !empty($odooResult['sent']))
            ? 'contact_sent'
            : 'contact_error';
    }
}
