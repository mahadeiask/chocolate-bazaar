<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست استان‌ها و شهرها (data/iran-locations.json)
 */
class CB_Auth_Locations {

	const OTHER = 'سایر شهرها';

	private static $data = null;

	/** نرمال‌سازی برای مقایسه: یکسان‌سازی ی/ک و حذف فاصله و نیم‌فاصله */
	public static function norm( $s ) {
		$s = strtr( (string) $s, array(
			"\u{064A}" => "\u{06CC}",
			"\u{0643}" => "\u{06A9}",
		) );
		return preg_replace( '/[\s\x{200C}\x{200F}]+/u', '', $s );
	}

	public static function all() {
		if ( null === self::$data ) {
			$file = CB_CORE_PATH . 'data/iran-locations.json';
			$list = array();
			if ( is_readable( $file ) ) {
				$json = json_decode( (string) file_get_contents( $file ), true );
				if ( is_array( $json ) && ! empty( $json['provinces'] ) && is_array( $json['provinces'] ) ) {
					$list = $json['provinces'];
				}
			}
			self::$data = apply_filters( 'cb_auth_locations', $list );
		}
		return self::$data;
	}

	public static function allow_other() {
		return (bool) apply_filters( 'cb_auth_allow_other_city', true );
	}

	/** برای جاوااسکریپت: [{n: استان, c: [شهرها]}] */
	public static function for_js() {
		$out = array();
		foreach ( self::all() as $p ) {
			if ( empty( $p['name'] ) ) {
				continue;
			}
			$out[] = array(
				'n' => $p['name'],
				'c' => isset( $p['cities'] ) && is_array( $p['cities'] ) ? array_values( $p['cities'] ) : array(),
			);
		}
		return $out;
	}

	/** نام استان را (اگر در فهرست باشد) به‌صورت استاندارد برمی‌گرداند */
	public static function find_province( $name ) {
		$n = self::norm( $name );
		if ( '' === $n ) {
			return null;
		}
		foreach ( self::all() as $p ) {
			if ( ! empty( $p['name'] ) && self::norm( $p['name'] ) === $n ) {
				return $p['name'];
			}
		}
		return null;
	}

	/** شهر باید از فهرست همان استان باشد */
	public static function find_city( $province, $city ) {
		$n = self::norm( $city );
		if ( '' === $n ) {
			return null;
		}
		if ( self::allow_other() && self::norm( self::OTHER ) === $n ) {
			return self::OTHER;
		}
		$pn = self::norm( $province );
		foreach ( self::all() as $p ) {
			if ( empty( $p['name'] ) || self::norm( $p['name'] ) !== $pn || empty( $p['cities'] ) ) {
				continue;
			}
			foreach ( $p['cities'] as $c ) {
				if ( self::norm( $c ) === $n ) {
					return $c;
				}
			}
		}
		return null;
	}

	/** کد استان ووکامرس (مثلاً THR) برای پر شدن خودکار صفحه پرداخت */
	public static function wc_state_code( $province ) {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return '';
		}
		$states = WC()->countries->get_states( 'IR' );
		if ( ! is_array( $states ) ) {
			return '';
		}
		$p = self::norm( $province );
		foreach ( $states as $code => $label ) {
			$inner = $label;
			if ( preg_match( '/\(([^)]+)\)/u', (string) $label, $m ) ) {
				$inner = $m[1];
			}
			if ( self::norm( $inner ) === $p ) {
				return (string) $code;
			}
		}
		return '';
	}
}
