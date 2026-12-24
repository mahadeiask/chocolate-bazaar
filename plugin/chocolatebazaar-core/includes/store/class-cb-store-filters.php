<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فیلتر فروشگاه: دسته‌بندی، قیمت، ویژگی‌ها (مثل وزن/نوع)، برچسب‌ها، موجودی، تخفیف
 * مدیر از «چاکلت بازار > فیلترهای فروشگاه» انتخاب می‌کند چه فیلترهایی نمایش داده شود.
 */
class CB_Store_Filters {

	const OPT = 'cb_store_filters';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'apply' ) );
		add_action( 'cb_shop_filters', array( __CLASS__, 'render' ) );
		add_action( 'woocommerce_before_shop_loop', array( __CLASS__, 'chips' ), 15 );
	}

	/* ---------- تنظیمات (پیشخوان) ---------- */

	public static function menu() {
		add_submenu_page( 'cb-store', 'فیلترهای فروشگاه', 'فیلترهای فروشگاه', 'manage_options', 'cb-store-filters', array( __CLASS__, 'page' ) );
	}

	public static function register() {
		register_setting( 'cb_store_filters', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	private static function attribute_taxonomies() {
		$out = array();
		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $a ) {
				$out[ wc_attribute_taxonomy_name( $a->attribute_name ) ] = $a->attribute_label ? $a->attribute_label : $a->attribute_name;
			}
		}
		return $out;
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( array( 'category', 'price', 'stock', 'sale', 'tags' ) as $k ) {
			$out[ $k ] = ! empty( $in[ $k ] ) ? '1' : '0';
		}
		$out['attrs'] = array();
		$known        = self::attribute_taxonomies();
		if ( isset( $in['attrs'] ) && is_array( $in['attrs'] ) ) {
			foreach ( $in['attrs'] as $tax => $row ) {
				$tax = sanitize_key( $tax );
				if ( ! isset( $known[ $tax ] ) || ! is_array( $row ) ) {
					continue;
				}
				$label            = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
				$out['attrs'][ $tax ] = array(
					'on'    => ! empty( $row['on'] ) ? '1' : '0',
					'label' => '' !== $label ? $label : $known[ $tax ],
					'order' => isset( $row['order'] ) ? (int) $row['order'] : 10,
				);
			}
		}
		return $out;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$known  = self::attribute_taxonomies();
		$attrs  = (array) cb_opt( 'filters', 'attrs', array() );
		$attr_u = function_exists( 'admin_url' ) ? admin_url( 'edit.php?post_type=product&page=product_attributes' ) : '#';
		$tags_u = admin_url( 'edit-tags.php?taxonomy=product_tag&post_type=product' );
		$checks = array(
			'category' => 'دسته‌بندی‌ها',
			'price'    => 'محدوده‌ی قیمت',
			'stock'    => 'فقط کالاهای موجود',
			'sale'     => 'فقط کالاهای تخفیف‌دار',
			'tags'     => 'برچسب‌های محصول (tag)',
		);
		?>
		<div class="wrap" dir="rtl">
			<h1>فیلترهای فروشگاه</h1>
			<p>اینجا مشخص می‌کنید مشتری در صفحه‌ی فروشگاه با چه مواردی بتواند محصولات را فیلتر کند. مقدارهای هر فیلتر (مثلاً «۲۵۰ گرم» یا «شکلات تلخ») را خودتان از بخش محصولات اضافه می‌کنید.</p>
			<ul style="list-style:disc;margin-right:20px">
				<li>برای فیلتر <strong>وزن، نوع، برند و ...</strong>: محصولات ← <a href="<?php echo esc_url( $attr_u ); ?>">ویژگی‌ها</a> یک ویژگی بسازید و مقدارهایش را اضافه کنید، سپس در هر محصول انتخابش کنید. ویژگی در لیست پایین ظاهر می‌شود.</li>
				<li>برای <strong>برچسب‌ها</strong>: محصولات ← <a href="<?php echo esc_url( $tags_u ); ?>">برچسب‌ها</a>.</li>
			</ul>
			<form method="post" action="options.php">
				<?php settings_fields( 'cb_store_filters' ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $checks as $k => $label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT . '[' . $k . ']' ); ?>" value="1" <?php checked( '1', (string) cb_opt( 'filters', $k, '0' ) ); ?>> نمایش در فیلترها</label></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<h2>ویژگی‌های محصول</h2>
				<?php if ( empty( $known ) ) : ?>
					<p><em>هنوز ویژگی‌ای نساخته‌اید. <a href="<?php echo esc_url( $attr_u ); ?>">ساخت ویژگی</a></em></p>
				<?php else : ?>
					<table class="widefat striped" style="max-width:760px">
						<thead><tr><th>نمایش</th><th>ویژگی</th><th>عنوان در سایت</th><th>ترتیب</th></tr></thead>
						<tbody>
						<?php
						$i = 0;
						foreach ( $known as $tax => $label ) :
							$i++;
							$row = isset( $attrs[ $tax ] ) && is_array( $attrs[ $tax ] ) ? $attrs[ $tax ] : array( 'on' => '0', 'label' => $label, 'order' => $i * 10 );
							$nm  = self::OPT . '[attrs][' . $tax . ']';
							?>
							<tr>
								<td><input type="checkbox" name="<?php echo esc_attr( $nm . '[on]' ); ?>" value="1" <?php checked( '1', (string) $row['on'] ); ?>></td>
								<td><?php echo esc_html( $label ); ?></td>
								<td><input type="text" name="<?php echo esc_attr( $nm . '[label]' ); ?>" value="<?php echo esc_attr( $row['label'] ); ?>"></td>
								<td><input type="number" style="width:70px" name="<?php echo esc_attr( $nm . '[order]' ); ?>" value="<?php echo esc_attr( (string) $row['order'] ); ?>"></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php submit_button( 'ذخیره تغییرات' ); ?>
			</form>
		</div>
		<?php
	}

	/* ---------- اعمال فیلتر روی کوئری محصولات ---------- */

	private static function allowed_taxonomies() {
		$allowed = array();
		foreach ( (array) cb_opt( 'filters', 'attrs', array() ) as $tax => $row ) {
			if ( is_array( $row ) && ! empty( $row['on'] ) ) {
				$allowed[] = $tax;
			}
		}
		if ( '1' === (string) cb_opt( 'filters', 'tags', '0' ) ) {
			$allowed[] = 'product_tag';
		}
		return $allowed;
	}

	public static function apply( $q ) {
		if ( is_admin() || ! $q instanceof WP_Query ) {
			return;
		}

		$tax_query = (array) $q->get( 'tax_query' );
		$allowed   = self::allowed_taxonomies();
		$cbf       = ( isset( $_GET['cbf'] ) && is_array( $_GET['cbf'] ) ) ? wp_unslash( $_GET['cbf'] ) : array();

		foreach ( $cbf as $tax => $terms ) {
			$tax = sanitize_key( $tax );
			if ( ! in_array( $tax, $allowed, true ) ) {
				continue;
			}
			$terms = array_values( array_filter( array_map( 'sanitize_title', (array) $terms ) ) );
			if ( $terms ) {
				$tax_query[] = array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => $terms,
					'operator' => 'IN',
				);
			}
		}
		if ( $tax_query ) {
			$q->set( 'tax_query', $tax_query );
		}

		if ( ! empty( $_GET['cb_instock'] ) ) {
			$meta   = (array) $q->get( 'meta_query' );
			$meta[] = array( 'key' => '_stock_status', 'value' => 'instock' );
			$q->set( 'meta_query', $meta );
		}

		if ( ! empty( $_GET['cb_onsale'] ) && function_exists( 'wc_get_product_ids_on_sale' ) ) {
			$ids      = array_map( 'intval', wc_get_product_ids_on_sale() );
			$existing = array_map( 'intval', (array) $q->get( 'post__in' ) );
			if ( $existing ) {
				$ids = array_values( array_intersect( $existing, $ids ) );
			}
			$q->set( 'post__in', $ids ? $ids : array( 0 ) );
		}
	}

	/* ---------- نمایش ---------- */

	private static function base_url() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '/';
		$path = preg_replace( '#/page/\d+/?$#', '/', (string) $path );
		return esc_url_raw( set_url_scheme( 'http://' . $host . $path ) );
	}

	private static function bounds() {
		$b = get_transient( 'cb_price_bounds' );
		if ( false === $b ) {
			global $wpdb;
			$wpdb->suppress_errors( true );
			$row = $wpdb->get_row( "SELECT MIN(min_price) AS lo, MAX(max_price) AS hi FROM {$wpdb->prefix}wc_product_meta_lookup WHERE min_price > 0" );
			$wpdb->suppress_errors( false );
			$b = array( $row ? (int) floor( (float) $row->lo ) : 0, $row ? (int) ceil( (float) $row->hi ) : 0 );
			set_transient( 'cb_price_bounds', $b, HOUR_IN_SECONDS );
		}
		return $b;
	}

	private static function is_archive_view() {
		return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_search() || is_post_type_archive( 'product' ) );
	}

	public static function render() {
		if ( ! self::is_archive_view() ) {
			return;
		}

		$action = self::base_url();
		$cbf    = ( isset( $_GET['cbf'] ) && is_array( $_GET['cbf'] ) ) ? wp_unslash( $_GET['cbf'] ) : array();
		$min    = isset( $_GET['min_price'] ) ? absint( $_GET['min_price'] ) : '';
		$max    = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : '';

		echo '<form class="cbt-filters" method="get" action="' . esc_url( $action ) . '">';
		echo '<div class="cbt-filters__head"><strong>فیلتر محصولات</strong><button type="button" class="cbt-iconbtn" data-cb-close aria-label="بستن">×</button></div>';

		foreach ( array( 's', 'post_type', 'orderby' ) as $keep ) {
			if ( isset( $_GET[ $keep ] ) && is_string( $_GET[ $keep ] ) ) {
				echo '<input type="hidden" name="' . esc_attr( $keep ) . '" value="' . esc_attr( wp_unslash( $_GET[ $keep ] ) ) . '">';
			}
		}

		// دسته‌بندی‌ها (لینک)
		if ( '1' === (string) cb_opt( 'filters', 'category', '1' ) ) {
			$terms = get_terms( array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				$current = is_tax( 'product_cat' ) ? get_queried_object_id() : 0;
				echo '<details class="cbt-fgroup" open><summary>دسته‌بندی‌ها</summary><ul class="cbt-fcats">';
				echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '"' . ( ! $current ? ' class="is-active"' : '' ) . '>همه محصولات</a></li>';
				foreach ( $terms as $t ) {
					$link = get_term_link( $t );
					if ( is_wp_error( $link ) ) {
						continue;
					}
					echo '<li><a href="' . esc_url( $link ) . '"' . ( (int) $t->term_id === (int) $current ? ' class="is-active"' : '' ) . '>' . esc_html( $t->name ) . '</a></li>';
				}
				echo '</ul></details>';
			}
		}

		// قیمت
		if ( '1' === (string) cb_opt( 'filters', 'price', '1' ) ) {
			$b = self::bounds();
			echo '<details class="cbt-fgroup" open><summary>محدوده‌ی قیمت (' . esc_html( get_woocommerce_currency_symbol() ) . ')</summary><div class="cbt-fprice">';
			echo '<input type="number" inputmode="numeric" min="0" name="min_price" value="' . esc_attr( (string) $min ) . '" placeholder="' . esc_attr( $b[0] ? (string) $b[0] : 'از' ) . '">';
			echo '<span>تا</span>';
			echo '<input type="number" inputmode="numeric" min="0" name="max_price" value="' . esc_attr( (string) $max ) . '" placeholder="' . esc_attr( $b[1] ? (string) $b[1] : 'تا' ) . '">';
			echo '</div></details>';
		}

		// ویژگی‌ها و برچسب‌ها
		$blocks = array();
		foreach ( (array) cb_opt( 'filters', 'attrs', array() ) as $tax => $row ) {
			if ( is_array( $row ) && ! empty( $row['on'] ) && taxonomy_exists( $tax ) ) {
				$blocks[] = array( 'tax' => $tax, 'label' => $row['label'], 'order' => (int) $row['order'] );
			}
		}
		usort( $blocks, function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		} );
		if ( '1' === (string) cb_opt( 'filters', 'tags', '0' ) && taxonomy_exists( 'product_tag' ) ) {
			$blocks[] = array( 'tax' => 'product_tag', 'label' => 'برچسب‌ها', 'order' => 999 );
		}

		foreach ( $blocks as $blk ) {
			$terms = get_terms( array( 'taxonomy' => $blk['tax'], 'hide_empty' => true ) );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}
			$active = isset( $cbf[ $blk['tax'] ] ) ? array_map( 'sanitize_title', (array) $cbf[ $blk['tax'] ] ) : array();
			echo '<details class="cbt-fgroup" open><summary>' . esc_html( $blk['label'] ) . '</summary><div class="cbt-fchecks">';
			foreach ( $terms as $t ) {
				echo '<label><input type="checkbox" name="' . esc_attr( 'cbf[' . $blk['tax'] . '][]' ) . '" value="' . esc_attr( $t->slug ) . '"' . checked( in_array( $t->slug, $active, true ), true, false ) . '> <span>' . esc_html( $t->name ) . '</span></label>';
			}
			echo '</div></details>';
		}

		// موجودی و تخفیف
		$flags = '';
		if ( '1' === (string) cb_opt( 'filters', 'stock', '1' ) ) {
			$flags .= '<label><input type="checkbox" name="cb_instock" value="1"' . checked( ! empty( $_GET['cb_instock'] ), true, false ) . '> <span>فقط کالاهای موجود</span></label>';
		}
		if ( '1' === (string) cb_opt( 'filters', 'sale', '0' ) ) {
			$flags .= '<label><input type="checkbox" name="cb_onsale" value="1"' . checked( ! empty( $_GET['cb_onsale'] ), true, false ) . '> <span>فقط تخفیف‌دارها</span></label>';
		}
		if ( $flags ) {
			echo '<details class="cbt-fgroup" open><summary>وضعیت</summary><div class="cbt-fchecks">' . $flags . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput -- فقط متن ثابت
		}

		$reset = $action;
		if ( isset( $_GET['s'] ) && is_string( $_GET['s'] ) ) {
			$reset = add_query_arg( array( 's' => sanitize_text_field( wp_unslash( $_GET['s'] ) ), 'post_type' => 'product' ), $action );
		}
		echo '<div class="cbt-filters__foot"><button type="submit" class="cbt-btn cbt-btn--primary">اعمال فیلتر</button><a class="cbt-btn cbt-btn--ghost" href="' . esc_url( $reset ) . '">پاک کردن</a></div>';
		echo '</form>';
	}

	/** چیپ‌های فیلترهای فعال بالای لیست محصولات */
	public static function chips() {
		if ( ! self::is_archive_view() ) {
			return;
		}

		$base   = self::base_url();
		$params = array();
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
			$k = sanitize_key( $k );
			if ( 'paged' === $k ) {
				continue;
			}
			$params[ $k ] = is_array( $v ) ? map_deep( wp_unslash( $v ), 'sanitize_text_field' ) : sanitize_text_field( wp_unslash( $v ) );
		}

		$chips = array();

		if ( isset( $params['cbf'] ) && is_array( $params['cbf'] ) ) {
			foreach ( $params['cbf'] as $tax => $slugs ) {
				foreach ( (array) $slugs as $slug ) {
					$term = get_term_by( 'slug', $slug, $tax );
					if ( ! $term ) {
						continue;
					}
					$p = $params;
					$p['cbf'][ $tax ] = array_values( array_diff( (array) $params['cbf'][ $tax ], array( $slug ) ) );
					if ( empty( $p['cbf'][ $tax ] ) ) {
						unset( $p['cbf'][ $tax ] );
					}
					if ( empty( $p['cbf'] ) ) {
						unset( $p['cbf'] );
					}
					$chips[] = array( $term->name, add_query_arg( $p, $base ) );
				}
			}
		}
		if ( ! empty( $params['min_price'] ) || ! empty( $params['max_price'] ) ) {
			$p = $params;
			unset( $p['min_price'], $p['max_price'] );
			$txt = 'قیمت: ' . ( ! empty( $params['min_price'] ) ? 'از ' . number_format_i18n( (int) $params['min_price'] ) . ' ' : '' ) . ( ! empty( $params['max_price'] ) ? 'تا ' . number_format_i18n( (int) $params['max_price'] ) : '' );
			$chips[] = array( trim( $txt ), add_query_arg( $p, $base ) );
		}
		foreach ( array( 'cb_instock' => 'فقط موجود', 'cb_onsale' => 'فقط تخفیف‌دار' ) as $k => $label ) {
			if ( ! empty( $params[ $k ] ) ) {
				$p = $params;
				unset( $p[ $k ] );
				$chips[] = array( $label, add_query_arg( $p, $base ) );
			}
		}

		if ( ! $chips ) {
			return;
		}

		$clear = array();
		foreach ( array( 's', 'post_type', 'orderby' ) as $keep ) {
			if ( isset( $params[ $keep ] ) ) {
				$clear[ $keep ] = $params[ $keep ];
			}
		}

		echo '<div class="cbt-chips" aria-label="فیلترهای فعال">';
		foreach ( $chips as $c ) {
			echo '<a class="cbt-chip" href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . ' <span aria-hidden="true">×</span></a>';
		}
		echo '<a class="cbt-chip cbt-chip--clear" href="' . esc_url( add_query_arg( $clear, $base ) ) . '">پاک کردن همه</a></div>';
	}
}
