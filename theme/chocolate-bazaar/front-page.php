<?php
/**
 * صفحه اصلی: همه‌ی بخش‌ها از «پیشخوان > چاکلت بازار > صفحه اصلی» قابل مدیریت است.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

// اگر مدیر خواسته محتوای خود برگه (المنتور / HTML) نمایش داده شود
if ( '1' === (string) cbt_opt( 'home', 'use_page_content', '0' ) ) {
	ob_start();
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	$cbt_out = ob_get_clean();
	echo $cbt_out; // phpcs:ignore WordPress.Security.EscapeOutput -- محتوای برگه

	if ( current_user_can( 'manage_options' ) && '' === trim( wp_strip_all_tags( $cbt_out ) ) && false === strpos( $cbt_out, '<img' ) && false === strpos( $cbt_out, '<svg' ) ) {
		echo '<div class="cbt-container cbt-section"><div class="cbt-alert cbt-alert--err">این پیام فقط برای مدیر نمایش داده می‌شود: گزینه‌ی «استفاده از محتوای خود برگه‌ی صفحه اصلی» روشن است، اما محتوای این برگه خالی است. برای نمایش بخش‌های آماده، آن گزینه را در «چاکلت بازار > صفحه اصلی» خاموش کنید.</div></div>';
	}
	get_footer();
	return;
}

/** بخش محصولات (اسلایدر ۴تایی با فلش) با شورت‌کد ووکامرس؛ اگر محصولی نباشد نمایش داده نمی‌شود */
function cbt_home_products( $kicker, $title, $sub, $shortcode, $link ) {
	if ( ! cbt_has_woo() ) {
		return;
	}
	$html = do_shortcode( $shortcode );
	if ( false === strpos( $html, '<li' ) ) {
		return;
	}
	echo '<section class="cbt-section"><div class="cbt-container">';
	cbt_home_head( $kicker, $title, $sub, $link, 'همه محصولات', true );
	echo '<div class="cbt-slider" data-cbt-slider>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- خروجی ووکامرس
	echo '</div></section>';
}

function cbt_home_head( $kicker, $title, $sub, $link = '', $more = '', $arrows = false ) {
	echo '<div class="cbt-sechead"><div>';
	if ( '' !== $kicker ) {
		echo '<span class="cbt-sechead__kicker">' . esc_html( $kicker ) . '</span>';
	}
	echo '<h2>' . esc_html( $title ) . '</h2>';
	if ( '' !== $sub ) {
		echo '<p>' . esc_html( $sub ) . '</p>';
	}
	echo '</div><div class="cbt-sechead__tools">';
	if ( $arrows ) {
		echo '<button type="button" class="cbt-arrow cbt-arrow--prev" data-cbt-arrow="prev" aria-label="قبلی">' . cbt_icon( 'arrow' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<button type="button" class="cbt-arrow cbt-arrow--next" data-cbt-arrow="next" aria-label="بعدی">' . cbt_icon( 'arrow' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( '' !== $link ) {
		echo '<a class="cbt-more" href="' . esc_url( $link ) . '">' . esc_html( $more ) . ' ' . cbt_icon( 'arrow' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div></div>';
}

$shop = cbt_shop_url();

/* ---------- هیرو: اسلایدر (از پیشخوان) یا اگر اسلایدی نیست، هیروی متنی ---------- */
$cbt_slides = cbt_hero_slides();
if ( $cbt_slides ) {
	cbt_hero_slider( $cbt_slides );
}
if ( ! $cbt_slides && '1' === (string) cbt_opt( 'home', 'hero_on', '1' ) ) :
	$b1u = (string) cbt_opt( 'home', 'hero_btn1_url', '' );
	$b1u = '' !== $b1u ? $b1u : $shop;
	$b2u = (string) cbt_opt( 'home', 'hero_btn2_url', '' );
	$img = (string) cbt_opt( 'home', 'hero_image', '' );
	$kic = (string) cbt_opt( 'home', 'hero_kicker', '' );
	$g1  = cbt_strip_area( 'popularity', 0 );
	?>
	<section class="cbt-hero<?php echo '' !== $g1 ? ' has-glass' : ''; ?>">
		<?php echo $g1; // phpcs:ignore WordPress.Security.EscapeOutput -- خروجی escape‌شده‌ی تابع ?>
		<div class="cbt-container cbt-hero__grid">
			<div class="cbt-hero__text">
				<?php if ( '' !== $kic ) : ?>
					<span class="cbt-kicker"><?php echo esc_html( $kic ); ?></span>
				<?php endif; ?>
				<h1><?php echo cbt_rich_title( cbt_opt( 'home', 'hero_title', '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper ?></h1>
				<p><?php echo esc_html( cbt_opt( 'home', 'hero_sub', '' ) ); ?></p>
				<div class="cbt-hero__cta">
					<?php if ( '' !== (string) cbt_opt( 'home', 'hero_btn1_text', '' ) ) : ?>
						<a class="cbt-btn cbt-btn--gold cb-showcase-link" href="<?php echo esc_url( $b1u ); ?>"><?php echo esc_html( cbt_opt( 'home', 'hero_btn1_text', '' ) ); ?></a>
					<?php endif; ?>
					<?php if ( '' !== (string) cbt_opt( 'home', 'hero_btn2_text', '' ) && '' !== $b2u ) : ?>
						<a class="cbt-btn cbt-btn--light" href="<?php echo esc_url( $b2u ); ?>"><?php echo esc_html( cbt_opt( 'home', 'hero_btn2_text', '' ) ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<div class="cbt-hero__media">
				<?php if ( '' !== $img ) : ?>
					<img src="<?php echo esc_url( $img ); ?>" alt="" loading="eager" decoding="async">
				<?php else : ?>
					<?php cbt_art(); ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/* ---------- مزیت‌ها ---------- */
if ( '1' === (string) cbt_opt( 'home', 'trust_on', '1' ) ) :
	$icons = array( 'truck', 'gift', 'shield', 'support' );
	?>
	<section class="cbt-trust">
		<div class="cbt-container cbt-trust__grid">
			<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
				<?php if ( '' !== (string) cbt_opt( 'home', 'trust' . $i . '_title', '' ) ) : ?>
					<div class="cbt-trust__item">
						<?php $cbt_ti = (string) cbt_opt( 'home', 'trust' . $i . '_icon', '' ); ?>
						<span class="cbt-trust__icon<?php echo '' !== $cbt_ti ? ' has-img' : ''; ?>">
							<?php if ( '' !== $cbt_ti ) : ?>
								<img src="<?php echo esc_url( $cbt_ti ); ?>" alt="" loading="lazy" decoding="async">
							<?php else : ?>
								<?php echo cbt_icon( $icons[ $i - 1 ] ); // phpcs:ignore ?>
							<?php endif; ?>
						</span>
						<div>
							<strong><?php echo esc_html( cbt_opt( 'home', 'trust' . $i . '_title', '' ) ); ?></strong>
							<small><?php echo esc_html( cbt_opt( 'home', 'trust' . $i . '_text', '' ) ); ?></small>
						</div>
					</div>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
	</section>
<?php endif; ?>

<?php
/* ---------- دسته‌بندی‌ها (نام نمایشی و ترتیب از تنظیمات) ---------- */
if ( cbt_has_woo() && '1' === (string) cbt_opt( 'home', 'cats_on', '1' ) ) :
	$cats = array();
	foreach ( (array) cbt_opt( 'home', 'cats_map', array() ) as $tid => $row ) {
		if ( ! is_array( $row ) || empty( $row['on'] ) ) {
			continue;
		}
		$t = get_term( (int) $tid, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$cats[] = array(
				'order' => isset( $row['order'] ) ? (int) $row['order'] : 10,
				'term'  => $t,
				'label' => '' !== trim( (string) ( isset( $row['label'] ) ? $row['label'] : '' ) ) ? $row['label'] : $t->name,
			);
		}
	}
	if ( $cats ) {
		usort( $cats, function ( $x, $y ) {
			return $x['order'] <=> $y['order'];
		} );
	} else {
		$ids = array_filter( array_map( 'intval', (array) cbt_opt( 'home', 'cats_ids', array() ) ) );
		if ( $ids ) {
			$found = get_terms( array( 'taxonomy' => 'product_cat', 'include' => $ids, 'orderby' => 'include', 'hide_empty' => false ) );
			$found = is_wp_error( $found ) ? array() : $found;
		} else {
			$found = cbt_top_categories( 8 );
		}
		foreach ( $found as $t ) {
			$cats[] = array( 'order' => 0, 'term' => $t, 'label' => $t->name );
		}
	}
	if ( $cats ) :
		?>
		<section class="cbt-section" id="cbt-categories">
			<div class="cbt-container">
				<?php cbt_home_head( (string) cbt_opt( 'home', 'cats_kicker', '' ), (string) cbt_opt( 'home', 'cats_title', '' ), (string) cbt_opt( 'home', 'cats_sub', '' ), $shop, 'مشاهده همه' ); ?>
				<div class="cbt-cats">
					<?php
					foreach ( $cats as $c ) :
						$link = get_term_link( $c['term'] );
						if ( is_wp_error( $link ) ) {
							continue;
						}
						$thumb = (int) get_term_meta( $c['term']->term_id, 'thumbnail_id', true );
						?>
						<a class="cbt-cat" href="<?php echo esc_url( $link ); ?>">
							<span class="cbt-cat__img">
								<?php
								if ( $thumb ) {
									echo wp_get_attachment_image( $thumb, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
								} else {
									echo cbt_icon( 'gift' ); // phpcs:ignore WordPress.Security.EscapeOutput
								}
								?>
							</span>
							<span class="cbt-cat__name"><?php echo esc_html( $c['label'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php
/* ---------- بنر میانی ---------- */
if ( '1' === (string) cbt_opt( 'home', 'banner_on', '1' ) ) :
	$bi = (string) cbt_opt( 'home', 'banner_image', '' );
	$bu = (string) cbt_opt( 'home', 'banner_btn_url', '' );
	$bu = '' !== $bu ? $bu : $shop;
	$g2 = cbt_strip_area( 'date', 5 );
	?>
	<section class="cbt-section">
		<div class="cbt-container">
			<div class="cbt-banner<?php echo '' !== $g2 ? ' has-glass' : ''; ?>"<?php echo '' !== $bi ? ' style="background-image:url(' . esc_url( $bi ) . ')"' : ''; ?>>
				<?php echo $g2; // phpcs:ignore WordPress.Security.EscapeOutput -- خروجی escape‌شده‌ی تابع ?>
				<div class="cbt-banner__body">
					<?php if ( '' !== (string) cbt_opt( 'home', 'banner_kicker', '' ) ) : ?>
						<span class="cbt-banner__kicker"><?php echo esc_html( cbt_opt( 'home', 'banner_kicker', '' ) ); ?></span>
					<?php endif; ?>
					<h2><?php echo cbt_rich_title( cbt_opt( 'home', 'banner_title', '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper ?></h2>
					<p><?php echo esc_html( cbt_opt( 'home', 'banner_text', '' ) ); ?></p>
					<?php if ( '' !== (string) cbt_opt( 'home', 'banner_btn_text', '' ) ) : ?>
						<a class="cbt-btn cbt-btn--gold cb-showcase-link" href="<?php echo esc_url( $bu ); ?>"><?php echo esc_html( cbt_opt( 'home', 'banner_btn_text', '' ) ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( '1' === (string) cbt_opt( 'home', 'scene_on', '1' ) ) : ?>
					<div class="cbt-banner__art cbt-banner__art--scene"><?php cbt_scene(); ?></div>
				<?php elseif ( '' === $bi ) : ?>
					<div class="cbt-banner__art" aria-hidden="true"><?php echo cbt_scene_svg( 'bar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/* ---------- پرفروش‌ترین‌ها / جدیدترین‌ها / تخفیف‌ها ---------- */
if ( '1' === (string) cbt_opt( 'home', 'best_on', '1' ) ) {
	cbt_home_products( (string) cbt_opt( 'home', 'best_kicker', '' ), (string) cbt_opt( 'home', 'best_title', '' ), (string) cbt_opt( 'home', 'best_sub', '' ), '[products limit="' . max( 8, (int) cbt_opt( 'home', 'best_count', 8 ) ) . '" columns="4" orderby="popularity" order="DESC"]', add_query_arg( 'orderby', 'popularity', $shop ) );
}
if ( '1' === (string) cbt_opt( 'home', 'new_on', '1' ) ) {
	cbt_home_products( (string) cbt_opt( 'home', 'new_kicker', '' ), (string) cbt_opt( 'home', 'new_title', '' ), (string) cbt_opt( 'home', 'new_sub', '' ), '[products limit="' . max( 8, (int) cbt_opt( 'home', 'new_count', 8 ) ) . '" columns="4" orderby="date" order="DESC"]', add_query_arg( 'orderby', 'date', $shop ) );
}
if ( '1' === (string) cbt_opt( 'home', 'sale_on', '0' ) ) {
	cbt_home_products( (string) cbt_opt( 'home', 'sale_kicker', '' ), (string) cbt_opt( 'home', 'sale_title', '' ), (string) cbt_opt( 'home', 'sale_sub', '' ), '[products limit="' . max( 8, (int) cbt_opt( 'home', 'sale_count', 8 ) ) . '" columns="4" on_sale="true"]', add_query_arg( 'cb_onsale', '1', $shop ) );
}

/* ---------- کادر پایانی ---------- */
if ( '1' === (string) cbt_opt( 'home', 'cta_on', '1' ) ) :
	$cu = (string) cbt_opt( 'home', 'cta_btn_url', '' );
	$cu = '' !== $cu ? $cu : $shop;
	?>
	<section class="cbt-section">
		<div class="cbt-container">
			<div class="cbt-cta">
				<span class="cbt-cta__icon"><?php echo cbt_icon( 'heart' ); // phpcs:ignore ?></span>
				<div class="cbt-cta__text">
					<h2><?php echo esc_html( cbt_opt( 'home', 'cta_title', '' ) ); ?></h2>
					<p><?php echo esc_html( cbt_opt( 'home', 'cta_text', '' ) ); ?></p>
				</div>
				<?php if ( '' !== (string) cbt_opt( 'home', 'cta_btn_text', '' ) ) : ?>
					<a class="cbt-btn cbt-btn--gold" href="<?php echo esc_url( $cu ); ?>"><?php echo esc_html( cbt_opt( 'home', 'cta_btn_text', '' ) ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
/* ---------- درباره‌ی ما (اختیاری) ---------- */
if ( '1' === (string) cbt_opt( 'home', 'about_on', '0' ) ) :
	$ai = (string) cbt_opt( 'home', 'about_image', '' );
	?>
	<section class="cbt-section">
		<div class="cbt-container">
			<div class="cbt-about<?php echo '' === $ai ? ' cbt-about--noimg' : ''; ?>">
				<div class="cbt-about__text">
					<span class="cbt-kicker cbt-kicker--dark">درباره‌ی ما</span>
					<h2><?php echo esc_html( cbt_opt( 'home', 'about_title', '' ) ); ?></h2>
					<p><?php echo esc_html( cbt_opt( 'home', 'about_text', '' ) ); ?></p>
				</div>
				<?php if ( '' !== $ai ) : ?>
					<div class="cbt-about__img"><img src="<?php echo esc_url( $ai ); ?>" alt="" loading="lazy" decoding="async"></div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php get_footer(); ?>
