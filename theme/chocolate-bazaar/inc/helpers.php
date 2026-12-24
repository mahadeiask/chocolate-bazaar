<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** خواندن تنظیمات افزونه Chocolate Bazaar Core (اگر فعال نباشد، مقدار پیش‌فرض) */
function cbt_opt( $group, $key, $default = '' ) {
	return function_exists( 'cb_opt' ) ? cb_opt( $group, $key, $default ) : $default;
}

function cbt_has_woo() {
	return class_exists( 'WooCommerce' );
}

function cbt_shop_url() {
	return cbt_has_woo() ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

/** مهمان: صفحه‌ی ورود؛ وارد شده: حساب کاربری */
function cbt_account_url() {
	if ( ! is_user_logged_in() && class_exists( 'CB_Auth' ) ) {
		return CB_Auth::login_url();
	}
	return cbt_has_woo() ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
}

/** متن دکمه‌ی حساب در هدر */
function cbt_account_label() {
	return is_user_logged_in() ? 'حساب کاربری' : 'ورود / ثبت‌نام';
}

function cbt_cart_url() {
	return cbt_has_woo() ? wc_get_cart_url() : home_url( '/' );
}

function cbt_cart_count() {
	return ( cbt_has_woo() && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

function cbt_cart_count_html() {
	$n = cbt_cart_count();
	return '<span class="cbt-cart-count" data-n="' . (int) $n . '">' . (int) $n . '</span>';
}

/** صفحه با المنتور ساخته شده؟ */
function cbt_is_elementor_page() {
	if ( ! did_action( 'elementor/loaded' ) || ! is_singular() ) {
		return false;
	}
	try {
		$doc = \Elementor\Plugin::$instance->documents->get( get_the_ID() );
		return $doc && $doc->is_built_with_elementor();
	} catch ( \Throwable $e ) {
		return false;
	}
}

/* ---------- آیکن‌ها ---------- */

function cbt_icons() {
	return array(
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
		'cart'      => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.4a2 2 0 0 0 2-1.5L20.5 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
		'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'pin'       => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'filter'    => '<path d="M4 6h16M7 12h10M10 18h4"/>',
		'home'      => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
		'shop'      => '<path d="M5 8h14l-1 12H6L5 8zM9 8a3 3 0 0 1 6 0"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/><circle cx="17" cy="7" r=".8" fill="currentColor"/>',
		'telegram'  => '<path d="M21 4 3 11l5.5 2L18 7l-7 7.5V19l3-3 4 3z"/>',
		'whatsapp'  => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7L4 20z"/><path d="M9 9c0 3 3 6 6 6l1-1.5-2-1-1 .8c-1-.5-2-1.5-2.5-2.5l.8-1-1-2z"/>',
		'card'      => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/>',
		'truck'     => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
		'shield'    => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="m9 12 2 2 4-4"/>',
		'support'   => '<path d="M4 14v-2a8 8 0 0 1 16 0v2M4 14h3v5H5a1 1 0 0 1-1-1v-4zM20 14h-3v5h2a1 1 0 0 0 1-1v-4z"/>',
		'heart'     => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'arrow'     => '<path d="m15 6-6 6 6 6"/>',
		'gift'      => '<rect x="4" y="10" width="16" height="10" rx="1"/><path d="M3 7h18v3H3zM12 7v13"/><path d="M12 7c-2-3-5-3-5-1s3 1 5 1zM12 7c2-3 5-3 5-1s-3 1-5 1z"/>',
	);
}

function cbt_icon( $name, $class = '' ) {
	return '<svg class="cbt-i ' . esc_attr( $class ) . '" aria-hidden="true" focusable="false"><use href="#i-' . esc_attr( $name ) . '"></use></svg>';
}

function cbt_icons_sprite() {
	echo '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">';
	foreach ( cbt_icons() as $id => $paths ) {
		echo '<symbol id="i-' . esc_attr( $id ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</symbol>'; // phpcs:ignore WordPress.Security.EscapeOutput -- مقدار ثابت
	}
	echo '</svg>';
}

/** تصویر شکلات گازخورده برای حالت‌های خالی و ۴۰۴ */
function cbt_art() {
	static $n = 0;
	$n++;
	$m = 'cbm' . $n;
	$g = 'cbg' . $n;
	echo '<svg class="cbt-art" viewBox="0 0 220 160" role="img" aria-label="شکلات"><defs>'
		. '<linearGradient id="' . $g . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7a4a30"/><stop offset="1" stop-color="#3b2417"/></linearGradient>'
		. '<mask id="' . $m . '"><rect width="220" height="160" fill="#fff"/><circle cx="168" cy="38" r="15" fill="#000"/><circle cx="150" cy="26" r="10" fill="#000"/><circle cx="182" cy="56" r="9" fill="#000"/></mask>'
		. '</defs><g transform="rotate(-8 110 80)" mask="url(#' . $m . ')">'
		. '<rect x="40" y="26" width="140" height="108" rx="12" fill="url(#' . $g . ')"/>'
		. '<g fill="#8a5a3c" opacity=".55"><rect x="50" y="36" width="28" height="22" rx="5"/><rect x="82" y="36" width="28" height="22" rx="5"/><rect x="114" y="36" width="28" height="22" rx="5"/><rect x="146" y="36" width="24" height="22" rx="5"/>'
		. '<rect x="50" y="62" width="28" height="22" rx="5"/><rect x="82" y="62" width="28" height="22" rx="5"/><rect x="114" y="62" width="28" height="22" rx="5"/><rect x="146" y="62" width="24" height="22" rx="5"/></g>'
		. '<path d="M40 96h140v26a12 12 0 0 1-12 12H52a12 12 0 0 1-12-12z" fill="#c9a24a"/>'
		. '<path d="M40 96h140" stroke="#e8d3a0" stroke-width="3"/>'
		. '</g></svg>';
}

/** لوگو یا نام سایت */
function cbt_logo() {
	$logo = (string) cbt_opt( 'general', 'logo', '' );
	if ( '' === $logo && has_custom_logo() ) {
		return get_custom_logo();
	}
	$name = esc_html( get_bloginfo( 'name' ) );
	if ( '' !== $logo ) {
		return '<a class="cbt-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" height="48"></a>';
	}
	return '<a class="cbt-logo cbt-logo--text" href="' . esc_url( home_url( '/' ) ) . '" rel="home"><span class="cbt-logo__mark">' . cbt_icon( 'gift' ) . '</span><span>' . $name . '</span></a>';
}

/** دسته‌های اصلی محصولات (بدون «دسته‌بندی نشده») */
function cbt_top_categories( $number = 0 ) {
	if ( ! cbt_has_woo() ) {
		return array();
	}
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'number'     => $number,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/** منوی پیش‌فرض (وقتی هنوز منویی در پیشخوان ساخته نشده) */
function cbt_fallback_menu() {
	echo '<ul class="cbt-menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">خانه</a></li>';
	echo '<li><a href="' . esc_url( cbt_shop_url() ) . '">فروشگاه</a></li>';
	foreach ( cbt_top_categories( 6 ) as $t ) {
		$link = get_term_link( $t );
		if ( ! is_wp_error( $link ) ) {
			echo '<li><a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a></li>';
		}
	}
	echo '</ul>';
}

/** پیشنهاد دسته‌بندی‌ها در صفحه‌های خالی */
function cbt_suggest_categories() {
	$terms = cbt_top_categories( 6 );
	if ( empty( $terms ) ) {
		return;
	}
	echo '<div class="cbt-suggest"><span>دسته‌بندی‌های پیشنهادی:</span>';
	foreach ( $terms as $t ) {
		$link = get_term_link( $t );
		if ( ! is_wp_error( $link ) ) {
			echo '<a class="cbt-chip" href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a>';
		}
	}
	echo '</div>';
}

/** عنوان قابل ویرایش: | = خط بعد، {{متن}} = رنگ طلایی */
function cbt_rich_title( $text ) {
	$t = esc_html( (string) $text );
	$t = str_replace( '|', '<br>', $t );
	return preg_replace( '/\{\{(.*?)\}\}/u', '<em>$1</em>', $t );
}

/** نوار پایین موبایل (از طریق wp_footer تا با هر فوتری کار کند) */
function cbt_bottomnav() {
	?>
	<nav class="cbt-bottomnav" aria-label="ناوبری سریع">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo cbt_icon( 'home' ); // phpcs:ignore ?><span>خانه</span></a>
		<a href="<?php echo esc_url( cbt_shop_url() ); ?>"><?php echo cbt_icon( 'shop' ); // phpcs:ignore ?><span>فروشگاه</span></a>
		<a href="<?php echo esc_url( cbt_cart_url() ); ?>" class="cbt-cartlink"><?php echo cbt_icon( 'cart' ); // phpcs:ignore ?><?php echo cbt_cart_count_html(); // phpcs:ignore ?><span>سبد خرید</span></a>
		<a href="<?php echo esc_url( cbt_account_url() ); ?>"><?php echo cbt_icon( 'user' ); // phpcs:ignore ?><span><?php echo is_user_logged_in() ? 'حساب من' : 'ورود'; ?></span></a>
	</nav>
	<?php
}

/**
 * پس‌زمینه‌ی محصولات پشت لایه‌ی شیشه‌ای: ۵ ردیف (cb-strip) × ۳ محصول (cb-product)
 * $orderby: popularity یا date | $offset: چرخش تصویرها تا دو کادر یکسان نباشند
 */
function cbt_strip_area( $orderby = 'popularity', $offset = 0 ) {
	if ( ! cbt_has_woo() || ! apply_filters( 'cbt_glass_strips', true ) ) {
		return '';
	}
	$ids  = wc_get_products( array( 'status' => 'publish', 'limit' => 15, 'orderby' => $orderby, 'order' => 'DESC', 'return' => 'ids' ) );
	$imgs = array();
	foreach ( $ids as $id ) {
		$url = get_the_post_thumbnail_url( $id, 'woocommerce_thumbnail' );
		if ( $url ) {
			$imgs[] = array( 'url' => $url, 'link' => get_permalink( $id ), 'alt' => get_the_title( $id ) );
		}
	}
	if ( ! $imgs ) {
		return '';
	}
	$n = count( $imgs );
	if ( $offset ) {
		$o    = $offset % $n;
		$imgs = array_merge( array_slice( $imgs, $o ), array_slice( $imgs, 0, $o ) );
	}

	$html = '<div class="cb-strip-area">';
	$i    = 0;
	for ( $row = 0; $row < 5; $row++ ) {
		$html .= '<div class="cb-strip"><div class="cb-strip-inner">';
		for ( $c = 0; $c < 3; $c++ ) {
			$p     = $imgs[ $i % $n ];
			$i++;
			$html .= '<a href="' . esc_url( $p['link'] ) . '" class="cb-product" tabindex="-1"><img src="' . esc_url( $p['url'] ) . '" alt="' . esc_attr( $p['alt'] ) . '" loading="lazy" decoding="async"></a>';
		}
		$html .= '</div></div>';
	}
	return $html . '</div>';
}

/** رنگ نوشته‌ی مناسب روی یک رنگ زمینه (سفید یا تیره) */
function cbt_contrast( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return '#25150d';
	}
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	return ( ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 150 ) ? '#25150d' : '#ffffff';
}

/** اسلایدهای فعال بنر بالای صفحه (تنظیم‌شده در پیشخوان) */
function cbt_hero_slides() {
	$out = array();
	if ( '1' !== (string) cbt_opt( 'home', 'slider_on', '1' ) ) {
		return $out;
	}
	for ( $n = 1; $n <= 6; $n++ ) {
		if ( '1' !== (string) cbt_opt( 'home', 'slide' . $n . '_on', '0' ) ) {
			continue;
		}
		$img   = (string) cbt_opt( 'home', 'slide' . $n . '_image', '' );
		$title = (string) cbt_opt( 'home', 'slide' . $n . '_title', '' );
		$text  = (string) cbt_opt( 'home', 'slide' . $n . '_text', '' );
		if ( '' === $img && '' === $title && '' === $text ) {
			continue;
		}
		$color = sanitize_hex_color( (string) cbt_opt( 'home', 'slide' . $n . '_btn_color', '' ) );
		$color = $color ? $color : '#c9a24a';
		$url   = (string) cbt_opt( 'home', 'slide' . $n . '_btn_url', '' );
		$out[] = array(
			'image'    => $img,
			'title'    => $title,
			'text'     => $text,
			'btn_text' => (string) cbt_opt( 'home', 'slide' . $n . '_btn_text', '' ),
			'btn_url'  => '' !== $url ? $url : cbt_shop_url(),
			'color'    => $color,
			'ink'      => cbt_contrast( $color ),
		);
	}
	return $out;
}

/** اسلایدر بنر بالای صفحه */
function cbt_hero_slider( $slides ) {
	$n    = count( $slides );
	$auto = max( 0, min( 30, (int) cbt_opt( 'home', 'slider_autoplay', 6 ) ) );
	echo '<section class="cbt-heroslider" data-cbt-heroslider data-autoplay="' . (int) $auto . '" aria-roledescription="carousel" aria-label="بنرهای اصلی">';
	echo '<div class="cbt-heroslider__track">';
	foreach ( $slides as $i => $s ) {
		$tag = ( 0 === $i ) ? 'h1' : 'h2';
		echo '<div class="cbt-slide' . ( 0 === $i ? ' is-active' : '' ) . '" role="group" aria-roledescription="slide" aria-label="' . (int) ( $i + 1 ) . ' از ' . (int) $n . '"' . ( 0 === $i ? '' : ' aria-hidden="true"' ) . '>';
		if ( '' !== $s['image'] ) {
			echo '<img class="cbt-slide__bg" src="' . esc_url( $s['image'] ) . '" alt="" decoding="async"' . ( 0 === $i ? ' fetchpriority="high"' : ' loading="lazy"' ) . '>';
		}
		echo '<span class="cbt-slide__shade"></span><div class="cbt-container cbt-slide__inner"><div class="cbt-slide__text">';
		if ( '' !== $s['title'] ) {
			echo '<' . $tag . ' class="cbt-slide__title">' . cbt_rich_title( $s['title'] ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escape در cbt_rich_title
		}
		if ( '' !== $s['text'] ) {
			echo '<p>' . esc_html( $s['text'] ) . '</p>';
		}
		if ( '' !== $s['btn_text'] ) {
			echo '<a class="cbt-btn cbt-slide__btn" href="' . esc_url( $s['btn_url'] ) . '" style="--btn:' . esc_attr( $s['color'] ) . ';--ink:' . esc_attr( $s['ink'] ) . '">' . esc_html( $s['btn_text'] ) . '</a>';
		}
		echo '</div></div></div>';
	}
	echo '</div>';
	if ( $n > 1 ) {
		echo '<button type="button" class="cbt-slide-arrow cbt-slide-arrow--prev" data-dir="prev" aria-label="اسلاید قبلی">' . cbt_icon( 'arrow' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<button type="button" class="cbt-slide-arrow cbt-slide-arrow--next" data-dir="next" aria-label="اسلاید بعدی">' . cbt_icon( 'arrow' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="cbt-slide-dots" role="tablist" aria-label="انتخاب اسلاید">';
		for ( $i = 0; $i < $n; $i++ ) {
			echo '<button type="button" role="tab" data-i="' . (int) $i . '" aria-label="اسلاید ' . (int) ( $i + 1 ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '"></button>';
		}
		echo '</div><span class="cbt-heroslider__bar" aria-hidden="true"></span>';
	}
	echo '</section>';
}
