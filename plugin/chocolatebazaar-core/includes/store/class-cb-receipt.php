<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ثبت رسید پرداخت کارت‌به‌کارت توسط مشتری و بررسی آن توسط مدیر
 *
 * جریان: «در انتظار پرداخت» -> مشتری رسید/شماره پیگیری می‌فرستد -> «در انتظار تایید پرداخت»
 *        -> مدیر «تایید پرداخت» (در حال انجام) یا «رد رسید» (برگشت به در انتظار پرداخت)
 * فایل‌های رسید در پوشه‌ی محافظت‌شده‌ی uploads/cb-receipts با نام تصادفی ذخیره می‌شوند و فقط
 * مشتریِ همان سفارش و مدیر از طریق همین افزونه می‌توانند ببینند (در کتابخانه‌ی رسانه نمی‌آیند).
 */
class CB_Receipt {

	const MAX_BYTES = 5242880; // ۵ مگابایت

	public static function init() {
		add_action( 'admin_post_cb_pay_submit', array( __CLASS__, 'handle_submit' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 1 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'order_actions' ), 30, 2 );
	}

	/* ---------- دکمه‌های لیست سفارش‌ها ---------- */

	public static function order_actions( $actions, $order ) {
		if ( $order->has_status( array( CB_Order_Status::REVIEW, CB_Order_Status::PAY, CB_Order_Status::PAYREV ) ) ) {
			unset( $actions['pay'] );
		}
		if ( $order->has_status( CB_Order_Status::PAY ) ) {
			$actions['cb_pay'] = array(
				'url'  => $order->get_view_order_url() . '#cb-pay',
				'name' => 'ثبت رسید پرداخت',
			);
		}
		return $actions;
	}

	/* ---------- ذخیره‌ی امن فایل ---------- */

	private static function dir() {
		$u = wp_upload_dir();
		return trailingslashit( $u['basedir'] ) . 'cb-receipts';
	}

	private static function protect_dir() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $dir . '/index.html' ) ) {
			file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	/** @return array|WP_Error|null  null یعنی فایلی انتخاب نشده */
	private static function upload() {
		if ( empty( $_FILES['cb_receipt']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return null;
		}
		$f = $_FILES['cb_receipt']; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		if ( ! isset( $f['error'] ) || UPLOAD_ERR_OK !== (int) $f['error'] ) {
			return new WP_Error( 'file_err' );
		}
		if ( (int) $f['size'] > self::MAX_BYTES ) {
			return new WP_Error( 'file_big' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		self::protect_dir();

		$dir_filter = function ( $d ) {
			$d['subdir'] = '/cb-receipts';
			$d['path']   = $d['basedir'] . '/cb-receipts';
			$d['url']    = $d['baseurl'] . '/cb-receipts';
			return $d;
		};
		add_filter( 'upload_dir', $dir_filter );
		$res = wp_handle_upload( $f, array(
			'test_form'                => false,
			'mimes'                    => array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'webp'         => 'image/webp',
				'pdf'          => 'application/pdf',
			),
			'unique_filename_callback' => function ( $dir, $name, $ext ) {
				try {
					return bin2hex( random_bytes( 16 ) ) . $ext;
				} catch ( \Throwable $e ) {
					return wp_generate_password( 32, false ) . $ext;
				}
			},
		) );
		remove_filter( 'upload_dir', $dir_filter );

		if ( ! is_array( $res ) || isset( $res['error'] ) || empty( $res['file'] ) ) {
			return new WP_Error( 'file_type' );
		}
		// تصویر واقعی باشد
		if ( 0 === strpos( (string) $res['type'], 'image/' ) && ! @getimagesize( $res['file'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			@unlink( $res['file'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			return new WP_Error( 'file_type' );
		}

		return array(
			'file' => $res['file'],
			'type' => (string) $res['type'],
			'name' => sanitize_file_name( (string) $f['name'] ),
			'time' => time(),
		);
	}

	/* ---------- دریافت رسید از مشتری ---------- */

	private static function back( $order, $code ) {
		wp_safe_redirect( add_query_arg( 'cb_pay', $code, $order->get_view_order_url() ) . '#cb-pay' );
		exit;
	}

	public static function handle_submit() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		check_admin_referer( 'cb_pay_submit' );

		$order = wc_get_order( isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0 );
		if ( ! $order || (int) $order->get_customer_id() !== get_current_user_id() ) {
			wp_die( 'دسترسی به این سفارش ممکن نیست.', '', array( 'response' => 403 ) );
		}
		if ( ! $order->has_status( array( CB_Order_Status::PAY, CB_Order_Status::PAYREV ) ) ) {
			self::back( $order, 'bad_status' );
		}
		if ( count( CB_Auth_OTP::hits( 'receipt', (string) $order->get_id(), 3600 ) ) >= 6 ) {
			self::back( $order, 'rate' );
		}

		$ref  = isset( $_POST['cb_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['cb_ref'] ) ) : '';
		$note = isset( $_POST['cb_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cb_note'] ) ) : '';
		$ref  = mb_substr( $ref, 0, 40 );
		$note = mb_substr( $note, 0, 500 );

		$file = self::upload();
		if ( is_wp_error( $file ) ) {
			self::back( $order, $file->get_error_code() );
		}
		if ( null === $file && '' === $ref ) {
			self::back( $order, 'need' );
		}

		CB_Auth_OTP::add_hit( 'receipt', (string) $order->get_id(), 3600 );

		$list = $order->get_meta( '_cb_receipts' );
		$list = is_array( $list ) ? $list : array();
		if ( $file ) {
			$list[] = $file;
			$order->update_meta_data( '_cb_receipts', $list );
		}
		if ( '' !== $ref ) {
			$order->update_meta_data( '_cb_pay_ref', $ref );
		}
		if ( '' !== $note ) {
			$order->update_meta_data( '_cb_pay_note', $note );
		}
		$order->update_meta_data( '_cb_pay_at', time() );
		$order->delete_meta_data( '_cb_pay_rejected' );
		$order->save();

		$summary = 'مشتری پرداخت را اعلام کرد' . ( $file ? ' (رسید پیوست شد)' : '' ) . ( '' !== $ref ? ' — شماره پیگیری: ' . $ref : '' ) . '.';
		if ( $order->has_status( CB_Order_Status::PAY ) ) {
			$order->update_status( CB_Order_Status::PAYREV, $summary . ' ' );
		} else {
			$order->add_order_note( $summary );
		}
		$order->add_order_note( 'پرداخت شما ثبت شد و در انتظار بررسی فروشگاه است.', 1, true );

		wp_mail(
			get_option( 'admin_email' ),
			'رسید پرداخت جدید برای سفارش #' . $order->get_order_number(),
			"مشتری رسید پرداخت سفارش #{$order->get_order_number()} را ارسال کرد.\n" . $summary . "\n\nبررسی و تایید: " . $order->get_edit_order_url()
		);

		self::back( $order, 'sent' );
	}

	/* ---------- نمایش فایل رسید (فقط مالک سفارش و مدیر) ---------- */

	public static function file_url( $order, $index ) {
		return add_query_arg( array( 'cb_receipt' => $order->get_id(), 'i' => (int) $index ), home_url( '/' ) );
	}

	public static function serve() {
		if ( empty( $_GET['cb_receipt'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		$order = wc_get_order( absint( $_GET['cb_receipt'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order || ( (int) $order->get_customer_id() !== get_current_user_id() && ! current_user_can( 'manage_woocommerce' ) ) ) {
			wp_die( 'دسترسی ممکن نیست.', '', array( 'response' => 403 ) );
		}
		$list = $order->get_meta( '_cb_receipts' );
		$i    = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! is_array( $list ) || ! isset( $list[ $i ]['file'] ) ) {
			wp_die( 'فایل پیدا نشد.', '', array( 'response' => 404 ) );
		}

		$file = realpath( $list[ $i ]['file'] );
		$base = realpath( self::dir() );
		if ( ! $file || ! $base || 0 !== strpos( $file, $base ) || ! is_readable( $file ) ) {
			wp_die( 'فایل پیدا نشد.', '', array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'Content-Type: ' . ( ! empty( $list[ $i ]['type'] ) ? $list[ $i ]['type'] : 'application/octet-stream' ) );
		header( 'Content-Length: ' . filesize( $file ) );
		header( 'Content-Disposition: inline; filename="receipt-' . (int) $order->get_id() . '-' . ( $i + 1 ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ---------- فرم و اطلاعات برای صفحه‌ی مشتری ---------- */

	public static function notice_from_query() {
		$code = isset( $_GET['cb_pay'] ) ? sanitize_key( wp_unslash( $_GET['cb_pay'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$map  = array(
			'sent'       => array( 'ok', 'پرداخت شما ثبت شد و در انتظار بررسی فروشگاه است. نتیجه از همین صفحه قابل پیگیری است.' ),
			'need'       => array( 'err', 'تصویر رسید را پیوست کنید یا شماره پیگیری را بنویسید.' ),
			'file_big'   => array( 'err', 'حجم فایل نباید بیشتر از ۵ مگابایت باشد.' ),
			'file_type'  => array( 'err', 'فقط تصویر (JPG، PNG، WebP) یا فایل PDF قابل قبول است.' ),
			'file_err'   => array( 'err', 'بارگذاری فایل انجام نشد؛ دوباره تلاش کنید.' ),
			'bad_status' => array( 'err', 'برای این سفارش در حال حاضر نمی‌توان رسید ثبت کرد.' ),
			'rate'       => array( 'err', 'تعداد ارسال‌ها زیاد بود؛ کمی بعد دوباره تلاش کنید.' ),
		);
		if ( isset( $map[ $code ] ) ) {
			return '<div class="cbt-alert cbt-alert--' . esc_attr( $map[ $code ][0] ) . '" role="alert">' . esc_html( $map[ $code ][1] ) . '</div>';
		}
		return '';
	}

	/** فرم ارسال رسید */
	public static function form( $order, $title = 'ثبت پرداخت' ) {
		$out  = '<form class="cbt-payform" id="cb-pay-form" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= wp_nonce_field( 'cb_pay_submit', '_wpnonce', true, false );
		$out .= '<input type="hidden" name="action" value="cb_pay_submit"><input type="hidden" name="order_id" value="' . (int) $order->get_id() . '">';
		$out .= '<h4>' . esc_html( $title ) . '</h4>';
		$out .= '<p class="cbt-hint">بعد از واریز، تصویر رسید را پیوست کنید یا شماره پیگیری را بنویسید (یکی کافی است).</p>';
		$out .= '<div class="cbt-field"><label for="cb-receipt">تصویر یا فایل رسید</label><input id="cb-receipt" type="file" name="cb_receipt" accept="image/jpeg,image/png,image/webp,application/pdf"><small class="cbt-hint">JPG، PNG، WebP یا PDF؛ حداکثر ۵ مگابایت</small></div>';
		$out .= '<div class="cbt-field"><label for="cb-ref">شماره پیگیری یا ۴ رقم آخر کارت پرداخت‌کننده</label><input id="cb-ref" type="text" name="cb_ref" maxlength="40" dir="ltr" autocomplete="off"></div>';
		$out .= '<div class="cbt-field"><label for="cb-note">توضیحات <span class="cbt-opt">(اختیاری)</span></label><textarea id="cb-note" name="cb_note" rows="2" maxlength="500"></textarea></div>';
		$out .= '<button type="submit" class="cbt-btn cbt-btn--gold">اعلام پرداخت و ارسال رسید</button></form>';
		return $out;
	}

	/** خلاصه‌ی رسیدهای ارسال‌شده (برای مشتری و مدیر) */
	public static function summary( $order ) {
		$list = $order->get_meta( '_cb_receipts' );
		$list = is_array( $list ) ? $list : array();
		$ref  = (string) $order->get_meta( '_cb_pay_ref' );
		$note = (string) $order->get_meta( '_cb_pay_note' );
		$at   = (int) $order->get_meta( '_cb_pay_at' );

		$out = '<ul class="cbt-receipts">';
		if ( $at ) {
			$out .= '<li>زمان ثبت: ' . esc_html( wp_date( 'Y/m/d H:i', $at ) ) . '</li>';
		}
		if ( '' !== $ref ) {
			$out .= '<li>شماره پیگیری: <bdi>' . esc_html( $ref ) . '</bdi></li>';
		}
		if ( '' !== $note ) {
			$out .= '<li>توضیحات: ' . esc_html( $note ) . '</li>';
		}
		foreach ( $list as $i => $r ) {
			$out .= '<li><a href="' . esc_url( self::file_url( $order, $i ) ) . '" target="_blank" rel="noopener">مشاهده رسید ' . (int) ( $i + 1 ) . '</a></li>';
		}
		return $out . '</ul>';
	}

	/* ---------- جعبه‌ی بررسی در صفحه‌ی سفارش (مدیر) ---------- */

	public static function metabox() {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'cb_receipt_box', 'رسید پرداخت (چاکلت بازار)', array( __CLASS__, 'metabox_html' ), $screen, 'side', 'high' );
		}
	}

	public static function metabox_html( $post_or_order ) {
		$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		if ( ! $order->get_meta( '_cb_pay_at' ) ) {
			echo '<p>هنوز رسیدی ارسال نشده است.</p>';
			return;
		}
		echo self::summary( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $order->has_status( CB_Order_Status::PAYREV ) ) {
			echo '<p><strong>بررسی پرداخت</strong><br>از «اقدامات سفارش» گزینه‌ی «تایید پرداخت…» یا «رد رسید…» را اجرا کنید.</p>';
			echo '<label for="cb_reject_reason">دلیل رد (برای مشتری نمایش داده می‌شود)</label>';
			echo '<textarea id="cb_reject_reason" name="cb_reject_reason" rows="3" style="width:100%"></textarea>';
		}
	}
}
