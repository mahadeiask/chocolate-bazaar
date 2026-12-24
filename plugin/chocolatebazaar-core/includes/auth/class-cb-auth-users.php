<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ساخت و پیدا کردن کاربر، اعتبارسنجی فیلدها، ورود
 */
class CB_Auth_Users {

	// همان کلید افزونه آریابایت تا کاربران قبلی هم کار کنند
	const PHONE_META = 'aryabyte_otp_login_phone';

	public static function to_latin( $s ) {
		return strtr( (string) $s, array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
			'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		) );
	}

	public static function normalize_phone( $raw ) {
		$p = preg_replace( '/[^\d+]/', '', self::to_latin( trim( (string) $raw ) ) );
		if ( 0 === strpos( $p, '+98' ) ) {
			$p = '0' . substr( $p, 3 );
		} elseif ( 0 === strpos( $p, '0098' ) ) {
			$p = '0' . substr( $p, 4 );
		} elseif ( 12 === strlen( $p ) && 0 === strpos( $p, '98' ) ) {
			$p = '0' . substr( $p, 2 );
		} elseif ( 10 === strlen( $p ) && '9' === $p[0] ) {
			$p = '0' . $p;
		}
		return $p;
	}

	public static function is_valid_phone( $phone ) {
		return (bool) preg_match( '/^09\d{9}$/', (string) $phone );
	}

	public static function mask_phone( $phone ) {
		return substr( $phone, 0, 4 ) . '***' . substr( $phone, 7 );
	}

	public static function find_by_phone( $phone ) {
		$users = get_users( array(
			'meta_key'   => self::PHONE_META,
			'meta_value' => $phone,
			'number'     => 1,
		) );
		if ( ! empty( $users ) ) {
			return $users[0];
		}
		// سازگاری با کاربران قدیمی (Digits و ...) از طریق افزونه آریابایت
		if ( class_exists( 'AryaByte_OTP_Login_User_Manager' ) ) {
			try {
				$manager = new AryaByte_OTP_Login_User_Manager();
				$user    = $manager->find_by_phone( $phone );
				if ( $user instanceof WP_User ) {
					return $user;
				}
			} catch ( \Throwable $e ) {
				return null;
			}
		}
		return null;
	}

	/** حساب‌های مدیریتی از فرم عمومی وارد نمی‌شوند (دور زدن ورود دو مرحله‌ای پیشخوان) */
	public static function is_privileged( $user ) {
		if ( ! apply_filters( 'cb_auth_block_privileged', true ) ) {
			return false;
		}
		foreach ( array( 'manage_options', 'manage_woocommerce', 'edit_posts', 'edit_others_posts' ) as $cap ) {
			if ( $user->has_cap( $cap ) ) {
				return true;
			}
		}
		return false;
	}

	/** ورود و ماندگاری ۵ روزه (از طریق فیلتر auth_cookie_expiration در CB_Auth) */
	public static function login( $user ) {
		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );
		do_action( 'wp_login', $user->user_login, $user );
	}

	/** رمز عبور: فقط انگلیسی، ۸ تا ۶۴ کاراکتر، حداقل یک حرف و یک عدد، نه ساده و رایج */
	public static function validate_password( $pw, $username = '', $phone = '' ) {
		$pw = (string) $pw;
		if ( preg_match( '/[^\x21-\x7E]/', $pw ) ) {
			return new WP_Error( 'weak_password', 'رمز عبور فقط می‌تواند شامل حروف انگلیسی، عدد و نماد باشد (بدون حروف فارسی و فاصله). کیبورد را روی انگلیسی بگذارید.' );
		}
		$len = strlen( $pw );
		if ( $len < 8 || $len > 64 ) {
			return new WP_Error( 'weak_password', 'رمز عبور باید بین ۸ تا ۶۴ کاراکتر باشد.' );
		}
		if ( ! preg_match( '/[A-Za-z]/', $pw ) || ! preg_match( '/\d/', $pw ) ) {
			return new WP_Error( 'weak_password', 'رمز عبور باید حداقل یک حرف انگلیسی و یک عدد داشته باشد.' );
		}
		$common = array( 'password1', 'password12', 'password123', 'password1234', 'qwerty123', 'qwerty1234', 'qwertyuiop1', 'abc12345', 'abcd1234', 'abcd12345', 'a1234567', 'a12345678', 'iloveyou1', 'admin123', 'admin1234', 'welcome1', 'welcome123', 'p@ssw0rd', 'p@ssword1', 'passw0rd', 'test1234', 'user1234' );
		if ( in_array( strtolower( $pw ), $common, true ) || preg_match( '/^(.)\1+$/', $pw ) ) {
			return new WP_Error( 'weak_password', 'این رمز عبور بسیار ساده و رایج است؛ رمز دیگری انتخاب کنید.' );
		}
		if ( strlen( $username ) >= 4 && false !== stripos( $pw, $username ) ) {
			return new WP_Error( 'weak_password', 'رمز عبور نباید شامل نام کاربری شما باشد.' );
		}
		if ( '' !== $phone && ( false !== strpos( $pw, $phone ) || false !== strpos( $pw, ltrim( $phone, '0' ) ) ) ) {
			return new WP_Error( 'weak_password', 'رمز عبور نباید شامل شماره موبایل شما باشد.' );
		}
		return true;
	}

	public static function validate_name( $raw, $label ) {
		$v = trim( sanitize_text_field( (string) $raw ) );
		$l = mb_strlen( $v );
		if ( $l < 2 || $l > 40 || preg_match( '/\d/u', $v ) ) {
			return new WP_Error( 'invalid_name', $label . ' را درست وارد کنید (حداقل ۲ حرف، بدون عدد).' );
		}
		return $v;
	}

	public static function validate_username( $raw ) {
		$u = trim( (string) $raw );
		if ( ! preg_match( '/^[A-Za-z0-9._-]{3,30}$/', $u ) || ! preg_match( '/[A-Za-z]/', $u ) ) {
			return new WP_Error( 'invalid_username', 'نام کاربری باید ۳ تا ۳۰ کاراکتر انگلیسی باشد (حروف، عدد، نقطه، خط تیره یا زیرخط) و حداقل یک حرف داشته باشد.' );
		}
		$reserved = array( 'admin', 'administrator', 'root', 'support', 'shop', 'manager', 'webmaster', 'info', 'test' );
		if ( in_array( strtolower( $u ), $reserved, true ) || username_exists( $u ) ) {
			return new WP_Error( 'username_exists', 'این نام کاربری قبلاً انتخاب شده یا قابل استفاده نیست. نام دیگری انتخاب کنید.' );
		}
		return $u;
	}

	/**
	 * ساخت حساب مشتری با مشخصات و آدرس
	 *
	 * @return WP_User|WP_Error
	 */
	public static function create_customer( $phone, $profile, $addr ) {
		if ( self::find_by_phone( $phone ) ) {
			return new WP_Error( 'phone_exists', 'برای این شماره قبلاً حساب ساخته شده است. لطفاً وارد شوید.' );
		}

		$username = self::validate_username( $profile['username'] );
		if ( is_wp_error( $username ) ) {
			return $username;
		}

		$role    = get_role( 'customer' ) ? 'customer' : 'subscriber';
		$user_id = wp_insert_user( array(
			'user_login'   => $username,
			'user_pass'    => wp_generate_password( 32, true, true ),
			'user_email'   => '',
			'first_name'   => $profile['first_name'],
			'last_name'    => $profile['last_name'],
			'display_name' => $profile['first_name'] . ' ' . $profile['last_name'],
			'nickname'     => $username,
			'role'         => $role,
		) );

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( $user_id, self::PHONE_META, $phone );

		$state = CB_Auth_Locations::wc_state_code( $addr['province'] );
		if ( '' === $state ) {
			$state = $addr['province'];
		}

		$address2 = 'پلاک ' . $addr['plak'];
		if ( '' !== $addr['unit'] ) {
			$address2 .= '، واحد ' . $addr['unit'];
		}

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			update_user_meta( $user_id, $type . '_first_name', $profile['first_name'] );
			update_user_meta( $user_id, $type . '_last_name', $profile['last_name'] );
			update_user_meta( $user_id, $type . '_phone', $phone );
			update_user_meta( $user_id, $type . '_country', 'IR' );
			update_user_meta( $user_id, $type . '_state', $state );
			update_user_meta( $user_id, $type . '_city', $addr['city'] );
			update_user_meta( $user_id, $type . '_address_1', $addr['address'] );
			update_user_meta( $user_id, $type . '_address_2', $address2 );
			update_user_meta( $user_id, $type . '_postcode', $addr['postcode'] );
		}

		update_user_meta( $user_id, 'cb_province', $addr['province'] );
		update_user_meta( $user_id, 'cb_city', $addr['city'] );
		update_user_meta( $user_id, 'cb_plak', $addr['plak'] );
		update_user_meta( $user_id, 'cb_unit', $addr['unit'] );

		return get_user_by( 'id', $user_id );
	}
}
