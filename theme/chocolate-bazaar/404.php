<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<div class="cbt-container cbt-section">
	<div class="cbt-empty cbt-empty--404">
		<?php cbt_art(); ?>
		<div class="cbt-404num">۴۰۴</div>
		<h1>این صفحه پیدا نشد!</h1>
		<p>انگار این تکه از شکلات را کسی خورده است. آدرس را بررسی کنید یا از یکی از راه‌های زیر ادامه دهید.</p>
		<div class="cbt-empty__search"><?php get_search_form(); ?></div>
		<div class="cbt-empty__cta">
			<a class="cbt-btn cbt-btn--gold" href="<?php echo esc_url( home_url( '/' ) ); ?>">بازگشت به صفحه اصلی</a>
			<a class="cbt-btn cbt-btn--ghost" href="<?php echo esc_url( cbt_shop_url() ); ?>">مشاهده محصولات</a>
		</div>
		<?php cbt_suggest_categories(); ?>
	</div>
</div>
<?php get_footer(); ?>
