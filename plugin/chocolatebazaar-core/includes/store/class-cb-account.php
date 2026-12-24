<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * حساب کاربری مشتری: داشبورد، سفارش‌ها، آدرس‌ها (چندتایی)، اطلاعات حساب
 * (عکس پروفایل، نام، ایمیل با تأیید، نام کاربری، رمز عبور). شماره موبایل قابل تغییر نیست.
 */
class CB_Account {

	const ADDR_META = 'cb_addresses';
	const AV_META   = 'cb_avatar_id';
	const MAX_ADDR  = 10;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'late_init' ), 20 );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 20 );
		add_filter( 'woocommerce_valid_order_statuses_for_cancel', array( __CLASS__, 'cancel_statuses' ) );
		add_action( 'woocommerce_account_content', array( __CLASS__, 'notice' ), 1 );
		add_action( 'woocommerce_account_edit-address_endpoint', array( __CLASS__, 'page_addresses' ) );
		add_action( 'woocommerce_account_edit-account_endpoint', array( __CLASS__, 'page_profile' ) );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar_data' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 25 );

		foreach ( array( 'address_save', 'address_delete', 'address_default', 'profile', 'avatar', 'email', 'username', 'password' ) as $a ) {
			add_action( 'admin_post_cb_acc_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_image_size( 'cb_avatar', 320, 320, true );
	}

	public static function late_init() {
		remove_action( 'woocommerce_account_edit-address_endpoint', 'woocommerce_account_edit_address' );
		remove_action( 'woocommerce_account_edit-account_endpoint', 'woocommerce_account_edit_account' );
	}

	public static function menu( $items ) {
		return array(
			'dashboard'       => 'داشبورد',
			'orders'          => 'سفارش‌ها',
			'edit-address'    => 'آدرس‌ها',
			'edit-account'    => 'اطلاعات حساب',
			'customer-logout' => 'خروج',
		);
	}

	/** مشتری بتواند سفارشِ هنوز پرداخت‌نشده را لغو کند */
	public static function cancel_statuses( $statuses ) {
		$statuses[] = 'cb-await-review';
		$statuses[] = 'cb-await-pay';
		return $statuses;
	}

	public static function assets() {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_user_logged_in() ) {
			return;
		}
		wp_enqueue_script( 'cb-account', CB_CORE_URL . 'assets/js/cb-account.js', array(), filemtime( CB_CORE_PATH . 'assets/js/cb-account.js' ), true );
		$cfg = array(
			'locations'  => CB_Auth_Locations::for_js(),
			'otherCity'  => CB_Auth_Locations::OTHER,
			'allowOther' => CB_Auth_Locations::allow_other(),
		);
		wp_add_inline_script( 'cb-account', 'window.cbAcc = ' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/* ====================================================================
	 * پیام‌ها
	 * ==================================================================== */

	private static function messages() {
		return array(
			'addr_saved'     => array( 'ok', 'آدرس ذخیره شد.' ),
			'addr_deleted'   => array( 'ok', 'آدرس حذف شد.' ),
			'addr_default'   => array( 'ok', 'آدرس پیش‌فرض تغییر کرد.' ),
			'addr_invalid'   => array( 'err', 'اطلاعات آدرس کامل یا معتبر نیست؛ استان و شهر را از فهرست انتخاب کنید و همه‌ی فیلدهای لازم را پر کنید.' ),
			'addr_limit'     => array( 'err', 'حداکثر ۱۰ آدرس می‌توانید ثبت کنید.' ),
			'profile_saved'  => array( 'ok', 'اطلاعات شما ذخیره شد.' ),
			'profile_bad'    => array( 'err', 'نام و نام خانوادگی را درست وارد کنید (حداقل ۲ حرف، بدون عدد).' ),
			'avatar_saved'   => array( 'ok', 'عکس پروفایل ذخیره شد.' ),
			'avatar_removed' => array( 'ok', 'عکس پروفایل حذف شد.' ),
			'avatar_none'    => array( 'err', 'فایلی انتخاب نشده است.' ),
			'avatar_big'     => array( 'err', 'حجم عکس نباید بیشتر از ۲ مگابایت باشد.' ),
			'avatar_type'    => array( 'err', 'فقط عکس JPG، PNG یا WebP قابل قبول است.' ),
			'avatar_err'     => array( 'err', 'بارگذاری عکس انجام نشد؛ دوباره تلاش کنید.' ),
			'email_sent'     => array( 'ok', 'لینک تأیید به ایمیل شما ارسال شد. تا تأیید نکنید، برای شما ایمیلی ارسال نمی‌شود.' ),
			'email_nomail'   => array( 'err', 'ایمیل ذخیره شد، اما ارسال لینک تأیید انجام نشد. کمی بعد دوباره تلاش کنید.' ),
			'email_invalid'  => array( 'err', 'ایمیل معتبر وارد کنید.' ),
			'email_taken'    => array( 'err', 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.' ),
			'email_cancel'   => array( 'ok', 'ایمیل در انتظار تأیید حذف شد.' ),
			'username_saved' => array( 'ok', 'نام کاربری تغییر کرد.' ),
			'username_same'  => array( 'err', 'این همان نام کاربری فعلی شماست.' ),
			'username_bad'   => array( 'err', 'نام کاربری معتبر نیست یا قبلاً انتخاب شده است (۳ تا ۳۰ کاراکتر انگلیسی؛ حروف، عدد، نقطه، خط تیره، زیرخط؛ حداقل یک حرف).' ),
			'pw_saved'       => array( 'ok', 'رمز عبور تغییر کرد.' ),
			'pw_wrong'       => array( 'err', 'رمز عبور فعلی درست نیست.' ),
			'pw_weak'        => array( 'err', 'رمز عبور جدید قوانین لازم را ندارد: ۸ تا ۶۴ کاراکتر، فقط انگلیسی، حداقل یک حرف و یک عدد، نه ساده و نه شامل نام کاربری یا شماره‌ی شما.' ),
			'pw_mismatch'    => array( 'err', 'رمز عبور جدید و تکرار آن یکسان نیستند.' ),
			'locked'         => array( 'err', 'به‌دلیل تلاش‌های ناموفق زیاد، چند دقیقه بعد دوباره تلاش کنید.' ),
		);
	}

	public static function notice() {
		if ( empty( $_GET['cb_acc'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$code = sanitize_key( wp_unslash( $_GET['cb_acc'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$msgs = self::messages();
		if ( isset( $msgs[ $code ] ) ) {
			echo '<div class="cbt-alert cbt-alert--' . esc_attr( $msgs[ $code ][0] ) . '" role="alert">' . esc_html( $msgs[ $code ][1] ) . '</div>';
		}
	}

	private static function guard() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		check_admin_referer( 'cb_acc' );
		return get_current_user_id();
	}

	private static function back( $endpoint, $code, $anchor = '' ) {
		$base = wc_get_page_permalink( 'myaccount' );
		$url  = $endpoint ? wc_get_endpoint_url( $endpoint, '', $base ) : $base;
		wp_safe_redirect( add_query_arg( 'cb_acc', $code, $url ) . $anchor );
		exit;
	}

	private static function post( $key ) {
		return ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) ? trim( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function form_open( $action, $extra = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'cb_acc' );
		echo '<input type="hidden" name="action" value="' . esc_attr( 'cb_acc_' . $action ) . '">';
	}

	/* ====================================================================
	 * عکس پروفایل
	 * ==================================================================== */

	public static function avatar_url( $uid, $size = 'cb_avatar' ) {
		$id = (int) get_user_meta( $uid, self::AV_META, true );
		if ( $id && get_post( $id ) ) {
			$url = wp_get_attachment_image_url( $id, $size );
			return $url ? $url : '';
		}
		return '';
	}

	public static function avatar( $uid, $px = 64 ) {
		$url = self::avatar_url( $uid );
		if ( $url ) {
			return '<img class="cbt-avatar" src="' . esc_url( $url ) . '" alt="" width="' . (int) $px . '" height="' . (int) $px . '" loading="lazy">';
		}
		$u    = get_userdata( $uid );
		$name = $u ? ( $u->first_name ? $u->first_name : $u->display_name ) : '؟';
		return '<span class="cbt-avatar cbt-avatar--text" style="width:' . (int) $px . 'px;height:' . (int) $px . 'px">' . esc_html( mb_substr( $name, 0, 1 ) ) . '</span>';
	}

	public static function avatar_data( $args, $id_or_email ) {
		$uid = 0;
		if ( is_numeric( $id_or_email ) ) {
			$uid = (int) $id_or_email;
		} elseif ( $id_or_email instanceof WP_User ) {
			$uid = (int) $id_or_email->ID;
		} elseif ( $id_or_email instanceof WP_Post ) {
			$uid = (int) $id_or_email->post_author;
		}
		if ( $uid ) {
			$url = self::avatar_url( $uid );
			if ( $url ) {
				$args['url']          = $url;
				$args['found_avatar'] = true;
			}
		}
		return $args;
	}

	public static function handle_avatar() {
		$uid = self::guard();

		if ( ! empty( $_POST['remove'] ) ) {
			self::delete_avatar( $uid );
			self::back( 'edit-account', 'avatar_removed' );
		}

		if ( empty( $_FILES['cb_avatar']['name'] ) ) {
			self::back( 'edit-account', 'avatar_none' );
		}
		$f = $_FILES['cb_avatar']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! isset( $f['error'] ) || UPLOAD_ERR_OK !== (int) $f['error'] ) {
			self::back( 'edit-account', 'avatar_err' );
		}
		if ( (int) $f['size'] > 2 * 1024 * 1024 ) {
			self::back( 'edit-account', 'avatar_big' );
		}
		$info = @getimagesize( $f['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $info || ! in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			self::back( 'edit-account', 'avatar_type' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$id = media_handle_upload( 'cb_avatar', 0, array( 'post_title' => 'avatar-' . $uid ), array(
			'test_form' => false,
			'mimes'     => array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'webp'         => 'image/webp',
			),
		) );
		if ( is_wp_error( $id ) ) {
			self::back( 'edit-account', 'avatar_err' );
		}

		update_post_meta( $id, '_cb_avatar_owner', $uid );
		self::delete_avatar( $uid ); // عکس قبلی
		update_user_meta( $uid, self::AV_META, (int) $id );
		self::back( 'edit-account', 'avatar_saved' );
	}

	private static function delete_avatar( $uid ) {
		$old = (int) get_user_meta( $uid, self::AV_META, true );
		if ( $old && (int) get_post_meta( $old, '_cb_avatar_owner', true ) === (int) $uid ) {
			wp_delete_attachment( $old, true );
		}
		delete_user_meta( $uid, self::AV_META );
	}

	/* ====================================================================
	 * آدرس‌ها
	 * ==================================================================== */

	public static function get_addresses( $uid ) {
		$list = get_user_meta( $uid, self::ADDR_META, true );
		if ( is_array( $list ) ) {
			return $list;
		}
		// انتقال آدرسی که هنگام ثبت‌نام ذخیره شده
		$list = array();
		if ( get_user_meta( $uid, 'billing_address_1', true ) ) {
			$list[] = array(
				'id'         => 'a' . substr( md5( $uid . 'first' ), 0, 8 ),
				'title'      => 'آدرس اصلی',
				'first_name' => (string) get_user_meta( $uid, 'billing_first_name', true ),
				'last_name'  => (string) get_user_meta( $uid, 'billing_last_name', true ),
				'phone'      => (string) get_user_meta( $uid, 'billing_phone', true ),
				'province'   => (string) get_user_meta( $uid, 'cb_province', true ),
				'city'       => (string) ( get_user_meta( $uid, 'cb_city', true ) ? get_user_meta( $uid, 'cb_city', true ) : get_user_meta( $uid, 'billing_city', true ) ),
				'postcode'   => (string) get_user_meta( $uid, 'billing_postcode', true ),
				'address'    => (string) get_user_meta( $uid, 'billing_address_1', true ),
				'plak'       => (string) get_user_meta( $uid, 'cb_plak', true ),
				'unit'       => (string) get_user_meta( $uid, 'cb_unit', true ),
				'default'    => true,
			);
		}
		update_user_meta( $uid, self::ADDR_META, $list );
		return $list;
	}

	/** افزودن آدرس (مثلاً از صفحه پرداخت)؛ true اگر اضافه شد */
	public static function add_address( $uid, $addr ) {
		$list = self::get_addresses( $uid );
		if ( count( $list ) >= self::MAX_ADDR ) {
			return false;
		}
		foreach ( $list as $a ) {
			if ( isset( $a['postcode'], $a['address'] ) && $a['postcode'] === $addr['postcode'] && $a['address'] === $addr['address'] ) {
				return false;
			}
		}
		$addr['id']      = 'a' . substr( md5( uniqid( (string) $uid, true ) ), 0, 8 );
		$addr['default'] = empty( $list );
		$list[]          = $addr;
		self::save_addresses( $uid, $list );
		return true;
	}

	/** ذخیره و همگام‌سازی آدرس پیش‌فرض با فیلدهای صورت‌حساب ووکامرس */
	private static function save_addresses( $uid, $list ) {
		$list = array_values( $list );
		$has  = false;
		foreach ( $list as $a ) {
			if ( ! empty( $a['default'] ) ) {
				$has = true;
			}
		}
		if ( $list && ! $has ) {
			$list[0]['default'] = true;
		}
		update_user_meta( $uid, self::ADDR_META, $list );

		$def = null;
		foreach ( $list as $a ) {
			if ( ! empty( $a['default'] ) ) {
				$def = $a;
			}
		}
		if ( ! $def ) {
			return;
		}

		$state = CB_Auth_Locations::wc_state_code( $def['province'] );
		if ( '' === $state ) {
			$state = $def['province'];
		}
		$addr2 = 'پلاک ' . $def['plak'] . ( '' !== $def['unit'] ? '، واحد ' . $def['unit'] : '' );
		foreach ( array( 'billing', 'shipping' ) as $t ) {
			update_user_meta( $uid, $t . '_first_name', $def['first_name'] );
			update_user_meta( $uid, $t . '_last_name', $def['last_name'] );
			update_user_meta( $uid, $t . '_phone', $def['phone'] );
			update_user_meta( $uid, $t . '_country', 'IR' );
			update_user_meta( $uid, $t . '_state', $state );
			update_user_meta( $uid, $t . '_city', $def['city'] );
			update_user_meta( $uid, $t . '_address_1', $def['address'] );
			update_user_meta( $uid, $t . '_address_2', $addr2 );
			update_user_meta( $uid, $t . '_postcode', $def['postcode'] );
		}
		update_user_meta( $uid, 'cb_province', $def['province'] );
		update_user_meta( $uid, 'cb_city', $def['city'] );
		update_user_meta( $uid, 'cb_plak', $def['plak'] );
		update_user_meta( $uid, 'cb_unit', $def['unit'] );
	}

	/** @return array|WP_Error */
	private static function read_address( $uid ) {
		$title = sanitize_text_field( self::post( 'title' ) );
		$title = '' !== $title ? mb_substr( $title, 0, 40 ) : 'آدرس';

		$first = CB_Auth_Users::validate_name( self::post( 'first_name' ), 'نام' );
		$last  = CB_Auth_Users::validate_name( self::post( 'last_name' ), 'نام خانوادگی' );
		if ( is_wp_error( $first ) || is_wp_error( $last ) ) {
			return new WP_Error( 'bad' );
		}

		$phone = CB_Auth_Users::normalize_phone( self::post( 'phone' ) );
		if ( ! CB_Auth_Users::is_valid_phone( $phone ) ) {
			return new WP_Error( 'bad' );
		}

		$province = CB_Auth_Locations::find_province( self::post( 'province' ) );
		$city     = $province ? CB_Auth_Locations::find_city( $province, self::post( 'city' ) ) : null;
		if ( ! $province || ! $city ) {
			return new WP_Error( 'bad' );
		}

		$postcode = preg_replace( '/\D/', '', CB_Auth_Users::to_latin( self::post( 'postcode' ) ) );
		if ( 10 !== strlen( $postcode ) || preg_match( '/^(\d)\1{9}$/', $postcode ) ) {
			return new WP_Error( 'bad' );
		}

		$address = sanitize_textarea_field( self::post( 'address' ) );
		$len     = mb_strlen( $address );
		$plak    = sanitize_text_field( self::post( 'plak' ) );
		$unit    = sanitize_text_field( self::post( 'unit' ) );
		if ( $len < 8 || $len > 300 || '' === $plak || mb_strlen( $plak ) > 20 || mb_strlen( $unit ) > 20 ) {
			return new WP_Error( 'bad' );
		}

		return array(
			'title'      => $title,
			'first_name' => $first,
			'last_name'  => $last,
			'phone'      => $phone,
			'province'   => $province,
			'city'       => $city,
			'postcode'   => $postcode,
			'address'    => $address,
			'plak'       => $plak,
			'unit'       => $unit,
		);
	}

	public static function handle_address_save() {
		$uid  = self::guard();
		$addr = self::read_address( $uid );
		if ( is_wp_error( $addr ) ) {
			self::back( 'edit-address', 'addr_invalid' );
		}

		$list  = self::get_addresses( $uid );
		$id    = sanitize_key( self::post( 'id' ) );
		$found = false;

		foreach ( $list as $i => $a ) {
			if ( '' !== $id && isset( $a['id'] ) && $a['id'] === $id ) {
				$addr['id']      = $id;
				$addr['default'] = ! empty( $a['default'] );
				$list[ $i ]      = $addr;
				$found           = true;
			}
		}
		if ( ! $found ) {
			if ( count( $list ) >= self::MAX_ADDR ) {
				self::back( 'edit-address', 'addr_limit' );
			}
			$addr['id']      = 'a' . substr( md5( uniqid( (string) $uid, true ) ), 0, 8 );
			$addr['default'] = empty( $list );
			$list[]          = $addr;
		}

		if ( ! empty( $_POST['make_default'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			foreach ( $list as $i => $a ) {
				$list[ $i ]['default'] = ( $a['id'] === $addr['id'] );
			}
		}

		self::save_addresses( $uid, $list );
		self::back( 'edit-address', 'addr_saved' );
	}

	public static function handle_address_delete() {
		$uid  = self::guard();
		$id   = sanitize_key( self::post( 'id' ) );
		$list = array();
		foreach ( self::get_addresses( $uid ) as $a ) {
			if ( ! isset( $a['id'] ) || $a['id'] !== $id ) {
				$list[] = $a;
			}
		}
		self::save_addresses( $uid, $list );
		self::back( 'edit-address', 'addr_deleted' );
	}

	public static function handle_address_default() {
		$uid  = self::guard();
		$id   = sanitize_key( self::post( 'id' ) );
		$list = self::get_addresses( $uid );
		foreach ( $list as $i => $a ) {
			$list[ $i ]['default'] = ( isset( $a['id'] ) && $a['id'] === $id );
		}
		self::save_addresses( $uid, $list );
		self::back( 'edit-address', 'addr_default' );
	}

	private static function address_fields( $a, $uid, $id = '' ) {
		$a = wp_parse_args( $a, array(
			'title' => '', 'first_name' => '', 'last_name' => '', 'phone' => '', 'province' => '', 'city' => '',
			'postcode' => '', 'address' => '', 'plak' => '', 'unit' => '', 'default' => false,
		) );
		if ( '' === $a['phone'] ) {
			$a['phone'] = (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true );
		}
		$u = get_userdata( $uid );
		if ( '' === $a['first_name'] && $u ) {
			$a['first_name'] = (string) $u->first_name;
		}
		if ( '' === $a['last_name'] && $u ) {
			$a['last_name'] = (string) $u->last_name;
		}

		if ( '' !== $id ) {
			echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
		}
		echo '<div class="cbt-grid2">';
		echo '<div class="cbt-field"><label>عنوان آدرس</label><input type="text" name="title" maxlength="40" placeholder="مثلاً: منزل، محل کار" value="' . esc_attr( $a['title'] ) . '"></div>';
		echo '<div class="cbt-field"><label>شماره‌ی تحویل‌گیرنده</label><input type="tel" dir="ltr" inputmode="numeric" name="phone" maxlength="14" value="' . esc_attr( $a['phone'] ) . '"></div>';
		echo '<div class="cbt-field"><label>نام</label><input type="text" name="first_name" maxlength="40" value="' . esc_attr( $a['first_name'] ) . '" required></div>';
		echo '<div class="cbt-field"><label>نام خانوادگی</label><input type="text" name="last_name" maxlength="40" value="' . esc_attr( $a['last_name'] ) . '" required></div>';

		echo '<div class="cbt-field"><label>استان</label><select name="province" data-cb-province required><option value="">انتخاب استان</option>';
		foreach ( CB_Auth_Locations::for_js() as $p ) {
			echo '<option value="' . esc_attr( $p['n'] ) . '"' . selected( $a['province'], $p['n'], false ) . '>' . esc_html( $p['n'] ) . '</option>';
		}
		echo '</select></div>';

		echo '<div class="cbt-field"><label>شهر</label><select name="city" data-cb-city data-selected="' . esc_attr( $a['city'] ) . '" required><option value="">ابتدا استان را انتخاب کنید</option>';
		if ( '' !== $a['province'] ) {
			foreach ( CB_Auth_Locations::for_js() as $p ) {
				if ( CB_Auth_Locations::norm( $p['n'] ) === CB_Auth_Locations::norm( $a['province'] ) ) {
					$cities = $p['c'];
					if ( CB_Auth_Locations::allow_other() ) {
						$cities[] = CB_Auth_Locations::OTHER;
					}
					foreach ( $cities as $c ) {
						echo '<option value="' . esc_attr( $c ) . '"' . selected( $a['city'], $c, false ) . '>' . esc_html( $c ) . '</option>';
					}
				}
			}
		}
		echo '</select></div>';

		echo '<div class="cbt-field"><label>کد پستی</label><input type="text" dir="ltr" inputmode="numeric" name="postcode" maxlength="10" value="' . esc_attr( $a['postcode'] ) . '" required></div>';
		echo '<div class="cbt-grid2 cbt-grid2--tight"><div class="cbt-field"><label>پلاک</label><input type="text" name="plak" maxlength="20" value="' . esc_attr( $a['plak'] ) . '" required></div>';
		echo '<div class="cbt-field"><label>واحد <span class="cbt-opt">(اختیاری)</span></label><input type="text" name="unit" maxlength="20" value="' . esc_attr( $a['unit'] ) . '"></div></div>';
		echo '</div>';
		echo '<div class="cbt-field"><label>آدرس</label><textarea name="address" rows="3" maxlength="300" required>' . esc_textarea( $a['address'] ) . '</textarea></div>';
		if ( empty( $a['default'] ) ) {
			echo '<label class="cbt-check"><input type="checkbox" name="make_default" value="1"> این آدرس، آدرس پیش‌فرض من باشد</label>';
		}
	}

	public static function page_addresses() {
		$uid  = get_current_user_id();
		$list = self::get_addresses( $uid );

		echo '<div class="cbt-acc">';
		echo '<div class="cbt-acc__head"><h2>آدرس‌های من</h2><p>آدرس پیش‌فرض در صفحه‌ی پرداخت به‌طور خودکار استفاده می‌شود.</p></div>';

		if ( empty( $list ) ) {
			echo '<div class="cbt-acc-empty">هنوز آدرسی ثبت نکرده‌اید.</div>';
		}

		echo '<div class="cbt-addr-grid">';
		foreach ( $list as $a ) {
			$id = isset( $a['id'] ) ? $a['id'] : '';
			echo '<div class="cbt-addr' . ( ! empty( $a['default'] ) ? ' is-default' : '' ) . '">';
			echo '<div class="cbt-addr__top"><strong>' . esc_html( $a['title'] ) . '</strong>';
			if ( ! empty( $a['default'] ) ) {
				echo '<span class="cbt-badge cbt-badge--gold">پیش‌فرض</span>';
			}
			echo '</div>';
			echo '<p class="cbt-addr__who">' . esc_html( $a['first_name'] . ' ' . $a['last_name'] ) . ' — <span dir="ltr">' . esc_html( $a['phone'] ) . '</span></p>';
			echo '<p class="cbt-addr__text">' . esc_html( $a['province'] . '، ' . $a['city'] . '، ' . $a['address'] . '، پلاک ' . $a['plak'] . ( '' !== $a['unit'] ? '، واحد ' . $a['unit'] : '' ) ) . '</p>';
			echo '<p class="cbt-addr__post">کد پستی: <span dir="ltr">' . esc_html( $a['postcode'] ) . '</span></p>';

			echo '<div class="cbt-addr__actions">';
			if ( empty( $a['default'] ) ) {
				self::form_open( 'address_default', ' class="cbt-inline-form"' );
				echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '"><button class="cbt-btn cbt-btn--ghost cbt-btn--sm" type="submit">پیش‌فرض شود</button></form>';
			}
			self::form_open( 'address_delete', ' class="cbt-inline-form" data-cb-confirm="این آدرس حذف شود؟"' );
			echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '"><button class="cbt-btn cbt-btn--ghost cbt-btn--sm cbt-btn--danger" type="submit">حذف</button></form>';
			echo '</div>';

			echo '<details class="cbt-edit"><summary>ویرایش آدرس</summary>';
			self::form_open( 'address_save' );
			self::address_fields( $a, $uid, $id );
			echo '<button class="cbt-btn cbt-btn--gold" type="submit">ذخیره تغییرات</button></form></details>';
			echo '</div>';
		}
		echo '</div>';

		if ( count( $list ) < self::MAX_ADDR ) {
			echo '<details class="cbt-edit cbt-edit--add" id="cbt-addr-form"><summary class="cbt-btn cbt-btn--primary">+ افزودن آدرس جدید</summary>';
			self::form_open( 'address_save' );
			self::address_fields( array(), $uid );
			echo '<button class="cbt-btn cbt-btn--gold" type="submit">ذخیره آدرس</button></form></details>';
		}
		echo '</div>';
	}

	/* ====================================================================
	 * اطلاعات حساب
	 * ==================================================================== */

	private static function has_password( $uid ) {
		return (bool) get_user_meta( $uid, 'cb_has_password', true );
	}

	public static function handle_profile() {
		$uid   = self::guard();
		$first = CB_Auth_Users::validate_name( self::post( 'first_name' ), 'نام' );
		$last  = CB_Auth_Users::validate_name( self::post( 'last_name' ), 'نام خانوادگی' );
		if ( is_wp_error( $first ) || is_wp_error( $last ) ) {
			self::back( 'edit-account', 'profile_bad' );
		}
		wp_update_user( array(
			'ID'           => $uid,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => $first . ' ' . $last,
		) );
		self::back( 'edit-account', 'profile_saved' );
	}

	public static function handle_email() {
		$uid = self::guard();
		$op  = self::post( 'op' );

		if ( 'cancel' === $op ) {
			delete_user_meta( $uid, 'cb_email_pending' );
			delete_user_meta( $uid, 'cb_email_token' );
			self::back( 'edit-account', 'email_cancel', '#cbt-sec-email' );
		}

		$email = ( 'resend' === $op ) ? sanitize_email( (string) get_user_meta( $uid, 'cb_email_pending', true ) ) : sanitize_email( self::post( 'email' ) );
		if ( '' === $email || ! is_email( $email ) ) {
			self::back( 'edit-account', 'email_invalid', '#cbt-sec-email' );
		}
		$exists = email_exists( $email );
		if ( $exists && (int) $exists !== (int) $uid ) {
			self::back( 'edit-account', 'email_taken', '#cbt-sec-email' );
		}

		$res = CB_Auth_Email::start_verification( $uid, $email );
		if ( true === $res ) {
			self::back( 'edit-account', 'email_sent', '#cbt-sec-email' );
		}
		self::back( 'edit-account', ( is_wp_error( $res ) && 'rate_limited' === $res->get_error_code() ) ? 'locked' : 'email_nomail', '#cbt-sec-email' );
	}

	/** نام کاربری و رمز عبور: برای جلوگیری از حدس زدن رمز فعلی، محدودیت تلاش دارد */
	private static function check_current_password( $uid, $user ) {
		if ( ! self::has_password( $uid ) ) {
			return true;
		}
		if ( CB_Auth_OTP::lock_remaining( 'accpw', (string) $uid ) > 0 ) {
			self::back( 'edit-account', 'locked', '#cbt-sec-security' );
		}
		$cur = isset( $_POST['current'] ) && is_string( $_POST['current'] ) ? wp_unslash( $_POST['current'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $cur || ! wp_check_password( $cur, $user->user_pass, $uid ) ) {
			$f = CB_Auth_OTP::register_fail( 'accpw', (string) $uid, CB_Auth_OTP::MAX_FAILS );
			self::back( 'edit-account', $f['locked'] ? 'locked' : 'pw_wrong', '#cbt-sec-security' );
		}
		CB_Auth_OTP::clear_fails( 'accpw', (string) $uid );
		return true;
	}

	public static function handle_username() {
		$uid  = self::guard();
		$user = get_userdata( $uid );
		$new  = self::post( 'username' );

		if ( $user && 0 === strcasecmp( $new, $user->user_login ) ) {
			self::back( 'edit-account', 'username_same', '#cbt-sec-security' );
		}
		self::check_current_password( $uid, $user );

		$valid = CB_Auth_Users::validate_username( $new );
		if ( is_wp_error( $valid ) ) {
			self::back( 'edit-account', 'username_bad', '#cbt-sec-security' );
		}

		global $wpdb;
		$old = $user->user_login;
		$wpdb->update( $wpdb->users, array( 'user_login' => $valid, 'user_nicename' => sanitize_title( $valid ) ), array( 'ID' => $uid ) );
		if ( $old === get_user_meta( $uid, 'nickname', true ) ) {
			update_user_meta( $uid, 'nickname', $valid );
		}
		clean_user_cache( $uid );

		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true ); // کوکی با نام کاربری قدیمی دیگر معتبر نیست
		self::back( 'edit-account', 'username_saved', '#cbt-sec-security' );
	}

	public static function handle_password() {
		$uid  = self::guard();
		$user = get_userdata( $uid );
		self::check_current_password( $uid, $user );

		$p1 = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$p2 = isset( $_POST['password2'] ) && is_string( $_POST['password2'] ) ? wp_unslash( $_POST['password2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		$check = CB_Auth_Users::validate_password( $p1, $user->user_login, (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true ) );
		if ( is_wp_error( $check ) ) {
			self::back( 'edit-account', 'pw_weak', '#cbt-sec-security' );
		}
		if ( $p1 !== $p2 ) {
			self::back( 'edit-account', 'pw_mismatch', '#cbt-sec-security' );
		}

		wp_update_user( array( 'ID' => $uid, 'user_pass' => $p1 ) );
		update_user_meta( $uid, 'cb_has_password', 1 );
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true );
		self::back( 'edit-account', 'pw_saved', '#cbt-sec-security' );
	}

	public static function page_profile() {
		$uid   = get_current_user_id();
		$u     = get_userdata( $uid );
		$phone = (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true );
		$has   = self::has_password( $uid );

		echo '<div class="cbt-acc">';
		echo '<div class="cbt-acc__head"><h2>اطلاعات حساب</h2><p>مشخصات، ایمیل، نام کاربری و رمز عبور خود را مدیریت کنید.</p></div>';

		// عکس پروفایل
		echo '<section class="cbt-acc-card"><h3>عکس پروفایل</h3><div class="cbt-avatar-row">';
		echo self::avatar( $uid, 88 ); // phpcs:ignore WordPress.Security.EscapeOutput
		self::form_open( 'avatar', ' enctype="multipart/form-data" class="cbt-avatar-form"' );
		echo '<input type="file" name="cb_avatar" accept="image/jpeg,image/png,image/webp" data-cb-avatar>';
		echo '<small class="cbt-hint">JPG، PNG یا WebP، حداکثر ۲ مگابایت</small>';
		echo '<div class="cbt-row-btns"><button class="cbt-btn cbt-btn--gold cbt-btn--sm" type="submit">ذخیره عکس</button>';
		if ( self::avatar_url( $uid ) ) {
			echo '<button class="cbt-btn cbt-btn--ghost cbt-btn--sm cbt-btn--danger" type="submit" name="remove" value="1" formnovalidate>حذف عکس</button>';
		}
		echo '</div></form></div></section>';

		// نام
		echo '<section class="cbt-acc-card"><h3>مشخصات</h3>';
		self::form_open( 'profile' );
		echo '<div class="cbt-grid2">';
		echo '<div class="cbt-field"><label>نام</label><input type="text" name="first_name" maxlength="40" value="' . esc_attr( $u->first_name ) . '" required></div>';
		echo '<div class="cbt-field"><label>نام خانوادگی</label><input type="text" name="last_name" maxlength="40" value="' . esc_attr( $u->last_name ) . '" required></div>';
		echo '</div>';
		echo '<div class="cbt-field"><label>شماره موبایل</label><input type="text" dir="ltr" value="' . esc_attr( $phone ) . '" disabled>';
		echo '<small class="cbt-hint">شماره‌ی موبایل با کد پیامکی تأیید شده و قابل تغییر نیست. برای تغییر، با پشتیبانی تماس بگیرید.</small></div>';
		echo '<button class="cbt-btn cbt-btn--gold" type="submit">ذخیره مشخصات</button></form></section>';

		// ایمیل
		$pending  = (string) get_user_meta( $uid, 'cb_email_pending', true );
		$verified = get_user_meta( $uid, 'cb_email_verified', true ) && '' !== $u->user_email;
		echo '<section class="cbt-acc-card" id="cbt-sec-email"><h3>ایمیل</h3>';
		if ( $verified ) {
			echo '<p class="cbt-emailrow"><span dir="ltr">' . esc_html( $u->user_email ) . '</span><span class="cbt-badge cbt-badge--ok">تأییدشده</span></p>';
		} elseif ( '' === $pending ) {
			echo '<p class="cbt-muted">ایمیلی ثبت نشده است. بعد از تأیید ایمیل، فاکتورها و اطلاعیه‌ها برایتان ارسال می‌شود.</p>';
		}
		if ( '' !== $pending ) {
			echo '<p class="cbt-emailrow"><span dir="ltr">' . esc_html( $pending ) . '</span><span class="cbt-badge cbt-badge--wait">در انتظار تأیید</span></p>';
			echo '<p class="cbt-muted">لینک تأیید را از ایمیل خود باز کنید. تا تأیید نشود، ایمیلی برای شما ارسال نمی‌شود.</p>';
			echo '<div class="cbt-row-btns">';
			self::form_open( 'email', ' class="cbt-inline-form"' );
			echo '<input type="hidden" name="op" value="resend"><button class="cbt-btn cbt-btn--ghost cbt-btn--sm" type="submit">ارسال مجدد لینک</button></form>';
			self::form_open( 'email', ' class="cbt-inline-form"' );
			echo '<input type="hidden" name="op" value="cancel"><button class="cbt-btn cbt-btn--ghost cbt-btn--sm cbt-btn--danger" type="submit">لغو</button></form>';
			echo '</div>';
		}
		self::form_open( 'email' );
		echo '<input type="hidden" name="op" value="send">';
		echo '<div class="cbt-field"><label>' . ( $verified ? 'تغییر ایمیل' : 'افزودن ایمیل' ) . '</label><input type="email" dir="ltr" name="email" maxlength="100" placeholder="name@example.com" required></div>';
		echo '<button class="cbt-btn cbt-btn--primary" type="submit">ارسال لینک تأیید</button></form></section>';

		// امنیت
		echo '<section class="cbt-acc-card" id="cbt-sec-security"><h3>نام کاربری</h3>';
		self::form_open( 'username' );
		echo '<div class="cbt-field"><label>نام کاربری</label><input type="text" dir="ltr" name="username" maxlength="30" value="' . esc_attr( $u->user_login ) . '" autocapitalize="none" required>';
		echo '<small class="cbt-hint">انگلیسی، ۳ تا ۳۰ کاراکتر (حروف، عدد، نقطه، خط تیره، زیرخط)</small></div>';
		if ( $has ) {
			echo '<div class="cbt-field"><label>رمز عبور فعلی (برای تأیید)</label><input type="password" dir="ltr" name="current" autocomplete="current-password" required></div>';
		}
		echo '<button class="cbt-btn cbt-btn--primary" type="submit">تغییر نام کاربری</button></form></section>';

		echo '<section class="cbt-acc-card"><h3>' . ( $has ? 'تغییر رمز عبور' : 'ساخت رمز عبور' ) . '</h3>';
		if ( ! $has ) {
			echo '<p class="cbt-muted">با ساخت رمز عبور می‌توانید بدون پیامک هم وارد شوید.</p>';
		}
		self::form_open( 'password' );
		if ( $has ) {
			echo '<div class="cbt-field"><label>رمز عبور فعلی</label><input type="password" dir="ltr" name="current" autocomplete="current-password" required></div>';
		}
		echo '<div class="cbt-grid2"><div class="cbt-field"><label>رمز عبور جدید</label><input type="password" dir="ltr" lang="en" name="password" autocomplete="new-password" required></div>';
		echo '<div class="cbt-field"><label>تکرار رمز عبور جدید</label><input type="password" dir="ltr" lang="en" name="password2" autocomplete="new-password" required></div></div>';
		echo '<small class="cbt-hint">حداقل ۸ کاراکتر، فقط انگلیسی، شامل حداقل یک حرف و یک عدد</small>';
		echo '<div class="cbt-spacer"></div><button class="cbt-btn cbt-btn--gold" type="submit">ذخیره رمز عبور</button></form></section>';

		echo '</div>';
	}

	/* ====================================================================
	 * داشبورد
	 * ==================================================================== */

	public static function render_dashboard() {
		$uid   = get_current_user_id();
		$u     = get_userdata( $uid );
		$phone = (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true );

		$all     = wc_get_orders( array( 'customer_id' => $uid, 'limit' => -1, 'return' => 'ids' ) );
		$waiting = wc_get_orders( array(
			'customer_id' => $uid,
			'limit'       => -1,
			'return'      => 'ids',
			'status'      => array( 'wc-pending', 'wc-cb-await-review', 'wc-cb-await-pay', 'wc-on-hold' ),
		) );
		$recent  = wc_get_orders( array( 'customer_id' => $uid, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
		$addrs   = self::get_addresses( $uid );

		$verified = get_user_meta( $uid, 'cb_email_verified', true ) && '' !== $u->user_email;
		$orders_u = wc_get_endpoint_url( 'orders', '', wc_get_page_permalink( 'myaccount' ) );
		$addr_u   = wc_get_endpoint_url( 'edit-address', '', wc_get_page_permalink( 'myaccount' ) );
		$acc_u    = wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) );

		echo '<div class="cbt-acc">';
		echo '<section class="cbt-acc-hero">' . self::avatar( $uid, 72 ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div><span class="cbt-acc-hero__kicker">خوش آمدید</span><h2>' . esc_html( $u->display_name ) . '</h2>';
		echo '<p dir="ltr">' . esc_html( $phone ) . ' · @' . esc_html( $u->user_login ) . '</p></div></section>';

		echo '<div class="cbt-acc-stats">';
		echo '<a class="cbt-acc-stat" href="' . esc_url( $orders_u ) . '"><strong>' . (int) count( $all ) . '</strong><span>سفارش‌های من</span></a>';
		echo '<a class="cbt-acc-stat' . ( $waiting ? ' is-alert' : '' ) . '" href="' . esc_url( $orders_u ) . '"><strong>' . (int) count( $waiting ) . '</strong><span>در انتظار اقدام</span></a>';
		echo '<a class="cbt-acc-stat" href="' . esc_url( $addr_u ) . '"><strong>' . (int) count( $addrs ) . '</strong><span>آدرس ثبت‌شده</span></a>';
		echo '<a class="cbt-acc-stat' . ( $verified ? '' : ' is-alert' ) . '" href="' . esc_url( $acc_u ) . '#cbt-sec-email"><strong>' . ( $verified ? '✓' : '!' ) . '</strong><span>' . ( $verified ? 'ایمیل تأییدشده' : 'ایمیل تأیید نشده' ) . '</span></a>';
		echo '</div>';

		if ( ! $verified ) {
			echo '<div class="cbt-alert cbt-alert--info">ایمیل خود را ثبت و تأیید کنید تا فاکتورها و اطلاعیه‌ها برایتان ارسال شود. <a href="' . esc_url( $acc_u . '#cbt-sec-email' ) . '">تأیید ایمیل</a></div>';
		}
		if ( empty( $addrs ) ) {
			echo '<div class="cbt-alert cbt-alert--info">هنوز آدرسی ثبت نکرده‌اید. <a href="' . esc_url( $addr_u ) . '">افزودن آدرس</a></div>';
		}

		echo '<section class="cbt-acc-card"><div class="cbt-acc-card__head"><h3>آخرین سفارش‌ها</h3><a href="' . esc_url( $orders_u ) . '">همه سفارش‌ها</a></div>';
		if ( empty( $recent ) ) {
			echo '<p class="cbt-muted">هنوز سفارشی ثبت نکرده‌اید.</p><a class="cbt-btn cbt-btn--gold" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">رفتن به فروشگاه</a>';
		} else {
			echo '<ul class="cbt-orderlist">';
			foreach ( $recent as $o ) {
				echo '<li><div><strong>سفارش #' . esc_html( $o->get_order_number() ) . '</strong><small>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</small></div>';
				echo '<span class="cbt-status cbt-status--' . esc_attr( $o->get_status() ) . '">' . esc_html( wc_get_order_status_name( $o->get_status() ) ) . '</span>';
				echo '<span class="cbt-orderlist__total">' . wp_kses_post( $o->get_formatted_order_total() ) . '</span>';
				echo '<a class="cbt-btn cbt-btn--ghost cbt-btn--sm" href="' . esc_url( $o->get_view_order_url() ) . '">جزئیات</a>';
				if ( CB_Invoice::available( $o ) ) {
					echo '<a class="cbt-btn cbt-btn--ghost cbt-btn--sm" target="_blank" rel="noopener" href="' . esc_url( CB_Invoice::url( $o ) ) . '">' . esc_html( CB_Invoice::title( $o ) ) . '</a>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</section></div>';
	}
}
