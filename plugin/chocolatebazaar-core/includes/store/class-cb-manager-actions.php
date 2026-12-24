<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کارهای پنل مدیریت (همه با بررسی دسترسی و nonce)
 */
class CB_Manager_Actions {

	private static function guard() {
		if ( ! CB_Manager::can() ) {
			wp_die( 'دسترسی ندارید.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cb_mgr' );
	}

	private static function back( $args, $code ) {
		wp_safe_redirect( add_query_arg( 'cb_m', $code, CB_Manager::url( $args ) ) );
		exit;
	}

	private static function post( $key ) {
		return ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) ? trim( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/** مبلغ: ارقام فارسی/عربی → انگلیسی، فقط رقم */
	private static function money( $v ) {
		$v = preg_replace( '/[^\d]/', '', CB_Auth_Users::to_latin( (string) $v ) );
		return '' === $v ? '' : (string) (int) $v;
	}

	private static function actor() {
		$u = wp_get_current_user();
		return $u && $u->display_name ? $u->display_name : 'مدیر';
	}

	/* ---------- سفارش ---------- */

	private static function order() {
		$order = wc_get_order( absint( self::post( 'order_id' ) ) );
		if ( ! $order ) {
			wp_die( 'سفارش پیدا نشد.', '', array( 'response' => 404 ) );
		}
		return $order;
	}

	public static function order_prices() {
		self::guard();
		$order = self::order();
		$args  = array( 'sec' => 'order', 'id' => $order->get_id() );

		if ( ! $order->has_status( array( CB_Order_Status::REVIEW, CB_Order_Status::PAY ) ) ) {
			self::back( $args, 'order_locked' );
		}

		$prices = isset( $_POST['price'] ) && is_array( $_POST['price'] ) ? wp_unslash( $_POST['price'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		$qtys   = isset( $_POST['qty'] ) && is_array( $_POST['qty'] ) ? wp_unslash( $_POST['qty'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput

		$changes = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! isset( $prices[ $item_id ] ) ) {
				continue;
			}
			$unit = self::money( $prices[ $item_id ] );
			$qty  = isset( $qtys[ $item_id ] ) ? max( 1, (int) CB_Auth_Users::to_latin( (string) $qtys[ $item_id ] ) ) : (int) $item->get_quantity();
			if ( '' === $unit ) {
				continue;
			}
			$old_total = (float) $item->get_total();
			$total     = (float) $unit * $qty;
			if ( $total !== $old_total || $qty !== (int) $item->get_quantity() ) {
				$item->set_quantity( $qty );
				$item->set_subtotal( (string) $total );
				$item->set_total( (string) $total );
				$item->save();
				$changes[] = $item->get_name() . ' (' . $qty . ' × ' . number_format_i18n( (float) $unit ) . ')';
			}
		}

		$order->calculate_totals( false );
		$order->save();
		if ( $changes ) {
			$order->add_order_note( 'قیمت/تعداد اقلام از پنل مدیریت توسط ' . self::actor() . ' ویرایش شد: ' . implode( '، ', $changes ) );
		}
		self::back( $args, 'order_prices_saved' );
	}

	public static function order_op() {
		self::guard();
		$order = self::order();
		$op    = sanitize_key( self::post( 'op' ) );
		$args  = array( 'sec' => 'order', 'id' => $order->get_id() );

		switch ( $op ) {
			case 'confirm_price':
				CB_Order_Status::handle_confirm_price( $order );
				break;
			case 'resend_price':
				CB_Order_Status::handle_resend_price( $order );
				break;
			case 'approve':
				CB_Order_Status::handle_approve_payment( $order );
				break;
			case 'reject':
				$_POST['cb_reject_reason'] = wp_slash( self::post( 'reason' ) );
				CB_Order_Status::handle_reject_payment( $order );
				break;
			case 'complete':
				if ( $order->has_status( 'processing' ) ) {
					$order->update_status( 'completed', 'سفارش تکمیل شد. ' );
					$order->add_order_note( 'سفارش شما تکمیل شد.', 1, true );
				}
				break;
			case 'cancel':
				if ( ! $order->has_status( array( 'completed', 'cancelled', 'refunded' ) ) ) {
					$order->update_status( 'cancelled', 'لغو از پنل مدیریت. ' );
					$order->add_order_note( 'سفارش شما لغو شد.', 1, true );
				}
				break;
			default:
				self::back( $args, 'order_bad' );
		}
		$order->add_order_note( 'اقدام «' . $op . '» از پنل مدیریت توسط ' . self::actor() . ' انجام شد.' );
		self::back( $args, 'order_op_done' );
	}

	public static function order_note() {
		self::guard();
		$order = self::order();
		$note  = sanitize_textarea_field( self::post( 'note' ) );
		if ( '' !== $note ) {
			$to_customer = ! empty( $_POST['to_customer'] ); // phpcs:ignore WordPress.Security.NonceVerification
			$order->add_order_note( $note, $to_customer ? 1 : 0, true );
		}
		self::back( array( 'sec' => 'order', 'id' => $order->get_id() ), 'note_added' );
	}

	/* ---------- محصول ---------- */

	private static function product() {
		$p = wc_get_product( absint( self::post( 'product_id' ) ) );
		if ( ! $p ) {
			wp_die( 'محصول پیدا نشد.', '', array( 'response' => 404 ) );
		}
		return $p;
	}

	public static function product_save() {
		self::guard();
		$p    = self::product();
		$args = array( 'sec' => 'products' );

		if ( $p->is_type( 'variable' ) ) {
			$reg = isset( $_POST['var_regular'] ) && is_array( $_POST['var_regular'] ) ? wp_unslash( $_POST['var_regular'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
			$sal = isset( $_POST['var_sale'] ) && is_array( $_POST['var_sale'] ) ? wp_unslash( $_POST['var_sale'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v || ! isset( $reg[ $vid ] ) ) {
					continue;
				}
				$r = self::money( $reg[ $vid ] );
				$s = isset( $sal[ $vid ] ) ? self::money( $sal[ $vid ] ) : '';
				if ( '' === $r || (float) $r <= 0 || ( '' !== $s && (float) $s >= (float) $r ) ) {
					self::back( $args, 'price_bad' );
				}
				$v->set_regular_price( $r );
				$v->set_sale_price( $s );
				$v->save();
			}
			WC_Product_Variable::sync( $p->get_id() );
		} else {
			$r = self::money( self::post( 'regular' ) );
			$s = self::money( self::post( 'sale' ) );
			if ( '' === $r || (float) $r <= 0 || ( '' !== $s && (float) $s >= (float) $r ) ) {
				self::back( $args, 'price_bad' );
			}
			$p->set_regular_price( $r );
			$p->set_sale_price( $s );
		}

		$stock = self::post( 'stock' );
		if ( in_array( $stock, array( 'instock', 'outofstock' ), true ) ) {
			$p->set_stock_status( $stock );
		}
		$status = self::post( 'status' );
		if ( in_array( $status, array( 'publish', 'draft' ), true ) ) {
			$p->set_status( $status );
		}
		$p->save();
		wc_delete_product_transients( $p->get_id() );
		self::back( $args, 'product_saved' );
	}

	public static function product_new() {
		self::guard();
		$args = array( 'sec' => 'products' );
		$name = sanitize_text_field( self::post( 'name' ) );
		$r    = self::money( self::post( 'regular' ) );
		if ( mb_strlen( $name ) < 2 || '' === $r || (float) $r <= 0 ) {
			self::back( $args, 'product_bad' );
		}

		$p = new WC_Product_Simple();
		$p->set_name( $name );
		$p->set_status( 'publish' === self::post( 'status' ) ? 'publish' : 'draft' );
		$p->set_regular_price( $r );
		$p->set_short_description( sanitize_textarea_field( self::post( 'desc' ) ) );
		$p->set_stock_status( 'outofstock' === self::post( 'stock' ) ? 'outofstock' : 'instock' );
		$cat = absint( self::post( 'cat' ) );
		if ( $cat && term_exists( $cat, 'product_cat' ) ) {
			$p->set_category_ids( array( $cat ) );
		}

		if ( ! empty( $_FILES['image']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$f    = $_FILES['image']; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
			$info = ( isset( $f['tmp_name'] ) && is_uploaded_file( $f['tmp_name'] ) ) ? @getimagesize( $f['tmp_name'] ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $info && in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) && (int) $f['size'] <= 5 * 1024 * 1024 ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				$aid = media_handle_upload( 'image', 0, array(), array(
					'test_form' => false,
					'mimes'     => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
				) );
				if ( ! is_wp_error( $aid ) ) {
					$p->set_image_id( $aid );
				}
			}
		}

		$id = $p->save();
		wc_delete_product_transients( $id );
		self::back( $args, 'product_created' );
	}

	public static function product_delete() {
		self::guard();
		$p = self::product();
		$p->delete( false ); // به سطل زباله می‌رود (قابل بازگردانی از وردپرس)
		self::back( array( 'sec' => 'products' ), 'product_deleted' );
	}
}
