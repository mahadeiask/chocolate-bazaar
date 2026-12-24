<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="cbt-empty">
	<?php cbt_art(); ?>
	<h2>محصولی پیدا نشد</h2>
	<p>با این فیلترها یا عبارت جستجو، محصولی وجود ندارد. فیلترها را تغییر دهید یا چیز دیگری جستجو کنید.</p>
	<div class="cbt-empty__search"><?php get_search_form(); ?></div>
	<div class="cbt-empty__cta">
		<a class="cbt-btn cbt-btn--ghost" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">پاک کردن فیلترها</a>
	</div>
	<?php cbt_suggest_categories(); ?>
</div>
