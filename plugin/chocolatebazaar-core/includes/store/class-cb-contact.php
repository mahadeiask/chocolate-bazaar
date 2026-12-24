<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فرم تماس با ما: ذخیره در «پیام‌های تماس» + ایمیل به مدیر
 * شورت‌کد: [cb_contact_form]
 */
class CB_Contact {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_shortcode( 'cb_contact_form', array( __CLASS__, 'form' ) );
		add_action( 'admin_post_nopriv_cb_contact', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_cb_contact', array( __CLASS__, 'handle' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
		add_filter( 'manage_cb_message_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_cb_message_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
	}

	public static function register_cpt() {
		register_post_type( 'cb_message', array(
			'labels'          => array(
				'name'          => 'پیام‌های تماس',
				'singular_name' => 'پیام تماس',
				'menu_name'     => 'پیام‌های تماس',
				'all_items'     => 'پیام‌های تماس',
				'edit_item'     => 'مشاهده پیام',
				'not_found'     => 'هنوز پیامی دریافت نشده است.',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'cb-store',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		) );
	}

	/* ---------- ستون‌ها و جزئیات پیام در پیشخوان ---------- */

	public static function columns( $cols ) {
		return array(
			'cb'        => isset( $cols['cb'] ) ? $cols['cb'] : '',
			'title'     => 'موضوع',
			'cb_name'   => 'نام',
			'cb_phone'  => 'تلفن',
			'date'      => 'تاریخ',
		);
	}

	public static function column_value( $col, $post_id ) {
		if ( 'cb_name' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, 'cb_name', true ) );
		} elseif ( 'cb_phone' === $col ) {
			echo '<span dir="ltr">' . esc_html( (string) get_post_meta( $post_id, 'cb_phone', true ) ) . '</span>';
		}
	}

	public static function metabox() {
		add_meta_box( 'cb_message_box', 'جزئیات پیام', array( __CLASS__, 'metabox_html' ), 'cb_message', 'normal', 'high' );
	}

	public static function metabox_html( $post ) {
		$rows = array(
			'نام'    => get_post_meta( $post->ID, 'cb_name', true ),
			'تلفن'   => get_post_meta( $post->ID, 'cb_phone', true ),
			'ایمیل'  => get_post_meta( $post->ID, 'cb_email', true ),
		);
		echo '<table class="form-table" role="presentation">';
		foreach ( $rows as $label => $val ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td dir="auto">' . esc_html( (string) $val ) . '</td></tr>';
		}
		echo '<tr><th>پیام</th><td>' . nl2br( esc_html( $post->post_content ) ) . '</td></tr></table>';
	}

	/* ---------- فرم ---------- */

	private static function messages() {
		return array(
			'1'      => array( 'ok', 'پیام شما ارسال شد. به‌زودی با شما تماس می‌گیریم.' ),
			'fields' => array( 'err', 'لطفاً نام، تلفن (یا ایمیل) و پیام خود را کامل وارد کنید.' ),
			'phone'  => array( 'err', 'شماره تلفن معتبر نیست.' ),
			'email'  => array( 'err', 'ایمیل معتبر نیست.' ),
			'time'   => array( 'err', 'نشست فرم منقضی شده است؛ صفحه را دوباره باز کنید.' ),
			'rate'   => array( 'err', 'تعداد پیام‌ها زیاد بود؛ چند دقیقه بعد دوباره تلاش کنید.' ),
			'save'   => array( 'err', 'ارسال پیام انجام نشد؛ دوباره تلاش کنید.' ),
		);
	}

	public static function form() {
		$ts   = time();
		$sig  = hash_hmac( 'sha256', (string) $ts, wp_salt( 'nonce' ) );
		$code = '';
		if ( isset( $_GET['cb_sent'] ) ) {
			$code = '1';
		} elseif ( isset( $_GET['cb_err'] ) ) {
			$code = sanitize_key( wp_unslash( $_GET['cb_err'] ) );
		}
		$msgs = self::messages();

		ob_start();
		echo '<form class="cbt-form" id="cb-contact-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		if ( isset( $msgs[ $code ] ) ) {
			echo '<div class="cbt-alert cbt-alert--' . esc_attr( $msgs[ $code ][0] ) . '" role="alert">' . esc_html( $msgs[ $code ][1] ) . '</div>';
		}
		echo '<input type="hidden" name="action" value="cb_contact">';
		echo '<input type="hidden" name="cb_ts" value="' . esc_attr( (string) $ts ) . '"><input type="hidden" name="cb_sig" value="' . esc_attr( $sig ) . '">';
		echo '<div class="cbt-hp" aria-hidden="true"><label>وب‌سایت<input type="text" name="cb_website" tabindex="-1" autocomplete="off"></label></div>';
		echo '<div class="cbt-grid2">';
		echo '<div class="cbt-field"><label for="cbc-name">نام و نام خانوادگی</label><input id="cbc-name" name="cb_name" type="text" maxlength="80" autocomplete="name" required></div>';
		echo '<div class="cbt-field"><label for="cbc-phone">شماره تماس</label><input id="cbc-phone" name="cb_phone" type="tel" dir="ltr" inputmode="numeric" maxlength="14" autocomplete="tel" placeholder="09123456789"></div>';
		echo '</div>';
		echo '<div class="cbt-field"><label for="cbc-email">ایمیل <span class="cbt-opt">(اختیاری)</span></label><input id="cbc-email" name="cb_email" type="email" dir="ltr" maxlength="100" autocomplete="email"></div>';
		echo '<div class="cbt-field"><label for="cbc-subject">موضوع <span class="cbt-opt">(اختیاری)</span></label><input id="cbc-subject" name="cb_subject" type="text" maxlength="120"></div>';
		echo '<div class="cbt-field"><label for="cbc-msg">پیام شما</label><textarea id="cbc-msg" name="cb_message" rows="5" maxlength="2000" required></textarea></div>';
		echo '<button type="submit" class="cbt-btn cbt-btn--gold">ارسال پیام</button>';
		echo '</form>';
		return ob_get_clean();
	}

	/* ---------- دریافت پیام ---------- */

	private static function back( $arg, $val ) {
		$back = wp_get_referer();
		$back = $back ? $back : home_url( '/' );
		$back = remove_query_arg( array( 'cb_sent', 'cb_err' ), $back );
		wp_safe_redirect( add_query_arg( $arg, $val, $back ) . '#cb-contact-form' );
		exit;
	}

	public static function handle() {
		// تله‌ی ربات
		if ( ! empty( $_POST['cb_website'] ) ) {
			self::back( 'cb_sent', '1' );
		}

		$ts  = isset( $_POST['cb_ts'] ) ? (int) $_POST['cb_ts'] : 0;
		$sig = isset( $_POST['cb_sig'] ) ? sanitize_text_field( wp_unslash( $_POST['cb_sig'] ) ) : '';
		$ok  = $ts && hash_equals( hash_hmac( 'sha256', (string) $ts, wp_salt( 'nonce' ) ), $sig );
		if ( ! $ok || ( time() - $ts ) < 3 || ( time() - $ts ) > 8 * DAY_IN_SECONDS ) {
			self::back( 'cb_err', 'time' );
		}

		$ip = CB_Auth_OTP::client_ip();
		$id = $ip ? $ip : 'unknown';
		if ( count( CB_Auth_OTP::hits( 'contact', $id, 600 ) ) >= 3 ) {
			self::back( 'cb_err', 'rate' );
		}

		$name    = isset( $_POST['cb_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cb_name'] ) ) : '';
		$phone   = isset( $_POST['cb_phone'] ) ? CB_Auth_Users::normalize_phone( wp_unslash( $_POST['cb_phone'] ) ) : '';
		$email   = isset( $_POST['cb_email'] ) ? sanitize_email( wp_unslash( $_POST['cb_email'] ) ) : '';
		$subject = isset( $_POST['cb_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['cb_subject'] ) ) : '';
		$message = isset( $_POST['cb_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cb_message'] ) ) : '';

		if ( mb_strlen( $name ) < 2 || mb_strlen( $message ) < 5 || ( '' === $phone && '' === $email ) ) {
			self::back( 'cb_err', 'fields' );
		}
		if ( '' !== $phone && ! CB_Auth_Users::is_valid_phone( $phone ) ) {
			self::back( 'cb_err', 'phone' );
		}
		if ( '' !== $email && ! is_email( $email ) ) {
			self::back( 'cb_err', 'email' );
		}

		CB_Auth_OTP::add_hit( 'contact', $id, 600 );

		$title   = '' !== $subject ? $subject : 'پیام جدید';
		$post_id = wp_insert_post( array(
			'post_type'    => 'cb_message',
			'post_status'  => 'publish',
			'post_title'   => wp_strip_all_tags( $title . ' — ' . $name ),
			'post_content' => $message,
			'meta_input'   => array(
				'cb_name'  => $name,
				'cb_phone' => $phone,
				'cb_email' => $email,
				'cb_ip'    => $ip,
			),
		), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			self::back( 'cb_err', 'save' );
		}

		$to = (string) cb_opt( 'general', 'contact_to', '' );
		$to = is_email( $to ) ? $to : get_option( 'admin_email' );
		$body = "نام: {$name}\nتلفن: {$phone}\nایمیل: {$email}\nموضوع: {$subject}\n\n{$message}";
		wp_mail( $to, '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] پیام جدید از فرم تماس', $body );

		self::back( 'cb_sent', '1' );
	}
}
