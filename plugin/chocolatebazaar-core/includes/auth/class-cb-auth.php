<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * هسته‌ی ورود: جایگزینی فرم ورود ووکامرس، الزام ورود قبل از پرداخت، ماندگاری ۵ روزه
 */
class CB_Auth {

	const SESSION_DAYS = 5;

	public static function init() {
		add_filter( 'auth_cookie_expiration', array( __CLASS__, 'cookie_expiration' ), 99, 3 );
		add_filter( 'wc_get_template', array( __CLASS__, 'override_template' ), 99, 2 );
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'override_template' ), 99, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'login_page' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'guest_account_redirect' ), 3 );
		add_action( 'template_redirect', array( __CLASS__, 'gate_checkout' ), 4 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_shortcode( 'cb_auth', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );

		add_action( 'woocommerce_before_my_account', array( __CLASS__, 'account_email_notice' ) );

		CB_Auth_Ajax::init();
		CB_Auth_Email::init();
		CB_Auth_Settings::init();
	}

	/**
	 * پیش‌نمایش مدیر: مدیر وارد شده هم می‌تواند فرم ورود را ببیند
	 * (با ?cb_preview=1 یا داخل ادیتور/پیش‌نمایش المنتور).
	 */
	public static function is_preview() {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return isset( $_GET['cb_preview'] ) || isset( $_GET['elementor-preview'] );
	}

	public static function email_notice_html() {
		$s = isset( $_GET['cb_email'] ) ? sanitize_key( wp_unslash( $_GET['cb_email'] ) ) : '';
		if ( 'verified' === $s ) {
			return '<div class="cb-notice cb-notice--ok">ایمیل شما با موفقیت تأیید شد.</div>';
		}
		if ( 'invalid' === $s ) {
			return '<div class="cb-notice">لینک تأیید معتبر نیست یا منقضی شده است. دوباره از حساب کاربری درخواست دهید.</div>';
		}
		return '';
	}

	public static function account_email_notice() {
		$s = isset( $_GET['cb_email'] ) ? sanitize_key( wp_unslash( $_GET['cb_email'] ) ) : '';
		if ( 'verified' === $s ) {
			wc_print_notice( 'ایمیل شما با موفقیت تأیید شد.', 'success' );
		} elseif ( 'invalid' === $s ) {
			wc_print_notice( 'لینک تأیید ایمیل معتبر نیست یا منقضی شده است.', 'error' );
		}
	}

	/** ورود «مرا به خاطر بسپار» = ۵ روز؛ بعد از آن ورود مجدد لازم است */
	public static function cookie_expiration( $seconds, $user_id, $remember ) {
		return $remember ? self::SESSION_DAYS * DAY_IN_SECONDS : $seconds;
	}

	/** آدرس صفحه‌ی ورود (بدون هدر و فوتر) */
	public static function login_url( $redirect = '' ) {
		$url = apply_filters( 'cb_login_url', home_url( '/login/' ) );
		return $redirect ? add_query_arg( 'redirect_to', $redirect, $url ) : $url;
	}

	private static function request_rel_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		return trim( $path, '/' );
	}

	/** chocolatebazaar.ir/login/ : صفحه‌ی ورود تمام‌صفحه، وسط‌چین، بدون هدر و فوتر */
	public static function login_page() {
		if ( is_admin() || wp_doing_ajax() || 'login' !== self::request_rel_path() ) {
			return;
		}
		if ( is_user_logged_in() && ! self::is_preview() ) {
			$to = isset( $_GET['redirect_to'] ) ? self::safe_redirect( wp_unslash( $_GET['redirect_to'] ) ) : self::default_redirect(); // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( $to );
			exit;
		}

		global $wp_query;
		if ( $wp_query ) {
			$wp_query->is_404 = false;
		}
		status_header( 200 );
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'cb login page' );

		// استایل و اسکریپت قالب در این صفحه لازم نیست
		add_action( 'wp_enqueue_scripts', function () {
			wp_dequeue_style( 'cbt-main' );
			wp_dequeue_script( 'cbt-main' );
		}, 100 );

		self::enqueue();
		include CB_CORE_PATH . 'templates/login-page.php';
		exit;
	}

	/** مهمان در «حساب من» به صفحه‌ی ورود می‌رود */
	public static function guest_account_redirect() {
		if ( is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}
		if ( ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) || isset( $_GET['cb_preview'] ) || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$url = self::login_url();
		if ( ! empty( $_GET['cb_email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$url = add_query_arg( 'cb_email', sanitize_key( wp_unslash( $_GET['cb_email'] ) ), $url ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		wp_safe_redirect( $url );
		exit;
	}

	/** بعد از ورود: مدیرهای پنل به پنل مدیریت می‌روند (اگر مقصد دیگری مشخص نشده باشد) */
	public static function login_redirect( $raw ) {
		$r = self::safe_redirect( $raw );
		if ( $r === self::default_redirect() && class_exists( 'CB_Manager' ) && CB_Manager::can() ) {
			return CB_Manager::url();
		}
		return $r;
	}

	public static function default_redirect() {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
	}

	public static function safe_redirect( $raw ) {
		$default = self::default_redirect();
		$raw     = esc_url_raw( (string) $raw );
		if ( '' === $raw ) {
			return $default;
		}
		return wp_validate_redirect( $raw, $default );
	}

	public static function override_template( $template, $template_name ) {
		if ( 'myaccount/form-login.php' === $template_name || ( 'myaccount/my-account.php' === $template_name && self::is_preview() ) ) {
			return CB_CORE_PATH . 'templates/woo-login.php';
		}
		if ( 'myaccount/dashboard.php' === $template_name ) {
			return CB_CORE_PATH . 'templates/account-dashboard.php';
		}
		if ( 'myaccount/navigation.php' === $template_name ) {
			return CB_CORE_PATH . 'templates/account-navigation.php';
		}
		return $template;
	}

	/** پرداخت فقط بعد از ورود؛ سبد خرید مهمان بعد از ورود حفظ می‌شود */
	public static function gate_checkout() {
		if ( is_user_logged_in() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) ) {
			return;
		}
		$url = add_query_arg(
			array(
				'redirect_to' => wc_get_checkout_url(),
				'cb_reason'   => 'checkout',
			),
			self::login_url()
		);
		wp_safe_redirect( $url );
		exit;
	}

	public static function maybe_enqueue() {
		if ( function_exists( 'is_account_page' ) && is_account_page() && ( ! is_user_logged_in() || self::is_preview() ) ) {
			self::enqueue();
		}
	}

	public static function enqueue() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		wp_enqueue_style( 'cb-auth', CB_CORE_URL . 'assets/css/cb-auth.css', array(), filemtime( CB_CORE_PATH . 'assets/css/cb-auth.css' ) );
		wp_enqueue_script( 'cb-auth', CB_CORE_URL . 'assets/js/cb-auth.js', array(), filemtime( CB_CORE_PATH . 'assets/js/cb-auth.js' ), true );
		wp_add_inline_style( 'cb-auth', CB_Auth_Settings::css() );

		$redirect = '';
		if ( ! empty( $_GET['redirect_to'] ) ) {
			$redirect = self::safe_redirect( wp_unslash( $_GET['redirect_to'] ) );
		}
		if ( '' === $redirect ) {
			$redirect = self::default_redirect();
		}

		$cfg = array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'redirect'      => $redirect,
			'codeLength'    => CB_Auth_OTP::code_length(),
			'expirySeconds' => CB_Auth_OTP::TTL,
			'resendSeconds' => CB_Auth_OTP::RESEND_COOLDOWN,
			'locations'     => CB_Auth_Locations::for_js(),
			'otherCity'     => CB_Auth_Locations::OTHER,
			'allowOther'    => CB_Auth_Locations::allow_other(),
			'lookup'        => (bool) has_filter( 'cb_auth_postcode_lookup' ),
			'preview'       => self::is_preview(),
		);
		wp_add_inline_script( 'cb-auth', 'window.cbAuth = ' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	public static function shortcode() {
		if ( is_user_logged_in() && ! self::is_preview() ) {
			return '<p class="cb-auth-logged">شما قبلاً وارد شده‌اید. <a href="' . esc_url( self::default_redirect() ) . '">حساب کاربری</a></p>';
		}
		self::enqueue();
		ob_start();
		include CB_CORE_PATH . 'templates/auth-form.php';
		return ob_get_clean();
	}

	public static function admin_notice() {
		if ( class_exists( 'AryaByte_OTP_Login_SMS_Sender' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>ورود پیامکی فروشگاه برای ارسال پیامک به افزونه «ورود و عضویت پیامکی آریابایت» نیاز دارد؛ آن را فعال نگه دارید و تنظیمات sms.ir را در آن وارد کنید.</p></div>';
	}
}
