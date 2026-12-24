<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کنترل سبد روی کارت محصول: بعد از افزودن، دکمه به «حذف از سبد» + کم/زیاد کردن تعداد تبدیل می‌شود.
 * (تعداد از ۱ کمتر نمی‌شود؛ برای حذف از دکمه‌ی حذف استفاده می‌شود.)
 */
class CB_Cart {

	public static function init() {
		foreach ( array( 'state', 'set', 'remove' ) as $a ) {
			add_action( 'wp_ajax_cb_cart_' . $a, array( __CLASS__, $a ) );
			add_action( 'wp_ajax_nopriv_cb_cart_' . $a, array( __CLASS__, $a ) );
		}
	}

	private static function cart() {
		if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || ! WC()->cart ) ) {
			wc_load_cart();
		}
		return WC()->cart;
	}

	private static function snapshot() {
		$cart  = self::cart();
		$items = array();
		if ( $cart ) {
			foreach ( $cart->get_cart() as $key => $it ) {
				if ( ! empty( $it['variation_id'] ) ) {
					continue; // محصولات چندگزینه‌ای با «انتخاب گزینه‌ها» می‌مانند
				}
				$items[ (string) $it['product_id'] ] = array(
					'key' => (string) $key,
					'qty' => (int) $it['quantity'],
				);
			}
		}
		return array( 'items' => (object) $items, 'count' => $cart ? (int) $cart->get_cart_contents_count() : 0 );
	}

	public static function state() {
		wp_send_json_success( self::snapshot() );
	}

	private static function key() {
		$k = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return preg_match( '/^[a-f0-9]{32}$/', $k ) ? $k : '';
	}

	public static function set() {
		$cart = self::cart();
		$key  = self::key();
		$qty  = isset( $_POST['qty'] ) ? (int) $_POST['qty'] : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$qty  = max( 1, min( 999, $qty ) ); // صفر ممکن نیست
		if ( ! $cart || '' === $key || ! $cart->get_cart_item( $key ) ) {
			wp_send_json_error( array( 'message' => 'این محصول در سبد نیست.' ) );
		}

		$item    = $cart->get_cart_item( $key );
		$product = $item['data'];
		if ( $product && $product->managing_stock() && ! $product->backorders_allowed() && null !== $product->get_stock_quantity() && $qty > (int) $product->get_stock_quantity() ) {
			wp_send_json_error( array( 'message' => 'موجودی این محصول بیشتر از این نیست.', 'state' => self::snapshot() ) );
		}

		$cart->set_quantity( $key, $qty, true );
		wp_send_json_success( self::snapshot() );
	}

	public static function remove() {
		$cart = self::cart();
		$key  = self::key();
		if ( $cart && '' !== $key ) {
			$cart->remove_cart_item( $key );
		}
		wp_send_json_success( self::snapshot() );
	}
}
