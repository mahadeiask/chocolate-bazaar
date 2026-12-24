<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * وضعیت‌های اختصاصی سفارش:
 *  1) cb-await-review : سفارش ثبت شده، منتظر بررسی و تایید قیمت نهایی توسط فروشگاه
 *  2) cb-await-pay    : قیمت نهایی تایید شد، منتظر واریز کارت‌به‌کارت مشتری
 * بعد از دریافت واریز، مدیر سفارش را به «در حال انجام» تغییر می‌دهد (روال استاندارد ووکامرس).
 */
class CB_Order_Status {

	const REVIEW = 'cb-await-review';
	const PAY    = 'cb-await-pay';
	const PAYREV = 'cb-pay-review'; // مشتری رسید فرستاده؛ منتظر بررسی پرداخت

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add_statuses' ) );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ) );
		add_action( 'woocommerce_order_action_cb_confirm_price', array( __CLASS__, 'handle_confirm_price' ) );
		add_action( 'woocommerce_order_action_cb_approve_payment', array( __CLASS__, 'handle_approve_payment' ) );
		add_action( 'woocommerce_order_action_cb_reject_payment', array( __CLASS__, 'handle_reject_payment' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_pay_page' ), 5 );
		add_filter( 'wc_order_is_editable', array( __CLASS__, 'is_editable' ), 10, 2 );
		add_action( 'woocommerce_order_action_cb_resend_price', array( __CLASS__, 'handle_resend_price' ) );
		add_action( 'admin_head', array( __CLASS__, 'admin_css' ) );
	}

	public static function labels() {
		return array(
			'wc-' . self::REVIEW => 'در انتظار تایید فروشگاه',
			'wc-' . self::PAY    => 'در انتظار پرداخت (تایید شده)',
			'wc-' . self::PAYREV => 'در انتظار تایید پرداخت',
		);
	}

	public static function register() {
		foreach ( self::labels() as $key => $label ) {
			register_post_status( $key, array(
				'label'                     => $label,
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>' ),
			) );
		}
	}

	public static function add_statuses( $statuses ) {
		$new = array();
		foreach ( $statuses as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'wc-pending' === $key ) {
				foreach ( self::labels() as $k => $l ) {
					$new[ $k ] = $l;
				}
			}
		}
		return $new;
	}

	/** مدیر باید بتواند در این وضعیت‌ها قیمت اقلام را ویرایش و «محاسبه مجدد» کند */
	public static function is_editable( $editable, $order ) {
		if ( $order instanceof WC_Order && $order->has_status( array( self::REVIEW, self::PAY ) ) ) {
			return true;
		}
		return $editable;
	}

	public static function order_actions( $actions ) {
		global $theorder;
		if ( $theorder instanceof WC_Order ) {
			if ( $theorder->has_status( self::REVIEW ) ) {
				$actions['cb_confirm_price'] = 'تایید قیمت نهایی و ارسال برای پرداخت';
			}
			if ( $theorder->has_status( self::PAY ) ) {
				$actions['cb_resend_price'] = 'ارسال قیمت و فاکتور جدید به مشتری';
			}
			if ( $theorder->has_status( self::PAYREV ) ) {
				$actions['cb_approve_payment'] = 'تایید پرداخت و شروع پردازش سفارش';
				$actions['cb_reject_payment']  = 'رد رسید و درخواست ارسال مجدد';
			}
		}
		return $actions;
	}

	public static function handle_confirm_price( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( self::REVIEW ) ) {
			return;
		}
		$order->update_status( self::PAY, 'قیمت نهایی توسط مدیر تایید شد؛ منتظر پرداخت کارت‌به‌کارت مشتری. ' );
		self::notify_customer( $order, false );
	}

	/** قیمت سفارش را در صفحه سفارش اصلاح کنید، «محاسبه مجدد» بزنید، سپس این گزینه را اجرا کنید */
	public static function handle_resend_price( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( self::PAY ) ) {
			return;
		}
		self::notify_customer( $order, true );
	}

	public static function handle_approve_payment( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( self::PAYREV ) ) {
			return;
		}
		$order->update_status( 'processing', 'پرداخت توسط مدیر تأیید شد. ' );
		$order->add_order_note( 'پرداخت شما تأیید شد و سفارش در حال پردازش است. فاکتور را از همین صفحه می‌توانید دریافت کنید.', 1, true );
	}

	public static function handle_reject_payment( $order ) {
		if ( ! $order instanceof WC_Order || ! $order->has_status( self::PAYREV ) ) {
			return;
		}
		$reason = isset( $_POST['cb_reject_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cb_reject_reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$text   = '' !== $reason ? $reason : 'رسید پرداخت تأیید نشد.';
		$order->update_meta_data( '_cb_pay_rejected', $text );
		$order->save();
		$order->update_status( self::PAY, 'رسید پرداخت رد شد: ' . $text . ' ' );
		$order->add_order_note( 'رسید پرداخت شما تأیید نشد: ' . $text . ' لطفاً رسید صحیح را دوباره ارسال کنید.', 1, true );
	}

	/** صفحه‌ی «پرداخت» ووکامرس برای این سفارش‌ها استفاده نمی‌شود؛ به صفحه‌ی خود سفارش برگرد */
	public static function redirect_pay_page() {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
		if ( $order && $order->has_status( array( self::REVIEW, self::PAY, self::PAYREV ) ) ) {
			wp_safe_redirect( $order->get_view_order_url() );
			exit;
		}
	}

	private static function money( $amount, $order ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, array( 'currency' => $order->get_currency() ) ) ) );
	}

	/**
	 * یادداشت برای مشتری (در صفحه سفارش او نمایش داده می‌شود).
	 * ایمیل فقط به ایمیل «تأییدشده» می‌رود (CB_Auth_Email::guard_recipient).
	 */
	private static function notify_customer( $order, $revised ) {
		$total = self::money( $order->get_total(), $order );
		$prev  = (string) $order->get_meta( '_cb_notified_total' );

		if ( $revised && '' !== $prev && (float) $prev !== (float) $order->get_total() ) {
			$note = sprintf( 'قیمت نهایی سفارش شما به‌روزرسانی شد. مبلغ قبلی: %1$s | مبلغ جدید: %2$s. لطفاً مبلغ جدید را کارت‌به‌کارت کنید.', self::money( $prev, $order ), $total );
		} elseif ( $revised ) {
			$note = sprintf( 'فاکتور سفارش شما دوباره ارسال شد. مبلغ نهایی: %s.', $total );
		} else {
			$note = sprintf( 'قیمت نهایی سفارش شما تایید شد. مبلغ نهایی: %s. لطفاً مبلغ را کارت‌به‌کارت کنید.', $total );
		}

		$order->add_order_note( $note, 1, true );
		$order->update_meta_data( '_cb_notified_total', (string) $order->get_total() );
		$order->save();

		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails['WC_Email_Customer_Invoice'] ) && $order->get_billing_email() ) {
			$emails['WC_Email_Customer_Invoice']->trigger( $order->get_id(), $order );
		}
	}

	public static function admin_css() {
		echo '<style>
			.order-status.status-cb-await-review{background:#fde68a;color:#7a4b00}
			.order-status.status-cb-await-pay{background:#bfdbfe;color:#1e3a8a}
			.order-status.status-cb-pay-review{background:#e0d4fb;color:#3b2a7a}
		</style>';
	}
}
