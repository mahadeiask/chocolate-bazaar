<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * قیمت‌های سایت تقریبی هستند و قیمت نهایی در فاکتور تایید می‌شود.
 */
class CB_Price_Notice {

	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'append_label' ), 20, 2 );
		add_filter( 'woocommerce_price_format', array( __CLASS__, 'price_format' ), 20 );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'notice' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'notice' ), 5 );
		add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'prepend_to_block' ), 10, 1 );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'prepend_to_block' ), 10, 1 );
	}

	/** بین عدد و واحد پول فاصله‌ی نشکن گذاشته می‌شود (مثل ۱,۹۰۰,۰۰۰ ریال) */
	public static function price_format( $format ) {
		$pos = get_option( 'woocommerce_currency_pos', 'left' );
		if ( 'right' === $pos ) {
			return '%2$s&nbsp;%1$s';
		}
		if ( 'left' === $pos ) {
			return '%1$s&nbsp;%2$s';
		}
		return $format;
	}

	public static function append_label( $html, $product ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || '' === $html || ! apply_filters( 'cb_show_approx_label', true ) ) {
			return $html;
		}
		return $html . ' <span class="cb-approx">(قیمت تقریبی)</span>';
	}

	public static function html() {
		return '<div class="cb-note">قیمت‌های نمایش داده‌شده تقریبی است. قیمت نهایی پس از بررسی سفارش، در فاکتور برای شما تایید می‌شود.</div>';
	}

	public static function notice() {
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function prepend_to_block( $content ) {
		if ( is_admin() ) {
			return $content;
		}
		return self::html() . $content;
	}
}
