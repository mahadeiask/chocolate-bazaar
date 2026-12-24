<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<section class="cbt-pagehead"><div class="cbt-container"><h1 class="cbt-pagehead__title"><?php the_title(); ?></h1></div></section>
	<div class="cbt-container cbt-section">
		<article <?php post_class( 'cbt-card cbt-prose' ); ?>>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="cbt-prose__img"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<?php the_content(); ?>
		</article>
	</div>
	<?php
endwhile;
get_footer();
