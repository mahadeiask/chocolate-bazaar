<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cb_reason  = isset( $_GET['cb_reason'] ) ? sanitize_key( wp_unslash( $_GET['cb_reason'] ) ) : '';
$cb_preview = CB_Auth::is_preview();
$cb_style   = CB_Auth_Settings::get();
?>
<div id="cb-auth" class="cb-auth" dir="rtl">
	<div class="cb-auth__card">

		<?php if ( $cb_preview ) : ?>
			<div class="cb-preview">
				<strong>پیش‌نمایش مدیر</strong>
				<span>فقط شما این نوار را می‌بینید؛ ارسال‌ها غیرفعال است.</span>
				<div class="cb-preview__btns">
					<button type="button" data-ps="login">ورود با رمز</button>
					<button type="button" data-ps="start" data-pm="login">ورود با کد</button>
					<button type="button" data-ps="start" data-pm="register">ثبت‌نام</button>
					<button type="button" data-ps="start" data-pm="reset">فراموشی رمز</button>
					<button type="button" data-ps="otp">کد تأیید</button>
					<button type="button" data-ps="profile">مشخصات</button>
					<button type="button" data-ps="address">آدرس</button>
					<button type="button" data-ps="password">رمز عبور</button>
					<button type="button" data-ps="email">ایمیل</button>
					<button type="button" data-ps="newpass">رمز جدید</button>
				</div>
			</div>
		<?php endif; ?>

		<header class="cb-auth__head">
			<?php if ( ! empty( $cb_standalone ) ) : $cb_brand_logo = (string) cb_opt( 'general', 'logo', '' ); ?>
				<a class="cb-auth__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php if ( '' !== $cb_brand_logo ) : ?>
						<img src="<?php echo esc_url( $cb_brand_logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<?php else : ?>
						<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
					<?php endif; ?>
				</a>
			<?php elseif ( ! empty( $cb_style['logo'] ) ) : ?>
				<img class="cb-auth__logo" src="<?php echo esc_url( $cb_style['logo'] ); ?>" alt="">
			<?php endif; ?>
			<h2 class="cb-auth__title" id="cb-auth-title">ورود به حساب کاربری</h2>
			<p class="cb-auth__sub" id="cb-auth-sub">شماره موبایل یا نام کاربری و رمز عبور خود را وارد کنید.</p>
		</header>

		<ol class="cb-progress" id="cb-progress" hidden>
			<li><span>۱</span><em>مشخصات</em></li>
			<li><span>۲</span><em>آدرس</em></li>
			<li><span>۳</span><em>رمز عبور</em></li>
			<li><span>۴</span><em>ایمیل</em></li>
		</ol>

		<?php
		echo CB_Auth::email_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- متن ثابت
		if ( 'checkout' === $cb_reason ) :
			?>
			<div class="cb-notice">برای ادامه‌ی خرید ابتدا وارد شوید. سبد خرید شما حفظ می‌شود.</div>
		<?php endif; ?>

		<div class="cb-msg" id="cb-msg" role="alert" aria-live="polite" hidden></div>

		<!-- ورود با رمز عبور (پیش‌فرض) -->
		<section class="cb-step" data-step="login">
			<form id="cb-form-login" novalidate>
				<div class="cb-field">
					<label for="cb-ident">شماره موبایل یا نام کاربری</label>
					<input id="cb-ident" name="identifier" type="text" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false">
				</div>
				<div class="cb-field">
					<label for="cb-pwl">رمز عبور</label>
					<div class="cb-inline">
						<input id="cb-pwl" name="password" type="password" dir="ltr" autocomplete="current-password">
						<button type="button" class="cb-btn cb-btn--ghost cb-eye" data-toggle-pw aria-label="نمایش رمز عبور">نمایش</button>
					</div>
				</div>
				<div class="cb-forgot">
					<button type="button" class="cb-link cb-link--inline" id="cb-to-forgot">فراموشی رمز عبور؟</button>
				</div>
				<button type="submit" class="cb-btn cb-btn--primary" id="cb-login-btn">ورود</button>
			</form>

			<div class="cb-divider"><span>یا</span></div>
			<button type="button" class="cb-btn cb-btn--ghost cb-btn--block" id="cb-to-otp">ورود با کد تأیید پیامکی</button>

			<p class="cb-switch">حساب کاربری ندارید؟ <button type="button" class="cb-link cb-link--inline" id="cb-to-register">ثبت‌نام کنید</button></p>
		</section>

		<!-- شماره موبایل (ورود با کد / ثبت‌نام / فراموشی رمز) -->
		<section class="cb-step" data-step="start" hidden>
			<form id="cb-form-phone" novalidate>
				<div class="cb-field">
					<label for="cb-phone">شماره موبایل</label>
					<input id="cb-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr" placeholder="09123456789" maxlength="14">
				</div>
				<button type="submit" class="cb-btn cb-btn--primary" id="cb-send">دریافت کد تأیید</button>
			</form>
			<button type="button" class="cb-link" id="cb-start-back">بازگشت به ورود با رمز عبور</button>
		</section>

		<!-- کد تأیید -->
		<section class="cb-step" data-step="otp" hidden>
			<p class="cb-info">کد تأیید به <strong id="cb-masked" dir="ltr"></strong> پیامک شد.</p>
			<form id="cb-form-otp" novalidate>
				<div class="cb-otp" id="cb-otp-boxes" dir="ltr" role="group" aria-label="کد تأیید"></div>
				<p class="cb-timer">اعتبار کد: <b id="cb-expiry" dir="ltr">2:00</b></p>
				<button type="submit" class="cb-btn cb-btn--primary" id="cb-verify">تأیید و ادامه</button>
			</form>
			<div class="cb-row">
				<button type="button" class="cb-link" id="cb-resend" disabled>ارسال مجدد کد</button>
				<button type="button" class="cb-link" id="cb-change-phone">ویرایش شماره</button>
			</div>
		</section>

		<!-- مشخصات -->
		<section class="cb-step" data-step="profile" hidden>
			<form id="cb-form-profile" novalidate>
				<div class="cb-field">
					<label for="cb-first">نام</label>
					<input id="cb-first" name="first_name" type="text" autocomplete="given-name">
				</div>
				<div class="cb-field">
					<label for="cb-last">نام خانوادگی</label>
					<input id="cb-last" name="last_name" type="text" autocomplete="family-name">
				</div>
				<div class="cb-field">
					<label for="cb-username">نام کاربری</label>
					<input id="cb-username" name="username" type="text" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="مثلاً ali_rezaei">
					<small class="cb-hint">انگلیسی، ۳ تا ۳۰ کاراکتر (حروف، عدد، نقطه، خط تیره، زیرخط)</small>
				</div>
				<button type="submit" class="cb-btn cb-btn--primary">ادامه</button>
			</form>
		</section>

		<!-- آدرس -->
		<section class="cb-step" data-step="address" hidden>
			<form id="cb-form-address" novalidate>
				<div class="cb-field">
					<label for="cb-province">استان</label>
					<div class="cb-combo" id="cb-combo-province">
						<input id="cb-province" class="cb-combo__input" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cb-province-list" autocomplete="off" placeholder="جستجو و انتخاب استان">
						<input type="hidden" name="province" value="">
						<ul class="cb-combo__list" id="cb-province-list" role="listbox" hidden></ul>
					</div>
				</div>

				<div class="cb-field">
					<label for="cb-city">شهر</label>
					<div class="cb-combo" id="cb-combo-city">
						<input id="cb-city" class="cb-combo__input" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="cb-city-list" autocomplete="off" placeholder="ابتدا استان را انتخاب کنید" disabled>
						<input type="hidden" name="city" value="">
						<ul class="cb-combo__list" id="cb-city-list" role="listbox" hidden></ul>
					</div>
				</div>

				<div class="cb-field">
					<label for="cb-postcode">کد پستی</label>
					<div class="cb-inline">
						<input id="cb-postcode" name="postcode" type="text" inputmode="numeric" dir="ltr" maxlength="10" autocomplete="postal-code" placeholder="۱۰ رقم">
						<button type="button" class="cb-btn cb-btn--ghost" id="cb-lookup" hidden>استعلام آدرس</button>
					</div>
				</div>

				<div class="cb-field">
					<label for="cb-address">آدرس</label>
					<textarea id="cb-address" name="address" rows="3" autocomplete="street-address" placeholder="خیابان، کوچه و ..."></textarea>
				</div>

				<div class="cb-grid">
					<div class="cb-field">
						<label for="cb-plak">پلاک</label>
						<input id="cb-plak" name="plak" type="text" inputmode="numeric" maxlength="20">
					</div>
					<div class="cb-field">
						<label for="cb-unit">واحد <span class="cb-opt">(اختیاری)</span></label>
						<input id="cb-unit" name="unit" type="text" inputmode="numeric" maxlength="20">
					</div>
				</div>

				<div class="cb-actions">
					<button type="button" class="cb-btn cb-btn--ghost" id="cb-address-back">بازگشت</button>
					<button type="submit" class="cb-btn cb-btn--primary">مرحله بعد</button>
				</div>
			</form>
		</section>

		<!-- رمز عبور (اختیاری) -->
		<section class="cb-step" data-step="password" hidden>
			<form id="cb-form-password" novalidate>
				<div class="cb-field">
					<label for="cb-pass1">رمز عبور</label>
					<div class="cb-inline">
						<input id="cb-pass1" name="password" type="password" dir="ltr" lang="en" autocomplete="new-password" autocapitalize="none">
						<button type="button" class="cb-btn cb-btn--ghost cb-eye" data-toggle-pw aria-label="نمایش رمز عبور">نمایش</button>
					</div>
					<small class="cb-hint">حداقل ۸ کاراکتر، فقط انگلیسی، شامل حداقل یک حرف و یک عدد</small>
				</div>
				<div class="cb-field">
					<label for="cb-pass2">تکرار رمز عبور</label>
					<input id="cb-pass2" name="password2" type="password" dir="ltr" lang="en" autocomplete="new-password" autocapitalize="none">
				</div>
				<div class="cb-actions">
					<button type="button" class="cb-btn cb-btn--ghost" id="cb-pass-skip">فعلاً نه</button>
					<button type="submit" class="cb-btn cb-btn--primary">ذخیره و ادامه</button>
				</div>
			</form>
		</section>

		<!-- ایمیل (اختیاری، با تأیید) -->
		<section class="cb-step" data-step="email" hidden>
			<form id="cb-form-email" novalidate>
				<div class="cb-field">
					<label for="cb-email">ایمیل</label>
					<input id="cb-email" name="email" type="email" dir="ltr" autocomplete="email" placeholder="name@example.com">
					<small class="cb-hint">لینک تأیید برای شما ارسال می‌شود؛ تا تأیید نکنید، ایمیلی برایتان فرستاده نمی‌شود.</small>
				</div>
				<div class="cb-actions">
					<button type="button" class="cb-btn cb-btn--ghost" id="cb-email-skip">فعلاً نه</button>
					<button type="submit" class="cb-btn cb-btn--primary">ذخیره و پایان</button>
				</div>
			</form>
		</section>

		<!-- رمز جدید (فراموشی رمز) -->
		<section class="cb-step" data-step="newpass" hidden>
			<form id="cb-form-newpass" novalidate>
				<div class="cb-field">
					<label for="cb-np1">رمز عبور جدید</label>
					<div class="cb-inline">
						<input id="cb-np1" name="password" type="password" dir="ltr" lang="en" autocomplete="new-password" autocapitalize="none">
						<button type="button" class="cb-btn cb-btn--ghost cb-eye" data-toggle-pw aria-label="نمایش رمز عبور">نمایش</button>
					</div>
					<small class="cb-hint">حداقل ۸ کاراکتر، فقط انگلیسی، شامل حداقل یک حرف و یک عدد</small>
				</div>
				<div class="cb-field">
					<label for="cb-np2">تکرار رمز عبور جدید</label>
					<input id="cb-np2" name="password2" type="password" dir="ltr" lang="en" autocomplete="new-password" autocapitalize="none">
				</div>
				<button type="submit" class="cb-btn cb-btn--primary">ذخیره رمز و ورود</button>
			</form>
		</section>

	</div>
</div>
