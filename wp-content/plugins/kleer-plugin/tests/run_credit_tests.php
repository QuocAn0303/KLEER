<?php
declare(strict_types=1);
// Isolated domain checks: php wp-content/plugins/kleer-plugin/tests/run_credit_tests.php
define('ABSPATH', __DIR__);
define('DAY_IN_SECONDS', 86400);
$locks = []; $coupons = []; $mail_count = 0; $mail_success = true;
function add_option($key, $value, ...$args) { global $locks; if (isset($locks[$key])) return false; $locks[$key] = $value; return true; }
function delete_option($key) { global $locks; unset($locks[$key]); }
function wc_get_order($id) { global $order; return $id === 42 ? $order : false; }
function get_woocommerce_currency() { return 'VND'; }
function wp_salt($scheme) { return 'test-only-secret'; }
function wc_get_coupon_id_by_code($code) { global $coupons; foreach ($coupons as $id => $coupon) if ($coupon->code === $code) return $id; return 0; }
function wp_mail(...$args) { global $mail_count, $mail_success; $mail_count++; return $mail_success; }
function wc_get_page_permalink($page) { return 'https://example.test/shop/'; }
class WC_Order {
    public array $meta = [];
    public string $status = 'completed';
    public int $completed;
    public float $refunded = 0;
    public string $currency = 'VND';
    public function __construct() { $this->completed = time() - DAY_IN_SECONDS; $this->meta['_kleer_return_request'] = ['token' => 'test-request', 'status' => 'approved', 'requested_at' => time(), 'amount' => '500000', 'currency' => 'VND', 'tracking' => 'TRACK42', 'reason' => 'Kiểm thử đổi trả']; }
    public function get_billing_email() { return 'buyer@example.test'; }
    public function get_date_completed() { return (new DateTimeImmutable())->setTimestamp($this->completed); }
    public function has_status($status) { return $status === $this->status; }
    public function get_total() { return '500000'; }
    public function get_total_refunded() { return $this->refunded; }
    public function get_currency() { return $this->currency; }
    public function get_meta($key) { return $this->meta[$key] ?? ''; }
    public function update_meta_data($key, $value) { $this->meta[$key] = $value; }
    public function save() {}
    public function add_order_note($text) {}
}
class WC_Coupon {
    public string $code = '';
    public array $settings = [];
    public int $id = 0;
    public function __construct($id = '') { global $coupons; if ($id) { $this->id = $id; $this->code = $coupons[$id]->code; $this->settings = $coupons[$id]->settings; } }
    public function __call($method, $args) { $this->settings[$method] = $args[0]; }
    public function set_code($code) { $this->code = $code; }
    public function get_code() { return $this->code; }
    public function save() { global $coupons; $this->id = count($coupons) + 1; $coupons[$this->id] = clone $this; return $this->id; }
}
require __DIR__ . '/../src/Services/InstantRefundService.php';
require __DIR__ . '/../src/Services/ReturnRequestService.php';
$service = new \Kleer\Services\InstantRefundService();
$failed = 0; $checks = 0;
function check(bool $ok, string $label): void { global $failed, $checks; $checks++; if (!$ok) $failed++; echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL; }
$order = new WC_Order();
unset($order->meta['_kleer_return_request']);
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject issuance without approved request');
$order = new WC_Order(); $order->meta['_kleer_return_request']['status'] = 'pending';
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject pending return issuance');
$order = new WC_Order(); $order->meta['_kleer_return_request']['status'] = 'rejected';
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject rejected return issuance');
$order = new WC_Order(); $order->meta['_kleer_return_request']['amount'] = '100000';
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject order amount changed after request');
$order = new WC_Order();
check(!$service->issue(42, 'other@example.test', 'TRACK42'), 'Reject incorrect email');
check(!$service->issue(99, 'buyer@example.test', 'TRACK42'), 'Reject missing order');
$order->completed = time() - 8 * DAY_IN_SECONDS;
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject outside seven days');
$order->completed = time() + DAY_IN_SECONDS;
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject future completion timestamp');
$order = new WC_Order(); $order->status = 'processing';
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject incomplete order');
$order = new WC_Order(); $order->refunded = 100;
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject already refunded order');
$order = new WC_Order(); $order->currency = 'USD';
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject incompatible coupon currency');
$order = new WC_Order();
$locks['kleer_credit_lock_42'] = 1;
check(!$service->issue(42, 'buyer@example.test', 'TRACK42'), 'Reject concurrent issuance');
unset($locks['kleer_credit_lock_42']);
$mail_success = false;
check(!$service->issue(42, 'buyer@example.test', 'TRACK42') && count($coupons) === 1, 'Preserve issued coupon if email fails');
$mail_success = true;
check($service->issue(42, 'buyer@example.test', 'TRACK42') && count($coupons) === 1, 'Retry email without duplicate coupon');
check($service->issue(42, 'buyer@example.test', 'TRACK42') && $mail_count === 2 && count($coupons) === 1, 'Duplicate submission is idempotent');
$coupon = $coupons[1];
check($coupon->settings['set_usage_limit'] === 1 && $coupon->settings['set_email_restrictions'] === ['buyer@example.test'] && $coupon->settings['set_amount'] === '500000', 'Full amount, single use, restricted email');
check(!$locks, 'Release issuance lock');

$can_manage = false;
function current_user_can($capability) { global $can_manage; return $can_manage; }
function get_current_user_id() { return 7; }
function is_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }
function wp_generate_uuid4() { return 'test-request-unique'; }
$returns = new \Kleer\Services\ReturnRequestService();
$order = new WC_Order(); $order->meta = [];
check(!$returns->request(42, 'other@example.test', 'TRACK42', 'Sản phẩm bị hỏng'), 'Request checks order email');
check(!$returns->request(42, 'buyer@example.test', 'X', 'Sản phẩm bị hỏng'), 'Request validates tracking');
check(!$returns->request(42, 'buyer@example.test', 'TRACK42', ''), 'Request requires reason');
check($returns->request(42, 'buyer@example.test', 'TRACK42', 'Sản phẩm bị hỏng'), 'Persist pending request');
check($order->meta['_kleer_return_request']['status'] === 'pending', 'Request does not auto-issue credit');
check($returns->request(42, 'buyer@example.test', 'TRACK42', 'Sản phẩm bị hỏng'), 'Duplicate request preserves original');
$token = $order->meta['_kleer_return_request']['token'];
check(!$returns->decide(42, 'approve', '', $token), 'Deny customer approval');
$can_manage = true;
check(!$returns->decide(42, 'approve', '', 'stale-token'), 'Deny stale approval form');
check(!$returns->decide(42, 'reject', '', $token), 'Rejection requires explanation');
check($returns->decide(42, 'reject', 'Không đáp ứng điều kiện đổi trả', $token), 'Administrator rejects pending request');
check(!$returns->decide(42, 'approve', '', $token), 'Cannot approve rejected request');
$order = new WC_Order(); $order->meta['_kleer_return_request']['status'] = 'pending';
$order->meta['_kleer_return_request']['requested_at'] = time() - 9 * DAY_IN_SECONDS;
$order->completed = time() - 10 * DAY_IN_SECONDS;
check($returns->decide(42, 'approve', 'Đã kiểm tra hàng hoàn', 'test-request'), 'Approve later when request was within seven-day window');
check($order->meta['_kleer_return_request']['status'] === 'issued', 'Approved return persists issuance status');
check($returns->decide(42, 'approve', '', 'test-request'), 'Repeated approval is idempotent');
check(!$returns->decide(42, 'reject', 'Đổi quyết định', 'test-request'), 'Cannot reject already-issued credit');
echo "$checks checks; $failed failures" . PHP_EOL;
exit($failed ? 1 : 0);
