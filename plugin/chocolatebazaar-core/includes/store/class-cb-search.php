<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * جستجوی اصولی محصولات
 * - جستجو در عنوان، توضیحات، شناسه (SKU)، دسته‌بندی، برچسب و ویژگی‌ها
 * - مرتب‌سازی بر اساس ارتباط (عنوان مهم‌تر از توضیحات)
 * - «محصولات مشابه» زیر نتایج
 * - پیشنهاد زنده در هدر (AJAX)
 */
class CB_Search {

	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'main_query' ), 20 );
		add_filter( 'posts_search', array( __CLASS__, 'drop_default_search' ), 10, 2 );
		add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'similar' ), 30 );
		add_action( 'woocommerce_no_products_found', array( __CLASS__, 'when_empty' ), 20 );
		add_action( 'wp_ajax_cb_search_suggest', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_cb_search_suggest', array( __CLASS__, 'ajax' ) );
	}

	/* ---------- پردازش عبارت ---------- */

	private static function words( $q ) {
		$q = strtr( (string) $q, array(
			"\u{064A}" => "\u{06CC}",
			"\u{0643}" => "\u{06A9}",
		) );
		$q = CB_Auth_Users::to_latin( $q );
		$q = str_replace( "\u{200C}", ' ', $q );
		$q = preg_replace( '/[^\p{L}\p{N}\s]+/u', ' ', $q );
		$w = preg_split( '/\s+/u', trim( $q ), -1, PREG_SPLIT_NO_EMPTY );
		$w = array_values( array_unique( (array) $w ) );
		$w = array_values( array_filter( $w, function ( $x ) {
			return mb_strlen( $x ) >= 2 || ctype_digit( $x );
		} ) );
		return array_slice( $w, 0, 6 );
	}

	/** شناسه‌ی محصولات مرتبط، به ترتیب ارتباط */
	public static function search_ids( $q, $limit = 300 ) {
		$words = self::words( $q );
		if ( ! $words ) {
			return array();
		}
		$key = 'cb_s_' . md5( implode( '|', $words ) . '|' . (int) $limit );
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}

		$ids = self::run( $words, true, $limit );
		if ( ! $ids && count( $words ) > 1 ) {
			$ids = self::run( $words, false, $limit ); // هیچ محصولی همه‌ی کلمه‌ها را نداشت: هر کدام از کلمه‌ها
		}
		set_transient( $key, $ids, 2 * MINUTE_IN_SECONDS );
		return $ids;
	}

	private static function run( $words, $all, $limit ) {
		global $wpdb;

		// (col LIKE %s OR col LIKE %s) برای شکل فارسی و عربی کلمه
		$like = function ( $col, $w, &$args ) use ( $wpdb ) {
			$vars  = array_unique( array( $w, strtr( $w, array( 'ی' => 'ي', 'ک' => 'ك' ) ) ) );
			$parts = array();
			foreach ( $vars as $v ) {
				$parts[] = $col . ' LIKE %s';
				$args[]  = '%' . $wpdb->esc_like( $v ) . '%';
			}
			return '(' . implode( ' OR ', $parts ) . ')';
		};

		$tax_exists = function ( $w, &$args ) use ( $wpdb, $like ) {
			$a2     = array();
			$cond   = $like( 't.name', $w, $a2 );
			$args[] = $wpdb->esc_like( 'pa_' ) . '%';
			foreach ( $a2 as $x ) {
				$args[] = $x;
			}
			return "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tr.object_id = p.ID AND (tt.taxonomy IN ('product_cat','product_tag') OR tt.taxonomy LIKE %s) AND {$cond})";
		};

		$sku_exists = function ( $w, &$args ) use ( $wpdb, $like ) {
			$a2   = array();
			$cond = $like( 'm.meta_value', $w, $a2 );
			foreach ( $a2 as $x ) {
				$args[] = $x;
			}
			return "EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = '_sku' AND {$cond})";
		};

		$sel  = array();
		$sa   = array();
		$cond = array();
		$wa   = array();

		foreach ( $words as $w ) {
			// امتیاز (عنوان مهم‌تر از شناسه، دسته/برچسب/ویژگی، خلاصه و توضیحات)
			$sel[] = 'CASE WHEN ' . $like( 'p.post_title', $w, $sa ) . ' THEN 10 ELSE 0 END';
			$sel[] = 'CASE WHEN ' . $sku_exists( $w, $sa ) . ' THEN 8 ELSE 0 END';
			$sel[] = 'CASE WHEN ' . $tax_exists( $w, $sa ) . ' THEN 6 ELSE 0 END';
			$sel[] = 'CASE WHEN ' . $like( 'p.post_excerpt', $w, $sa ) . ' THEN 3 ELSE 0 END';
			$sel[] = 'CASE WHEN ' . $like( 'p.post_content', $w, $sa ) . ' THEN 1 ELSE 0 END';

			// شرط: هر کلمه باید در یکی از این‌ها باشد
			$c       = array();
			$c[]     = $like( 'p.post_title', $w, $wa );
			$c[]     = $like( 'p.post_excerpt', $w, $wa );
			$c[]     = $like( 'p.post_content', $w, $wa );
			$c[]     = $sku_exists( $w, $wa );
			$c[]     = $tax_exists( $w, $wa );
			$cond[]  = '(' . implode( ' OR ', $c ) . ')';
		}

		// امتیاز اضافه: کل عبارت در عنوان / شروع عنوان
		$phrase = implode( ' ', $words );
		$sel[]  = 'CASE WHEN p.post_title LIKE %s THEN 15 ELSE 0 END';
		$sa[]   = '%' . $wpdb->esc_like( $phrase ) . '%';
		$sel[]  = 'CASE WHEN p.post_title LIKE %s THEN 10 ELSE 0 END';
		$sa[]   = $wpdb->esc_like( $phrase ) . '%';

		$glue = $all ? ' AND ' : ' OR ';
		$hide = "p.ID NOT IN (SELECT tr2.object_id FROM {$wpdb->term_relationships} tr2 JOIN {$wpdb->term_taxonomy} tt2 ON tt2.term_taxonomy_id = tr2.term_taxonomy_id JOIN {$wpdb->terms} t2 ON t2.term_id = tt2.term_id WHERE tt2.taxonomy = 'product_visibility' AND t2.slug = 'exclude-from-search')";

		$sql = 'SELECT p.ID, (' . implode( ' + ', $sel ) . ") AS score FROM {$wpdb->posts} p WHERE p.post_type = 'product' AND p.post_status = 'publish' AND " . $hide . ' AND (' . implode( $glue, $cond ) . ') ORDER BY score DESC, p.post_title ASC LIMIT %d';

		$args   = array_merge( $sa, $wa );
		$args[] = (int) $limit;

		$rows = $wpdb->get_col( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( 'intval', (array) $rows );
	}

	/* ---------- پرس‌وجوی اصلی ---------- */

	public static function main_query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || 'product' !== $q->get( 'post_type' ) ) {
			return;
		}
		$s = trim( (string) $q->get( 's' ) );
		if ( '' === $s ) {
			return;
		}

		$ids      = self::search_ids( $s, 300 );
		$existing = array_map( 'intval', (array) $q->get( 'post__in' ) );
		if ( $existing ) {
			$ids = array_values( array_intersect( $ids, $existing ) );
		}
		$q->set( 'post__in', $ids ? $ids : array( 0 ) );
		$q->set( 'cb_search_done', 1 );

		$order = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $order || 'relevance' === $order ) {
			$q->set( 'orderby', 'post__in' );
		}
	}

	public static function drop_default_search( $search, $q ) {
		return $q->get( 'cb_search_done' ) ? '' : $search;
	}

	/* ---------- محصولات مشابه ---------- */

	private static function render_products( $ids, $columns = 4 ) {
		if ( ! $ids ) {
			return;
		}
		echo do_shortcode( '[products ids="' . implode( ',', array_map( 'intval', $ids ) ) . '" columns="' . (int) $columns . '" orderby="post__in"]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function similar() {
		if ( ! is_search() || 'product' !== get_query_var( 'post_type' ) ) {
			return;
		}
		global $wp_query;
		$shown = wp_list_pluck( (array) $wp_query->posts, 'ID' );
		if ( ! $shown ) {
			return;
		}

		$slugs = array();
		foreach ( array_slice( $shown, 0, 3 ) as $pid ) {
			$terms = get_the_terms( $pid, 'product_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					if ( (int) $t->term_id !== (int) get_option( 'default_product_cat' ) ) {
						$slugs[ $t->slug ] = true;
					}
				}
			}
		}
		if ( ! $slugs ) {
			return;
		}

		$similar = wc_get_products( array(
			'status'   => 'publish',
			'limit'    => 8,
			'category' => array_keys( $slugs ),
			'exclude'  => $shown,
			'orderby'  => 'popularity',
			'return'   => 'ids',
		) );
		if ( ! $similar ) {
			return;
		}
		echo '<section class="cbt-similar"><div class="cbt-sechead"><div><h2>محصولات مشابه</h2><p>این محصولات هم ممکن است برای شما جالب باشد.</p></div></div>';
		self::render_products( $similar );
		echo '</section>';
	}

	public static function when_empty() {
		if ( ! is_search() ) {
			return;
		}
		$ids = wc_get_products( array( 'status' => 'publish', 'limit' => 4, 'orderby' => 'popularity', 'return' => 'ids' ) );
		if ( $ids ) {
			echo '<section class="cbt-similar"><div class="cbt-sechead"><div><h2>پیشنهاد ما</h2><p>شاید این محصولات را دوست داشته باشید.</p></div></div>';
			self::render_products( $ids );
			echo '</section>';
		}
	}

	/* ---------- پیشنهاد زنده ---------- */

	public static function ajax() {
		$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( mb_strlen( $q ) < 2 ) {
			wp_send_json( array( 'items' => array(), 'total' => 0 ) );
		}

		$ip = CB_Auth_OTP::client_ip();
		$id = $ip ? $ip : 'x';
		if ( count( CB_Auth_OTP::hits( 'suggest', $id, 60 ) ) >= 90 ) {
			wp_send_json( array( 'items' => array(), 'total' => 0 ) );
		}
		CB_Auth_OTP::add_hit( 'suggest', $id, 60 );

		$all   = self::search_ids( $q, 100 );
		$items = array();
		foreach ( array_slice( $all, 0, 6 ) as $pid ) {
			$p = wc_get_product( $pid );
			if ( ! $p ) {
				continue;
			}
			$cats    = get_the_terms( $pid, 'product_cat' );
			$cat     = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
			$items[] = array(
				'title' => $p->get_name(),
				'url'   => get_permalink( $pid ),
				'img'   => (string) get_the_post_thumbnail_url( $pid, 'woocommerce_gallery_thumbnail' ),
				'price' => html_entity_decode( wp_strip_all_tags( $p->get_price_html() ) ),
				'cat'   => $cat,
			);
		}
		wp_send_json( array(
			'items' => $items,
			'total' => count( $all ),
			'more'  => add_query_arg( array( 's' => $q, 'post_type' => 'product' ), home_url( '/' ) ),
		) );
	}
}
