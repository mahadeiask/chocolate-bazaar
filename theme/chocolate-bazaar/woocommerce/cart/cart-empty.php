<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="cbt-empty">
	<?php cbt_art(); ?>
	<h2>سبد خرید شما خالی است</h2>
	<p>هنوز محصولی به سبد اضافه نکرده‌اید. از بین محصولات ما چیز خوشمزه‌ای انتخاب کنید.</p>
	<div class="cbt-empty__cta">
		<a class="cbt-btn cbt-btn--gold" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">رفتن به فروشگاه</a>
	</div>
	<?php cbt_suggest_categories(); ?>
</div>
