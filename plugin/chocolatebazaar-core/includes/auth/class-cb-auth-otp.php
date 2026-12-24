<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کد یکبار مصرف + محدودیت تلاش (۵ تلاش اشتباه، ۱۰۰ ثانیه انتظار)
 * ارسال پیامک از طریق افزونه آریابایت (همان تنظیمات sms.ir) انجام می‌شود.
 */
class CB_Auth_OTP {

	const TTL             = 120;  // اعتبار کد (ثانیه)
	const RESEND_COOLDOWN = 60;   // فاصله ارسال مجدد
	const MAX_REQ_PHONE   = 3;    // حداکثر پیامک برای هر شماره در ۱۰ دقیقه
	const REQ_WINDOW      = 600;
	const MAX_REQ_IP      = 30;   // حداکثر پیامک برای هر IP در ساعت
	const IP_WINDOW       = 3600;
	const MAX_FAILS       = 5;    // تلاش اشتباه مجاز
	const LOCK_SECONDS    = 100;  // مدت انتظار بعد از تلاش‌های ناموفق
	const MAX_FAILS_IP    = 20;

	public static function settings() {
		$s = get_option( 'aryabyte_otp_login_settings', array() );
		return is_array( $s ) ? $s : array();
	}

	public static function code_length() {
		$s = self::settings();
		$l = isset( $s['code_length'] ) ? (int) $s['code_length'] : 4;
		return max( 4, min( 6, $l ) );
	}

	public static function client_ip() {
		$s       = self::settings();
		$headers = array( 'REMOTE_ADDR' );
		if ( ! empty( $s['trusted_proxy_headers'] ) ) {
			$headers = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		}
		foreach ( $headers as $h ) {
			if ( empty( $_SERVER[ $h ] ) ) {
				continue;
			}
			$raw = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) );
			$ip  = trim( $raw[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return '';
	}

	private static function k( $scope, $id ) {
		return 'cb_' . $scope . '_' . md5( strtolower( (string) $id ) );
	}

	/* ---------- لیست زمانی درخواست‌ها ---------- */

	public static function hits( $scope, $id, $window ) {
		$list = get_transient( self::k( $scope, $id ) );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$since = time() - $window;
		$list  = array_values( array_filter( $list, function ( $t ) use ( $since ) {
			return (int) $t > $since;
		} ) );
		sort( $list );
		return $list;
	}

	public static function add_hit( $scope, $id, $window ) {
		$list   = self::hits( $scope, $id, $window );
		$list[] = time();
		set_transient( self::k( $scope, $id ), $list, $window );
	}

	/* ---------- قفل بعد از تلاش ناموفق ---------- */

	public static function lock_remaining( $scope, $id ) {
		$until = (int) get_transient( self::k( 'lock_' . $scope, $id ) );
		return max( 0, $until - time() );
	}

	/** @return array{remaining:int,locked:int} */
	public static function register_fail( $scope, $id, $max ) {
		$fk = self::k( 'fail_' . $scope, $id );
		$n  = (int) get_transient( $fk ) + 1;
		if ( $n >= $max ) {
			delete_transient( $fk );
			set_transient( self::k( 'lock_' . $scope, $id ), time() + self::LOCK_SECONDS, self::LOCK_SECONDS );
			return array( 'remaining' => 0, 'locked' => self::LOCK_SECONDS );
		}
		set_transient( $fk, $n, 900 );
		return array( 'remaining' => $max - $n, 'locked' => 0 );
	}

	public static function clear_fails( $scope, $id ) {
		delete_transient( self::k( 'fail_' . $scope, $id ) );
		delete_transient( self::k( 'lock_' . $scope, $id ) );
	}

	/* ---------- ارسال ---------- */

	/** @return array|null  null یعنی مجاز؛ در غیر این صورت ['code'=>..,'wait'=>..] */
	public static function check_send( $phone, $ip ) {
		$lock = self::lock_remaining( 'otp', $phone );
		if ( $lock > 0 ) {
			return array( 'code' => 'locked', 'wait' => $lock );
		}
		$d = get_transient( self::k( 'code', $phone ) );
		if ( is_array( $d ) && isset( $d['sent'] ) ) {
			$wait = self::RESEND_COOLDOWN - ( time() - (int) $d['sent'] );
			if ( $wait > 0 ) {
				return array( 'code' => 'cooldown', 'wait' => $wait );
			}
		}
		$list = self::hits( 'req_p', $phone, self::REQ_WINDOW );
		if ( count( $list ) >= self::MAX_REQ_PHONE ) {
			return array( 'code' => 'rate_limited', 'wait' => max( 1, $list[0] + self::REQ_WINDOW - time() ) );
		}
		if ( $ip ) {
			$l2 = self::hits( 'req_ip', $ip, self::IP_WINDOW );
			if ( count( $l2 ) >= self::MAX_REQ_IP ) {
				return array( 'code' => 'rate_limited', 'wait' => max( 1, $l2[0] + self::IP_WINDOW - time() ) );
			}
		}
		return null;
	}

	public static function record_request( $phone, $ip ) {
		self::add_hit( 'req_p', $phone, self::REQ_WINDOW );
		if ( $ip ) {
			self::add_hit( 'req_ip', $ip, self::IP_WINDOW );
		}
	}

	private static function hash_code( $phone, $code ) {
		return hash_hmac( 'sha256', $phone . '|' . $code, wp_salt( 'auth' ) );
	}

	public static function generate( $phone ) {
		$len  = self::code_length();
		$code = str_pad( (string) random_int( 0, (int) pow( 10, $len ) - 1 ), $len, '0', STR_PAD_LEFT );
		set_transient( self::k( 'code', $phone ), array(
			'hash' => self::hash_code( $phone, $code ),
			'exp'  => time() + self::TTL,
			'sent' => time(),
		), self::TTL + 60 );
		return $code;
	}

	public static function invalidate( $phone ) {
		delete_transient( self::k( 'code', $phone ) );
	}

	/** @return string ok|wrong|expired */
	public static function verify( $phone, $code ) {
		$d = get_transient( self::k( 'code', $phone ) );
		if ( ! is_array( $d ) || empty( $d['hash'] ) || time() > (int) $d['exp'] ) {
			return 'expired';
		}
		if ( hash_equals( (string) $d['hash'], self::hash_code( $phone, $code ) ) ) {
			delete_transient( self::k( 'code', $phone ) );
			return 'ok';
		}
		return 'wrong';
	}

	/** ارسال پیامک با سرویس‌دهنده‌ای که در افزونه آریابایت تنظیم شده است */
	public static function send_sms( $phone, $code ) {
		if ( ! class_exists( 'AryaByte_OTP_Login_SMS_Sender' ) ) {
			return false;
		}
		try {
			$sender = new AryaByte_OTP_Login_SMS_Sender();
			return (bool) $sender->send( $phone, $code );
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
