<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نقطه‌های AJAX ورود و ثبت‌نام (پیشوند cb_auth_)
 */
class CB_Auth_Ajax {

	public static function init() {
		$actions = array( 'send_otp', 'verify_otp', 'password_login', 'register_profile', 'register_address', 'reset_password', 'set_password', 'set_email', 'postcode_lookup' );
		foreach ( $actions as $a ) {
			add_action( 'wp_ajax_nopriv_cb_auth_' . $a, array( __CLASS__, $a ) );
			add_action( 'wp_ajax_cb_auth_' . $a, array( __CLASS__, $a ) );
		}
	}

	/* ---------- کمکی‌ها ---------- */

	private static function fail( $message, $code = 'error', $extra = array() ) {
		wp_send_json_error( array_merge( array( 'message' => $message, 'code' => $code ), $extra ) );
	}

	private static function ok( $data = array() ) {
		wp_send_json_success( $data );
	}

	private static function post( $key ) {
		return ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function mode() {
		$m = self::post( 'mode' );
		return in_array( $m, array( 'register', 'reset' ), true ) ? $m : 'login';
	}

	private static function fmt_wait( $s ) {
		$s = (int) $s;
		return $s < 120 ? $s . ' ثانیه' : (int) ceil( $s / 60 ) . ' دقیقه';
	}

	private static function wait_message( $code, $wait ) {
		if ( 'cooldown' === $code ) {
			return 'برای دریافت دوباره‌ی کد ' . self::fmt_wait( $wait ) . ' صبر کنید.';
		}
		if ( 'locked' === $code ) {
			return 'به‌دلیل تلاش‌های ناموفق زیاد، تا ' . self::fmt_wait( $wait ) . ' دیگر امکان تلاش ندارید.';
		}
		return 'تعداد درخواست‌ها بیش از حد مجاز است. ' . self::fmt_wait( $wait ) . ' دیگر دوباره تلاش کنید.';
	}

	private static function lock_fail( $wait ) {
		self::fail( self::wait_message( 'locked', $wait ), 'locked', array( 'wait' => (int) $wait ) );
	}

	private static function ticket_key( $token ) {
		return 'cb_reg_' . hash( 'sha256', $token );
	}

	private static function get_ticket( $token ) {
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
			return null;
		}
		$d = get_transient( self::ticket_key( $token ) );
		return ( is_array( $d ) && ! empty( $d['phone'] ) ) ? $d : null;
	}

	private static function require_ticket() {
		$token  = self::post( 'token' );
		$ticket = self::get_ticket( $token );
		if ( ! $ticket ) {
			self::fail( 'مهلت ثبت‌نام تمام شده است. لطفاً دوباره شماره‌ی خود را تأیید کنید.', 'registration_expired' );
		}
		return array( $token, $ticket );
	}

	private static function require_step_token() {
		if ( ! is_user_logged_in() ) {
			self::fail( 'نشست شما منقضی شده است.', 'not_logged_in' );
		}
		$uid   = get_current_user_id();
		$given = self::post( 'step_token' );
		$saved = get_transient( 'cb_step_' . $uid );
		if ( '' === $given || ! is_string( $saved ) || ! hash_equals( $saved, hash( 'sha256', $given ) ) ) {
			self::fail( 'این مرحله دیگر معتبر نیست.', 'step_expired' );
		}
		return $uid;
	}

	/* ---------- ارسال کد ---------- */

	public static function send_otp() {
		$mode  = self::mode();
		$phone = CB_Auth_Users::normalize_phone( self::post( 'phone' ) );

		if ( ! CB_Auth_Users::is_valid_phone( $phone ) ) {
			self::fail( 'شماره موبایل معتبر نیست.', 'invalid_phone' );
		}

		$user = CB_Auth_Users::find_by_phone( $phone );
		if ( 'register' !== $mode && ! $user ) {
			self::fail( 'با این شماره حسابی ساخته نشده است. می‌توانید ثبت‌نام کنید.', 'not_registered' );
		}
		if ( 'register' === $mode && $user ) {
			self::fail( 'این شماره قبلاً ثبت‌نام کرده است. لطفاً وارد شوید.', 'already_registered' );
		}
		if ( $user && CB_Auth_Users::is_privileged( $user ) ) {
			self::fail( 'این حساب مدیریتی است؛ از صفحه‌ی ورود پیشخوان وارد شوید.', 'privileged' );
		}

		$ip    = CB_Auth_OTP::client_ip();
		$block = CB_Auth_OTP::check_send( $phone, $ip );
		if ( $block ) {
			self::fail( self::wait_message( $block['code'], $block['wait'] ), $block['code'], array( 'wait' => (int) $block['wait'] ) );
		}

		$code = CB_Auth_OTP::generate( $phone );
		if ( ! CB_Auth_OTP::send_sms( $phone, $code ) ) {
			CB_Auth_OTP::invalidate( $phone );
			self::fail( 'ارسال پیامک با خطا مواجه شد. چند لحظه بعد دوباره تلاش کنید.', 'sms_failed' );
		}
		CB_Auth_OTP::record_request( $phone, $ip );

		self::ok( array(
			'masked'      => CB_Auth_Users::mask_phone( $phone ),
			'expires_in'  => CB_Auth_OTP::TTL,
			'resend_in'   => CB_Auth_OTP::RESEND_COOLDOWN,
			'code_length' => CB_Auth_OTP::code_length(),
		) );
	}

	/* ---------- تأیید کد ---------- */

	public static function verify_otp() {
		$mode  = self::mode();
		$phone = CB_Auth_Users::normalize_phone( self::post( 'phone' ) );
		$code  = preg_replace( '/\D/', '', CB_Auth_Users::to_latin( self::post( 'code' ) ) );
		$ip    = CB_Auth_OTP::client_ip();

		if ( ! CB_Auth_Users::is_valid_phone( $phone ) ) {
			self::fail( 'شماره موبایل معتبر نیست.', 'invalid_phone' );
		}

		$wait = CB_Auth_OTP::lock_remaining( 'otp', $phone );
		if ( $wait <= 0 && $ip ) {
			$wait = CB_Auth_OTP::lock_remaining( 'otpip', $ip );
		}
		if ( $wait > 0 ) {
			self::lock_fail( $wait );
		}

		if ( strlen( $code ) !== CB_Auth_OTP::code_length() ) {
			self::fail( 'کد تأیید را کامل وارد کنید.', 'invalid_code' );
		}

		$result = CB_Auth_OTP::verify( $phone, $code );

		if ( 'expired' === $result ) {
			self::fail( 'کد منقضی شده است. کد جدید دریافت کنید.', 'expired' );
		}

		if ( 'wrong' === $result ) {
			$f = CB_Auth_OTP::register_fail( 'otp', $phone, CB_Auth_OTP::MAX_FAILS );
			if ( $ip ) {
				CB_Auth_OTP::register_fail( 'otpip', $ip, CB_Auth_OTP::MAX_FAILS_IP );
			}
			if ( $f['locked'] ) {
				CB_Auth_OTP::invalidate( $phone );
				self::lock_fail( $f['locked'] );
			}
			self::fail(
				sprintf( 'کد اشتباه است. %d تلاش دیگر باقی مانده است.', $f['remaining'] ),
				'wrong_code',
				array( 'remaining' => (int) $f['remaining'] )
			);
		}

		// کد درست است
		CB_Auth_OTP::clear_fails( 'otp', $phone );

		$user = CB_Auth_Users::find_by_phone( $phone );
		if ( $user ) {
			if ( CB_Auth_Users::is_privileged( $user ) ) {
				self::fail( 'این حساب مدیریتی است؛ از صفحه‌ی ورود پیشخوان وارد شوید.', 'privileged' );
			}
			if ( 'reset' === $mode ) {
				try {
					$rtoken = bin2hex( random_bytes( 32 ) );
				} catch ( \Throwable $e ) {
					self::fail( 'خطای داخلی؛ دوباره تلاش کنید.', 'token_failed' );
				}
				set_transient( 'cb_rst_' . hash( 'sha256', $rtoken ), array( 'uid' => (int) $user->ID, 'phone' => $phone ), 15 * MINUTE_IN_SECONDS );
				self::ok( array( 'next' => 'newpass', 'token' => $rtoken ) );
			}
			CB_Auth_Users::login( $user );
			self::ok( array(
				'next'     => 'redirect',
				'redirect' => CB_Auth::login_redirect( self::post( 'redirect_to' ) ),
			) );
		}

		if ( 'register' !== $mode ) {
			self::fail( 'با این شماره حسابی ساخته نشده است. می‌توانید ثبت‌نام کنید.', 'not_registered' );
		}

		try {
			$token = bin2hex( random_bytes( 32 ) );
		} catch ( \Throwable $e ) {
			self::fail( 'خطای داخلی؛ دوباره تلاش کنید.', 'token_failed' );
		}
		set_transient( self::ticket_key( $token ), array( 'phone' => $phone, 'profile' => null ), 30 * MINUTE_IN_SECONDS );

		self::ok( array( 'next' => 'profile', 'token' => $token ) );
	}

	/* ---------- ورود با رمز عبور ---------- */

	public static function password_login() {
		$ident = self::post( 'identifier' );
		$pass  = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
		$ip    = CB_Auth_OTP::client_ip();

		if ( '' === $ident || '' === $pass ) {
			self::fail( 'شماره موبایل (یا نام کاربری) و رمز عبور را وارد کنید.', 'missing' );
		}

		$phone = CB_Auth_Users::normalize_phone( $ident );
		$key   = CB_Auth_Users::is_valid_phone( $phone ) ? $phone : strtolower( $ident );

		$wait = CB_Auth_OTP::lock_remaining( 'pw', $key );
		if ( $wait <= 0 && $ip ) {
			$wait = CB_Auth_OTP::lock_remaining( 'pwip', $ip );
		}
		if ( $wait > 0 ) {
			self::lock_fail( $wait );
		}

		$user = null;
		if ( CB_Auth_Users::is_valid_phone( $phone ) ) {
			$user = CB_Auth_Users::find_by_phone( $phone );
		} elseif ( preg_match( '/^[A-Za-z0-9._-]{3,30}$/', $ident ) ) {
			$user = get_user_by( 'login', $ident );
		}

		$valid = $user && wp_check_password( $pass, $user->user_pass, $user->ID );

		if ( ! $valid ) {
			$f = CB_Auth_OTP::register_fail( 'pw', $key, CB_Auth_OTP::MAX_FAILS );
			if ( $ip ) {
				CB_Auth_OTP::register_fail( 'pwip', $ip, CB_Auth_OTP::MAX_FAILS_IP );
			}
			if ( $f['locked'] ) {
				self::lock_fail( $f['locked'] );
			}
			self::fail(
				sprintf( 'شماره/نام کاربری یا رمز عبور درست نیست. %d تلاش دیگر باقی مانده است.', $f['remaining'] ),
				'bad_credentials',
				array( 'remaining' => (int) $f['remaining'] )
			);
		}

		if ( CB_Auth_Users::is_privileged( $user ) ) {
			self::fail( 'این حساب مدیریتی است؛ از صفحه‌ی ورود پیشخوان وارد شوید.', 'privileged' );
		}

		CB_Auth_OTP::clear_fails( 'pw', $key );
		CB_Auth_Users::login( $user );

		self::ok( array( 'redirect' => CB_Auth::login_redirect( self::post( 'redirect_to' ) ) ) );
	}

	/* ---------- ثبت‌نام: مشخصات ---------- */

	public static function register_profile() {
		list( $token, $ticket ) = self::require_ticket();

		$first = CB_Auth_Users::validate_name( self::post( 'first_name' ), 'نام' );
		if ( is_wp_error( $first ) ) {
			self::fail( $first->get_error_message(), 'invalid_name' );
		}
		$last = CB_Auth_Users::validate_name( self::post( 'last_name' ), 'نام خانوادگی' );
		if ( is_wp_error( $last ) ) {
			self::fail( $last->get_error_message(), 'invalid_name' );
		}
		$username = CB_Auth_Users::validate_username( self::post( 'username' ) );
		if ( is_wp_error( $username ) ) {
			self::fail( $username->get_error_message(), $username->get_error_code() );
		}

		$ticket['profile'] = array( 'first_name' => $first, 'last_name' => $last, 'username' => $username );
		set_transient( self::ticket_key( $token ), $ticket, 30 * MINUTE_IN_SECONDS );

		self::ok( array( 'next' => 'address' ) );
	}

	/* ---------- ثبت‌نام: آدرس و ساخت حساب ---------- */

	public static function register_address() {
		list( $token, $ticket ) = self::require_ticket();

		if ( empty( $ticket['profile'] ) ) {
			self::fail( 'ابتدا مشخصات خود را کامل کنید.', 'profile_missing' );
		}

		$province = CB_Auth_Locations::find_province( self::post( 'province' ) );
		if ( ! $province ) {
			self::fail( 'استان را از بین گزینه‌ها انتخاب کنید.', 'invalid_province' );
		}
		$city = CB_Auth_Locations::find_city( $province, self::post( 'city' ) );
		if ( ! $city ) {
			self::fail( 'شهر را از بین شهرهای همین استان انتخاب کنید.', 'invalid_city' );
		}

		$postcode = preg_replace( '/\D/', '', CB_Auth_Users::to_latin( self::post( 'postcode' ) ) );
		if ( 10 !== strlen( $postcode ) || preg_match( '/^(\d)\1{9}$/', $postcode ) ) {
			self::fail( 'کد پستی باید ۱۰ رقم و معتبر باشد.', 'invalid_postcode' );
		}

		$address = sanitize_textarea_field( self::post( 'address' ) );
		$len     = mb_strlen( $address );
		if ( $len < 8 || $len > 300 ) {
			self::fail( 'آدرس را کامل وارد کنید (حداقل ۸ حرف).', 'invalid_address' );
		}

		$plak = sanitize_text_field( self::post( 'plak' ) );
		if ( '' === $plak || mb_strlen( $plak ) > 20 ) {
			self::fail( 'پلاک را وارد کنید.', 'invalid_plak' );
		}
		$unit = sanitize_text_field( self::post( 'unit' ) );
		if ( mb_strlen( $unit ) > 20 ) {
			self::fail( 'واحد بیش از حد طولانی است.', 'invalid_unit' );
		}

		$user = CB_Auth_Users::create_customer(
			$ticket['phone'],
			$ticket['profile'],
			array(
				'province' => $province,
				'city'     => $city,
				'postcode' => $postcode,
				'address'  => $address,
				'plak'     => $plak,
				'unit'     => $unit,
			)
		);

		if ( is_wp_error( $user ) ) {
			self::fail( $user->get_error_message(), $user->get_error_code() );
		}

		delete_transient( self::ticket_key( $token ) );
		CB_Auth_Users::login( $user );

		try {
			$step = bin2hex( random_bytes( 16 ) );
		} catch ( \Throwable $e ) {
			$step = wp_generate_password( 32, false );
		}
		set_transient( 'cb_step_' . $user->ID, hash( 'sha256', $step ), 30 * MINUTE_IN_SECONDS );

		self::ok( array(
			'next'       => 'password',
			'step_token' => $step,
			'redirect'   => CB_Auth::safe_redirect( self::post( 'redirect_to' ) ),
		) );
	}

	/* ---------- مراحل اختیاری ---------- */

	public static function set_password() {
		$uid = self::require_step_token();

		$p1 = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
		$p2 = isset( $_POST['password2'] ) && is_string( $_POST['password2'] ) ? wp_unslash( $_POST['password2'] ) : '';

		$user_obj = get_userdata( $uid );
		$check    = CB_Auth_Users::validate_password( $p1, $user_obj ? $user_obj->user_login : '', $user_obj ? (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true ) : '' );
		if ( is_wp_error( $check ) ) {
			self::fail( $check->get_error_message(), 'weak_password' );
		}
		if ( $p1 !== $p2 ) {
			self::fail( 'رمز عبور و تکرار آن یکسان نیستند.', 'password_mismatch' );
		}

		$res = wp_update_user( array( 'ID' => $uid, 'user_pass' => $p1 ) );
		if ( is_wp_error( $res ) ) {
			self::fail( 'ذخیره‌ی رمز عبور انجام نشد؛ دوباره تلاش کنید.', 'update_failed' );
		}
		update_user_meta( $uid, 'cb_has_password', 1 );
		wp_set_auth_cookie( $uid, true ); // ماندگاری ۵ روزه حفظ شود

		self::ok( array( 'next' => 'email' ) );
	}

	public static function set_email() {
		$uid   = self::require_step_token();
		$email = sanitize_email( self::post( 'email' ) );

		if ( '' === $email || ! is_email( $email ) ) {
			self::fail( 'ایمیل معتبر وارد کنید.', 'invalid_email' );
		}
		$exists = email_exists( $email );
		if ( $exists && (int) $exists !== (int) $uid ) {
			self::fail( 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.', 'email_exists' );
		}

		// ایمیل فقط «در انتظار تأیید» ذخیره می‌شود؛ تا تأیید نشود برای مشتری ایمیلی ارسال نمی‌شود.
		$sent = CB_Auth_Email::start_verification( $uid, $email );
		delete_transient( 'cb_step_' . $uid );

		if ( true === $sent ) {
			$message = 'لینک تأیید به ایمیل شما ارسال شد. تا وقتی ایمیل را تأیید نکنید، برای شما ایمیلی ارسال نمی‌شود.';
		} else {
			$message = 'ایمیل ذخیره شد، اما ارسال لینک تأیید انجام نشد. بعداً از حساب کاربری می‌توانید دوباره تلاش کنید.';
		}

		self::ok( array(
			'message'  => $message,
			'mailed'   => ( true === $sent ),
			'redirect' => CB_Auth::safe_redirect( self::post( 'redirect_to' ) ),
		) );
	}

	/* ---------- فراموشی رمز عبور (بعد از تأیید پیامکی) ---------- */

	public static function reset_password() {
		$token = self::post( 'token' );
		$data  = preg_match( '/^[a-f0-9]{64}$/', $token ) ? get_transient( 'cb_rst_' . hash( 'sha256', $token ) ) : null;
		if ( ! is_array( $data ) || empty( $data['uid'] ) ) {
			self::fail( 'مهلت تغییر رمز عبور تمام شده است. دوباره شماره‌ی خود را تأیید کنید.', 'reset_expired' );
		}

		$user = get_userdata( (int) $data['uid'] );
		if ( ! $user || CB_Auth_Users::is_privileged( $user ) ) {
			self::fail( 'تغییر رمز عبور برای این حساب ممکن نیست.', 'reset_expired' );
		}

		$p1 = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
		$p2 = isset( $_POST['password2'] ) && is_string( $_POST['password2'] ) ? wp_unslash( $_POST['password2'] ) : '';

		$check = CB_Auth_Users::validate_password( $p1, $user->user_login, (string) $data['phone'] );
		if ( is_wp_error( $check ) ) {
			self::fail( $check->get_error_message(), 'weak_password' );
		}
		if ( $p1 !== $p2 ) {
			self::fail( 'رمز عبور و تکرار آن یکسان نیستند.', 'password_mismatch' );
		}

		$res = wp_update_user( array( 'ID' => $user->ID, 'user_pass' => $p1 ) );
		if ( is_wp_error( $res ) ) {
			self::fail( 'ذخیره‌ی رمز عبور انجام نشد؛ دوباره تلاش کنید.', 'update_failed' );
		}
		update_user_meta( $user->ID, 'cb_has_password', 1 );
		delete_transient( 'cb_rst_' . hash( 'sha256', $token ) );
		CB_Auth_OTP::clear_fails( 'pw', (string) $data['phone'] );
		CB_Auth_OTP::clear_fails( 'pw', strtolower( $user->user_login ) );

		CB_Auth_Users::login( get_userdata( $user->ID ) );
		self::ok( array( 'redirect' => CB_Auth::safe_redirect( self::post( 'redirect_to' ) ) ) );
	}

	/* ---------- استعلام کد پستی (نقطه‌ی اتصال API آینده) ---------- */

	public static function postcode_lookup() {
		if ( ! has_filter( 'cb_auth_postcode_lookup' ) ) {
			self::fail( 'استعلام کد پستی فعلاً فعال نیست؛ آدرس را دستی وارد کنید.', 'lookup_disabled' );
		}

		$pc = preg_replace( '/\D/', '', CB_Auth_Users::to_latin( self::post( 'postcode' ) ) );
		if ( 10 !== strlen( $pc ) ) {
			self::fail( 'کد پستی باید ۱۰ رقم باشد.', 'invalid_postcode' );
		}

		$ip = CB_Auth_OTP::client_ip();
		$id = $ip ? $ip : 'unknown';
		if ( count( CB_Auth_OTP::hits( 'lookup', $id, 600 ) ) >= 10 ) {
			self::fail( 'تعداد استعلام‌ها زیاد بود؛ چند دقیقه بعد دوباره تلاش کنید.', 'rate_limited' );
		}
		CB_Auth_OTP::add_hit( 'lookup', $id, 600 );

		$res = apply_filters( 'cb_auth_postcode_lookup', null, $pc );
		if ( is_wp_error( $res ) ) {
			self::fail( $res->get_error_message(), 'lookup_failed' );
		}
		if ( ! is_array( $res ) || empty( $res['address'] ) ) {
			self::fail( 'آدرسی برای این کد پستی پیدا نشد؛ آدرس را دستی وارد کنید.', 'not_found' );
		}

		$province = ! empty( $res['province'] ) ? CB_Auth_Locations::find_province( $res['province'] ) : null;
		$city     = ( $province && ! empty( $res['city'] ) ) ? CB_Auth_Locations::find_city( $province, $res['city'] ) : null;

		self::ok( array(
			'address'  => sanitize_text_field( $res['address'] ),
			'province' => $province ? $province : '',
			'city'     => $city ? $city : '',
		) );
	}
}
