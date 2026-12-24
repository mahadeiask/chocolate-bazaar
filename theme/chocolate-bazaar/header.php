<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="cbt-skip" href="#cbt-main">رفتن به محتوا</a>

<?php if ( '1' === (string) cbt_opt( 'general', 'topbar_on', '1' ) && '' !== trim( (string) cbt_opt( 'general', 'topbar_text', '' ) ) ) : ?>
	<div class="cbt-topbar">
		<div class="cbt-container">
			<span><?php echo esc_html( cbt_opt( 'general', 'topbar_text', '' ) ); ?></span>
			<?php $cbt_phone = (string) cbt_opt( 'general', 'phone', '' ); ?>
			<?php if ( '' !== $cbt_phone ) : ?>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $cbt_phone ) ); ?>" dir="ltr"><?php echo cbt_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( $cbt_phone ); ?></a>
			<?php endif; ?>
		</div>
	</div>
<?php endif; ?>

<header class="cbt-header" id="cbt-header">
	<div class="cbt-header__main" id="cbt-header-main">
		<div class="cbt-container cbt-header__row">
			<button type="button" class="cbt-iconbtn cbt-burger" data-cb-open="menu" aria-label="باز کردن منو" aria-controls="cbt-drawer"><?php echo cbt_icon( 'menu' ); // phpcs:ignore ?></button>

			<?php echo cbt_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php get_search_form(); ?>

			<div class="cbt-actions">
				<a class="cbt-act" href="<?php echo esc_url( cbt_account_url() ); ?>" aria-label="<?php echo esc_attr( cbt_account_label() ); ?>">
					<span class="cbt-act__ic"><?php echo cbt_icon( 'user' ); // phpcs:ignore ?></span>
					<span class="cbt-act__label"><?php echo esc_html( cbt_account_label() ); ?></span>
				</a>
				<div class="cbt-cartwrap">
					<a class="cbt-act cbt-cartlink" href="<?php echo esc_url( cbt_cart_url() ); ?>" aria-label="سبد خرید">
						<span class="cbt-act__ic"><?php echo cbt_icon( 'cart' ); // phpcs:ignore ?><?php echo cbt_cart_count_html(); // phpcs:ignore ?></span>
						<span class="cbt-act__label">سبد خرید</span>
					</a>
					<?php if ( cbt_has_woo() && function_exists( 'woocommerce_mini_cart' ) && ! is_cart() && ! is_checkout() ) : ?>
						<div class="cbt-minicart">
							<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<nav class="cbt-nav" aria-label="منوی اصلی">
		<div class="cbt-container">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'cbt-menu',
				'menu_id'        => 'cbt-menu',
				'fallback_cb'    => 'cbt_fallback_menu',
				'depth'          => 2,
			) );
			?>
		</div>
	</nav>
</header>

<div class="cbt-overlay" id="cbt-overlay" hidden></div>

<aside class="cbt-drawer" id="cbt-drawer" aria-label="منوی موبایل">
	<div class="cbt-drawer__head">
		<?php echo cbt_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<button type="button" class="cbt-iconbtn" data-cb-close aria-label="بستن"><?php echo cbt_icon( 'close' ); // phpcs:ignore ?></button>
	</div>
	<?php
	wp_nav_menu( array(
		'theme_location' => 'primary',
		'container'      => false,
		'menu_class'     => 'cbt-menu cbt-menu--drawer',
		'menu_id'        => 'cbt-menu-mobile',
		'fallback_cb'    => 'cbt_fallback_menu',
		'depth'          => 2,
	) );
	?>
</aside>

<main id="cbt-main" class="cbt-main">
