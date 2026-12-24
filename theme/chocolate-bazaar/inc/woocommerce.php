<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* همه‌ی استایل‌های ووکامرس را خود قالب می‌دهد */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
add_filter( 'woocommerce_show_page_title', '__return_false' );

add_action( 'init', function () {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	add_action( 'woocommerce_shop_loop_item_title', 'cbt_loop_category', 5 );
	add_action( 'woocommerce_single_product_summary', 'cbt_single_trust', 45 );
} );

add_filter( 'loop_shop_per_page', function () {
	return 12;
}, 20 );
add_filter( 'loop_shop_columns', function () {
	return 3;
} );

add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );

add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) {
	$d['delimiter']   = '<span class="cbt-bc-sep">‹</span>';
	$d['wrap_before'] = '<nav class="cbt-breadcrumb" aria-label="مسیر">';
	$d['wrap_after']  = '</nav>';
	$d['home']        = 'خانه';
	return $d;
} );

add_filter( 'woocommerce_sale_flash', function () {
	return '<span class="onsale">تخفیف</span>';
} );

add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) {
	if ( $product->is_type( 'variable' ) ) {
		return 'انتخاب گزینه‌ها';
	}
	if ( ! $product->is_in_stock() ) {
		return 'ناموجود';
	}
	return 'افزودن به سبد';
}, 20, 2 );

add_filter( 'woocommerce_product_single_add_to_cart_text', function () {
	return 'افزودن به سبد خرید';
} );

add_filter( 'woocommerce_pagination_args', function ( $a ) {
	$a['prev_text'] = 'قبلی';
	$a['next_text'] = 'بعدی';
	return $a;
} );

/* تعداد سبد در هدر (به‌روزرسانی با ایجکس) */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['span.cbt-cart-count'] = cbt_cart_count_html();
	return $f;
} );

/** نام دسته‌بندی بالای عنوان کارت محصول */
function cbt_loop_category() {
	$terms = get_the_terms( get_the_ID(), 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}
	$default = (int) get_option( 'default_product_cat' );
	foreach ( $terms as $t ) {
		if ( (int) $t->term_id !== $default ) {
			echo '<span class="cbt-card__cat">' . esc_html( $t->name ) . '</span>';
			return;
		}
	}
}

/** مزیت‌ها زیر دکمه‌ی افزودن به سبد در صفحه‌ی محصول */
function cbt_single_trust() {
	echo '<ul class="cbt-trustlist">'
		. '<li>' . cbt_icon( 'card' ) . '<span>پرداخت کارت‌به‌کارت پس از تأیید قیمت نهایی</span></li>'
		. '<li>' . cbt_icon( 'shield' ) . '<span>قیمت نهایی در فاکتور برای شما تأیید می‌شود</span></li>'
		. '<li>' . cbt_icon( 'truck' ) . '<span>ارسال به سراسر ایران</span></li>'
		. '</ul>';
}
