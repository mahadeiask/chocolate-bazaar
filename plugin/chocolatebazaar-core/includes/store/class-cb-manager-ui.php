<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نمایش پنل مدیریت (داخل «حساب من > پنل مدیریت»)
 */
class CB_Manager_UI {

	/* ---------- ابزارها ---------- */

	private static function u( $args = array() ) {
		return esc_url( CB_Manager::url( $args ) );
	}

	private static function price( $v ) {
		return wp_kses_post( wc_price( (float) $v ) );
	}

	private static function form_open( $action, $extra = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'cb_mgr' );
		echo '<input type="hidden" name="action" value="' . esc_attr( 'cb_mgr_' . $action ) . '">';
	}

	private static function messages() {
		return array(
			'order_prices_saved' => array( 'ok', 'قیمت‌ها ذخیره شد. برای اطلاع مشتری، «تایید قیمت» یا «ارسال قیمت جدید» را بزنید.' ),
			'order_op_done'      => array( 'ok', 'اقدام انجام شد.' ),
			'order_locked'       => array( 'err', 'در این وضعیت قیمت‌ها قابل ویرایش نیست.' ),
			'order_bad'          => array( 'err', 'اقدام نامعتبر است.' ),
			'note_added'         => array( 'ok', 'یادداشت ثبت شد.' ),
			'price_bad'          => array( 'err', 'قیمت معتبر نیست (قیمت حراج باید از قیمت اصلی کمتر باشد).' ),
			'product_saved'      => array( 'ok', 'محصول ذخیره شد.' ),
			'product_bad'        => array( 'err', 'نام و قیمت محصول را درست وارد کنید.' ),
			'product_created'    => array( 'ok', 'محصول اضافه شد.' ),
			'product_deleted'    => array( 'ok', 'محصول حذف شد (در سطل زباله وردپرس قابل بازگردانی است).' ),
		);
	}

	private static function pager( $page, $pages, $args ) {
		if ( $pages < 2 ) {
			return;
		}
		echo '<nav class="cbm-pager">';
		for ( $i = 1; $i <= $pages; $i++ ) {
			echo '<a class="' . ( $i === $page ? 'is-current' : '' ) . '" href="' . self::u( array_merge( $args, array( 'pg' => $i ) ) ) . '">' . (int) $i . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</nav>';
	}

	private static function status_badge( $status ) {
		return '<span class="cbm-badge cbm-badge--' . esc_attr( $status ) . '">' . esc_html( wc_get_order_status_name( $status ) ) . '</span>';
	}

	/* ---------- صفحه‌ی اصلی پنل ---------- */

	public static function render() {
		if ( ! CB_Manager::can() ) {
			echo '<div class="cbt-alert cbt-alert--err">به این بخش دسترسی ندارید.</div>';
			return;
		}
		$sec = isset( $_GET['sec'] ) ? sanitize_key( wp_unslash( $_GET['sec'] ) ) : 'home'; // phpcs:ignore WordPress.Security.NonceVerification

		echo '<div class="cbm">';
		if ( ! empty( $_GET['cb_m'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$code = sanitize_key( wp_unslash( $_GET['cb_m'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$msgs = self::messages();
			if ( isset( $msgs[ $code ] ) ) {
				echo '<div class="cbm-alert cbm-alert--' . esc_attr( $msgs[ $code ][0] ) . '">' . esc_html( $msgs[ $code ][1] ) . '</div>';
			}
		}

		$tabs = array( 'home' => 'داشبورد', 'orders' => 'سفارش‌ها', 'customers' => 'مشتری‌ها', 'products' => 'محصولات' );
		$cur  = in_array( $sec, array( 'order' ), true ) ? 'orders' : ( 'customer' === $sec ? 'customers' : $sec );
		echo '<nav class="cbm-tabs">';
		foreach ( $tabs as $k => $label ) {
			echo '<a class="' . ( $k === $cur ? 'is-active' : '' ) . '" href="' . self::u( array( 'sec' => $k ) ) . '">' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</nav>';

		switch ( $sec ) {
			case 'orders':
				self::orders();
				break;
			case 'order':
				self::order();
				break;
			case 'customers':
				self::customers();
				break;
			case 'customer':
				self::customer();
				break;
			case 'products':
				self::products();
				break;
			default:
				self::home();
		}
		echo '</div>';
	}

	private static function count_orders( $statuses ) {
		return count( wc_get_orders( array( 'limit' => -1, 'return' => 'ids', 'status' => $statuses ) ) );
	}

	private static function home() {
		$counts = array(
			array( 'در انتظار تایید فروشگاه', self::count_orders( array( 'wc-cb-await-review' ) ), 'cb-await-review', true ),
			array( 'در انتظار پرداخت مشتری', self::count_orders( array( 'wc-cb-await-pay' ) ), 'cb-await-pay', false ),
			array( 'رسید در انتظار تایید', self::count_orders( array( 'wc-cb-pay-review' ) ), 'cb-pay-review', true ),
			array( 'در حال انجام', self::count_orders( array( 'wc-processing' ) ), 'processing', false ),
		);
		$users = count_users();
		$cust  = isset( $users['avail_roles']['customer'] ) ? (int) $users['avail_roles']['customer'] : 0;
		$prod  = wp_count_posts( 'product' );

		echo '<div class="cbm-stats">';
		foreach ( $counts as $c ) {
			echo '<a class="cbm-stat' . ( $c[3] && $c[1] ? ' is-alert' : '' ) . '" href="' . self::u( array( 'sec' => 'orders', 'status' => $c[2] ) ) . '"><strong>' . (int) $c[1] . '</strong><span>' . esc_html( $c[0] ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<a class="cbm-stat" href="' . self::u( array( 'sec' => 'customers' ) ) . '"><strong>' . (int) $cust . '</strong><span>مشتری</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<a class="cbm-stat" href="' . self::u( array( 'sec' => 'products' ) ) . '"><strong>' . (int) $prod->publish . '</strong><span>محصول فعال</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</div>';

		echo '<section class="cbm-card"><h3>آخرین سفارش‌ها</h3>';
		self::orders_table( wc_get_orders( array( 'limit' => 8, 'orderby' => 'date', 'order' => 'DESC' ) ) );
		echo '</section>';
	}

	/* ---------- سفارش‌ها ---------- */

	private static function orders_table( $orders ) {
		if ( empty( $orders ) ) {
			echo '<p class="cbm-muted">سفارشی پیدا نشد.</p>';
			return;
		}
		echo '<div class="cbm-scroll"><table class="cbm-table"><thead><tr><th>سفارش</th><th>تاریخ</th><th>مشتری</th><th>مبلغ</th><th>وضعیت</th><th></th></tr></thead><tbody>';
		foreach ( $orders as $o ) {
			$name = trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() );
			echo '<tr><td>#' . esc_html( $o->get_order_number() ) . '</td><td>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</td>';
			echo '<td>' . esc_html( $name ) . '<br><small dir="ltr">' . esc_html( $o->get_billing_phone() ) . '</small></td>';
			echo '<td>' . self::price( $o->get_total() ) . '</td><td>' . self::status_badge( $o->get_status() ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td><a class="cbm-btn cbm-btn--sm" href="' . self::u( array( 'sec' => 'order', 'id' => $o->get_id() ) ) . '">مدیریت</a></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	}

	private static function orders() {
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$page   = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

		$tabs = array(
			''                => 'همه',
			'cb-await-review' => 'تایید فروشگاه',
			'cb-await-pay'    => 'منتظر پرداخت',
			'cb-pay-review'   => 'تایید پرداخت',
			'processing'      => 'در حال انجام',
			'completed'       => 'تکمیل‌شده',
			'cancelled'       => 'لغوشده',
		);

		echo '<div class="cbm-toolbar"><div class="cbm-chips">';
		foreach ( $tabs as $k => $label ) {
			echo '<a class="' . ( $k === $status ? 'is-active' : '' ) . '" href="' . self::u( array( 'sec' => 'orders', 'status' => $k ) ) . '">' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div><form method="get" class="cbm-search" action="' . esc_url( CB_Manager::url() ) . '">';
		echo '<input type="hidden" name="sec" value="orders"><input type="hidden" name="status" value="' . esc_attr( $status ) . '">';
		echo '<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="شماره سفارش، نام یا موبایل"><button class="cbm-btn" type="submit">جستجو</button></form></div>';

		$args = array( 'limit' => 20, 'paged' => $page, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC' );
		$args['status'] = '' !== $status ? array( 'wc-' . $status ) : array_keys( wc_get_order_statuses() );
		if ( '' !== $q ) {
			$ids               = wc_order_search( $q );
			$args['post__in']  = $ids ? $ids : array( 0 );
		}
		$res = wc_get_orders( $args );

		echo '<section class="cbm-card">';
		self::orders_table( $res->orders );
		self::pager( $page, (int) $res->max_num_pages, array( 'sec' => 'orders', 'status' => $status, 'q' => $q ) );
		echo '</section>';
	}

	private static function order() {
		$order = wc_get_order( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $order ) {
			echo '<div class="cbm-alert cbm-alert--err">سفارش پیدا نشد.</div>';
			return;
		}
		$oid      = $order->get_id();
		$status   = $order->get_status();
		$editable = $order->has_status( array( CB_Order_Status::REVIEW, CB_Order_Status::PAY ) );
		$uid      = (int) $order->get_customer_id();

		echo '<div class="cbm-head"><div><a class="cbm-back" href="' . self::u( array( 'sec' => 'orders' ) ) . '">← همه سفارش‌ها</a><h2>سفارش #' . esc_html( $order->get_order_number() ) . '</h2></div>' . self::status_badge( $status ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<div class="cbm-cols"><div class="cbm-col">';

		// اقلام و قیمت‌ها
		echo '<section class="cbm-card"><h3>اقلام و قیمت</h3>';
		if ( $editable ) {
			self::form_open( 'order_prices', ' class="cbm-items"' );
			echo '<input type="hidden" name="order_id" value="' . (int) $oid . '">';
		}
		echo '<div class="cbm-scroll"><table class="cbm-table"><thead><tr><th>محصول</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th></tr></thead><tbody>';
		foreach ( $order->get_items() as $item_id => $item ) {
			$qty  = max( 1, (int) $item->get_quantity() );
			$unit = (float) $item->get_total() / $qty;
			echo '<tr><td>' . esc_html( $item->get_name() ) . '</td>';
			if ( $editable ) {
				echo '<td><input type="text" inputmode="numeric" dir="ltr" name="price[' . (int) $item_id . ']" value="' . esc_attr( (string) (int) round( $unit ) ) . '" data-cbm-price></td>';
				echo '<td><input type="number" min="1" name="qty[' . (int) $item_id . ']" value="' . (int) $qty . '" data-cbm-qty></td>';
			} else {
				echo '<td>' . self::price( $unit ) . '</td><td>' . (int) $qty . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<td data-cbm-line>' . self::price( $item->get_total() ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody><tfoot>';
		if ( (float) $order->get_shipping_total() > 0 ) {
			echo '<tr><th colspan="3">هزینه ارسال</th><td>' . self::price( $order->get_shipping_total() ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<tr><th colspan="3">مبلغ نهایی</th><td><strong data-cbm-total>' . self::price( $order->get_total() ) . '</strong></td></tr></tfoot></table></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $editable ) {
			echo '<button class="cbm-btn cbm-btn--gold" type="submit">ذخیره قیمت‌ها</button></form>';
		}
		echo '</section>';

		// اقدام‌ها
		echo '<section class="cbm-card"><h3>اقدام</h3><div class="cbm-actions">';
		$ops = array();
		if ( $order->has_status( CB_Order_Status::REVIEW ) ) {
			$ops[] = array( 'confirm_price', 'تایید قیمت نهایی و ارسال برای پرداخت', 'gold', '' );
		}
		if ( $order->has_status( CB_Order_Status::PAY ) ) {
			$ops[] = array( 'resend_price', 'ارسال قیمت و فاکتور جدید به مشتری', 'gold', '' );
		}
		if ( $order->has_status( CB_Order_Status::PAYREV ) ) {
			$ops[] = array( 'approve', 'تایید پرداخت و شروع پردازش', 'gold', '' );
		}
		if ( $order->has_status( 'processing' ) ) {
			$ops[] = array( 'complete', 'تکمیل سفارش', 'gold', '' );
		}
		if ( ! $order->has_status( array( 'completed', 'cancelled', 'refunded' ) ) ) {
			$ops[] = array( 'cancel', 'لغو سفارش', 'danger', 'این سفارش لغو شود؟' );
		}
		foreach ( $ops as $op ) {
			self::form_open( 'order_op', ' class="cbm-inline"' . ( $op[3] ? ' data-cbm-confirm="' . esc_attr( $op[3] ) . '"' : '' ) );
			echo '<input type="hidden" name="order_id" value="' . (int) $oid . '"><input type="hidden" name="op" value="' . esc_attr( $op[0] ) . '"><button class="cbm-btn cbm-btn--' . esc_attr( $op[2] ) . '" type="submit">' . esc_html( $op[1] ) . '</button></form>';
		}
		if ( $order->has_status( CB_Order_Status::PAYREV ) ) {
			self::form_open( 'order_op', ' class="cbm-reject"' );
			echo '<input type="hidden" name="order_id" value="' . (int) $oid . '"><input type="hidden" name="op" value="reject">';
			echo '<label>رد رسید (دلیل برای مشتری نمایش داده می‌شود)</label><textarea name="reason" rows="2" placeholder="مثلاً: مبلغ واریزی با فاکتور یکی نیست"></textarea><button class="cbm-btn cbm-btn--danger" type="submit">رد رسید و درخواست ارسال مجدد</button></form>';
		}
		if ( empty( $ops ) ) {
			echo '<p class="cbm-muted">برای این وضعیت اقدامی لازم نیست.</p>';
		}
		echo '</div></section>';

		// رسید
		if ( $order->get_meta( '_cb_pay_at' ) ) {
			echo '<section class="cbm-card"><h3>رسید پرداخت</h3>' . CB_Receipt::summary( $order ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div><div class="cbm-col">';

		// مشتری
		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		echo '<section class="cbm-card"><h3>مشتری</h3><p><strong>' . esc_html( $name ) . '</strong><br><span dir="ltr">' . esc_html( $order->get_billing_phone() ) . '</span></p>';
		if ( $uid ) {
			echo '<p><a class="cbm-btn cbm-btn--sm" href="' . self::u( array( 'sec' => 'customer', 'id' => $uid ) ) . '">پرونده‌ی مشتری</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<h4>آدرس تحویل</h4><p>' . wp_kses_post( $order->get_formatted_billing_address() ) . '</p></section>';

		// یادداشت‌ها
		echo '<section class="cbm-card"><h3>یادداشت‌ها</h3>';
		self::form_open( 'order_note' );
		echo '<input type="hidden" name="order_id" value="' . (int) $oid . '"><textarea name="note" rows="2" placeholder="یادداشت جدید…"></textarea>';
		echo '<label class="cbm-check"><input type="checkbox" name="to_customer" value="1"> نمایش برای مشتری</label><button class="cbm-btn" type="submit">ثبت یادداشت</button></form>';
		$notes = wc_get_order_notes( array( 'order_id' => $oid, 'limit' => 12 ) );
		if ( $notes ) {
			echo '<ul class="cbm-notes">';
			foreach ( $notes as $n ) {
				echo '<li class="' . ( $n->customer_note ? 'is-customer' : '' ) . '"><small>' . esc_html( wc_format_datetime( $n->date_created, 'Y/m/d H:i' ) ) . ( $n->customer_note ? ' — برای مشتری' : '' ) . '</small>' . esc_html( wp_strip_all_tags( $n->content ) ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</section></div></div>';
	}

	/* ---------- مشتری‌ها ---------- */

	private static function customers() {
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$page = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

		$args = array(
			'role__in'    => array( 'customer', 'subscriber', CB_Manager::ROLE ),
			'number'      => 20,
			'paged'       => $page,
			'orderby'     => 'registered',
			'order'       => 'DESC',
			'count_total' => true,
		);
		if ( '' !== $q ) {
			$digits = preg_replace( '/\D/', '', CB_Auth_Users::to_latin( $q ) );
			if ( strlen( $digits ) >= 4 ) {
				$args['meta_query'] = array( array( 'key' => CB_Auth_Users::PHONE_META, 'value' => ltrim( $digits, '0' ), 'compare' => 'LIKE' ) );
			} else {
				$args['search']         = '*' . $q . '*';
				$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name', 'user_email' );
			}
		}
		$uq    = new WP_User_Query( $args );
		$users = $uq->get_results();
		$pages = (int) ceil( $uq->get_total() / 20 );

		echo '<div class="cbm-toolbar"><strong>' . (int) $uq->get_total() . ' مشتری</strong><form method="get" class="cbm-search" action="' . esc_url( CB_Manager::url() ) . '"><input type="hidden" name="sec" value="customers"><input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="نام، نام کاربری یا شماره موبایل"><button class="cbm-btn" type="submit">جستجو</button></form></div>';

		echo '<section class="cbm-card">';
		if ( empty( $users ) ) {
			echo '<p class="cbm-muted">مشتری پیدا نشد.</p>';
		} else {
			echo '<div class="cbm-scroll"><table class="cbm-table"><thead><tr><th>نام</th><th>موبایل</th><th>نام کاربری</th><th>سفارش‌ها</th><th>جمع خرید</th><th>ایمیل</th><th>عضویت</th><th></th></tr></thead><tbody>';
			foreach ( $users as $u ) {
				$ver = get_user_meta( $u->ID, 'cb_email_verified', true ) && '' !== $u->user_email;
				echo '<tr><td>' . esc_html( $u->display_name ) . '</td><td dir="ltr">' . esc_html( (string) get_user_meta( $u->ID, CB_Auth_Users::PHONE_META, true ) ) . '</td><td dir="ltr">' . esc_html( $u->user_login ) . '</td>';
				echo '<td>' . (int) wc_get_customer_order_count( $u->ID ) . '</td><td>' . self::price( wc_get_customer_total_spent( $u->ID ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<td>' . ( $ver ? '<span class="cbm-badge cbm-badge--completed">تأییدشده</span>' : '—' ) . '</td><td>' . esc_html( wp_date( 'Y/m/d', strtotime( $u->user_registered ) ) ) . '</td>';
				echo '<td><a class="cbm-btn cbm-btn--sm" href="' . self::u( array( 'sec' => 'customer', 'id' => $u->ID ) ) . '">مشاهده</a></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody></table></div>';
		}
		self::pager( $page, $pages, array( 'sec' => 'customers', 'q' => $q ) );
		echo '</section>';
	}

	private static function customer() {
		$uid = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$u   = $uid ? get_userdata( $uid ) : null;
		if ( ! $u ) {
			echo '<div class="cbm-alert cbm-alert--err">مشتری پیدا نشد.</div>';
			return;
		}
		$phone = (string) get_user_meta( $uid, CB_Auth_Users::PHONE_META, true );
		$ver   = get_user_meta( $uid, 'cb_email_verified', true ) && '' !== $u->user_email;

		echo '<div class="cbm-head"><div><a class="cbm-back" href="' . self::u( array( 'sec' => 'customers' ) ) . '">← همه مشتری‌ها</a><h2>' . esc_html( $u->display_name ) . '</h2></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="cbm-cols"><div class="cbm-col"><section class="cbm-card"><h3>مشخصات</h3><ul class="cbm-kv">';
		echo '<li><span>موبایل</span><strong dir="ltr">' . esc_html( $phone ) . '</strong></li>';
		echo '<li><span>نام کاربری</span><strong dir="ltr">' . esc_html( $u->user_login ) . '</strong></li>';
		echo '<li><span>ایمیل</span><strong dir="ltr">' . esc_html( $u->user_email ? $u->user_email : '—' ) . '</strong>' . ( $ver ? ' <span class="cbm-badge cbm-badge--completed">تأییدشده</span>' : '' ) . '</li>';
		echo '<li><span>عضویت</span><strong>' . esc_html( wp_date( 'Y/m/d', strtotime( $u->user_registered ) ) ) . '</strong></li>';
		echo '<li><span>تعداد سفارش</span><strong>' . (int) wc_get_customer_order_count( $uid ) . '</strong></li>';
		echo '<li><span>جمع خرید</span><strong>' . self::price( wc_get_customer_total_spent( $uid ) ) . '</strong></li></ul></section>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<section class="cbm-card"><h3>آدرس‌ها</h3>';
		$addrs = CB_Account::get_addresses( $uid );
		if ( empty( $addrs ) ) {
			echo '<p class="cbm-muted">آدرسی ثبت نشده است.</p>';
		}
		foreach ( $addrs as $a ) {
			echo '<div class="cbm-addr"><strong>' . esc_html( $a['title'] ) . ( ! empty( $a['default'] ) ? ' (پیش‌فرض)' : '' ) . '</strong><br>' . esc_html( $a['first_name'] . ' ' . $a['last_name'] . ' — ' . $a['phone'] ) . '<br>' . esc_html( $a['province'] . '، ' . $a['city'] . '، ' . $a['address'] . '، پلاک ' . $a['plak'] . ( '' !== $a['unit'] ? '، واحد ' . $a['unit'] : '' ) ) . '<br><small>کد پستی: ' . esc_html( $a['postcode'] ) . '</small></div>';
		}
		echo '</section></div><div class="cbm-col"><section class="cbm-card"><h3>سفارش‌های اخیر</h3>';
		self::orders_table( wc_get_orders( array( 'customer_id' => $uid, 'limit' => 10, 'orderby' => 'date', 'order' => 'DESC' ) ) );
		echo '</section></div></div>';
	}

	/* ---------- محصولات ---------- */

	private static function products() {
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$page = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

		echo '<div class="cbm-toolbar"><form method="get" class="cbm-search" action="' . esc_url( CB_Manager::url() ) . '"><input type="hidden" name="sec" value="products"><input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="جستجوی محصول"><button class="cbm-btn" type="submit">جستجو</button></form></div>';

		// افزودن محصول
		echo '<details class="cbm-card cbm-new"><summary class="cbm-btn cbm-btn--gold">+ افزودن محصول</summary>';
		self::form_open( 'product_new', ' enctype="multipart/form-data"' );
		echo '<div class="cbm-grid"><div class="cbm-field"><label>نام محصول</label><input type="text" name="name" required></div>';
		echo '<div class="cbm-field"><label>قیمت</label><input type="text" inputmode="numeric" dir="ltr" name="regular" required></div>';
		echo '<div class="cbm-field"><label>دسته‌بندی</label><select name="cat"><option value="">بدون دسته</option>';
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) {
				echo '<option value="' . (int) $c->term_id . '">' . ( $c->parent ? '— ' : '' ) . esc_html( $c->name ) . '</option>';
			}
		}
		echo '</select></div><div class="cbm-field"><label>موجودی</label><select name="stock"><option value="instock">موجود</option><option value="outofstock">ناموجود</option></select></div>';
		echo '<div class="cbm-field"><label>وضعیت</label><select name="status"><option value="publish">منتشر شود</option><option value="draft">پیش‌نویس</option></select></div>';
		echo '<div class="cbm-field"><label>تصویر (JPG/PNG/WebP)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div></div>';
		echo '<div class="cbm-field"><label>توضیح کوتاه</label><textarea name="desc" rows="2"></textarea></div><button class="cbm-btn cbm-btn--gold" type="submit">ذخیره محصول</button></form></details>';

		$args = array( 'limit' => 20, 'paged' => $page, 'paginate' => true, 'status' => array( 'publish', 'draft', 'private' ), 'orderby' => 'date', 'order' => 'DESC' );
		if ( '' !== $q ) {
			$ids             = CB_Search::search_ids( $q, 100 );
			$args['include'] = $ids ? $ids : array( 0 );
		}
		$res = wc_get_products( $args );

		echo '<section class="cbm-card">';
		if ( empty( $res->products ) ) {
			echo '<p class="cbm-muted">محصولی پیدا نشد.</p>';
		}
		foreach ( $res->products as $p ) {
			self::product_row( $p );
		}
		self::pager( $page, (int) $res->max_num_pages, array( 'sec' => 'products', 'q' => $q ) );
		echo '</section>';
	}

	private static function product_row( $p ) {
		$pid = $p->get_id();
		echo '<div class="cbm-prod"><div class="cbm-prod__img">' . wp_kses_post( $p->get_image( 'woocommerce_gallery_thumbnail' ) ) . '</div><div class="cbm-prod__main">';
		echo '<div class="cbm-prod__title"><a href="' . esc_url( get_permalink( $pid ) ) . '" target="_blank" rel="noopener">' . esc_html( $p->get_name() ) . '</a>';
		echo ( 'publish' !== $p->get_status() ? ' <span class="cbm-badge cbm-badge--on-hold">پیش‌نویس</span>' : '' ) . '</div>';

		self::form_open( 'product_save', ' class="cbm-prodform"' );
		echo '<input type="hidden" name="product_id" value="' . (int) $pid . '">';
		if ( $p->is_type( 'variable' ) ) {
			echo '<div class="cbm-vars">';
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v ) {
					continue;
				}
				echo '<div class="cbm-var"><span>' . esc_html( wc_get_formatted_variation( $v, true, false ) ) . '</span>';
				echo '<label>قیمت <input type="text" inputmode="numeric" dir="ltr" name="var_regular[' . (int) $vid . ']" value="' . esc_attr( $v->get_regular_price() ) . '"></label>';
				echo '<label>حراج <input type="text" inputmode="numeric" dir="ltr" name="var_sale[' . (int) $vid . ']" value="' . esc_attr( $v->get_sale_price() ) . '"></label></div>';
			}
			echo '</div>';
		} else {
			echo '<label>قیمت <input type="text" inputmode="numeric" dir="ltr" name="regular" value="' . esc_attr( $p->get_regular_price() ) . '"></label>';
			echo '<label>قیمت حراج <input type="text" inputmode="numeric" dir="ltr" name="sale" value="' . esc_attr( $p->get_sale_price() ) . '"></label>';
		}
		echo '<label>موجودی <select name="stock"><option value="instock"' . selected( $p->get_stock_status(), 'instock', false ) . '>موجود</option><option value="outofstock"' . selected( $p->get_stock_status(), 'outofstock', false ) . '>ناموجود</option></select></label>';
		echo '<label>وضعیت <select name="status"><option value="publish"' . selected( $p->get_status(), 'publish', false ) . '>فعال</option><option value="draft"' . selected( $p->get_status(), 'draft', false ) . '>پیش‌نویس</option></select></label>';
		echo '<button class="cbm-btn cbm-btn--gold cbm-btn--sm" type="submit">ذخیره</button></form>';

		self::form_open( 'product_delete', ' class="cbm-inline" data-cbm-confirm="این محصول حذف شود؟"' );
		echo '<input type="hidden" name="product_id" value="' . (int) $pid . '"><button class="cbm-btn cbm-btn--danger cbm-btn--sm" type="submit">حذف</button></form>';
		echo '</div></div>';
	}
}
