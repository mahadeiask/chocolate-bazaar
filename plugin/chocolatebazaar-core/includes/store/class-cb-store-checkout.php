<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * سبد خرید و پرداخت کلاسیک، فیلدهای ساده‌ی پرداخت (بدون ایمیل، با آدرس ثبت‌شده)
 */
class CB_Store_Checkout {

	public static function init() {
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'fields' ), 20 );
		add_filter( 'woocommerce_ship_to_different_address_checked', '__return_false' );
		add_filter( 'option_woocommerce_ship_to_destination', array( __CLASS__, 'billing_only' ) );
		add_filter( 'default_checkout_billing_country', array( __CLASS__, 'country' ) );
		add_filter( 'woocommerce_order_button_text', array( __CLASS__, 'button_text' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'order_email' ), 10, 2 );
		add_action( 'admin_post_cb_classic_pages', array( __CLASS__, 'convert_pages' ) );
		add_action( 'woocommerce_before_checkout_billing_form', array( __CLASS__, 'address_picker' ) );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'maybe_save_address' ), 20, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 26 );
	}

	public static function assets() {
		if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && is_user_logged_in() ) {
			wp_enqueue_script( 'cb-checkout', CB_CORE_URL . 'assets/js/cb-checkout.js', array(), filemtime( CB_CORE_PATH . 'assets/js/cb-checkout.js' ), true );
		}
	}

	/**
	 * انتخاب آدرس تحویل: کارت‌های آدرس‌های ثبت‌شده + «افزودن آدرس جدید».
	 * فیلدهای صورت‌حساب ووکامرس همچنان داده‌ی اصلی هستند؛ انتخاب یک کارت آن‌ها را پر می‌کند.
	 */
	public static function address_picker() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$uid    = get_current_user_id();
		$list   = CB_Account::get_addresses( $uid );
		$manage = wc_get_endpoint_url( 'edit-address', '', wc_get_page_permalink( 'myaccount' ) );

		echo '<div class="cbt-addrpick" id="cbt-addrpick">';
		echo '<div class="cbt-addrpick__head"><h3>آدرس تحویل</h3><a href="' . esc_url( $manage ) . '">مدیریت آدرس‌ها در حساب من</a></div>';
		echo '<div class="cbt-addrpick__list">';

		foreach ( $list as $a ) {
			$state = CB_Auth_Locations::wc_state_code( $a['province'] );
			if ( '' === $state ) {
				$state = $a['province'];
			}
			$addr2   = 'پلاک ' . $a['plak'] . ( '' !== $a['unit'] ? '، واحد ' . $a['unit'] : '' );
			$default = ! empty( $a['default'] );

			echo '<label class="cbt-addrcard' . ( $default ? ' is-default' : '' ) . '">';
			echo '<input type="radio" name="cb_addr_choice" value="' . esc_attr( $a['id'] ) . '"' . checked( $default, true, false )
				. ' data-first="' . esc_attr( $a['first_name'] ) . '" data-last="' . esc_attr( $a['last_name'] ) . '" data-phone="' . esc_attr( $a['phone'] ) . '"'
				. ' data-state="' . esc_attr( $state ) . '" data-city="' . esc_attr( $a['city'] ) . '" data-postcode="' . esc_attr( $a['postcode'] ) . '"'
				. ' data-address1="' . esc_attr( $a['address'] ) . '" data-address2="' . esc_attr( $addr2 ) . '">';
			echo '<span class="cbt-addrcard__body"><span class="cbt-addrcard__top"><strong>' . esc_html( $a['title'] ) . '</strong>' . ( $default ? '<em>پیش‌فرض</em>' : '' ) . '</span>';
			echo '<span class="cbt-addrcard__who">' . esc_html( $a['first_name'] . ' ' . $a['last_name'] ) . ' — <bdi>' . esc_html( $a['phone'] ) . '</bdi></span>';
			echo '<span class="cbt-addrcard__text">' . esc_html( $a['province'] . '، ' . $a['city'] . '، ' . $a['address'] . '، ' . $addr2 ) . '</span>';
			echo '<span class="cbt-addrcard__post">کد پستی: <bdi>' . esc_html( $a['postcode'] ) . '</bdi></span></span></label>';
		}

		echo '<label class="cbt-addrcard cbt-addrcard--new"><input type="radio" name="cb_addr_choice" value="new"' . checked( empty( $list ), true, false ) . '>';
		echo '<span class="cbt-addrcard__body"><span class="cbt-addrcard__top"><strong>+ افزودن آدرس جدید</strong></span><span class="cbt-addrcard__text">آدرس دیگری را همین‌جا وارد کنید.</span></span></label>';
		echo '</div>';
		echo '<label class="cbt-check cbt-addrpick__save" hidden><input type="checkbox" name="cb_save_address" value="1" checked> این آدرس در «آدرس‌های من» ذخیره شود</label>';
		echo '</div>';
	}

	/** اگر مشتری آدرس جدید وارد کرده و تیک ذخیره را زده، به آدرس‌های حسابش اضافه شود */
	public static function maybe_save_address( $order_id, $posted, $order ) {
		if ( ! is_user_logged_in() || empty( $_POST['cb_save_address'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$choice = isset( $_POST['cb_addr_choice'] ) ? sanitize_text_field( wp_unslash( $_POST['cb_addr_choice'] ) ) : 'new'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'new' !== $choice ) {
			return;
		}
		$uid  = get_current_user_id();
		$code = isset( $posted['billing_state'] ) ? (string) $posted['billing_state'] : '';

		$province = $code;
		$states   = WC()->countries ? WC()->countries->get_states( 'IR' ) : array();
		if ( is_array( $states ) && isset( $states[ $code ] ) ) {
			$label    = (string) $states[ $code ];
			$province = preg_match( '/\(([^)]+)\)/u', $label, $m ) ? $m[1] : $label;
		}
		$found    = CB_Auth_Locations::find_province( $province );
		$province = $found ? $found : $province;

		$addr2 = isset( $posted['billing_address_2'] ) ? (string) $posted['billing_address_2'] : '';
		$plak  = $addr2;
		$unit  = '';
		if ( preg_match( '/پلاک\s*([^،,]+)/u', $addr2, $pm ) ) {
			$plak = trim( $pm[1] );
		}
		if ( preg_match( '/واحد\s*(.+)$/u', $addr2, $um ) ) {
			$unit = trim( $um[1] );
		}

		$list = CB_Account::get_addresses( $uid );
		CB_Account::add_address( $uid, array(
			'title'      => 'آدرس ' . ( count( $list ) + 1 ),
			'first_name' => isset( $posted['billing_first_name'] ) ? (string) $posted['billing_first_name'] : '',
			'last_name'  => isset( $posted['billing_last_name'] ) ? (string) $posted['billing_last_name'] : '',
			'phone'      => isset( $posted['billing_phone'] ) ? CB_Auth_Users::normalize_phone( $posted['billing_phone'] ) : '',
			'province'   => $province,
			'city'       => isset( $posted['billing_city'] ) ? (string) $posted['billing_city'] : '',
			'postcode'   => isset( $posted['billing_postcode'] ) ? preg_replace( '/\D/', '', CB_Auth_Users::to_latin( $posted['billing_postcode'] ) ) : '',
			'address'    => isset( $posted['billing_address_1'] ) ? (string) $posted['billing_address_1'] : '',
			'plak'       => mb_substr( $plak, 0, 20 ),
			'unit'       => mb_substr( $unit, 0, 20 ),
		) );
	}

	public static function billing_only() {
		return 'billing_only';
	}

	public static function country() {
		return 'IR';
	}

	public static function button_text() {
		return 'ثبت سفارش و ارسال برای تأیید';
	}

	public static function fields( $f ) {
		unset( $f['billing']['billing_company'], $f['billing']['billing_email'] );

		$set = array(
			'billing_first_name' => array( 'نام', 10 ),
			'billing_last_name'  => array( 'نام خانوادگی', 20 ),
			'billing_phone'      => array( 'شماره موبایل', 30 ),
			'billing_state'      => array( 'استان', 40 ),
			'billing_city'       => array( 'شهر', 50 ),
			'billing_postcode'   => array( 'کد پستی', 60 ),
			'billing_address_1'  => array( 'آدرس', 70 ),
			'billing_address_2'  => array( 'پلاک و واحد', 80 ),
		);
		foreach ( $set as $key => $cfg ) {
			if ( ! isset( $f['billing'][ $key ] ) ) {
				continue;
			}
			$f['billing'][ $key ]['label']    = $cfg[0];
			$f['billing'][ $key ]['priority'] = $cfg[1];
			$f['billing'][ $key ]['required'] = true;
		}
		if ( isset( $f['billing']['billing_address_2'] ) ) {
			$f['billing']['billing_address_2']['placeholder']  = 'مثلاً: پلاک ۱۲، واحد ۳';
			$f['billing']['billing_address_2']['label_class']  = array();
		}
		if ( isset( $f['billing']['billing_postcode'] ) ) {
			$f['billing']['billing_postcode']['custom_attributes'] = array( 'inputmode' => 'numeric', 'maxlength' => '10' );
		}
		if ( isset( $f['billing']['billing_phone'] ) ) {
			$f['billing']['billing_phone']['custom_attributes'] = array( 'inputmode' => 'numeric' );
		}
		if ( isset( $f['order']['order_comments'] ) ) {
			$f['order']['order_comments']['label']       = 'توضیحات سفارش ';
			$f['order']['order_comments']['placeholder'] = 'اگر نکته‌ای درباره‌ی سفارش دارید اینجا بنویسید.';
		}
		return $f;
	}

	/** ایمیل سفارش فقط وقتی پر می‌شود که ایمیل مشتری تأیید شده باشد */
	public static function order_email( $order, $data ) {
		$uid = (int) $order->get_customer_id();
		if ( ! $uid || ! get_user_meta( $uid, 'cb_email_verified', true ) ) {
			return;
		}
		$user = get_userdata( $uid );
		if ( $user && '' !== $user->user_email ) {
			$order->set_billing_email( $user->user_email );
		}
	}

	/** تبدیل صفحه‌های سبد و پرداخت از بلوک به شورت‌کد (با پشتیبان‌گیری از محتوای قبلی) */
	public static function convert_pages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'cb_classic_pages' );

		$map = array(
			'cart'     => '[woocommerce_cart]',
			'checkout' => '[woocommerce_checkout]',
		);
		foreach ( $map as $page => $shortcode ) {
			$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page ) : 0;
			if ( $id > 0 ) {
				$post = get_post( $id );
				if ( $post && false === strpos( $post->post_content, $shortcode ) ) {
					update_post_meta( $id, '_cb_blocks_backup', $post->post_content );
					wp_update_post( array( 'ID' => $id, 'post_content' => $shortcode ) );
				}
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cb-store&cb_done=1' ) );
		exit;
	}
}
