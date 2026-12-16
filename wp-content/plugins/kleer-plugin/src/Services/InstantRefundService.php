<?php

declare(strict_types=1);

namespace Kleer\Services;

defined('ABSPATH') || exit;

/**
 * 3-Step Instant Store Credit Refund Service (L07 - Shopee + Hasaki Reference).
 *
 * Step 1: Customer submits return request on completed order (<= 7 days) -> status: return-requested.
 * Step 2: Admin approves (return-approved) or rejects (completed + note) on HPOS/Legacy Order screen.
 * Step 3: Customer submits valid return tracking code -> order -> refunded, single-use 100% WC_Coupon
 *         (KLR-CREDIT-{ORDER_ID}-{HASH}) issued immediately, fires `kleer_instant_refund_issued` for kleer-mailer.
 *
 * Fully compatible with WooCommerce HPOS (uses WC_Order CRUD API exclusively).
 * Preserves legacy `issue()` and `admin_post_kleer_credit` compatibility.
 *
 * Layer: Service / Domain
 */
final class InstantRefundService
{
    public const STATUS_RETURN_REQUESTED = 'wc-return-requested';
    public const STATUS_RETURN_APPROVED = 'wc-return-approved';

    public const RETURN_WINDOW_DAYS = 7;

    public const META_RETURN_REASON = '_kleer_return_reason';
    public const META_RETURN_DESCRIPTION = '_kleer_return_description';
    public const META_RETURN_REQUESTED_AT = '_kleer_return_requested_at';
    public const META_RETURN_CARRIER = '_kleer_return_carrier';
    public const META_RETURN_TRACKING_CODE = '_kleer_return_tracking_code';
    public const META_RETURN_TRACKING_SUBMITTED_AT = '_kleer_return_tracking_submitted_at';
    public const META_STORE_CREDIT_COUPON_CODE = '_kleer_store_credit_coupon_code';
    public const META_STORE_CREDIT_ISSUED_AT = '_kleer_store_credit_issued_at';
    public const META_STORE_CREDIT_COUPON_ID = '_kleer_credit_coupon_id';
    public const META_STORE_CREDIT_EMAIL_SENT = '_kleer_store_credit_email_sent';

    public const NONCE_RETURN_REQUEST = 'kleer_return_request';
    public const NONCE_RETURN_TRACKING = 'kleer_return_tracking';
    public const NONCE_ADMIN_DECISION = 'kleer_return_admin_decision';

    /** @var array<string, string> */
    public const ALLOWED_REASONS = [
        'damaged_shipping' => 'Sản phẩm bị hư hại / rò rỉ khi vận chuyển',
        'wrong_item' => 'Giao sai sản phẩm / sai dung tích',
        'skin_irritation' => 'Kích ứng da khi sử dụng (áp dụng chính sách 7 ngày)',
        'defective_packaging' => 'Bao bì lỗi / thiếu tem niêm phong',
    ];

    /** @var array<string, string> */
    public const ALLOWED_CARRIERS = [
        'SPX' => 'SPX Express',
        'GHN' => 'Giao Hàng Nhanh (GHN)',
        'GHTK' => 'Giao Hàng Tiết Kiệm (GHTK)',
        'ViettelPost' => 'Viettel Post',
        'VNPost' => 'VNPost / EMS',
        'J&T' => 'J&T Express',
    ];

    public function register(): void
    {
        add_action('init', [$this, 'registerCustomOrderStatuses']);
        add_filter('wc_order_statuses', [$this, 'appendCustomOrderStatuses']);

        // Customer 3-step handlers (My Account / View Order)
        add_action('admin_post_kleer_return_request', [$this, 'handleCustomerReturnRequestPost']);
        add_action('admin_post_nopriv_kleer_return_request', [$this, 'handleCustomerReturnRequestPost']);
        add_action('admin_post_kleer_return_tracking', [$this, 'handleReturnTrackingSubmittedPost']);
        add_action('admin_post_nopriv_kleer_return_tracking', [$this, 'handleReturnTrackingSubmittedPost']);

        // Admin quick decision handler (Approve / Reject from Meta Box)
        add_action('admin_post_kleer_return_admin_decision', [$this, 'handleAdminDecisionPost']);

        // Legacy 1-step /contact/ form handler (preserved for backward compatibility)
        add_action('admin_post_kleer_credit', [$this, 'handle']);
        add_action('admin_post_nopriv_kleer_credit', [$this, 'handle']);

        // Frontend UI on Order Detail / View Order page
        add_action('woocommerce_order_details_after_order_table', [$this, 'renderCustomerReturnPanel'], 20, 1);

        // Admin Order Meta Box (supports both HPOS screen and Legacy shop_order screen)
        add_action('add_meta_boxes', [$this, 'registerAdminReturnMetaBox']);
    }

    /**
     * Đăng ký 2 trạng thái đơn hàng tùy chỉnh: Yêu cầu trả hàng & Chờ gửi trả hàng.
     */
    public function registerCustomOrderStatuses(): void
    {
        if (!function_exists('register_post_status')) {
            return;
        }

        register_post_status(self::STATUS_RETURN_REQUESTED, [
            'label' => 'Yêu cầu trả hàng',
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => function_exists('_n_noop')
                ? _n_noop('Yêu cầu trả hàng <span class="count">(%s)</span>', 'Yêu cầu trả hàng <span class="count">(%s)</span>', 'kleer-plugin')
                : ['Yêu cầu trả hàng (%s)', 'Yêu cầu trả hàng (%s)'],
        ]);

        register_post_status(self::STATUS_RETURN_APPROVED, [
            'label' => 'Chờ gửi trả hàng',
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => function_exists('_n_noop')
                ? _n_noop('Chờ gửi trả hàng <span class="count">(%s)</span>', 'Chờ gửi trả hàng <span class="count">(%s)</span>', 'kleer-plugin')
                : ['Chờ gửi trả hàng (%s)', 'Chờ gửi trả hàng (%s)'],
        ]);
    }

    /**
     * Đưa 2 trạng thái vào danh sách trạng thái chính thức của WooCommerce (HPOS + Legacy).
     *
     * @param array<string, string> $statuses
     * @return array<string, string>
     */
    public function appendCustomOrderStatuses(array $statuses): array
    {
        $updated = [];
        foreach ($statuses as $key => $label) {
            $updated[$key] = $label;
            if ($key === 'wc-completed') {
                $updated[self::STATUS_RETURN_REQUESTED] = 'Yêu cầu trả hàng';
                $updated[self::STATUS_RETURN_APPROVED] = 'Chờ gửi trả hàng';
            }
        }

        if (!isset($updated[self::STATUS_RETURN_REQUESTED])) {
            $updated[self::STATUS_RETURN_REQUESTED] = 'Yêu cầu trả hàng';
        }
        if (!isset($updated[self::STATUS_RETURN_APPROVED])) {
            $updated[self::STATUS_RETURN_APPROVED] = 'Chờ gửi trả hàng';
        }

        return $updated;
    }

    /**
     * Chuẩn hóa status bỏ tiền tố `wc-`.
     */
    public function normalizeStatus(string $status): string
    {
        $normalized = strtolower(trim($status));
        if (str_starts_with($normalized, 'wc-')) {
            return substr($normalized, 3);
        }
        return $normalized;
    }

    /**
     * Kiểm tra quyền sở hữu đơn hàng (khách đã đăng nhập, Admin, hoặc Guest có order_key hợp lệ).
     */
    public function verifyOrderOwnership(\WC_Order $order, ?string $orderKey = null): bool
    {
        if (function_exists('current_user_can') && current_user_can('manage_woocommerce')) {
            return true;
        }

        $currentUserId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $orderCustomerId = method_exists($order, 'get_customer_id') ? (int) $order->get_customer_id() : 0;

        if ($currentUserId > 0 && $orderCustomerId > 0 && $currentUserId === $orderCustomerId) {
            return true;
        }

        if ($orderKey !== null && $orderKey !== '' && method_exists($order, 'get_order_key')) {
            $expectedKey = (string) $order->get_order_key();
            if ($expectedKey !== '' && hash_equals($expectedKey, $orderKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kiểm tra điều kiện đổi trả Bước 1: đơn `completed`, chưa hoàn tiền, còn hạn <= 7 ngày.
     */
    public function isEligibleForReturn(\WC_Order $order, ?int $nowTimestamp = null): bool
    {
        $status = $this->normalizeStatus(method_exists($order, 'get_status') ? (string) $order->get_status() : '');
        if ($status !== 'completed') {
            return false;
        }

        if ((float) $order->get_total() <= 0.0) {
            return false;
        }

        if (method_exists($order, 'get_total_refunded') && (float) $order->get_total_refunded() > 0.0) {
            return false;
        }

        if ((string) $order->get_meta(self::META_STORE_CREDIT_COUPON_CODE) !== '') {
            return false;
        }

        $now = $nowTimestamp ?? time();
        $completedDate = method_exists($order, 'get_date_completed') ? $order->get_date_completed() : null;
        if (!$completedDate && method_exists($order, 'get_date_created')) {
            $completedDate = $order->get_date_created();
        }
        if (!$completedDate || !method_exists($completedDate, 'getTimestamp')) {
            return false;
        }

        $completedTs = (int) $completedDate->getTimestamp();
        if ($completedTs > $now) {
            return false;
        }

        $windowSeconds = self::RETURN_WINDOW_DAYS * (defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400);
        return ($now - $completedTs) <= $windowSeconds;
    }

    /**
     * Kiểm tra định dạng mã vận đơn trả hàng (EF-02): 6–64 ký tự [A-Za-z0-9-].
     */
    public function validateTrackingCode(string $trackingCode): ?string
    {
        $clean = strtoupper(trim($trackingCode));
        if (!preg_match('/^[A-Za-z0-9\-]{6,64}$/', $clean)) {
            return null;
        }
        return $clean;
    }

    /**
     * Bước 1 (Domain API): Khách hàng gửi Yêu cầu Trả hàng -> chuyển đơn sang `return-requested`.
     *
     * @return array{ok: bool, code: string, message: string}
     */
    public function handleCustomerReturnRequest(
        int $orderId,
        string $reason,
        string $description = '',
        ?string $orderKey = null,
        ?string $nonce = null,
        ?int $nowTimestamp = null
    ): array {
        if ($nonce !== null && function_exists('wp_verify_nonce') && !wp_verify_nonce($nonce, self::NONCE_RETURN_REQUEST)) {
            return ['ok' => false, 'code' => 'invalid_nonce', 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.'];
        }

        if (!function_exists('wc_get_order')) {
            return ['ok' => false, 'code' => 'wc_unavailable', 'message' => 'Hệ thống đơn hàng chưa sẵn sàng.'];
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order) {
            return ['ok' => false, 'code' => 'order_not_found', 'message' => 'Không tìm thấy đơn hàng yêu cầu.'];
        }

        if (!$this->verifyOrderOwnership($order, $orderKey)) {
            return ['ok' => false, 'code' => 'forbidden', 'message' => 'Bạn không có quyền gửi yêu cầu trả hàng cho đơn này.'];
        }

        $status = $this->normalizeStatus((string) $order->get_status());
        if ($status !== 'completed') {
            return ['ok' => false, 'code' => 'invalid_status', 'message' => 'Chỉ đơn hàng đã hoàn tất (Completed) mới có thể gửi yêu cầu đổi trả.'];
        }

        if (!$this->isEligibleForReturn($order, $nowTimestamp)) {
            return ['ok' => false, 'code' => 'expired_window', 'message' => 'Đơn hàng đã quá thời hạn đổi trả 7 ngày kể từ ngày hoàn tất (EF-01).'];
        }

        $reasonKey = trim($reason);
        if (!array_key_exists($reasonKey, self::ALLOWED_REASONS)) {
            return ['ok' => false, 'code' => 'invalid_reason', 'message' => 'Vui lòng chọn lý do đổi trả hợp lệ.'];
        }

        $cleanDesc = function_exists('sanitize_textarea_field')
            ? sanitize_textarea_field($description)
            : trim(strip_tags($description));
        $requestedAt = gmdate('Y-m-d H:i:s');

        $order->update_meta_data(self::META_RETURN_REASON, $reasonKey);
        $order->update_meta_data(self::META_RETURN_DESCRIPTION, $cleanDesc);
        $order->update_meta_data(self::META_RETURN_REQUESTED_AT, $requestedAt);

        $reasonLabel = self::ALLOWED_REASONS[$reasonKey];
        $note = sprintf('KLEER Bước 1 – Khách yêu cầu trả hàng. Lý do: %s.%s', $reasonLabel, $cleanDesc !== '' ? ' Chi tiết: ' . $cleanDesc : '');
        $order->update_status('return-requested', $note);
        $order->save();

        return [
            'ok' => true,
            'code' => 'return_requested',
            'message' => 'Đã gửi yêu cầu trả hàng thành công. Quản trị viên KLEER sẽ duyệt yêu cầu của bạn trong thời gian sớm nhất.',
        ];
    }

    /**
     * Bước 2 (Domain API): Quản trị viên duyệt hoặc từ chối yêu cầu đổi trả.
     *
     * @return array{ok: bool, code: string, message: string}
     */
    public function handleAdminDecision(int $orderId, string $decision, string $adminNote = ''): array
    {
        if (function_exists('current_user_can') && !current_user_can('manage_woocommerce')) {
            return ['ok' => false, 'code' => 'forbidden', 'message' => 'Chỉ quản trị viên mới có quyền duyệt yêu cầu đổi trả.'];
        }

        if (!function_exists('wc_get_order')) {
            return ['ok' => false, 'code' => 'wc_unavailable', 'message' => 'Hệ thống đơn hàng chưa sẵn sàng.'];
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order) {
            return ['ok' => false, 'code' => 'order_not_found', 'message' => 'Không tìm thấy đơn hàng.'];
        }

        $status = $this->normalizeStatus((string) $order->get_status());
        if ($status !== 'return-requested') {
            return ['ok' => false, 'code' => 'invalid_status', 'message' => 'Đơn hàng không ở trạng thái Yêu cầu trả hàng.'];
        }

        $cleanNote = function_exists('sanitize_textarea_field')
            ? sanitize_textarea_field($adminNote)
            : trim(strip_tags($adminNote));

        if ($decision === 'approve') {
            $order->update_status(
                'return-approved',
                'KLEER Bước 2 – Quản trị viên đã duyệt yêu cầu trả hàng. Đã mở khóa bước nhập mã vận đơn cho khách.' . ($cleanNote !== '' ? ' Ghi chú: ' . $cleanNote : '')
            );
            $order->save();

            return ['ok' => true, 'code' => 'return_approved', 'message' => 'Đã duyệt yêu cầu trả hàng (Chờ gửi trả hàng).'];
        }

        if ($decision === 'reject') {
            $order->update_status(
                'completed',
                'KLEER Bước 2 – Quản trị viên từ chối yêu cầu trả hàng.' . ($cleanNote !== '' ? ' Lý do từ chối: ' . $cleanNote : '')
            );
            $order->save();

            return ['ok' => true, 'code' => 'return_rejected', 'message' => 'Đã từ chối yêu cầu trả hàng và khôi phục trạng thái Completed.'];
        }

        return ['ok' => false, 'code' => 'invalid_decision', 'message' => 'Hành động xét duyệt không hợp lệ.'];
    }

    /**
     * Bước 3 (Domain API): Khách nhập Mã vận đơn -> Chuyển `refunded` + Cấp Store Credit 100% tức thì.
     *
     * @return array{ok: bool, code: string, message: string, coupon_code?: string}
     */
    public function handleReturnTrackingSubmitted(
        int $orderId,
        string $carrier,
        string $trackingCode,
        ?string $orderKey = null,
        ?string $nonce = null
    ): array {
        if ($nonce !== null && function_exists('wp_verify_nonce') && !wp_verify_nonce($nonce, self::NONCE_RETURN_TRACKING)) {
            return ['ok' => false, 'code' => 'invalid_nonce', 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.'];
        }

        if (!function_exists('wc_get_order') || !class_exists('WC_Coupon')) {
            return ['ok' => false, 'code' => 'wc_unavailable', 'message' => 'Hệ thống đơn hàng chưa sẵn sàng.'];
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order) {
            return ['ok' => false, 'code' => 'order_not_found', 'message' => 'Không tìm thấy đơn hàng.'];
        }

        if (!$this->verifyOrderOwnership($order, $orderKey)) {
            return ['ok' => false, 'code' => 'forbidden', 'message' => 'Bạn không có quyền thao tác trên đơn hàng này.'];
        }

        $status = $this->normalizeStatus((string) $order->get_status());
        if ($status !== 'return-approved') {
            return ['ok' => false, 'code' => 'invalid_status', 'message' => 'Đơn hàng chưa được duyệt trả hàng (cần trạng thái Chờ gửi trả hàng).'];
        }

        $validatedTracking = $this->validateTrackingCode($trackingCode);
        if ($validatedTracking === null) {
            return ['ok' => false, 'code' => 'invalid_tracking', 'message' => 'Mã vận đơn không hợp lệ (EF-02: cần 6–64 ký tự chữ/số/dấu gạch ngang, không khoảng trắng).'];
        }

        $carrierKey = trim($carrier);
        if (!array_key_exists($carrierKey, self::ALLOWED_CARRIERS)) {
            $carrierKey = 'SPX';
        }

        $lock = 'kleer_credit_lock_' . $orderId;
        $hasLockApi = function_exists('add_option') && function_exists('delete_option');
        if ($hasLockApi && !add_option($lock, time(), '', false)) {
            return ['ok' => false, 'code' => 'locked', 'message' => 'Hệ thống đang xử lý hoàn tiền cho đơn hàng này. Vui lòng chờ giây lát.'];
        }

        try {
            $order->update_meta_data(self::META_RETURN_CARRIER, $carrierKey);
            $order->update_meta_data(self::META_RETURN_TRACKING_CODE, $validatedTracking);
            $order->update_meta_data(self::META_RETURN_TRACKING_SUBMITTED_AT, gmdate('Y-m-d H:i:s'));

            $couponCode = $this->issueStoreCreditCoupon($order);

            $order->update_status(
                'refunded',
                sprintf(
                    'KLEER Bước 3 – Instant Refund hoàn tất. ĐVVC: %s, Mã vận đơn trả hàng: %s. Đã cấp mã Store Credit 100%%: %s.',
                    self::ALLOWED_CARRIERS[$carrierKey],
                    $validatedTracking,
                    $couponCode
                )
            );
            $order->save();

            if (function_exists('do_action')) {
                do_action('kleer_instant_refund_issued', $order->get_id(), $couponCode, $order);
            }

            return [
                'ok' => true,
                'code' => 'store_credit_issued',
                'coupon_code' => $couponCode,
                'message' => sprintf('Hoàn tiền tức thì thành công! Mã Store Credit 100%% của bạn là: %s', $couponCode),
            ];
        } finally {
            if ($hasLockApi) {
                delete_option($lock);
            }
        }
    }

    /**
     * Phát hành mã Store Credit Coupon (Idempotent — gọi nhiều lần luôn trả đúng 1 mã duy nhất).
     */
    public function issueStoreCreditCoupon(\WC_Order $order): string
    {
        $existingCode = trim((string) $order->get_meta(self::META_STORE_CREDIT_COUPON_CODE));
        if ($existingCode !== '') {
            return $existingCode;
        }

        $orderId = method_exists($order, 'get_id') ? (int) $order->get_id() : 0;
        $salt = function_exists('wp_salt') ? (string) wp_salt('auth') : 'kleer-store-credit-salt';
        $hash = strtoupper(substr(hash_hmac('sha256', 'kleer-credit-v3|' . $orderId, $salt), 0, 8));
        $couponCode = sprintf('KLR-CREDIT-%d-%s', $orderId, $hash);

        $existingCouponId = function_exists('wc_get_coupon_id_by_code') ? (int) wc_get_coupon_id_by_code($couponCode) : 0;
        if ($existingCouponId <= 0) {
            $coupon = new \WC_Coupon();
            $coupon->set_code($couponCode);
            $coupon->set_discount_type('fixed_cart');
            $coupon->set_amount((float) $order->get_total());
            $coupon->set_usage_limit(1);
            if (method_exists($coupon, 'set_usage_limit_per_user')) {
                $coupon->set_usage_limit_per_user(1);
            }
            if (method_exists($coupon, 'set_individual_use')) {
                $coupon->set_individual_use(true);
            }
            $email = trim((string) $order->get_billing_email());
            if ($email !== '') {
                $coupon->set_email_restrictions([$email]);
            }
            $coupon->set_description(sprintf('KLEER Instant Store Credit (100%%) cho đơn hàng #%d', $orderId));
            if (method_exists($coupon, 'update_meta_data')) {
                $coupon->update_meta_data('_kleer_source_order_id', $orderId);
                $coupon->update_meta_data(self::META_STORE_CREDIT_ISSUED_AT, gmdate('Y-m-d H:i:s'));
            }
            $savedId = (int) $coupon->save();
            if ($savedId <= 0) {
                throw new \RuntimeException('Không thể lưu mã Store Credit Coupon vào cơ sở dữ liệu.');
            }
            $existingCouponId = $savedId;
        }

        $issuedAt = gmdate('Y-m-d H:i:s');
        $order->update_meta_data(self::META_STORE_CREDIT_COUPON_CODE, $couponCode);
        $order->update_meta_data(self::META_STORE_CREDIT_ISSUED_AT, $issuedAt);
        $order->update_meta_data(self::META_STORE_CREDIT_COUPON_ID, $existingCouponId);
        $order->save();

        return $couponCode;
    }

    /**
     * HTTP POST handler (admin-post.php) cho Bước 1 từ trang Chi tiết đơn hàng.
     */
    public function handleCustomerReturnRequestPost(): void
    {
        $orderId = isset($_POST['order_id']) && is_scalar($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $orderKey = isset($_POST['order_key']) && is_string($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : null;
        $reason = isset($_POST['return_reason']) && is_string($_POST['return_reason']) ? sanitize_key(wp_unslash($_POST['return_reason'])) : '';
        $description = isset($_POST['return_description']) && is_string($_POST['return_description']) ? sanitize_textarea_field(wp_unslash($_POST['return_description'])) : '';
        $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

        $result = $this->handleCustomerReturnRequest($orderId, $reason, $description, $orderKey, $nonce);
        $this->redirectWithNotice($result, $orderId, $orderKey);
    }

    /**
     * HTTP POST handler (admin-post.php) cho Bước 3 từ trang Chi tiết đơn hàng.
     */
    public function handleReturnTrackingSubmittedPost(): void
    {
        $orderId = isset($_POST['order_id']) && is_scalar($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $orderKey = isset($_POST['order_key']) && is_string($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : null;
        $carrier = isset($_POST['return_carrier']) && is_string($_POST['return_carrier']) ? sanitize_text_field(wp_unslash($_POST['return_carrier'])) : 'SPX';
        $tracking = isset($_POST['return_tracking_code']) && is_string($_POST['return_tracking_code']) ? sanitize_text_field(wp_unslash($_POST['return_tracking_code'])) : '';
        $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

        $result = $this->handleReturnTrackingSubmitted($orderId, $carrier, $tracking, $orderKey, $nonce);
        $this->redirectWithNotice($result, $orderId, $orderKey);
    }

    /**
     * HTTP POST handler (admin-post.php) cho nút Duyệt / Từ chối nhanh trong Admin Order Meta Box.
     */
    public function handleAdminDecisionPost(): void
    {
        check_admin_referer(self::NONCE_ADMIN_DECISION);
        $orderId = isset($_POST['order_id']) && is_scalar($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $decision = isset($_POST['decision']) && is_string($_POST['decision']) ? sanitize_key(wp_unslash($_POST['decision'])) : '';
        $note = isset($_POST['admin_note']) && is_string($_POST['admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['admin_note'])) : '';

        $this->handleAdminDecision($orderId, $decision, $note);

        $redirect = wp_get_referer() ?: admin_url('admin.php?page=wc-orders&action=edit&id=' . $orderId);
        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * Render giao diện Đổi trả & Hoàn tiền nhanh 3 bước trên trang View Order / Order Received.
     */
    public function renderCustomerReturnPanel($order): void
    {
        if (!$order instanceof \WC_Order) {
            return;
        }

        $orderKey = isset($_GET['key']) && is_string($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : null;
        if (!$this->verifyOrderOwnership($order, $orderKey)) {
            return;
        }

        $status = $this->normalizeStatus((string) $order->get_status());
        $orderId = $order->get_id();
        $noticeMsg = isset($_GET['kleer_return_msg']) && is_string($_GET['kleer_return_msg']) ? sanitize_text_field(wp_unslash($_GET['kleer_return_msg'])) : '';
        $noticeOk = isset($_GET['kleer_return_ok']) && $_GET['kleer_return_ok'] === '1';

        $couponCode = (string) $order->get_meta(self::META_STORE_CREDIT_COUPON_CODE);
        $reasonKey = (string) $order->get_meta(self::META_RETURN_REASON);
        $reasonLabel = self::ALLOWED_REASONS[$reasonKey] ?? $reasonKey;
        $trackingCode = (string) $order->get_meta(self::META_RETURN_TRACKING_CODE);
        $carrier = (string) $order->get_meta(self::META_RETURN_CARRIER);

        if (!in_array($status, ['completed', 'return-requested', 'return-approved', 'refunded'], true)) {
            return;
        }

        echo '<section class="kleer-instant-refund-panel" style="margin-top:28px;padding:24px;border:1px solid #d8d3c8;border-radius:12px;background:#faf8f5;">';
        echo '<h2 style="margin-top:0;color:#2c4a3e;font-size:1.25rem;">Đổi trả 7 ngày &amp; Hoàn tiền nhanh Store Credit (3 bước)</h2>';

        if ($noticeMsg !== '') {
            $bg = $noticeOk ? '#e8f5ee' : '#fef2f2';
            $border = $noticeOk ? '#2c4a3e' : '#b91c1c';
            echo '<p role="status" style="padding:12px 14px;border-left:4px solid ' . esc_attr($border) . ';background:' . esc_attr($bg) . ';border-radius:6px;margin-bottom:16px;">' . esc_html($noticeMsg) . '</p>';
        }

        if ($status === 'completed') {
            if ($this->isEligibleForReturn($order)) {
                echo '<p>Đơn hàng đủ điều kiện đổi trả trong vòng <strong>7 ngày</strong> kể từ ngày hoàn tất. Sau khi Quản trị viên duyệt, bạn chỉ cần nhập mã vận đơn trả hàng để nhận ngay <strong>Store Credit 100% giá trị đơn</strong>.</p>';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:grid;gap:12px;max-width:560px;">';
                echo '<input type="hidden" name="action" value="kleer_return_request">';
                echo '<input type="hidden" name="order_id" value="' . esc_attr((string) $orderId) . '">';
                if ($orderKey !== null && $orderKey !== '') {
                    echo '<input type="hidden" name="order_key" value="' . esc_attr($orderKey) . '">';
                }
                wp_nonce_field(self::NONCE_RETURN_REQUEST);
                echo '<label style="display:grid;gap:4px;"><span><strong>Lý do đổi trả *</strong></span><select name="return_reason" required style="padding:10px;border:1px solid #ccc;border-radius:8px;">';
                foreach (self::ALLOWED_REASONS as $key => $label) {
                    echo '<option value="' . esc_attr($key) . '">' . esc_html($label) . '</option>';
                }
                echo '</select></label>';
                echo '<label style="display:grid;gap:4px;"><span><strong>Mô tả chi tiết</strong></span><textarea name="return_description" rows="3" maxlength="1000" placeholder="Mô tả tình trạng sản phẩm hoặc vấn đề gặp phải..." style="padding:10px;border:1px solid #ccc;border-radius:8px;"></textarea></label>';
                echo '<button type="submit" class="button" style="background:#2c4a3e;color:#fff;padding:12px 20px;border:none;border-radius:8px;cursor:pointer;font-weight:600;">Gửi yêu cầu Trả hàng / Hoàn tiền</button>';
                echo '</form>';
            } else {
                echo '<p style="color:#6b7280;">Đơn hàng này đã vượt quá thời hạn đổi trả 7 ngày hoặc đã được hoàn tiền trước đó.</p>';
            }
        } elseif ($status === 'return-requested') {
            echo '<p style="padding:12px;background:#fff3cd;border:1px solid #d97706;border-radius:8px;"><strong>Bước 1/3 hoàn tất:</strong> Yêu cầu trả hàng của bạn đang chờ Quản trị viên KLEER xét duyệt.</p>';
            if ($reasonLabel !== '') {
                echo '<p><strong>Lý do đã gửi:</strong> ' . esc_html($reasonLabel) . '</p>';
            }
        } elseif ($status === 'return-approved') {
            echo '<p style="padding:12px;background:#e8f5ee;border:1px solid #2c4a3e;border-radius:8px;"><strong>Bước 2/3 hoàn tất – Đã được duyệt!</strong> Vui lòng bàn giao kiện hàng cho Đơn vị vận chuyển và nhập Mã vận đơn bên dưới để nhận ngay mã Store Credit 100% giá trị đơn hàng.</p>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:grid;gap:12px;max-width:560px;">';
            echo '<input type="hidden" name="action" value="kleer_return_tracking">';
            echo '<input type="hidden" name="order_id" value="' . esc_attr((string) $orderId) . '">';
            if ($orderKey !== null && $orderKey !== '') {
                echo '<input type="hidden" name="order_key" value="' . esc_attr($orderKey) . '">';
            }
            wp_nonce_field(self::NONCE_RETURN_TRACKING);
            echo '<label style="display:grid;gap:4px;"><span><strong>Đơn vị vận chuyển *</strong></span><select name="return_carrier" required style="padding:10px;border:1px solid #ccc;border-radius:8px;">';
            foreach (self::ALLOWED_CARRIERS as $key => $label) {
                echo '<option value="' . esc_attr($key) . '">' . esc_html($label) . '</option>';
            }
            echo '</select></label>';
            echo '<label style="display:grid;gap:4px;"><span><strong>Mã vận đơn gửi trả * (tối thiểu 6 ký tự)</strong></span><input type="text" name="return_tracking_code" required minlength="6" maxlength="64" pattern="[A-Za-z0-9\-]{6,64}" placeholder="VD: SPXVN20261111" style="padding:10px;border:1px solid #ccc;border-radius:8px;"></label>';
            echo '<button type="submit" class="button" style="background:#2c4a3e;color:#fff;padding:12px 20px;border:none;border-radius:8px;cursor:pointer;font-weight:600;">Xác nhận đã gửi hàng &amp; Nhận Store Credit ngay</button>';
            echo '</form>';
        } elseif ($status === 'refunded' && $couponCode !== '') {
            echo '<div style="padding:18px;background:#ffffff;border:2px dashed #2c4a3e;border-radius:10px;">';
            echo '<p style="margin-top:0;color:#2c4a3e;font-weight:700;">Hoàn tiền tức thì thành công! Mã Store Credit 100% giá trị đơn hàng của bạn:</p>';
            echo '<p style="font-size:1.35rem;font-family:monospace;letter-spacing:1px;padding:10px 14px;background:#f3f4f6;border-radius:6px;display:inline-block;margin:4px 0 12px;">' . esc_html($couponCode) . '</p>';
            echo '<p style="margin:4px 0;"><strong>Mệnh giá:</strong> ' . esc_html(number_format((float) $order->get_total(), 0, ',', '.')) . ' ₫ (dùng 1 lần cho email <code>' . esc_html((string) $order->get_billing_email()) . '</code>)</p>';
            if ($trackingCode !== '') {
                echo '<p style="margin:4px 0;"><strong>Mã vận đơn trả hàng:</strong> ' . esc_html($carrier . ' · ' . $trackingCode) . '</p>';
            }
            echo '<p style="margin-bottom:0;"><a href="' . esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')) . '" style="color:#2c4a3e;font-weight:600;">Dùng mã ngay tại Cửa hàng KLEER →</a></p>';
            echo '</div>';
        }

        echo '</section>';
    }

    /**
     * Đăng ký Meta Box hiển thị thông tin đổi trả & nút Duyệt/Từ chối trên màn hình Admin Order (HPOS + Legacy).
     */
    public function registerAdminReturnMetaBox(): void
    {
        if (!function_exists('add_meta_box')) {
            return;
        }

        $screens = ['shop_order', 'woocommerce_page_wc-orders'];
        foreach ($screens as $screen) {
            add_meta_box(
                'kleer_instant_refund_box',
                'KLEER – Đổi trả & Hoàn tiền nhanh Store Credit',
                [$this, 'renderAdminReturnMetaBox'],
                $screen,
                'side',
                'high'
            );
        }
    }

    /**
     * Nội dung Meta Box trên trang quản trị đơn hàng.
     */
    public function renderAdminReturnMetaBox($postOrOrder): void
    {
        $order = $postOrOrder instanceof \WC_Order
            ? $postOrOrder
            : (is_object($postOrOrder) && isset($postOrOrder->ID) && function_exists('wc_get_order') ? wc_get_order((int) $postOrOrder->ID) : null);

        if (!$order instanceof \WC_Order) {
            echo '<p>Không đọc được thông tin đơn hàng.</p>';
            return;
        }

        $status = $this->normalizeStatus((string) $order->get_status());
        $reason = (string) $order->get_meta(self::META_RETURN_REASON);
        $desc = (string) $order->get_meta(self::META_RETURN_DESCRIPTION);
        $reqAt = (string) $order->get_meta(self::META_RETURN_REQUESTED_AT);
        $carrier = (string) $order->get_meta(self::META_RETURN_CARRIER);
        $tracking = (string) $order->get_meta(self::META_RETURN_TRACKING_CODE);
        $coupon = (string) $order->get_meta(self::META_STORE_CREDIT_COUPON_CODE);

        if ($reason === '' && $tracking === '' && $coupon === '' && !in_array($status, ['return-requested', 'return-approved'], true)) {
            echo '<p style="color:#666;">Đơn hàng chưa có yêu cầu đổi trả.</p>';
            return;
        }

        echo '<p><strong>Trạng thái:</strong> ' . esc_html($status) . '</p>';
        if ($reason !== '') {
            echo '<p><strong>Lý do:</strong> ' . esc_html(self::ALLOWED_REASONS[$reason] ?? $reason) . '</p>';
        }
        if ($desc !== '') {
            echo '<p><strong>Mô tả khách:</strong> ' . esc_html($desc) . '</p>';
        }
        if ($reqAt !== '') {
            echo '<p><strong>Thời điểm gửi:</strong> ' . esc_html($reqAt) . ' UTC</p>';
        }
        if ($tracking !== '') {
            echo '<p><strong>Vận đơn trả:</strong> ' . esc_html(($carrier !== '' ? $carrier . ' – ' : '') . $tracking) . '</p>';
        }
        if ($coupon !== '') {
            echo '<p><strong>Mã Store Credit:</strong> <code>' . esc_html($coupon) . '</code></p>';
        }

        if ($status === 'return-requested') {
            $postUrl = admin_url('admin-post.php');
            $nonceVal = wp_create_nonce(self::NONCE_ADMIN_DECISION);
            echo '<hr><div id="kleer-return-admin-controls" style="display:grid;gap:8px;">';
            echo '<textarea id="kleer-return-admin-note" rows="2" placeholder="Ghi chú duyệt / từ chối (tùy chọn)"></textarea>';
            echo '<div style="display:flex;gap:8px;">';
            echo '<button type="button" class="button button-primary kleer-return-decision-btn" data-decision="approve">Duyệt trả hàng</button>';
            echo '<button type="button" class="button kleer-return-decision-btn" data-decision="reject">Từ chối</button>';
            echo '</div></div>';
            echo '<script>(function(){'
                . 'var box=document.getElementById("kleer-return-admin-controls");if(!box)return;'
                . 'box.querySelectorAll(".kleer-return-decision-btn").forEach(function(btn){'
                . 'btn.addEventListener("click",function(){'
                . 'var f=document.createElement("form");f.method="POST";f.action=' . wp_json_encode($postUrl) . ';'
                . 'var fields={action:"kleer_return_admin_decision",order_id:' . wp_json_encode((string) $order->get_id()) . ',_wpnonce:' . wp_json_encode($nonceVal) . ',decision:btn.getAttribute("data-decision"),admin_note:(document.getElementById("kleer-return-admin-note")||{}).value||""};'
                . 'Object.keys(fields).forEach(function(k){var i=document.createElement("input");i.type="hidden";i.name=k;i.value=fields[k];f.appendChild(i);});'
                . 'document.body.appendChild(f);f.submit();'
                . '});});})();</script>';
        }
    }

    /**
     * Redirect lại trang chi tiết đơn hàng kèm thông báo trạng thái.
     *
     * @param array{ok: bool, code: string, message: string} $result
     */
    private function redirectWithNotice(array $result, int $orderId, ?string $orderKey): void
    {
        $fallback = home_url('/my-account/orders/');
        if (function_exists('wc_get_order')) {
            $order = wc_get_order($orderId);
            if ($order instanceof \WC_Order) {
                $fallback = method_exists($order, 'get_view_order_url') && is_user_logged_in()
                    ? $order->get_view_order_url()
                    : $order->get_checkout_order_received_url();
            }
        }

        $target = wp_get_referer() ?: $fallback;
        $target = remove_query_arg(['kleer_return_ok', 'kleer_return_msg'], $target);
        if ($orderKey !== null && $orderKey !== '' && !str_contains($target, 'key=')) {
            $target = add_query_arg('key', $orderKey, $target);
        }
        $target = add_query_arg([
            'kleer_return_ok' => $result['ok'] ? '1' : '0',
            'kleer_return_msg' => $result['message'],
        ], $target);

        wp_safe_redirect($target);
        exit;
    }

    /**
     * Legacy /contact/ 1-step POST handler (preserved for backward compatibility).
     */
    public function handle(): void
    {
        check_admin_referer('kleer_credit');
        $result = 'credit_received';
        $email = isset($_POST['email']) && is_string($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $tracking = isset($_POST['tracking']) && is_string($_POST['tracking']) ? sanitize_text_field(wp_unslash($_POST['tracking'])) : '';
        $id = isset($_POST['order_id']) && is_scalar($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $reason = isset($_POST['reason']) && is_string($_POST['reason']) ? sanitize_textarea_field(wp_unslash($_POST['reason'])) : '';
        $rate_key = 'kleer_credit_rate_' . hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $email);
        if (!get_transient($rate_key) && is_email($email) && $id && strlen($tracking) >= 4 && strlen($tracking) <= 100) {
            set_transient($rate_key, 1, 5 * MINUTE_IN_SECONDS);
            try {
                (new ReturnRequestService())->request($id, $email, $tracking, $reason);
            } catch (\Throwable $error) {
                if (function_exists('wc_get_logger')) {
                    wc_get_logger()->error('Store credit request failed for order ' . $id, ['source' => 'kleer-credit']);
                }
            }
        }
        wp_safe_redirect(add_query_arg('kleer_notice', $result, home_url(get_page_by_path('doi-tra') ? '/doi-tra/' : '/contact/')));
        exit;
    }

    /**
     * Legacy direct store-credit issuance (preserved for existing CLI test suite `run_credit_tests.php`).
     */
    public function issue(int $id, string $email, string $tracking): bool
    {
        if (!function_exists('wc_get_order') || !class_exists('WC_Coupon')) {
            return false;
        }
        $lock = 'kleer_credit_lock_' . $id;
        if (!add_option($lock, time(), '', false)) {
            return false;
        }
        try {
            $order = wc_get_order($id);
            if (!$order instanceof \WC_Order || !hash_equals(strtolower($order->get_billing_email()), strtolower($email))) {
                return false;
            }
            $completed = $order->get_date_completed();
            $request = $order->get_meta('_kleer_return_request');
            if (!is_array($request) || !in_array($request['status'] ?? '', ['approved', 'issued'], true)) return false;
            $requestedAt = (int) ($request['requested_at'] ?? 0);
            if (!$order->has_status('completed') || !$completed || $completed->getTimestamp() > time() || $requestedAt > time() || $requestedAt < $completed->getTimestamp() || $requestedAt - $completed->getTimestamp() > 7 * DAY_IN_SECONDS || (float) ($request['amount'] ?? 0) !== (float) $order->get_total() || ($request['currency'] ?? '') !== $order->get_currency() || (float) $order->get_total() <= 0 || (float) $order->get_total_refunded() > 0 || $order->get_currency() !== get_woocommerce_currency()) {
                return false;
            }
            $code = 'KLR-CREDIT-' . $id . '-' . substr(hash_hmac('sha256', 'kleer-credit|' . $id, wp_salt('auth')), 0, 20);
            $coupon_id = (int) $order->get_meta('_kleer_credit_coupon_id');
            if (!$coupon_id) {
                $coupon_id = (int) wc_get_coupon_id_by_code($code);
            }
            if ($coupon_id && $order->get_meta('_kleer_credit_email_sent')) {
                return true;
            }
            $coupon = new \WC_Coupon($coupon_id ?: '');
            if (!$coupon_id) {
                $coupon->set_code($code);
                $coupon->set_discount_type('fixed_cart');
                $coupon->set_amount($order->get_total());
                $coupon->set_usage_limit(1);
                $coupon->set_usage_limit_per_user(1);
                $coupon->set_individual_use(true);
                $coupon->set_email_restrictions([$order->get_billing_email()]);
                $coupon->set_description('KLEER Store Credit for order #' . $id);
                $coupon->update_meta_data('_kleer_credit_order_id', $id);
                $coupon_id = $coupon->save();
                if (!$coupon_id) {
                    throw new \RuntimeException('Unable to persist store credit coupon');
                }
            }
            $order->update_meta_data('_kleer_credit_coupon_id', $coupon_id);
            $order->update_meta_data('_kleer_return_tracking', $tracking);
            $order->update_meta_data(self::META_RETURN_TRACKING_CODE, $tracking);
            $order->update_meta_data(self::META_STORE_CREDIT_COUPON_CODE, $coupon->get_code());
            $request['status'] = 'issued';
            $request['issued_at'] = $request['issued_at'] ?? time();
            $order->update_meta_data('_kleer_return_request', $request);
            $order->save();
            $sent = wp_mail($order->get_billing_email(), 'KLEER · Store Credit đơn #' . $id, sprintf("Mã Store Credit: %s\nGiá trị: %s %s\nMã dùng một lần, áp dụng với email đặt hàng.\nMua sắm: %s", $coupon->get_code(), $order->get_total(), $order->get_currency(), wc_get_page_permalink('shop')));
            if ($sent) {
                $order->update_meta_data('_kleer_credit_email_sent', time());
                $order->save();
                $order->add_order_note('KLEER Store Credit issued; coupon ID ' . $coupon_id . '. Return tracking: ' . $tracking);
            }
            return $sent;
        } finally {
            delete_option($lock);
        }
    }
}
