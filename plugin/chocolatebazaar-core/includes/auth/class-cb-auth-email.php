<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تأیید ایمیل: ایمیل مشتری فقط «در انتظار تأیید» ذخیره می‌شود و تا وقتی لینک تأیید را نزند،
 * هیچ ایمیلی (فاکتور، اطلاعیه و ...) برایش ارسال نمی‌شود.
 */
class CB_Auth_Email {

	const TTL = 172800; // ۴۸ ساعت

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_link' ), 1 );

		$ids = array( 'customer_invoice', 'customer_note', 'customer_processing_order', 'customer_completed_order', 'customer_on_hold_order', 'customer_refunded_order', 'customer_failed_order' );
		foreach ( $ids as $id ) {
			add_filter( 'woocommerce_email_recipient_' . $id, array( __CLASS__, 'guard_recipient' ), 99, 2 );
		}
	}

	/** ایمیل‌های ووکامرس به مشتری فقط وقتی ارسال می‌شوند که ایمیل او تأیید شده باشد */
	public static function guard_recipient( $recipient, $object ) {
		if ( ! $object instanceof WC_Order ) {
			return $recipient;
		}
		return self::is_verified_for_order( $object ) ? $recipient : '';
	}

	public static function is_verified_for_order( $order ) {
		$uid = (int) $order->get_customer_id();
		if ( ! $uid || ! get_user_meta( $uid, 'cb_email_verified', true ) ) {
			return false;
		}
		$user = get_userdata( $uid );
		return $user && '' !== $user->user_email && 0 === strcasecmp( $user->user_email, (string) $order->get_billing_email() );
	}

	/** @return true|WP_Error */
	public static function start_verification( $user_id, $email ) {
		$user_id = (int) $user_id;
		update_user_meta( $user_id, 'cb_email_pending', $email );

		if ( count( CB_Auth_OTP::hits( 'mail', $user_id, 3600 ) ) >= 3 ) {
			return new WP_Error( 'rate_limited', 'تعداد ارسال ایمیل تأیید زیاد بود؛ بعداً دوباره تلاش کنید.' );
		}
		CB_Auth_OTP::add_hit( 'mail', $user_id, 3600 );

		try {
			$token = bin2hex( random_bytes( 24 ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'token_failed', 'خطای داخلی.' );
		}

		update_user_meta( $user_id, 'cb_email_token', array(
			'hash'  => hash( 'sha256', $token ),
			'exp'   => time() + self::TTL,
			'email' => $email,
		) );

		$url  = add_query_arg( array( 'cb_verify_email' => $token, 'u' => $user_id ), home_url( '/' ) );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;line-height:2;font-size:15px">'
			. '<p>سلام،</p>'
			. '<p>برای تأیید ایمیل خود در ' . esc_html( $site ) . ' روی دکمه‌ی زیر بزنید:</p>'
			. '<p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:10px 22px;background:#6b3f2a;color:#ffffff;border-radius:8px;text-decoration:none">تأیید ایمیل</a></p>'
			. '<p style="color:#777;font-size:13px">اگر این درخواست از طرف شما نبوده، این ایمیل را نادیده بگیرید. این لینک ۴۸ ساعت اعتبار دارد.</p>'
			. '</div>';

		$sent = wp_mail( $email, 'تأیید ایمیل شما در ' . $site, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );

		return $sent ? true : new WP_Error( 'mail_failed', 'ارسال ایمیل انجام نشد.' );
	}

	/** کلیک روی لینک تأیید */
	public static function handle_link() {
		if ( empty( $_GET['cb_verify_email'] ) || empty( $_GET['u'] ) ) {
			return;
		}

		$token = sanitize_text_field( wp_unslash( $_GET['cb_verify_email'] ) );
		$uid   = absint( $_GET['u'] );
		$ok    = false;

		if ( $uid && preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
			$data = get_user_meta( $uid, 'cb_email_token', true );
			if ( is_array( $data ) && ! empty( $data['hash'] ) && ! empty( $data['email'] )
				&& hash_equals( (string) $data['hash'], hash( 'sha256', $token ) )
				&& time() <= (int) $data['exp'] && is_email( $data['email'] ) ) {

				$other = email_exists( $data['email'] );
				if ( ! $other || (int) $other === $uid ) {
					$res = wp_update_user( array( 'ID' => $uid, 'user_email' => $data['email'] ) );
					if ( ! is_wp_error( $res ) ) {
						update_user_meta( $uid, 'billing_email', $data['email'] );
						update_user_meta( $uid, 'cb_email_verified', 1 );
						delete_user_meta( $uid, 'cb_email_token' );
						delete_user_meta( $uid, 'cb_email_pending' );
						$ok = true;
					}
				}
			}
		}

		wp_safe_redirect( add_query_arg( 'cb_email', $ok ? 'verified' : 'invalid', CB_Auth::default_redirect() ) );
		exit;
	}
}
