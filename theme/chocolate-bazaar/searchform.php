<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cbt_id = wp_unique_id( 'cbt-s-' );
?>
<form class="cbt-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $cbt_id ); ?>">جستجو</label>
	<input id="<?php echo esc_attr( $cbt_id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="جستجوی شکلات، نوتلا، قهوه، هدیه…" autocomplete="off">
	<?php if ( cbt_has_woo() ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button type="submit" class="cbt-search__btn" aria-label="جستجو"><?php echo cbt_icon( 'search' ); // phpcs:ignore ?></button>
</form>
