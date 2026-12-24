<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CB_Assets {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	public static function enqueue() {
		wp_enqueue_style( 'cb-core', CB_CORE_URL . 'assets/css/cb-core.css', array(), filemtime( CB_CORE_PATH . 'assets/css/cb-core.css' ) );

		if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'view-order' ) ) ) {
			wp_enqueue_script( 'cb-core', CB_CORE_URL . 'assets/js/cb-core.js', array(), filemtime( CB_CORE_PATH . 'assets/js/cb-core.js' ), true );
		}
	}
}
