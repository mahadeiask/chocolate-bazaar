<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => 'منوی اصلی (هدر)',
		'footer1' => 'منوی پایین سایت - ستون اول',
		'footer2' => 'منوی پایین سایت - ستون دوم',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'cbt-main', CBT_URI . '/assets/css/main.css', array(), filemtime( CBT_DIR . '/assets/css/main.css' ) );
	wp_enqueue_script( 'cbt-main', CBT_URI . '/assets/js/main.js', array(), filemtime( CBT_DIR . '/assets/js/main.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'cbt-main', 'window.cbtCfg = ' . wp_json_encode( array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) ) . ';', 'before' );

	$font = (string) cbt_opt( 'general', 'font_url', '' );
	if ( '' !== $font ) {
		$css = '@font-face{font-family:"CBFont";src:url("' . esc_url_raw( $font ) . '") format("woff2");font-weight:100 900;font-display:swap}:root{--cbt-font:"CBFont","Vazirmatn","IRANSans",Tahoma,sans-serif}';
		wp_add_inline_style( 'cbt-main', $css );
	}
}, 20 );

/* سبک‌تر شدن صفحه */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
} );

add_filter( 'body_class', function ( $c ) {
	$c[] = 'cbt';
	return $c;
} );

add_filter( 'excerpt_length', function () {
	return 30;
}, 99 );
add_filter( 'excerpt_more', function () {
	return '…';
} );

/* قالب فارسی و راست‌چین است: dir="rtl" همیشه یک‌بار روی html قرار می‌گیرد */
add_filter( 'language_attributes', function ( $out ) {
	if ( false === strpos( $out, 'dir=' ) ) {
		$out .= ' dir="rtl"';
	}
	return $out;
} );

/*
 * صفحه اصلی همیشه با front-page.php نمایش داده شود؛ حتی اگر برگه‌ی قدیمی روی قالب
 * «المنتور تمام‌عرض / Canvas» مانده باشد.
 */
add_filter( 'template_include', function ( $template ) {
	if ( is_front_page() && ! is_embed() && ! isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$file = CBT_DIR . '/front-page.php';
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
}, 99 );

/* آیکن‌ها و نوار پایین موبایل از طریق wp_footer (با هر فوتری کار می‌کند) */
add_action( 'wp_footer', 'cbt_icons_sprite', 1 );
add_action( 'wp_footer', 'cbt_bottomnav', 2 );
