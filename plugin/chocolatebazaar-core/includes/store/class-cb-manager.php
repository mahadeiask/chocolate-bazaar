<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پنل مدیریت فروشگاه برای مدیران تعریف‌شده (بدون نیاز به ورود به پیشخوان وردپرس)
 * - نقش «مدیر فروشگاه (پنل)» با دسترسی cb_manage_shop
 * - مدیر مالک با شماره موبایل یا نام کاربری از همان صفحه‌ی ورود سایت وارد می‌شود
 * - پنل: مشتری‌ها، سفارش‌ها، محصولات (قیمت، افزودن، حذف)
 */
class CB_Manager {

	const CAP  = 'cb_manage_shop';
	const ROLE = 'cb_manager';
	const EP   = 'cb-admin';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'setup' ), 8 );
		add_action( 'init', array( __CLASS__, 'endpoint' ), 9 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'qv' ) );
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'wc_qv' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 25 );
		add_filter( 'woocommerce_endpoint_cb-admin_title', array( __CLASS__, 'title' ) );
		add_action( 'woocommerce_account_cb-admin_endpoint', array( 'CB_Manager_UI', 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );

		// تعریف مدیران (فقط مدیر وردپرس)
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 13 );
		add_action( 'admin_post_cb_mgr_add', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_cb_mgr_remove', array( __CLASS__, 'handle_remove' ) );

		// کارهای پنل
		foreach ( array( 'order_prices', 'order_op', 'order_note', 'product_save', 'product_new', 'product_delete' ) as $a ) {
			add_action( 'admin_post_cb_mgr_' . $a, array( 'CB_Manager_Actions', $a ) );
		}
	}

	/* ---------- نقش و دسترسی ---------- */

	public static function setup() {
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, 'مدیر فروشگاه (پنل)', array( 'read' => true, self::CAP => true ) );
		}
		foreach ( array( 'administrator', 'shop_manager' ) as $r ) {
			$role = get_role( $r );
			if ( $role && ! $role->has_cap( self::CAP ) ) {
				$role->add_cap( self::CAP );
			}
		}
	}

	public static function can() {
		return is_user_logged_in() && current_user_can( self::CAP );
	}

	/* ---------- آدرس پنل در «حساب من» ---------- */

	public static function endpoint() {
		add_rewrite_endpoint( self::EP, EP_ROOT | EP_PAGES );
	}

	public static function qv( $vars ) {
		$vars[] = self::EP;
		return $vars;
	}

	public static function wc_qv( $vars ) {
		$vars[ self::EP ] = self::EP;
		return $vars;
	}

	public static function maybe_flush() {
		if ( '1' !== get_option( 'cb_mgr_rw' ) ) {
			flush_rewrite_rules( false );
			update_option( 'cb_mgr_rw', '1', false );
		}
	}

	public static function menu( $items ) {
		if ( ! self::can() ) {
			return $items;
		}
		$out = array();
		foreach ( $items as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'dashboard' === $k ) {
				$out[ self::EP ] = 'پنل مدیریت';
			}
		}
		return $out;
	}

	public static function title() {
		return 'پنل مدیریت';
	}

	public static function url( $args = array() ) {
		$base = wc_get_endpoint_url( self::EP, '', wc_get_page_permalink( 'myaccount' ) );
		return $args ? add_query_arg( $args, $base ) : $base;
	}

	public static function assets() {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! self::can() || ! is_wc_endpoint_url( self::EP ) ) {
			return;
		}
		wp_enqueue_style( 'cb-manager', CB_CORE_URL . 'assets/css/cb-manager.css', array(), filemtime( CB_CORE_PATH . 'assets/css/cb-manager.css' ) );
		wp_enqueue_script( 'cb-manager', CB_CORE_URL . 'assets/js/cb-manager.js', array(), filemtime( CB_CORE_PATH . 'assets/js/cb-manager.js' ), true );
	}

	/* ---------- تعریف مدیران (پیشخوان وردپرس) ---------- */

	public static function admin_menu() {
		add_submenu_page( 'cb-store', 'مدیران پنل', 'مدیران پنل', 'manage_options', 'cb-store-managers', array( __CLASS__, 'admin_page' ) );
	}

	public static function admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$list = get_users( array( 'role' => self::ROLE, 'orderby' => 'registered' ) );
		$msg  = isset( $_GET['m'] ) ? sanitize_text_field( wp_unslash( $_GET['m'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap" dir="rtl">
			<h1>مدیران پنل</h1>
			<p>مدیرها با شماره موبایل یا نام کاربری خودشان از صفحه‌ی ورود سایت وارد می‌شوند و در «حساب من» گزینه‌ی «پنل مدیریت» را می‌بینند. از آنجا مشتری‌ها، سفارش‌ها و قیمت/افزودن/حذف محصولات را مدیریت می‌کنند و به پیشخوان وردپرس نیازی ندارند.</p>
			<?php if ( '' !== $msg ) : ?>
				<div class="notice notice-info"><p><?php echo esc_html( $msg ); ?></p></div>
			<?php endif; ?>

			<h2>افزودن مدیر</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'cb_mgr_admin' ); ?>
				<input type="hidden" name="action" value="cb_mgr_add">
				<table class="form-table" role="presentation">
					<tr><th><label for="cbm-phone">شماره موبایل</label></th><td><input id="cbm-phone" type="text" dir="ltr" name="phone" class="regular-text" placeholder="09123456789" required></td></tr>
					<tr><th><label for="cbm-first">نام</label></th><td><input id="cbm-first" type="text" name="first_name" class="regular-text"></td></tr>
					<tr><th><label for="cbm-last">نام خانوادگی</label></th><td><input id="cbm-last" type="text" name="last_name" class="regular-text"></td></tr>
				</table>
				<p class="description">اگر کاربری با این شماره وجود داشته باشد، همان حساب مدیر می‌شود؛ وگرنه حساب جدید ساخته می‌شود و با کد پیامکی وارد می‌شود.</p>
				<?php submit_button( 'افزودن مدیر' ); ?>
			</form>

			<h2>مدیران فعلی</h2>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th>نام</th><th>شماره موبایل</th><th>نام کاربری</th><th></th></tr></thead>
				<tbody>
				<?php if ( empty( $list ) ) : ?>
					<tr><td colspan="4">هنوز مدیری تعریف نشده است.</td></tr>
				<?php endif; ?>
				<?php foreach ( $list as $u ) : ?>
					<tr>
						<td><?php echo esc_html( $u->display_name ); ?></td>
						<td dir="ltr"><?php echo esc_html( (string) get_user_meta( $u->ID, CB_Auth_Users::PHONE_META, true ) ); ?></td>
						<td dir="ltr"><?php echo esc_html( $u->user_login ); ?></td>
						<td>
							<a class="button" onclick="return confirm('دسترسی مدیریت این کاربر برداشته شود؟')" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cb_mgr_remove&uid=' . (int) $u->ID ), 'cb_mgr_admin' ) ); ?>">حذف دسترسی</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">مدیر وردپرس (ادمین) نیازی به تعریف ندارد و خودش دسترسی دارد؛ اما چون ورود با پیامک برای حساب‌های مدیر وردپرس عمداً غیرفعال است، برای استفاده از پنل با شماره‌ی خودتان، یک حساب جداگانه با همین فرم تعریف کنید.</p>
		</div>
		<?php
	}

	private static function admin_back( $msg ) {
		wp_safe_redirect( add_query_arg( 'm', rawurlencode( $msg ), admin_url( 'admin.php?page=cb-store-managers' ) ) );
		exit;
	}

	public static function handle_add() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'cb_mgr_admin' );

		$phone = CB_Auth_Users::normalize_phone( isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '' );
		if ( ! CB_Auth_Users::is_valid_phone( $phone ) ) {
			self::admin_back( 'شماره موبایل معتبر نیست.' );
		}

		$user = CB_Auth_Users::find_by_phone( $phone );
		if ( $user ) {
			if ( $user->has_cap( 'manage_options' ) ) {
				self::admin_back( 'این کاربر مدیر وردپرس است و خودش دسترسی دارد.' );
			}
			$user->add_role( self::ROLE );
			self::admin_back( 'دسترسی مدیر به «' . $user->display_name . '» داده شد.' );
		}

		$first = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$login = 'm' . substr( $phone, -6 );
		while ( username_exists( $login ) ) {
			$login = 'm' . substr( $phone, -6 ) . wp_rand( 10, 99 );
		}
		$id = wp_insert_user( array(
			'user_login'   => $login,
			'user_pass'    => wp_generate_password( 32, true, true ),
			'user_email'   => '',
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ) !== '' ? trim( $first . ' ' . $last ) : $login,
			'role'         => get_role( 'customer' ) ? 'customer' : 'subscriber',
		) );
		if ( is_wp_error( $id ) ) {
			self::admin_back( 'ساخت حساب انجام نشد.' );
		}
		$u = get_userdata( $id );
		$u->add_role( self::ROLE );
		update_user_meta( $id, CB_Auth_Users::PHONE_META, $phone );
		update_user_meta( $id, 'billing_phone', $phone );
		self::admin_back( 'مدیر جدید ساخته شد؛ با شماره‌ی ' . $phone . ' و کد پیامکی وارد می‌شود.' );
	}

	public static function handle_remove() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'cb_mgr_admin' );
		$uid  = isset( $_GET['uid'] ) ? absint( $_GET['uid'] ) : 0;
		$user = $uid ? get_userdata( $uid ) : null;
		if ( $user ) {
			$user->remove_role( self::ROLE );
		}
		self::admin_back( 'دسترسی مدیر برداشته شد.' );
	}
}
