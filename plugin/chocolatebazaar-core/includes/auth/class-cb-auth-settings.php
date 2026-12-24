<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات ظاهر فرم ورود (رنگ، گردی گوشه‌ها، عرض کارت، لوگو) بدون نیاز به کد
 */
class CB_Auth_Settings {

	const OPT = 'cb_auth_style';

	public static function defaults() {
		return array(
			'primary' => '#6b3f2a',
			'soft'    => '#f7efe8',
			'text'    => '#2b2118',
			'border'  => '#e4d8cd',
			'bg'      => '#ffffff',
			'radius'  => 16,
			'width'   => 480,
			'logo'    => '',
		);
	}

	public static function get() {
		$o = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function register() {
		register_setting( 'cb_auth_style_group', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = self::defaults();
		$out = array();
		foreach ( array( 'primary', 'soft', 'text', 'border', 'bg' ) as $k ) {
			$c         = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$out['radius'] = isset( $in['radius'] ) ? max( 0, min( 40, (int) $in['radius'] ) ) : $d['radius'];
		$out['width']  = isset( $in['width'] ) ? max( 320, min( 720, (int) $in['width'] ) ) : $d['width'];
		$out['logo']   = isset( $in['logo'] ) ? esc_url_raw( $in['logo'] ) : '';
		return $out;
	}

	private static function darken( $hex, $pct ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		foreach ( $rgb as $i => $v ) {
			$rgb[ $i ] = max( 0, (int) round( $v * ( 1 - $pct ) ) );
		}
		return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
	}

	/** CSS متغیرها که بعد از فایل استایل اصلی اعمال می‌شود */
	public static function css() {
		$s = self::get();
		return sprintf(
			'.cb-auth{--cb-primary:%1$s;--cb-primary-dark:%2$s;--cb-soft:%3$s;--cb-text:%4$s;--cb-border:%5$s;--cb-bg:%6$s;--cb-radius:%7$dpx;--cb-width:%8$dpx;}',
			$s['primary'],
			self::darken( $s['primary'], 0.2 ),
			$s['soft'],
			$s['text'],
			$s['border'],
			$s['bg'],
			(int) $s['radius'],
			(int) $s['width']
		);
	}

	public static function menu() {
		add_submenu_page( 'cb-store', 'ظاهر ورود و ثبت‌نام', 'ظاهر ورود', 'manage_options', 'cb-auth-style', array( __CLASS__, 'page' ) );
	}

	public static function assets( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'cb-auth-style' !== $page ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".cb-color").wpColorPicker();});' );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s       = self::get();
		$preview = function_exists( 'wc_get_page_permalink' ) ? add_query_arg( 'cb_preview', '1', wc_get_page_permalink( 'myaccount' ) ) : home_url( '/' );
		$colors  = array(
			'primary' => 'رنگ اصلی (دکمه‌ها و تأکیدها)',
			'soft'    => 'رنگ پس‌زمینه‌ی ملایم (تب‌ها و هاور)',
			'text'    => 'رنگ متن',
			'border'  => 'رنگ کادرها',
			'bg'      => 'رنگ پس‌زمینه‌ی کارت',
		);
		?>
		<div class="wrap" dir="rtl">
			<h1>ظاهر ورود و ثبت‌نام</h1>
			<p>تغییرات بعد از ذخیره روی فرم ورود اعمال می‌شود. برای دیدن فرم (حتی وقتی مدیر وارد شده‌اید) <a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener">پیش‌نمایش را باز کنید</a>.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'cb_auth_style_group' ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $colors as $key => $label ) : ?>
						<tr>
							<th scope="row"><label for="cb-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input type="text" class="cb-color" id="cb-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPT ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[ $key ] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><label for="cb-radius">گردی گوشه‌ها (۰ تا ۴۰ پیکسل)</label></th>
						<td><input type="number" min="0" max="40" id="cb-radius" name="<?php echo esc_attr( self::OPT ); ?>[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="cb-width">حداکثر عرض کارت (۳۲۰ تا ۷۲۰ پیکسل)</label></th>
						<td><input type="number" min="320" max="720" id="cb-width" name="<?php echo esc_attr( self::OPT ); ?>[width]" value="<?php echo esc_attr( $s['width'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="cb-logo">آدرس لوگو (اختیاری)</label></th>
						<td>
							<input type="url" class="regular-text" dir="ltr" id="cb-logo" name="<?php echo esc_attr( self::OPT ); ?>[logo]" value="<?php echo esc_attr( $s['logo'] ); ?>" placeholder="https://...">
							<p class="description">آدرس تصویر را از «رسانه» کپی کنید. خالی بگذارید تا لوگو نمایش داده نشود.</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'ذخیره تغییرات' ); ?>
			</form>
		</div>
		<?php
	}
}
