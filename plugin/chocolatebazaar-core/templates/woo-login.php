<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
CB_Auth::enqueue();
include CB_CORE_PATH . 'templates/auth-form.php';
