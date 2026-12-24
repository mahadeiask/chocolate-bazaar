<?php
/**
 * قالب مشترک همه‌ی صفحه‌های محصولات ووکامرس (فروشگاه، دسته‌ها، جستجوی محصول، تک محصول)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

if ( is_singular( 'product' ) ) {
	echo '<div class="cbt-container cbt-single-wrap">';
	woocommerce_breadcrumb();
	woocommerce_content();
	echo '</div>';
} else {
	$cbt_filters = has_action( 'cb_shop_filters' );
	?>
	<section class="cbt-pagehead">
		<div class="cbt-container">
			<?php woocommerce_breadcrumb(); ?>
			<h1 class="cbt-pagehead__title"><?php woocommerce_page_title(); ?></h1>
		</div>
	</section>

	<div class="cbt-container cbt-section">
		<?php if ( $cbt_filters ) : ?>
			<button type="button" class="cbt-filter-toggle" data-cb-open="filters" aria-controls="cbt-filters"><?php echo cbt_icon( 'filter' ); // phpcs:ignore ?> فیلتر محصولات</button>
		<?php endif; ?>
		<div class="cbt-shop<?php echo $cbt_filters ? ' has-filters' : ''; ?>">
			<?php if ( $cbt_filters ) : ?>
				<aside class="cbt-shop__aside" id="cbt-filters" aria-label="فیلتر محصولات">
					<?php do_action( 'cb_shop_filters' ); ?>
				</aside>
			<?php endif; ?>
			<div class="cbt-shop__main">
				<?php woocommerce_content(); ?>
			</div>
		</div>
	</div>
	<?php
}

get_footer();
