<?php

declare(strict_types=1);

/**
 * Isolated CLI Unit Tests for 3-Step InstantRefundService (L07) & Order_Email::send_store_credit_email().
 *
 * Covers TC-IR-01 through TC-IR-07 from docs/flows/L05-order-processing/IMPL_INSTANT_REFUND_SERVICE.md.
 * Run: php wp-content/plugins/kleer-plugin/tests/run_instant_refund_tests.php
 */

define('ABSPATH', __DIR__ . '/../../../../');
define('DAY_IN_SECONDS', 86400);
define('KLEER_MAILER_DIR', __DIR__ . '/../../kleer-mailer/');

$locks = [];
$coupons = [];
$firedActions = [];
$sentMails = [];
$orders = [];
$currentUserId = 10;
$isAdmin = false;
$validNonces = ['valid_req_nonce' => 'kleer_return_request', 'valid_trk_nonce' => 'kleer_return_tracking'];

function add_option(string $key, mixed $value, string $deprecated = '', bool $autoload = true): bool {
    global $locks;
    if (isset($locks[$key])) return false;
    $locks[$key] = $value;
    return true;
}
function delete_option(string $key): bool { global $locks; unset($locks[$key]); return true; }
function wc_get_order(int $id): mixed { global $orders; return $orders[$id] ?? false; }
function get_current_user_id(): int { global $currentUserId; return $currentUserId; }
function current_user_can(string $cap): bool { global $isAdmin; return $isAdmin; }
function wp_verify_nonce(string $nonce, string $action): bool {
    global $validNonces;
    return isset($validNonces[$nonce]) && $validNonces[$nonce] === $action;
}
function sanitize_textarea_field(string $str): string { return trim(strip_tags($str)); }
function wp_salt(string $scheme = 'auth'): string { return 'kleer-test-salt-2026'; }
function wc_get_coupon_id_by_code(string $code): int {
    global $coupons;
    foreach ($coupons as $id => $c) {
        if ($c->code === $code) return $id;
    }
    return 0;
}
function do_action(string $hook, mixed ...$args): void {
    global $firedActions;
    $firedActions[] = ['hook' => $hook, 'args' => $args];
}
function is_email(mixed $email): bool { return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false; }
function get_bloginfo(string $show = ''): string { return 'KLEER Skincare'; }
function wp_specialchars_decode(string $text, int $flags = ENT_NOQUOTES): string { return htmlspecialchars_decode($text, $flags); }
function wc_get_page_permalink(string $page): string { return 'https://kleer.test/shop/'; }
function home_url(string $path = '/'): string { return 'https://kleer.test' . $path; }
function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function esc_url(string $url): string { return $url; }
function wp_mail(string $to, string $subject, string $message, array $headers = []): bool {
    global $sentMails;
    $sentMails[] = ['to' => $to, 'subject' => $subject, 'message' => $message, 'headers' => $headers];
    return true;
}

class WC_Order {
    public int $id;
    public int $customerId = 10;
    public string $orderKey = 'wc_order_secret_key';
    public string $status = 'completed';
    public int $completedTs;
    public float $total = 850000.0;
    public float $refunded = 0.0;
    public string $email = 'khachhang@kleer.test';
    /** @var array<string, mixed> */
    public array $meta = [];
    /** @var list<string> */
    public array $notes = [];

    public function __construct(int $id = 101) {
        $this->id = $id;
        $this->completedTs = time() - (2 * DAY_IN_SECONDS);
    }
    public function get_id(): int { return $this->id; }
    public function get_order_number(): string { return (string) $this->id; }
    public function get_customer_id(): int { return $this->customerId; }
    public function get_order_key(): string { return $this->orderKey; }
    public function get_status(): string { return $this->status; }
    public function has_status(string $s): bool { return $this->status === $s; }
    public function get_total(): float { return $this->total; }
    public function get_total_refunded(): float { return $this->refunded; }
    public function get_billing_email(): string { return $this->email; }
    public function get_date_completed(): DateTimeImmutable { return (new DateTimeImmutable())->setTimestamp($this->completedTs); }
    public function get_date_created(): DateTimeImmutable { return (new DateTimeImmutable())->setTimestamp($this->completedTs - 3600); }
    public function get_meta(string $key): mixed { return $this->meta[$key] ?? ''; }
    public function update_meta_data(string $key, mixed $val): void { $this->meta[$key] = $val; }
    public function update_status(string $newStatus, string $note = ''): void {
        $this->status = str_starts_with($newStatus, 'wc-') ? substr($newStatus, 3) : $newStatus;
        if ($note !== '') $this->notes[] = $note;
    }
    public function add_order_note(string $note): void { $this->notes[] = $note; }
    public function save(): int { return $this->id; }
}

class WC_Coupon {
    public int $id = 0;
    public string $code = '';
    /** @var array<string, mixed> */
    public array $props = [];
    /** @var array<string, mixed> */
    public array $meta = [];

    public function set_code(string $code): void { $this->code = $code; }
    public function get_code(): string { return $this->code; }
    public function set_discount_type(string $type): void { $this->props['discount_type'] = $type; }
    public function set_amount(float $amount): void { $this->props['amount'] = $amount; }
    public function set_usage_limit(int $limit): void { $this->props['usage_limit'] = $limit; }
    public function set_usage_limit_per_user(int $limit): void { $this->props['usage_limit_per_user'] = $limit; }
    public function set_individual_use(bool $v): void { $this->props['individual_use'] = $v; }
    public function set_email_restrictions(array $emails): void { $this->props['email_restrictions'] = $emails; }
    public function set_description(string $desc): void { $this->props['description'] = $desc; }
    public function update_meta_data(string $k, mixed $v): void { $this->meta[$k] = $v; }
    public function save(): int {
        global $coupons;
        $this->id = count($coupons) + 1;
        $coupons[$this->id] = clone $this;
        return $this->id;
    }
}

require_once __DIR__ . '/../src/Services/InstantRefundService.php';
require_once __DIR__ . '/../../kleer-mailer/includes/class-order-email.php';

$service = new \Kleer\Services\InstantRefundService();
$mailer = new \Kleer_Mailer\Order_Email();

$passed = 0;
$failed = 0;
function assert_ir(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

echo "=== KLEER 3-Step InstantRefundService & Mailer Unit Tests ===\n";

// TC-IR-01: Step 1 Happy Path
$o1 = new WC_Order(101);
$orders[101] = $o1;
$res1 = $service->handleCustomerReturnRequest(101, 'damaged_shipping', 'Chai serum bị rò rỉ nắp', null, 'valid_req_nonce');
assert_ir(
    $res1['ok'] === true
    && $o1->get_status() === 'return-requested'
    && $o1->get_meta('_kleer_return_reason') === 'damaged_shipping'
    && $o1->get_meta('_kleer_return_description') === 'Chai serum bị rò rỉ nắp'
    && $o1->get_meta('_kleer_return_requested_at') !== '',
    'TC-IR-01: Step 1 happy path transitions completed -> return-requested & stores HPOS meta'
);

// TC-IR-02: EF-01 Expired > 7 days
$o2 = new WC_Order(102);
$o2->completedTs = time() - (8 * DAY_IN_SECONDS);
$orders[102] = $o2;
$res2 = $service->handleCustomerReturnRequest(102, 'wrong_item', 'Sai dung tích', null, 'valid_req_nonce');
assert_ir(
    $service->isEligibleForReturn($o2) === false
    && $res2['ok'] === false
    && $res2['code'] === 'expired_window'
    && $o2->get_status() === 'completed',
    'TC-IR-02 (EF-01): Rejects order completed > 7 days ago and keeps completed status'
);

// TC-IR-03: Status & Ownership Guards
$o3 = new WC_Order(103);
$o3->status = 'processing';
$orders[103] = $o3;
$res3a = $service->handleCustomerReturnRequest(103, 'wrong_item', '', null, 'valid_req_nonce');
$o3b = new WC_Order(104);
$o3b->customerId = 999; // another user
$orders[104] = $o3b;
$res3b = $service->handleCustomerReturnRequest(104, 'wrong_item', '', 'wrong_key', 'valid_req_nonce');
$res3c = $service->handleCustomerReturnRequest(104, 'wrong_item', '', 'wc_order_secret_key', 'valid_req_nonce');
assert_ir(
    $res3a['ok'] === false && $res3a['code'] === 'invalid_status'
    && $res3b['ok'] === false && $res3b['code'] === 'forbidden'
    && $res3c['ok'] === true && $o3b->get_status() === 'return-requested',
    'TC-IR-03: Enforces status guard (processing rejected) and ownership/order_key verification'
);

// Step 2 Admin Decision (Approve + Reject)
$isAdmin = true;
$resApprove = $service->handleAdminDecision(101, 'approve', 'Hợp lệ, mời khách gửi hàng');
$resReject = $service->handleAdminDecision(104, 'reject', 'Không đủ bằng chứng');
$isAdmin = false;
assert_ir(
    $resApprove['ok'] === true && $o1->get_status() === 'return-approved'
    && $resReject['ok'] === true && $o3b->get_status() === 'completed',
    'Step 2 Admin: Approve -> return-approved, Reject -> completed'
);

// TC-IR-04: EF-02 Invalid Tracking Code
$res4a = $service->handleReturnTrackingSubmitted(101, 'SPX', '123', null, 'valid_trk_nonce');
$res4b = $service->handleReturnTrackingSubmitted(101, 'SPX', 'BAD CODE!', null, 'valid_trk_nonce');
assert_ir(
    $res4a['ok'] === false && $res4a['code'] === 'invalid_tracking'
    && $res4b['ok'] === false && $res4b['code'] === 'invalid_tracking'
    && $o1->get_status() === 'return-approved'
    && count($coupons) === 0,
    'TC-IR-04 (EF-02): Rejects tracking code < 6 chars or invalid characters without issuing coupon'
);

// TC-IR-05: Step 3 Happy Path -> refunded + 100% WC_Coupon + action hook
$res5 = $service->handleReturnTrackingSubmitted(101, 'SPX', 'SPXVN20261111', null, 'valid_trk_nonce');
$issuedCode = $res5['coupon_code'] ?? '';
$c1 = $coupons[1] ?? null;
assert_ir(
    $res5['ok'] === true
    && $o1->get_status() === 'refunded'
    && str_starts_with($issuedCode, 'KLR-CREDIT-101-')
    && $c1 instanceof WC_Coupon
    && $c1->props['discount_type'] === 'fixed_cart'
    && $c1->props['amount'] === 850000.0
    && $c1->props['usage_limit'] === 1
    && $c1->props['email_restrictions'] === ['khachhang@kleer.test']
    && count($firedActions) === 1
    && $firedActions[0]['hook'] === 'kleer_instant_refund_issued'
    && $firedActions[0]['args'][1] === $issuedCode,
    'TC-IR-05: Step 3 transitions to refunded, issues 100% single-use restricted coupon & fires hook'
);

// TC-IR-06: Coupon Issuance Idempotency
$secondCode = $service->issueStoreCreditCoupon($o1);
assert_ir(
    $secondCode === $issuedCode && count($coupons) === 1,
    'TC-IR-06: issueStoreCreditCoupon() is idempotent and returns existing code'
);

// TC-IR-07: kleer-mailer Store Credit Email & Idempotency
$mail1 = $mailer->send_store_credit_email(101, $issuedCode, $o1);
$mail2 = $mailer->send_store_credit_email(101, $issuedCode, $o1);
assert_ir(
    $mail1 === true
    && $mail2 === false
    && count($sentMails) === 1
    && str_contains($sentMails[0]['message'], $issuedCode)
    && str_contains($sentMails[0]['message'], 'SPXVN20261111')
    && $o1->get_meta('_kleer_store_credit_email_sent') !== '',
    'TC-IR-07: Order_Email::send_store_credit_email() sends HTML email once with idempotency meta'
);

echo sprintf("\nResult: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
