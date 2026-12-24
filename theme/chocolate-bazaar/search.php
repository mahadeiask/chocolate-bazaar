<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="cbt-pagehead">
	<div class="cbt-container">
		<h1 class="cbt-pagehead__title">نتایج جستجو برای «<?php echo esc_html( get_search_query() ); ?>»</h1>
	</div>
</section>
<div class="cbt-container cbt-section">
	<?php if ( have_posts() ) : ?>
		<div class="cbt-posts">
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'cbt-post' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="cbt-post__img" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?></a>
					<?php endif; ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				</article>
			<?php endwhile; ?>
		</div>
		<div class="cbt-pagination"><?php the_posts_pagination( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); ?></div>
	<?php else : ?>
		<div class="cbt-empty">
			<?php cbt_art(); ?>
			<h2>نتیجه‌ای پیدا نشد</h2>
			<p>عبارت دیگری را جستجو کنید یا از دسته‌بندی‌ها دیدن کنید.</p>
			<div class="cbt-empty__search"><?php get_search_form(); ?></div>
			<?php cbt_suggest_categories(); ?>
		</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
