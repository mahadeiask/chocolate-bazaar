<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();

	$cbt_wc = cbt_has_woo() && ( is_cart() || is_checkout() || is_account_page() );

	// برگه‌ی معمولی که با المنتور ساخته شده: خود المنتور کنترل ظاهر را دارد
	if ( ! $cbt_wc && cbt_is_elementor_page() ) {
		the_content();
		continue;
	}

	$cbt_step = 0;
	if ( cbt_has_woo() ) {
		if ( is_cart() ) {
			$cbt_step = 1;
		} elseif ( is_checkout() ) {
			$cbt_step = is_wc_endpoint_url( 'order-received' ) ? 3 : 2;
		}
	}
	$cbt_labels = array( 1 => 'سبد خرید', 2 => 'تسویه حساب', 3 => 'تکمیل سفارش' );
	?>
	<section class="cbt-pagehead"><div class="cbt-container"><h1 class="cbt-pagehead__title"><?php the_title(); ?></h1></div></section>
	<div class="cbt-container cbt-section">
		<?php if ( $cbt_step ) : ?>
			<div class="cbt-wcpage cbt-wcbox">
				<ol class="cbt-steps" aria-label="مراحل خرید">
					<?php foreach ( $cbt_labels as $n => $label ) : ?>
						<li class="<?php echo esc_attr( $n < $cbt_step ? 'is-done' : ( $n === $cbt_step ? 'is-active' : '' ) ); ?>"><span><?php echo (int) $n; ?></span><em><?php echo esc_html( $label ); ?></em></li>
					<?php endforeach; ?>
				</ol>
				<?php the_content(); ?>
			</div>
		<?php else : ?>
			<div class="<?php echo $cbt_wc ? 'cbt-wcpage' : 'cbt-card cbt-prose'; ?>">
				<?php the_content(); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
