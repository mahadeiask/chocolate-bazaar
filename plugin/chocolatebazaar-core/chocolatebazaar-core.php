<?php
/**
 * Plugin Name: Chocolate Bazaar Core
 * Description: افزونه اختصاصی فروشگاه چاکلت بازار: درگاه کارت‌به‌کارت، وضعیت‌های سفارش، قیمت تقریبی و ...
 * Version: 1.2.0
 * Author: Chocolate Bazaar
 * Text Domain: chocolatebazaar-core
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CB_CORE_VERSION', '1.2.0' );
define( 'CB_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CB_CORE_URL', plugin_dir_url( __FILE__ ) );

// پشتیبانی از صفحه پرداخت بلوکی ووکامرس
add_action( 'woocommerce_blocks_loaded', 'cb_core_register_blocks_support' );
function cb_core_register_blocks_support() {
	if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once CB_CORE_PATH . 'includes/class-cb-gateway-blocks.php';
	add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
		$registry->register( new CB_Gateway_Blocks() );
	} );
}


// سازگاری با HPOS (جداول سفارش ووکامرس)
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>افزونه Chocolate Bazaar Core برای کار کردن به ووکامرس نیاز دارد.</p></div>';
		} );
		return;
	}

	require_once CB_CORE_PATH . 'includes/class-cb-order-status.php';
	require_once CB_CORE_PATH . 'includes/class-cb-gateway-card.php';
	require_once CB_CORE_PATH . 'includes/class-cb-price-notice.php';
	require_once CB_CORE_PATH . 'includes/class-cb-assets.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-locations.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-users.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-otp.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-email.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-settings.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth-ajax.php';
	require_once CB_CORE_PATH . 'includes/auth/class-cb-auth.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-store-settings.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-store-filters.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-contact.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-store-checkout.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-account.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-invoice.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-receipt.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-setup.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-search.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-cart.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-manager.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-manager-ui.php';
	require_once CB_CORE_PATH . 'includes/store/class-cb-manager-actions.php';

	CB_Order_Status::init();
	CB_Price_Notice::init();
	CB_Assets::init();
	CB_Gateway_Card::init();
	CB_Auth::init();
	CB_Store_Settings::init();
	CB_Store_Filters::init();
	CB_Contact::init();
	CB_Store_Checkout::init();
	CB_Account::init();
	CB_Invoice::init();
	CB_Receipt::init();
	CB_Setup::init();
	CB_Search::init();
	CB_Cart::init();
	CB_Manager::init();

	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'CB_Gateway_Card';
		return $gateways;
	} );
}, 20 );
