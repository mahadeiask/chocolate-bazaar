<?php
/**
 * Template Name: تماس با ما
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_filter( 'body_class', function( $classes ) {
    $classes[] = 'cbt-contact-page-template';
    return $classes;
});
get_header();

$cbt_items = array(
	array( 'phone', 'تلفن', (string) cbt_opt( 'general', 'phone', '' ), 'tel' ),
	array( 'mail', 'ایمیل', (string) cbt_opt( 'general', 'email', '' ), 'mail' ),
	array( 'pin', 'آدرس', (string) cbt_opt( 'general', 'address', '' ), '' ),
	array( 'clock', 'ساعت کاری', (string) cbt_opt( 'general', 'hours', '' ), '' ),
);
$cbt_soc = array(
	'instagram' => array( 'اینستاگرام', (string) cbt_opt( 'general', 'instagram', '' ) ),
	'telegram'  => array( 'تلگرام', (string) cbt_opt( 'general', 'telegram', '' ) ),
	'whatsapp'  => array( 'واتساپ', (string) cbt_opt( 'general', 'whatsapp', '' ) ),
);
$cbt_map = (string) cbt_opt( 'general', 'map_embed', '' );
?>
<div id="cb-contact-page-template">

<section class="cbt-pagehead">
	<div class="cbt-container">
		<h1 class="cbt-pagehead__title"><?php the_title(); ?></h1>
		<p class="cbt-pagehead__sub"><?php echo esc_html( cbt_opt( 'general', 'contact_intro', '' ) ); ?></p>
	</div>
</section>

<div class="cbt-container cbt-section">
	<div class="cbt-contact">
		<div class="cbt-contact__info">
			<?php foreach ( $cbt_items as $it ) : ?>
				<?php if ( '' !== $it[2] ) : ?>
					<div class="cbt-infocard">
						<span class="cbt-infocard__icon"><?php echo cbt_icon( $it[0] ); // phpcs:ignore ?></span>
						<div>
							<small><?php echo esc_html( $it[1] ); ?></small>
							<?php if ( 'tel' === $it[3] ) : ?>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $it[2] ) ); ?>" dir="ltr"><?php echo esc_html( $it[2] ); ?></a>
							<?php elseif ( 'mail' === $it[3] ) : ?>
								<a href="mailto:<?php echo esc_attr( $it[2] ); ?>" dir="ltr"><?php echo esc_html( $it[2] ); ?></a>
							<?php else : ?>
								<strong><?php echo esc_html( $it[2] ); ?></strong>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
			<div class="cbt-social cbt-social--dark">
				<?php foreach ( $cbt_soc as $k => $s ) : ?>
					<?php if ( '' !== $s[1] ) : ?>
						<a href="<?php echo esc_url( $s[1] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s[0] ); ?>"><?php echo cbt_icon( $k ); // phpcs:ignore ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cbt-card cbt-contact__form">
			<h2>ارسال پیام</h2>
			<?php echo do_shortcode( '[cb_contact_form]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</div>

	<?php if ( '' !== $cbt_map ) : ?>
		<div class="cbt-map"><iframe src="<?php echo esc_url( $cbt_map ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="نقشه"></iframe></div>
	<?php endif; ?>

	<?php
	while ( have_posts() ) {
		the_post();
		if ( '' !== trim( get_the_content() ) ) {
			echo '<div class="cbt-card cbt-prose cbt-contact__extra">';
			the_content();
			echo '</div>';
		}
	}
	?>
</div>
</div>
<?php get_footer(); ?>
