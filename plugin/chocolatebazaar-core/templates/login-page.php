<?php
/**
 * صفحه‌ی ورود تمام‌صفحه (آدرس /login/) - بدون هدر و فوتر سایت
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cb_standalone = true;
$cb_font       = (string) cb_opt( 'general', 'font_url', '' );
?><!doctype html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>" dir="rtl">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex,nofollow">
	<title>ورود به حساب | <?php bloginfo( 'name' ); ?></title>
	<?php if ( '' !== $cb_font ) : ?>
		<style>@font-face{font-family:"CBFont";src:url("<?php echo esc_url( $cb_font ); ?>") format("woff2");font-display:swap}body.cb-login-page{--cb-font:"CBFont","Vazirmatn","IRANSans",Tahoma,sans-serif}</style>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body class="cb-login-page">
	<main class="cb-login-wrap">
		<?php include CB_CORE_PATH . 'templates/auth-form.php'; ?>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
