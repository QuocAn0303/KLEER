<?php
/**
 * Khai bao va kich hoat cac phuong thuc thanh toan truyen thong.
 *
 * @package Kleer_Payments
 */

namespace Kleer_Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Quan ly COD (cod) va chuyen khoan ngan hang (bacs).
 *
 * COD va BACS la gateway co san cua WooCommerce, khong can tich hop API gi.
 * Plugin chi dat nhan ten tieng Viet va bat chung cho luon nhin thay duoc.
 */
class Gateways {

	/**
	 * Dich vu cau hinh tai khoan ngan hang.
	 *
	 * @var Bank_Account
	 */
	private Bank_Account $bank_account;

	public function __construct() {
		$this->bank_account = new Bank_Account();
	}

	/**
	 * Dang ky cac hook cau hinh.
	 */
	public function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateways' ) );
		add_action( 'admin_notices', array( $this, 'render_config_notice' ) );
	}

	/**
	 * Them gateway VietQR vao danh sach phuong thuc thanh toan.
	 *
	 * Gateway nay chi giu pham vi hien thi cau hinh; phan QR that su duoc
	 * ve tren trang cam on don boi class ThankYou_QR.
	 *
	 * @param array<int, mixed> $gateways Danh sach gateway hien tai.
	 * @return array<int, mixed>
	 */
	public function register_gateways( $gateways ) {
		if ( ! is_array( $gateways ) ) {
			return $gateways;
		}

		if ( class_exists( 'WC_Payment_Gateway' ) ) {
			require_once KLEER_PAYMENTS_DIR . 'includes/class-vietqr-settings.php';
			require_once KLEER_PAYMENTS_DIR . 'includes/class-vnpay-gateway.php';
			$gateways[] = VietQR_Settings::class;
			$gateways[] = VNPay_Gateway::class;
		}

		return $gateways;
	}

	/**
	 * Dat mac dinh cho COD va BACS. Chi chay mot lan khi kich hoat plugin.
	 *
	 * Khong ghi de trong vong lap thuong de admin van toan quyen tu chinh.
	 */
	public static function apply_gateway_defaults(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		update_option(
			'woocommerce_cod_settings',
			array(
				'enabled'      => 'yes',
				'title'        => __( 'Thanh toán khi nhận hàng (COD)', 'kleer-payments' ),
				'description'  => __( 'Bạn thanh toán tiền mặt cho nhân viên giao hàng khi nhận sản phẩm.', 'kleer-payments' ),
				'instructions' => __( 'Khách trả tiền mặt khi nhận hàng.', 'kleer-payments' ),
				'enable_for_methods' => array(),
				// COD chi hien khi gio hang can van chuyen; shop chua cau hinh phuong thuc ship (L06)
				// thi gio hang bi coi la "khong can ship" va COD bi an. Dat 'yes' de COD luon hien.
				'enable_for_virtual'  => 'yes',
			)
		);

		update_option(
			'woocommerce_bacs_settings',
			array(
				'enabled'      => 'yes',
				'title'        => __( 'Chuyển khoản ngân hàng (QR VietQR)', 'kleer-payments' ),
				'description'  => __( 'Chuyển khoản qua số tài khoản của KLEER. Mã QR VietQR sẽ hiển thị ở trang cảm ơn đơn hàng.', 'kleer-payments' ),
				'instructions' => '',
			)
		);
	}

	/**
	 * Canh bao trong trang quan tri neu chua cau hinh tai khoan.
	 */
	public function render_config_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || false === strpos( (string) $screen->id, 'woocommerce_page_wc-settings' ) ) {
			return;
		}

		if ( $this->bank_account->is_configured() ) {
			return;
		}

		$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . Bank_Account::GATEWAY_ID );

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'KLEER Payments: chua cau hinh so tai khoan, Bank BIN va ma vung nen QR chua the sinh.', 'kleer-payments' );
		echo ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Cau hinh ngay', 'kleer-payments' ) . '</a>';
		echo '</p></div>';
	}
}