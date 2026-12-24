<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * راه‌اندازی سریع: ساخت صفحه‌های پیش‌فرض و منوهای هدر/فوتر + شورت‌کد [cb_contact_info]
 */
class CB_Setup {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 12 );
		add_action( 'admin_post_cb_setup_pages', array( __CLASS__, 'create_pages' ) );
		add_action( 'admin_post_cb_setup_menus', array( __CLASS__, 'create_menus' ) );
		add_shortcode( 'cb_contact_info', array( __CLASS__, 'contact_info' ) );
	}

	public static function menu() {
		add_submenu_page( 'cb-store', 'راه‌اندازی صفحه‌ها و منو', 'راه‌اندازی صفحه‌ها و منو', 'manage_options', 'cb-store-setup', array( __CLASS__, 'page' ) );
	}

	/** اطلاعات تماس از «تنظیمات عمومی» */
	public static function contact_info() {
		$rows = array(
			array( 'تلفن', (string) cb_opt( 'general', 'phone', '' ) ),
			array( 'ایمیل', (string) cb_opt( 'general', 'email', '' ) ),
			array( 'آدرس', (string) cb_opt( 'general', 'address', '' ) ),
			array( 'ساعت کاری', (string) cb_opt( 'general', 'hours', '' ) ),
			array( 'اینستاگرام', (string) cb_opt( 'general', 'instagram', '' ) ),
			array( 'تلگرام', (string) cb_opt( 'general', 'telegram', '' ) ),
			array( 'واتساپ', (string) cb_opt( 'general', 'whatsapp', '' ) ),
		);
		$out = '<ul class="cbt-infolist">';
		foreach ( $rows as $r ) {
			if ( '' === $r[1] ) {
				continue;
			}
			$val = esc_html( $r[1] );
			if ( 0 === strpos( $r[1], 'http' ) ) {
				$val = '<a href="' . esc_url( $r[1] ) . '" target="_blank" rel="noopener">' . esc_html( $r[0] ) . '</a>';
			}
			$out .= '<li><strong>' . esc_html( $r[0] ) . ':</strong> <span>' . $val . '</span></li>';
		}
		return $out . '</ul>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pages = self::existing();
		?>
		<div class="wrap" dir="rtl">
			<h1>راه‌اندازی صفحه‌ها و منو</h1>
			<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success"><p>انجام شد: <?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['done'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
			<?php endif; ?>

			<h2>۱) صفحه‌های پیش‌فرض</h2>
			<p>صفحه‌های «تماس با ما»، «ارتباط با ما»، «راهنمای سایت»، «قوانین وب‌سایت و خرید» و «حریم خصوصی» ساخته می‌شود. صفحه‌ای که از قبل با همین نامک وجود داشته باشد دست‌نخورده می‌ماند. متن‌ها را بعد از ساخت از «برگه‌ها» مطابق سیاست‌های فروشگاه خود بررسی و ویرایش کنید.</p>
			<ul style="list-style:disc;margin-right:20px">
				<?php foreach ( self::content() as $key => $def ) : ?>
					<li><?php echo esc_html( $def[0] ); ?> — <?php echo isset( $pages[ $key ] ) ? '<span style="color:#1f7a4d">ساخته شده</span> <a href="' . esc_url( get_edit_post_link( $pages[ $key ] ) ) . '">ویرایش</a>' : '<span style="color:#b42318">هنوز ساخته نشده</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
				<?php endforeach; ?>
			</ul>
			<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cb_setup_pages' ), 'cb_setup' ) ); ?>">ساخت صفحه‌های پیش‌فرض</a></p>

			<h2>۲) منوی هدر و پایین سایت</h2>
			<p>یک منوی اصلی (خانه، محصولات با دسته‌ها، راهنما، ارتباط با ما، تماس با ما) و دو منوی پایین سایت ساخته و به قالب وصل می‌شود. <strong>توجه:</strong> منویی که الان به «منوی اصلی (هدر)» وصل است جایگزین می‌شود (منوی قبلی حذف نمی‌شود). اگر می‌خواهید خودتان لینک بگذارید، این مرحله را رد کنید و از «نمایش > منوها» استفاده کنید.</p>
			<p><a class="button" onclick="return confirm('منوی فعلی هدر و پایین سایت جایگزین شود؟')" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cb_setup_menus' ), 'cb_setup' ) ); ?>">ساخت و اتصال منوها</a></p>
		</div>
		<?php
	}

	private static function content() {
		static $c = null;
		if ( null === $c ) {
			$c = include CB_CORE_PATH . 'includes/store/pages-content.php';
		}
		return $c;
	}

	/** @return array key => page id */
	private static function existing() {
		$found = array();
		foreach ( self::content() as $key => $def ) {
			$p = get_page_by_path( $def[1] );
			if ( $p && 'trash' !== $p->post_status ) {
				$found[ $key ] = (int) $p->ID;
			}
		}
		return $found;
	}

	private static function done( $text ) {
		wp_safe_redirect( add_query_arg( 'done', rawurlencode( $text ), admin_url( 'admin.php?page=cb-store-setup' ) ) );
		exit;
	}

	public static function create_pages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'cb_setup' );

		$made = 0;
		$have = self::existing();
		foreach ( self::content() as $key => $def ) {
			if ( isset( $have[ $key ] ) ) {
				continue;
			}
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $def[0],
				'post_name'    => $def[1],
				'post_content' => $def[3],
			), true );
			if ( $id && ! is_wp_error( $id ) ) {
				if ( '' !== $def[2] ) {
					update_post_meta( $id, '_wp_page_template', $def[2] );
				}
				$made++;
			}
		}
		self::done( $made . ' صفحه ساخته شد.' );
	}

	private static function add_item( $menu_id, $args, $parent = 0 ) {
		$defaults = array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent );
		$id       = wp_update_nav_menu_item( $menu_id, 0, array_merge( $defaults, $args ) );
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	private static function page_item( $menu_id, $page_id, $title = '', $parent = 0 ) {
		if ( ! $page_id ) {
			return 0;
		}
		return self::add_item( $menu_id, array(
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $page_id,
			'menu-item-title'     => $title ? $title : get_the_title( $page_id ),
		), $parent );
	}

	private static function fresh_menu( $name ) {
		$old = wp_get_nav_menu_object( $name );
		if ( $old ) {
			wp_delete_nav_menu( $old->term_id ); // منوی ساخته‌شده‌ی قبلیِ همین ابزار
		}
		$id = wp_create_nav_menu( $name );
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	public static function create_menus() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'cb_setup' );

		$pages = self::existing();
		$shop  = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$cart  = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' ) : 0;
		$acc   = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'myaccount' ) : 0;

		$main = self::fresh_menu( 'منوی اصلی چاکلت بازار' );
		if ( $main ) {
			self::add_item( $main, array( 'menu-item-type' => 'custom', 'menu-item-title' => 'خانه', 'menu-item-url' => home_url( '/' ) ) );
			$products = $shop > 0 ? self::page_item( $main, $shop, 'محصولات' ) : self::add_item( $main, array( 'menu-item-type' => 'custom', 'menu-item-title' => 'محصولات', 'menu-item-url' => home_url( '/' ) ) );
			$terms    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 8, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					self::add_item( $main, array(
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => 'product_cat',
						'menu-item-object-id' => $t->term_id,
						'menu-item-title'     => $t->name,
					), $products );
				}
			}
			self::page_item( $main, isset( $pages['guide'] ) ? $pages['guide'] : 0 );
			self::page_item( $main, isset( $pages['communication'] ) ? $pages['communication'] : 0 );
			self::page_item( $main, isset( $pages['contact'] ) ? $pages['contact'] : 0 );
		}

		$f1 = self::fresh_menu( 'پایین سایت - دسترسی سریع' );
		if ( $f1 ) {
			self::add_item( $f1, array( 'menu-item-type' => 'custom', 'menu-item-title' => 'خانه', 'menu-item-url' => home_url( '/' ) ) );
			self::page_item( $f1, $shop );
			self::page_item( $f1, $cart );
			self::page_item( $f1, $acc );
		}

		$f2 = self::fresh_menu( 'پایین سایت - راهنمای مشتریان' );
		if ( $f2 ) {
			foreach ( array( 'guide', 'terms', 'privacy', 'communication', 'contact' ) as $k ) {
				self::page_item( $f2, isset( $pages[ $k ] ) ? $pages[ $k ] : 0 );
			}
		}

		$loc = get_theme_mod( 'nav_menu_locations', array() );
		$loc = is_array( $loc ) ? $loc : array();
		if ( $main ) {
			$loc['primary'] = $main;
		}
		if ( $f1 ) {
			$loc['footer1'] = $f1;
		}
		if ( $f2 ) {
			$loc['footer2'] = $f2;
		}
		set_theme_mod( 'nav_menu_locations', $loc );

		self::done( 'منوها ساخته و به قالب وصل شد.' );
	}
}
