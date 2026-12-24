<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * صحنه‌ی متحرک هیرو: شکلات وسط + سه آیتم اطراف که با رفتن موس روی شکلات تکان می‌خورند.
 * اگر تصویر جدا در تنظیمات داده نشود، از همین طرح‌های داخلی استفاده می‌شود.
 */
function cbt_scene_svg( $which ) {
	static $s = array(
		'lolly' => '<svg viewBox="0 0 64 64" focusable="false"><line x1="41" y1="41" x2="57" y2="58" stroke="#f6b8cc" stroke-width="6" stroke-linecap="round"/><line x1="41" y1="41" x2="57" y2="58" stroke="#fff" stroke-opacity=".5" stroke-width="2" stroke-linecap="round"/><path d="M28 27L28 8A19 19 0 0 1 44.45 17.5Z" fill="#ef4444"/><path d="M28 27L44.45 17.5A19 19 0 0 1 44.45 36.5Z" fill="#f97316"/><path d="M28 27L44.45 36.5A19 19 0 0 1 28 46Z" fill="#facc15"/><path d="M28 27L28 46A19 19 0 0 1 11.55 36.5Z" fill="#22c55e"/><path d="M28 27L11.55 36.5A19 19 0 0 1 11.55 17.5Z" fill="#3b82f6"/><path d="M28 27L11.55 17.5A19 19 0 0 1 28 8Z" fill="#a855f7"/><circle cx="28" cy="27" r="19" fill="none" stroke="#fff" stroke-opacity=".6" stroke-width="2"/><ellipse cx="21" cy="19" rx="6" ry="3.5" fill="#fff" fill-opacity=".45" transform="rotate(-35 21 19)"/></svg>',
		'candy' => '<svg viewBox="0 0 64 64" focusable="false"><defs><linearGradient id="cbs-cg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd24d"/><stop offset="1" stop-color="#e8a317"/></linearGradient></defs><g transform="rotate(-35 32 32)"><path d="M17 32 5 21v22z" fill="#e63b5a"/><path d="M47 32 59 21v22z" fill="#e63b5a"/><ellipse cx="32" cy="32" rx="17" ry="12" fill="url(#cbs-cg)"/><path d="M22 22 26 42M30 20 34 44M38 21 42 42" stroke="#e63b5a" stroke-width="3.5" stroke-linecap="round" fill="none"/><ellipse cx="27" cy="26" rx="6" ry="2.4" fill="#fff" fill-opacity=".45"/></g></svg>',
		'cookie' => '<svg viewBox="0 0 64 64" focusable="false"><defs><radialGradient id="cbs-ck" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#f3cfa3"/><stop offset="1" stop-color="#d49a62"/></radialGradient></defs><circle cx="32" cy="32" r="22" fill="url(#cbs-ck)"/><circle cx="32" cy="32" r="22" fill="none" stroke="#c0864f" stroke-opacity=".6" stroke-width="2"/><ellipse cx="24" cy="24" rx="3.4" ry="3" fill="#5a3320"/><ellipse cx="38" cy="22" rx="3.4" ry="3" fill="#5a3320"/><ellipse cx="30" cy="34" rx="3.4" ry="3" fill="#5a3320"/><ellipse cx="42" cy="36" rx="3.4" ry="3" fill="#5a3320"/><ellipse cx="22" cy="40" rx="3.4" ry="3" fill="#5a3320"/><ellipse cx="34" cy="46" rx="3.4" ry="3" fill="#5a3320"/></svg>',
		'bar' => '<svg viewBox="0 0 160 160" focusable="false"><defs><linearGradient id="cbs-bc" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8a5a3c"/><stop offset="1" stop-color="#5a3320"/></linearGradient><linearGradient id="cbs-bw" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f0476f"/><stop offset="1" stop-color="#c41e4d"/></linearGradient></defs><g transform="rotate(35 80 80)"><rect x="40" y="18" width="80" height="124" rx="16" fill="url(#cbs-bc)"/><g fill="#a3704c" fill-opacity=".75"><rect x="49" y="28" width="30" height="26" rx="6"/><rect x="83" y="28" width="30" height="26" rx="6"/><rect x="49" y="58" width="30" height="26" rx="6"/><rect x="83" y="58" width="30" height="26" rx="6"/></g><path d="M40 88h80v38a16 16 0 0 1-16 16H56a16 16 0 0 1-16-16z" fill="url(#cbs-bw)"/><rect x="40" y="82" width="80" height="12" fill="#b9a3d9"/><rect x="40" y="82" width="80" height="4" fill="#fff" fill-opacity=".35"/></g></svg>',
	);
	return isset( $s[ $which ] ) ? $s[ $which ] : '';
}

function cbt_scene() {
	$main = (string) cbt_opt( 'home', 'scene_main', '' );
	$fall = array( 1 => 'lolly', 2 => 'candy', 3 => 'cookie' );
	$ms   = max( 30, min( 100, (int) cbt_opt( 'home', 'scene_main_size', 64 ) ) );
	$is   = max( 10, min( 45, (int) cbt_opt( 'home', 'scene_item_size', 24 ) ) );

	// سه محصول اول همیشه هست (در صورت نبودن تصویر، طرح پیش‌فرض)؛ محصول‌های ۴ تا ۸ فقط اگر تصویر داشته باشند
	$items = array();
	for ( $i = 1; $i <= 8; $i++ ) {
		$url = (string) cbt_opt( 'home', 'scene_item' . $i, '' );
		if ( '' !== $url ) {
			$items[] = '<img src="' . esc_url( $url ) . '" alt="" decoding="async">';
		} elseif ( $i <= 3 ) {
			$items[] = cbt_scene_svg( $fall[ $i ] );
		}
	}
	$n = count( $items );

	// جای هر محصول دور کره: (زاویه، شعاع) بر حسب درصد صحنه؛ برای ۳ محصول همان چیدمان قبلی
	$pos = array();
	if ( 3 === $n ) {
		$pos = array( array( -156, 40 ), array( -46, 45 ), array( 47, 43 ) );
	} else {
		for ( $k = 0; $k < $n; $k++ ) {
			$pos[] = array( -90 + $k * 360 / $n, 43 );
		}
	}

	echo '<div class="cbt-scene" data-cbt-scene style="--cbt-main:' . (int) $ms . '%;--cbt-item:' . (int) $is . '%">';
	echo '<div class="cbt-scene__hit" tabindex="0" role="button" aria-label="محصولات دور کره بچرخند"></div>';
	echo '<span class="cbt-scene__circle" aria-hidden="true"></span>';
	echo '<div class="cbt-scene__main" aria-hidden="true">';
	if ( '' !== $main ) {
		echo '<img src="' . esc_url( $main ) . '" alt="" decoding="async">';
	} else {
		echo cbt_scene_svg( 'bar' ); // phpcs:ignore WordPress.Security.EscapeOutput -- مقدار ثابت
	}
	echo '</div>';

	echo '<div class="cbt-scene__ring" aria-hidden="true">';
	foreach ( $items as $k => $html ) {
		$ang = (float) $pos[ $k ][0];
		$rad = (float) $pos[ $k ][1];
		$x   = 50 + $rad * cos( deg2rad( $ang ) );
		$y   = 50 + $rad * sin( deg2rad( $ang ) );
		$r   = ( ( $k % 3 ) - 1 ) * 10 - 4;
		$d   = ( 0 === $k % 2 ) ? -1 : 1;
		$dx  = cos( deg2rad( $ang ) ) >= 0 ? 1 : -1;
		$dur = 3.6 + ( $k % 4 ) * 0.5;
		$del = -1.1 * $k;
		echo '<span class="cbt-orb" style="left:' . round( $x, 2 ) . '%;top:' . round( $y, 2 ) . '%;--phi:' . round( $ang, 1 ) . 'deg">';
		echo '<span class="cbt-streak"></span>';
		echo '<span class="cbt-orbit-item" style="--r:' . (int) $r . 'deg;--d:' . (int) $d . ';--dx:' . (int) $dx . ';--dur:' . round( $dur, 1 ) . 's;--delay:' . round( $del, 1 ) . 's">' . $html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- تصویر escape شده یا svg ثابت
		echo '</span>';
	}
	echo '</div>';
	echo '</div>';
}
