<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * پشتیبانی درگاه کارت‌به‌کارت از صفحه پرداخت بلوکی ووکامرس
 */
final class CB_Gateway_Blocks extends AbstractPaymentMethodType {

	protected $name = 'cb_card_to_card';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_cb_card_to_card_settings', array() );
	}

	public function is_active() {
		$enabled = isset( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
		$card    = isset( $this->settings['card_number'] ) ? $this->settings['card_number'] : '';
		return $enabled && 16 === strlen( CB_Gateway_Card::digits( $card ) );
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'cb-gateway-blocks',
			CB_CORE_URL . 'assets/js/cb-blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			filemtime( CB_CORE_PATH . 'assets/js/cb-blocks.js' ),
			true
		);
		return array( 'cb-gateway-blocks' );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : 'کارت‌به‌کارت',
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : '',
			'supports'    => array( 'products' ),
		);
	}
}
