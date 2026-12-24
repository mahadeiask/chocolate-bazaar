<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cbt_phone = (string) cbt_opt( 'general', 'phone', '' );
$cbt_email = (string) cbt_opt( 'general', 'email', '' );
$cbt_addr  = (string) cbt_opt( 'general', 'address', '' );
$cbt_hours = (string) cbt_opt( 'general', 'hours', '' );
$cbt_soc   = array(
	'instagram' => array( 'اینستاگرام', (string) cbt_opt( 'general', 'instagram', '' ) ),
	'telegram'  => array( 'تلگرام', (string) cbt_opt( 'general', 'telegram', '' ) ),
	'whatsapp'  => array( 'واتساپ', (string) cbt_opt( 'general', 'whatsapp', '' ) ),
);
?>
</main>

<footer class="cbt-footer">
	<div class="cbt-container cbt-footer__grid">
		<div class="cbt-footer__col cbt-footer__about">
			<?php echo cbt_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><?php echo esc_html( cbt_opt( 'general', 'footer_about', '' ) ); ?></p>
			<div class="cbt-social">
				<?php foreach ( $cbt_soc as $k => $s ) : ?>
					<?php if ( '' !== $s[1] ) : ?>
						<a href="<?php echo esc_url( $s[1] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s[0] ); ?>"><?php echo cbt_icon( $k ); // phpcs:ignore ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cbt-footer__col">
			<h3>دسترسی سریع</h3>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer1',
				'container'      => false,
				'menu_class'     => 'cbt-flist',
				'depth'          => 1,
				'fallback_cb'    => function () {
					echo '<ul class="cbt-flist"><li><a href="' . esc_url( home_url( '/' ) ) . '">خانه</a></li><li><a href="' . esc_url( cbt_shop_url() ) . '">فروشگاه</a></li><li><a href="' . esc_url( cbt_cart_url() ) . '">سبد خرید</a></li></ul>';
				},
			) );
			?>
		</div>

		<div class="cbt-footer__col">
			<h3>راهنمای مشتریان</h3>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer2',
				'container'      => false,
				'menu_class'     => 'cbt-flist',
				'depth'          => 1,
				'fallback_cb'    => function () {
					echo '<ul class="cbt-flist"><li><a href="' . esc_url( cbt_account_url() ) . '">' . esc_html( cbt_account_label() ) . '</a></li></ul>';
				},
			) );
			?>
		</div>

		<div class="cbt-footer__col">
			<h3>تماس با ما</h3>
			<ul class="cbt-fcontact">
				<?php if ( '' !== $cbt_phone ) : ?><li><?php echo cbt_icon( 'phone' ); // phpcs:ignore ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $cbt_phone ) ); ?>" dir="ltr"><?php echo esc_html( $cbt_phone ); ?></a></li><?php endif; ?>
				<?php if ( '' !== $cbt_email ) : ?><li><?php echo cbt_icon( 'mail' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( $cbt_email ); ?>" dir="ltr"><?php echo esc_html( $cbt_email ); ?></a></li><?php endif; ?>
				<?php if ( '' !== $cbt_addr ) : ?><li><?php echo cbt_icon( 'pin' ); // phpcs:ignore ?><span><?php echo esc_html( $cbt_addr ); ?></span></li><?php endif; ?>
				<?php if ( '' !== $cbt_hours ) : ?><li><?php echo cbt_icon( 'clock' ); // phpcs:ignore ?><span><?php echo esc_html( $cbt_hours ); ?></span></li><?php endif; ?>
			</ul>
			<?php $cbt_enamad = (string) cbt_opt( 'general', 'enamad', '' ); ?>
			<?php if ( '' !== trim( $cbt_enamad ) ) : ?>
				<div class="cbt-enamad"><?php echo $cbt_enamad; // phpcs:ignore WordPress.Security.EscapeOutput -- کد نماد را فقط مدیر وارد می‌کند ?></div>
			<?php endif; ?>
		</div>
	</div>
	<div class="cbt-footer__bar">
		<div class="cbt-container"><span><?php echo esc_html( cbt_opt( 'general', 'copyright', '' ) ); ?></span></div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
