<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فاکتور قابل چاپ و دانلود
 * - بعد از پرداخت (در حال انجام / تکمیل‌شده): «فاکتور فروش»
 * - بعد از تأیید قیمت و قبل از پرداخت: «پیش‌فاکتور»
 */
class CB_Invoice {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
		add_action( 'woocommerce_order_details_before_order_table', array( __CLASS__, 'buttons' ), 1 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'order_actions' ), 20, 2 );
	}

	public static function available( $order ) {
		return $order instanceof WC_Order && $order->has_status( array( 'processing', 'completed', 'cb-await-pay' ) );
	}

	public static function title( $order ) {
		return $order->has_status( 'cb-await-pay' ) ? 'پیش‌فاکتور' : 'فاکتور';
	}

	public static function url( $order, $download = false ) {
		$args = array( 'cb_invoice' => $order->get_id() );
		if ( $download ) {
			$args['dl'] = 1;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	public static function buttons( $order ) {
		if ( ! self::available( $order ) ) {
			return;
		}
		static $done = array();
		if ( isset( $done[ $order->get_id() ] ) ) {
			return;
		}
		$done[ $order->get_id() ] = true;

		echo '<div class="cbt-invoicebar"><span>' . esc_html( self::title( $order ) ) . ' این سفارش آماده است:</span>';
		echo '<a class="cbt-btn cbt-btn--gold cbt-btn--sm" target="_blank" rel="noopener" href="' . esc_url( self::url( $order ) ) . '">نمایش و چاپ</a>';
		echo '<a class="cbt-btn cbt-btn--ghost cbt-btn--sm" href="' . esc_url( self::url( $order, true ) ) . '">دانلود</a></div>';
	}

	public static function order_actions( $actions, $order ) {
		if ( self::available( $order ) ) {
			$actions['cb_invoice'] = array(
				'url'  => self::url( $order ),
				'name' => self::title( $order ),
			);
		}
		return $actions;
	}

	private static function money( $amount, $order ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, array( 'currency' => $order->get_currency() ) ) ) );
	}

	public static function maybe_render() {
		if ( empty( $_GET['cb_invoice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}

		$order = wc_get_order( absint( $_GET['cb_invoice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order || ( (int) $order->get_customer_id() !== get_current_user_id() && ! current_user_can( 'manage_woocommerce' ) ) ) {
			wp_die( 'دسترسی به این فاکتور ممکن نیست.', '', array( 'response' => 403 ) );
		}
		if ( ! self::available( $order ) ) {
			wp_die( 'فاکتور این سفارش هنوز صادر نشده است.', '', array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		if ( ! empty( $_GET['dl'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			header( 'Content-Disposition: attachment; filename="invoice-' . sanitize_file_name( $order->get_order_number() ) . '.html"' );
		}
		echo self::html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput -- خروجی در html() اسکیپ می‌شود
		exit;
	}

	public static function html( $order ) {
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$logo  = (string) cb_opt( 'general', 'logo', '' );
		$phone = (string) cb_opt( 'general', 'phone', '' );
		$addr  = (string) cb_opt( 'general', 'address', '' );
		$paid  = $order->has_status( array( 'processing', 'completed' ) );
		$title = self::title( $order );

		$rows = '';
		$i    = 0;
		foreach ( $order->get_items() as $item ) {
			$i++;
			$qty   = max( 1, (int) $item->get_quantity() );
			$total = (float) $item->get_total();
			$rows .= '<tr><td>' . $i . '</td><td>' . esc_html( $item->get_name() ) . '</td><td>' . $qty . '</td><td>' . esc_html( self::money( $total / $qty, $order ) ) . '</td><td>' . esc_html( self::money( $total, $order ) ) . '</td></tr>';
		}

		$sum  = '<tr><td>جمع اقلام</td><td>' . esc_html( self::money( $order->get_subtotal(), $order ) ) . '</td></tr>';
		if ( (float) $order->get_total_discount() > 0 ) {
			$sum .= '<tr><td>تخفیف</td><td>- ' . esc_html( self::money( $order->get_total_discount(), $order ) ) . '</td></tr>';
		}
		if ( (float) $order->get_shipping_total() > 0 ) {
			$sum .= '<tr><td>هزینه ارسال</td><td>' . esc_html( self::money( $order->get_shipping_total(), $order ) ) . '</td></tr>';
		}
		foreach ( $order->get_fees() as $fee ) {
			$sum .= '<tr><td>' . esc_html( $fee->get_name() ) . '</td><td>' . esc_html( self::money( $fee->get_total(), $order ) ) . '</td></tr>';
		}
		$sum .= '<tr class="grand"><td>مبلغ قابل پرداخت</td><td>' . esc_html( self::money( $order->get_total(), $order ) ) . '</td></tr>';

		$cust = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$ship = trim( preg_replace( '/\s*\n\s*/', '، ', wp_strip_all_tags( str_replace( array( '<br/>', '<br>', '<br />' ), "\n", (string) $order->get_formatted_billing_address() ) ) ) );

		$out  = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
		$out .= '<title>' . esc_html( $title . ' ' . $order->get_order_number() ) . '</title><style>';
		$out .= '@page{size:A4;margin:12mm}*{box-sizing:border-box}body{margin:0;background:#f4eee4;font-family:Vazirmatn,IRANSans,Tahoma,"Segoe UI",sans-serif;color:#2f1e14;line-height:1.9;font-size:14px}';
		$out .= '.bar{max-width:820px;margin:18px auto 0;padding:0 16px;display:flex;gap:10px;justify-content:flex-end}.bar a,.bar button{font:inherit;font-weight:700;padding:10px 18px;border-radius:999px;border:0;cursor:pointer;text-decoration:none;background:#c9a24a;color:#2a1810}.bar a.ghost{background:#fff;color:#4e2f1f;border:1px solid #e2d0b3}';
		$out .= '.sheet{max-width:820px;margin:14px auto 30px;background:#fff;border:1px solid #eadfcd;border-radius:14px;padding:34px}';
		$out .= '.head{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;border-bottom:3px solid #c9a24a;padding-bottom:18px;margin-bottom:20px}.brand img{max-height:54px}.brand h1{margin:0;font-size:22px;color:#3b2417}.brand p{margin:2px 0 0;color:#7d6a5c;font-size:12px}.meta{text-align:left;font-size:13px}.meta strong{display:block;font-size:20px;color:#3b2417}';
		$out .= '.badge{display:inline-block;padding:2px 14px;border-radius:999px;font-size:12px;font-weight:700;background:#fff3d6;color:#7a4b00}.badge.paid{background:#e8f6ee;color:#1f7a4d}';
		$out .= '.cols{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}.box{background:#faf5ec;border-radius:10px;padding:12px 16px}.box h3{margin:0 0 4px;font-size:13px;color:#8b633c}';
		$out .= 'table{width:100%;border-collapse:collapse}th,td{padding:10px 8px;border-bottom:1px solid #eadfcd;text-align:right}thead th{background:#3b2417;color:#fff;font-size:13px}thead th:first-child{border-radius:0 8px 0 0}thead th:last-child{border-radius:8px 0 0 0}';
		$out .= '.sum{width:60%;margin:16px 0 0 auto}.sum td{border:0;padding:6px 8px}.sum td:last-child{text-align:left;font-weight:700}.sum .grand td{border-top:2px solid #c9a24a;font-size:16px;color:#3b2417}';
		$out .= '.foot{margin-top:26px;padding-top:14px;border-top:1px dashed #d9c7a8;color:#7d6a5c;font-size:12px;text-align:center}';
		$out .= '@media(max-width:640px){.sheet{padding:18px}.cols{grid-template-columns:1fr}.sum{width:100%}.head{flex-direction:column}.meta{text-align:right}}';
		$out .= '@media print{body{background:#fff}.bar{display:none}.sheet{border:0;box-shadow:none;margin:0;max-width:none;padding:0}}';
		$out .= '</style></head><body>';
		$out .= '<div class="bar"><button onclick="window.print()">چاپ / ذخیره PDF</button><a class="ghost" href="' . esc_url( self::url( $order, true ) ) . '">دانلود فایل فاکتور</a></div>';
		$out .= '<div class="sheet"><div class="head"><div class="brand">';
		$out .= ( '' !== $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '<h1>' . esc_html( $site ) . '</h1>' );
		$out .= ( '' !== $phone ? '<p dir="ltr">' . esc_html( $phone ) . '</p>' : '' ) . ( '' !== $addr ? '<p>' . esc_html( $addr ) . '</p>' : '' );
		$out .= '</div><div class="meta"><strong>' . esc_html( $title ) . '</strong>شماره سفارش: ' . esc_html( $order->get_order_number() ) . '<br>تاریخ: ' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '<br><span class="badge' . ( $paid ? ' paid' : '' ) . '">' . ( $paid ? 'پرداخت‌شده' : 'در انتظار پرداخت' ) . '</span></div></div>';
		$out .= '<div class="cols"><div class="box"><h3>مشتری</h3>' . esc_html( $cust ) . '<br><span dir="ltr">' . esc_html( $order->get_billing_phone() ) . '</span></div>';
		$out .= '<div class="box"><h3>آدرس تحویل</h3>' . esc_html( $ship ) . '</div></div>';
		$out .= '<table><thead><tr><th>#</th><th>محصول</th><th>تعداد</th><th>قیمت واحد</th><th>مبلغ</th></tr></thead><tbody>' . $rows . '</tbody></table>';
		$out .= '<table class="sum"><tbody>' . $sum . '</tbody></table>';
		$out .= '<div class="foot">روش پرداخت: ' . esc_html( $order->get_payment_method_title() ) . ' — با تشکر از خرید شما از ' . esc_html( $site ) . '</div></div>';
		$out .= '</body></html>';
		return $out;
	}
}
