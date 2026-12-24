<?php
/**
 * منوی حساب کاربری (جایگزین myaccount/navigation.php)
 */
defined( 'ABSPATH' ) || exit;
$cb_user = wp_get_current_user();
?>
<aside class="cbt-acc-side">
	<div class="cbt-acc-user">
		<?php echo CB_Account::avatar( $cb_user->ID, 64 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div>
			<strong><?php echo esc_html( $cb_user->display_name ); ?></strong>
			<small dir="ltr">@<?php echo esc_html( $cb_user->user_login ); ?></small>
		</div>
	</div>
	<?php do_action( 'woocommerce_before_account_navigation' ); ?>
	<nav class="woocommerce-MyAccount-navigation" aria-label="منوی حساب کاربری">
		<ul>
			<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
				<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
					<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"><?php echo esc_html( $label ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php do_action( 'woocommerce_after_account_navigation' ); ?>
</aside>
