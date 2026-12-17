<?php
declare(strict_types=1);
namespace Kleer\Services;
defined('ABSPATH') || exit;

/** One return request per order, persisted through WooCommerce CRUD / HPOS. */
final class ReturnRequestService
{
    public const META = '_kleer_return_request';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_kleer_return_decision', [$this, 'handleDecision']);
        add_action('woocommerce_order_details_after_order_table', [$this, 'customerStatus']);
        add_shortcode('kleer_return_status', [$this, 'accountStatus']);
    }

    public static function labels(): array
    {
        return ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt · chờ cấp mã', 'issued' => 'Đã cấp Store Credit', 'rejected' => 'Từ chối'];
    }

    public function request(int $id, string $email, string $tracking, string $reason): bool
    {
        if (!is_email($email) || strlen($tracking) < 4 || strlen($tracking) > 100 || mb_strlen(trim($reason)) < 5 || mb_strlen($reason) > 2000) {
            return false;
        }
        $lock = 'kleer_credit_lock_' . $id;
        if (!add_option($lock, time(), '', false)) return false;
        $requestData = [];
        $savedOrder = null;
        try {
            $order = wc_get_order($id);
            if (!$order || !hash_equals(strtolower($order->get_billing_email()), strtolower($email))) return false;
            $existing = $order->get_meta(self::META);
            if (is_array($existing) && !empty($existing['status'])) return true;
            $completed = $order->get_date_completed();
            if (!$order->has_status('completed') || !$completed || $completed->getTimestamp() > time() || time() - $completed->getTimestamp() > 7 * DAY_IN_SECONDS || (float) $order->get_total_refunded() > 0 || (float) $order->get_total() <= 0 || $order->get_currency() !== get_woocommerce_currency() || $order->get_meta('_kleer_credit_coupon_id')) return false;
            $requestData = [
                'token' => wp_generate_uuid4(), 'status' => 'pending', 'requested_at' => time(),
                'tracking' => $tracking, 'reason' => $reason, 'amount' => $order->get_total(),
                'currency' => $order->get_currency(), 'decision_note' => '',
            ];
            $order->update_meta_data(self::META, $requestData);
            $order->update_meta_data('_kleer_return_tracking', $tracking);
            $order->update_meta_data('_kleer_return_reason', $reason);
            $order->save();
            $order->add_order_note('KLEER: Tiếp nhận yêu cầu đổi trả, chờ duyệt. Lý do: ' . $reason . '. Mã vận đơn trả: ' . $tracking);
            $savedOrder = $order;
            return true;
        } finally {
            delete_option($lock);
            if ($savedOrder !== null && $requestData !== []) {
                $this->notifyOdooStoreCredit($savedOrder, $requestData);
            }
        }
    }

    /**
     * Đẩy yêu cầu đổi trả sang Odoo Studio (model Store Credit trong .env).
     * Fail-open: lỗi Odoo không làm hỏng thao tác gửi form của khách.
     *
     * @param array<string, mixed> $request
     */
    private function notifyOdooStoreCredit(object $order, array $request): void
    {
        try {
            if (!class_exists(OdooStoreCreditService::class)) {
                return;
            }
            $service = new OdooStoreCreditService();
            if (!$service->isConfigured()) {
                return;
            }

            $orderId = method_exists($order, 'get_id') ? (int) $order->get_id() : 0;
            $firstName = method_exists($order, 'get_billing_first_name') ? (string) $order->get_billing_first_name() : '';
            $lastName = method_exists($order, 'get_billing_last_name') ? (string) $order->get_billing_last_name() : '';
            $customerName = method_exists($order, 'get_formatted_billing_full_name')
                ? (string) $order->get_formatted_billing_full_name()
                : trim($firstName . ' ' . $lastName);

            $result = $service->sendReturnRequest([
                'order_id' => $orderId,
                'order_number' => method_exists($order, 'get_order_number') ? (string) $order->get_order_number() : (string) $orderId,
                'customer_name' => $customerName,
                'email' => method_exists($order, 'get_billing_email') ? (string) $order->get_billing_email() : '',
                'phone' => method_exists($order, 'get_billing_phone') ? (string) $order->get_billing_phone() : '',
                'reason' => (string) ($request['reason'] ?? ''),
                'tracking' => (string) ($request['tracking'] ?? ''),
                'amount' => (float) ($request['amount'] ?? 0),
                'currency' => (string) ($request['currency'] ?? ''),
                'status' => (string) ($request['status'] ?? 'pending'),
                'requested_at' => (int) ($request['requested_at'] ?? 0),
            ]);

            if (method_exists($order, 'update_meta_data')) {
                if (!empty($result['sent'])) {
                    $order->update_meta_data('_kleer_odoo_store_credit_sync_status', 'synced');
                    $order->update_meta_data('_kleer_odoo_store_credit_channel', (string) ($result['channel'] ?? 'json2'));
                    if (!empty($result['recordId'])) {
                        $order->update_meta_data('_kleer_odoo_store_credit_record_id', (string) $result['recordId']);
                    }
                    if (!empty($result['requestCode'])) {
                        $order->update_meta_data('_kleer_odoo_store_credit_code', (string) $result['requestCode']);
                    }
                } else {
                    $order->update_meta_data(
                        '_kleer_odoo_store_credit_sync_status',
                        'failed:' . (string) ($result['reason'] ?? 'unknown')
                    );
                }
                if (method_exists($order, 'save_meta_data')) {
                    $order->save_meta_data();
                } elseif (method_exists($order, 'save')) {
                    $order->save();
                }
            }

            if (empty($result['sent'])) {
                $this->logOdoo('warning', 'Không gửi được yêu cầu Store Credit sang Odoo: ' . (string) ($result['reason'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            $this->logOdoo('error', 'Lỗi gửi yêu cầu Store Credit sang Odoo: ' . $e->getMessage());
        }
    }

    private function logOdoo(string $level, string $message): void
    {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, ['source' => 'kleer-odoo']);
            return;
        }
        if (function_exists('error_log')) {
            error_log('[kleer-odoo][' . $level . '] ' . $message);
        }
    }

    /** Permission and stale-form checks also apply to non-UI callers. */
    public function decide(int $id, string $decision, string $note, string $token): bool
    {
        if (!current_user_can('manage_woocommerce') || !in_array($decision, ['approve', 'reject'], true)) return false;
        $lock = 'kleer_credit_lock_' . $id;
        if (!add_option($lock, time(), '', false)) return false;
        $issue = false;
        try {
            $order = wc_get_order($id);
            if (!$order) return false;
            $request = $order->get_meta(self::META);
            if (!is_array($request) || empty($request['token']) || !hash_equals($request['token'], $token)) return false;
            if (in_array($request['status'], ['approved', 'issued'], true) && $decision === 'approve') {
                $issue = true; // Retry delivery / interrupted issuance without a second coupon.
            } elseif ($request['status'] !== 'pending') {
                return false;
            } else {
                if ($decision === 'reject' && mb_strlen(trim($note)) < 5) return false;
                $completed = $order->get_date_completed();
                if ($decision === 'approve' && (!$order->has_status('completed') || !$completed || $request['requested_at'] < $completed->getTimestamp() || $request['requested_at'] - $completed->getTimestamp() > 7 * DAY_IN_SECONDS || (float) $order->get_total_refunded() > 0 || $request['currency'] !== $order->get_currency() || (float) $request['amount'] !== (float) $order->get_total())) return false;
                $request['status'] = $decision === 'approve' ? 'approved' : 'rejected';
                $request['decision_note'] = $note;
                $request['decided_at'] = time();
                $request['decided_by'] = get_current_user_id();
                $order->update_meta_data(self::META, $request);
                $order->save();
                $order->add_order_note('KLEER: ' . self::labels()[$request['status']] . ' bởi quản trị #' . get_current_user_id() . '. ' . $note);
                $issue = $decision === 'approve';
            }
        } finally {
            delete_option($lock);
        }
        if ($issue) {
            // issue() takes the same lock and rechecks approval, amount and order state.
            return (new InstantRefundService())->issue($id, $order->get_billing_email(), $request['tracking']);
        }
        return true;
    }

    public function menu(): void
    {
        add_submenu_page('woocommerce', 'Yêu cầu đổi trả', 'Đổi trả Store Credit', 'manage_woocommerce', 'kleer-returns', [$this, 'adminPage']);
    }

    public function handleDecision(): void
    {
        if (!current_user_can('manage_woocommerce')) wp_die('Bạn không có quyền duyệt đổi trả.', '', ['response' => 403]);
        $id = absint($_POST['order_id'] ?? 0);
        check_admin_referer('kleer_return_' . $id);
        $decision = is_string($_POST['decision'] ?? null) ? sanitize_key($_POST['decision']) : '';
        $note = is_string($_POST['note'] ?? null) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';
        $token = is_string($_POST['request_token'] ?? null) ? sanitize_text_field(wp_unslash($_POST['request_token'])) : '';
        try {
            $ok = $this->decide($id, $decision, mb_substr($note, 0, 2000), $token);
        } catch (\Throwable $e) {
            wc_get_logger()->error('Return decision failed for order ' . $id, ['source' => 'kleer-credit']);
            $ok = false;
        }
        wp_safe_redirect(add_query_arg(['page' => 'kleer-returns', 'order_id' => $id, 'result' => $ok ? 'saved' : 'check'], admin_url('admin.php')));
        exit;
    }

    public function adminPage(): void
    {
        if (!current_user_can('manage_woocommerce')) return;
        $id = absint($_GET['order_id'] ?? 0);
        echo '<div class="wrap"><h1>Yêu cầu đổi trả</h1><p>Kiểm tra đơn hàng, hàng hoàn và mã vận đơn trước khi cấp Store Credit.</p>';
        if (isset($_GET['result'])) {
            $ok = $_GET['result'] === 'saved';
            echo '<div class="notice notice-' . ($ok ? 'success' : 'warning') . '"><p>' . esc_html($ok ? 'Đã lưu kết quả xử lý.' : 'Chưa hoàn tất. Kiểm tra quyền, trạng thái đơn, giá trị đơn hoặc việc gửi email. Có thể thử cấp / gửi lại mã đã duyệt.') . '</p></div>';
        }
        if ($id) {
            $order = wc_get_order($id);
            $request = $order ? $order->get_meta(self::META) : null;
            if (!$order || !is_array($request) || empty($request['status'])) { echo '<p>Không tìm thấy yêu cầu.</p></div>'; return; }
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=kleer-returns')) . '">← Danh sách yêu cầu</a></p>';
            echo '<div style="background:#fff;padding:24px;max-width:1000px;border:1px solid #ddd"><h2>Đơn #' . esc_html($order->get_order_number()) . '</h2>';
            $rows = ['Trạng thái' => self::labels()[$request['status']] ?? $request['status'], 'Khách hàng' => $order->get_formatted_billing_full_name(), 'Email đặt hàng' => $order->get_billing_email(), 'Ngày tiếp nhận' => wp_date('d/m/Y H:i', $request['requested_at']), 'Giá trị Store Credit' => wp_strip_all_tags(wc_price($request['amount'], ['currency' => $request['currency']])), 'Lý do đổi trả' => $request['reason'], 'Mã vận đơn trả' => $request['tracking'], 'Kết quả xử lý' => $request['decision_note'] ?: 'Chưa có'];
            echo '<table class="widefat striped"><tbody>';
            foreach ($rows as $label => $value) echo '<tr><th style="width:200px;padding:14px">' . esc_html($label) . '</th><td style="padding:14px">' . nl2br(esc_html($value)) . '</td></tr>';
            echo '</tbody></table>';
            $couponId = (int) $order->get_meta('_kleer_credit_coupon_id');
            if ($couponId) {
                $coupon = new \WC_Coupon($couponId);
                echo '<p><strong>Mã Store Credit:</strong> <code>' . esc_html($coupon->get_code()) . '</code></p><p>' . ($order->get_meta('_kleer_credit_email_sent') ? 'Đã gửi email cho khách hàng.' : 'Đã cấp mã, email chưa gửi thành công. Có thể gửi lại bên dưới.') . '</p>';
            }
            echo '<p><a href="' . esc_url($order->get_edit_order_url()) . '">Xem đơn hàng gốc</a></p>';
            if (in_array($request['status'], ['pending', 'approved', 'issued'], true)) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
                wp_nonce_field('kleer_return_' . $id);
                echo '<input type="hidden" name="action" value="kleer_return_decision"><input type="hidden" name="order_id" value="' . esc_attr($id) . '"><input type="hidden" name="request_token" value="' . esc_attr($request['token']) . '"><p><label for="return-note"><strong>Ghi chú xử lý</strong></label></p><textarea id="return-note" name="note" rows="3" maxlength="2000" style="width:100%" placeholder="Kết quả kiểm tra hàng hoàn; cần ghi rõ lý do nếu từ chối."></textarea><p>';
                echo '<button class="button button-primary" name="decision" value="approve">' . ($request['status'] === 'pending' ? 'Duyệt & cấp Store Credit' : 'Cấp / gửi lại mã đã duyệt') . '</button> ';
                if ($request['status'] === 'pending') echo '<button class="button" name="decision" value="reject">Từ chối yêu cầu</button>';
                echo '</p></form>';
            }
            echo '</div></div>';
            return;
        }
        $page = max(1, absint($_GET['paged'] ?? 1));
        $query = wc_get_orders(['limit' => 15, 'page' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => [['key' => self::META, 'compare' => 'EXISTS']]]);
        echo '<table class="widefat striped"><thead><tr><th>Đơn hàng</th><th>Khách hàng</th><th>Ngày tiếp nhận</th><th>Lý do đổi trả</th><th>Mã vận đơn</th><th>Giá trị</th><th>Trạng thái</th><th></th></tr></thead><tbody>';
        foreach ($query->orders as $order) {
            $request = $order->get_meta(self::META);
            if (!is_array($request) || empty($request['status'])) continue;
            $url = add_query_arg(['page' => 'kleer-returns', 'order_id' => $order->get_id()], admin_url('admin.php'));
            echo '<tr><td>#' . esc_html($order->get_order_number()) . '</td><td>' . esc_html($order->get_formatted_billing_full_name()) . '</td><td>' . esc_html(wp_date('d/m/Y H:i', $request['requested_at'])) . '</td><td>' . esc_html(mb_strimwidth($request['reason'], 0, 100, '…')) . '</td><td>' . esc_html($request['tracking']) . '</td><td>' . wp_kses_post(wc_price($request['amount'], ['currency' => $request['currency']])) . '</td><td><strong>' . esc_html(self::labels()[$request['status']] ?? $request['status']) . '</strong></td><td><a class="button" href="' . esc_url($url) . '">Xem yêu cầu</a></td></tr>';
        }
        if (!$query->orders) echo '<tr><td colspan="8">Chưa có yêu cầu đổi trả.</td></tr>';
        echo '</tbody></table><p>' . wp_kses_post(paginate_links(['base' => add_query_arg('paged', '%#%'), 'current' => $page, 'total' => $query->max_num_pages])) . '</p></div>';
    }

    public function customerStatus($order): void
    {
        if (!$order instanceof \WC_Order || !is_user_logged_in() || ((int) $order->get_customer_id() !== get_current_user_id() && !current_user_can('manage_woocommerce'))) return;
        $request = $order->get_meta(self::META);
        if (!is_array($request) || empty($request['status'])) return;
        echo '<section class="subpage-panel" style="margin:24px 0"><h2>Đổi trả · đơn #' . esc_html($order->get_order_number()) . '</h2><p><strong>' . esc_html(self::labels()[$request['status']] ?? $request['status']) . '</strong></p><p>' . esc_html($request['reason']) . '</p><p>Mã vận đơn trả: ' . esc_html($request['tracking']) . '</p>';
        if ($request['decision_note']) echo '<p>Kết quả xử lý: ' . esc_html($request['decision_note']) . '</p>';
        $couponId = (int) $order->get_meta('_kleer_credit_coupon_id');
        if ($request['status'] === 'issued' && $couponId) {
            $coupon = new \WC_Coupon($couponId);
            echo '<p>Mã Store Credit: <strong>' . esc_html($coupon->get_code()) . '</strong></p><p>Giá trị: ' . wp_kses_post(wc_price($coupon->get_amount(), ['currency' => $order->get_currency()])) . ' · Dùng một lần với email đặt hàng.</p>';
        }
        echo '</section>';
    }

    public function accountStatus(): string
    {
        if (!is_user_logged_in()) return '<p>Đăng nhập để xem trạng thái đổi trả trong <a href="' . esc_url(wc_get_page_permalink('myaccount')) . '">Tài khoản của tôi</a>.</p>';
        ob_start();
        $orders = wc_get_orders(['customer_id' => get_current_user_id(), 'limit' => 10, 'meta_query' => [['key' => self::META, 'compare' => 'EXISTS']]]);
        foreach ($orders as $order) $this->customerStatus($order);
        return (string) ob_get_clean();
    }
}
