<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * درگاه کارت‌به‌کارت
 * جریان: ثبت سفارش -> صفحه «منتظر تایید ما باشید» -> تایید قیمت نهایی توسط مدیر
 *        -> نمایش شماره کارت و مبلغ نهایی به مشتری -> دریافت واریز و تایید توسط مدیر
 */
class CB_Gateway_Card extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'cb_card_to_card';
		$this->method_title       = 'کارت‌به‌کارت';
		$this->method_description = 'پرداخت دستی با کارت‌به‌کارت پس از تایید قیمت نهایی توسط فروشگاه.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * تبدیل ارقام فارسی/عربی به انگلیسی و حذف هر کاراکتر غیر عددی
	 */
	public static function digits( $value ) {
		$map = array(
			'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
			'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
			'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
			'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
		);
		return preg_replace( '/\D/', '', strtr( (string) $value, $map ) );
	}

	/**
	 * اعتبارسنجی هنگام ذخیره: شماره کارت به ارقام انگلیسی تبدیل می‌شود.
	 */
	public function validate_card_number_field( $key, $value ) {
		$digits = self::digits( $value );
		if ( '' !== $digits && 16 !== strlen( $digits ) ) {
			WC_Admin_Settings::add_error( 'شماره کارت باید دقیقاً ۱۶ رقم باشد؛ تا اصلاح نشود درگاه در صفحه پرداخت نمایش داده نمی‌شود.' );
		}
		return $digits;
	}

	public static function init() {
		add_action( 'woocommerce_order_details_before_order_table', array( __CLASS__, 'render_box' ), 5 );
		add_action( 'woocommerce_thankyou_cb_card_to_card', array( __CLASS__, 'render_box' ), 5 );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'       => array(
				'title'   => 'فعال‌سازی',
				'type'    => 'checkbox',
				'label'   => 'فعال کردن پرداخت کارت‌به‌کارت',
				'default' => 'yes',
			),
			'title'         => array(
				'title'   => 'عنوان',
				'type'    => 'text',
				'default' => 'کارت‌به‌کارت',
			),
			'description'   => array(
				'title'   => 'توضیح در صفحه پرداخت',
				'type'    => 'textarea',
				'default' => 'پس از ثبت سفارش، قیمت نهایی توسط ما تایید می‌شود و سپس مبلغ را کارت‌به‌کارت می‌کنید.',
			),
			'card_number'   => array(
				'title'       => 'شماره کارت (۱۶ رقمی)',
				'type'        => 'text',
				'description' => 'بدون فاصله یا با فاصله، هر دو قابل قبول است. تا وقتی این فیلد پر نشود، درگاه در صفحه پرداخت نمایش داده نمی‌شود.',
				'default'     => '',
			),
			'card_holder'   => array(
				'title'   => 'نام صاحب کارت',
				'type'    => 'text',
				'default' => '',
			),
			'bank_name'     => array(
				'title'   => 'نام بانک',
				'type'    => 'text',
				'default' => '',
			),
			'waiting_text'  => array(
				'title'   => 'متن صفحه انتظار تایید',
				'type'    => 'textarea',
				'default' => 'سفارش شما ثبت شد. لطفاً منتظر تایید ما بمانید؛ پس از بررسی و تایید قیمت نهایی، اطلاعات پرداخت در همین صفحه (و در حساب کاربری شما) نمایش داده می‌شود.',
			),
			'pay_text'      => array(
				'title'   => 'متن صفحه پرداخت',
				'type'    => 'textarea',
				'default' => 'قیمت نهایی سفارش شما تایید شد. لطفاً مبلغ زیر را به شماره کارت زیر واریز کنید و سپس رسید را برای ما ارسال کنید.',
			),
		);
	}

	public function is_available() {
		$digits = self::digits( $this->get_option( 'card_number' ) );
		return parent::is_available() && 16 === strlen( $digits );
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wc_add_notice( 'سفارش پیدا نشد.', 'error' );
			return array( 'result' => 'failure' );
		}

		$order->update_status( CB_Order_Status::REVIEW, 'سفارش ثبت شد؛ منتظر بررسی و تایید قیمت نهایی توسط مدیر. ' );
		wc_reduce_stock_levels( $order_id );
		WC()->cart->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * نمایش باکس وضعیت در صفحه تشکر و صفحه مشاهده سفارش
	 */
	public static function render_box( $order ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order );
		}
		if ( ! $order instanceof WC_Order || 'cb_card_to_card' !== $order->get_payment_method() ) {
			return;
		}

		static $done = array();
		if ( isset( $done[ $order->get_id() ] ) ) {
			return;
		}
		$done[ $order->get_id() ] = true;

		$s = get_option( 'woocommerce_cb_card_to_card_settings', array() );

		if ( $order->has_status( CB_Order_Status::REVIEW ) ) {
			echo '<div class="cb-box cb-box--wait"><h3>در انتظار تایید ما</h3><p>'
				. esc_html( isset( $s['waiting_text'] ) ? $s['waiting_text'] : '' )
				. '</p><p class="cb-box__order">شماره سفارش: <strong>' . esc_html( $order->get_order_number() ) . '</strong></p></div>';
			return;
		}

		if ( $order->has_status( CB_Order_Status::PAY ) ) {
			$digits = self::digits( isset( $s['card_number'] ) ? $s['card_number'] : '' );
			$card   = trim( chunk_split( $digits, 4, ' ' ) );
			$amount = wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) );
			$reject = (string) $order->get_meta( '_cb_pay_rejected' );

			echo '<div class="cb-box cb-box--pay" id="cb-pay">' . CB_Receipt::notice_from_query(); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( '' !== $reject ) {
				echo '<div class="cbt-alert cbt-alert--err">رسید قبلی شما تأیید نشد: ' . esc_html( $reject ) . ' لطفاً رسید صحیح را دوباره ارسال کنید.</div>';
			}
			echo '<h3>پرداخت کارت‌به‌کارت</h3><p>' . esc_html( isset( $s['pay_text'] ) ? $s['pay_text'] : '' ) . '</p>';
			echo '<div class="cb-box__row"><span>مبلغ نهایی</span><strong>' . esc_html( html_entity_decode( $amount ) ) . '</strong></div>';
			echo '<div class="cb-box__row"><span>شماره کارت</span><strong dir="ltr">' . esc_html( $card ) . '</strong>'
				. '<button type="button" class="cb-copy" data-cb-copy="' . esc_attr( $digits ) . '">کپی</button></div>';
			if ( ! empty( $s['card_holder'] ) ) {
				echo '<div class="cb-box__row"><span>به نام</span><strong>' . esc_html( $s['card_holder'] ) . '</strong></div>';
			}
			if ( ! empty( $s['bank_name'] ) ) {
				echo '<div class="cb-box__row"><span>بانک</span><strong>' . esc_html( $s['bank_name'] ) . '</strong></div>';
			}
			echo '<p class="cb-box__order">شماره سفارش: <strong>' . esc_html( $order->get_order_number() ) . '</strong></p>';
			echo CB_Receipt::form( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
			return;
		}

		if ( $order->has_status( CB_Order_Status::PAYREV ) ) {
			echo '<div class="cb-box cb-box--wait" id="cb-pay">' . CB_Receipt::notice_from_query(); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<h3>پرداخت شما ثبت شد</h3><p>رسید شما دریافت شد و در انتظار بررسی فروشگاه است. بعد از تأیید، سفارش شما پردازش می‌شود و فاکتور در همین صفحه قرار می‌گیرد.</p>';
			echo CB_Receipt::summary( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<details class="cbt-edit"><summary>افزودن رسید یا توضیح دیگر</summary>' . CB_Receipt::form( $order, 'ارسال رسید دیگر' ) . '</details>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<p class="cb-box__order">شماره سفارش: <strong>' . esc_html( $order->get_order_number() ) . '</strong></p></div>';
			return;
		}

		if ( $order->has_status( array( 'processing', 'completed' ) ) ) {
			echo '<div class="cb-box cb-box--paid"><h3>پرداخت تأیید شد</h3><p>پرداخت این سفارش تأیید شده است. از دکمه‌های بالا می‌توانید فاکتور را دریافت کنید.</p></div>';
		}
	}
}
