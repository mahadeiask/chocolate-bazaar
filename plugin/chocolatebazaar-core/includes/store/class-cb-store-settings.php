<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تنظیمات فروشگاه (از پیشخوان): عمومی، صفحه اصلی
 * قالب «چاکلت بازار» این مقادیر را با تابع cb_opt() می‌خواند.
 */
class CB_Store_Settings {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'custom_css' ), 99 );
	}

	/** CSS سفارشی بعد از استایل قالب اعمال می‌شود */
	public static function custom_css() {
		$css = trim( (string) cb_opt( 'general', 'custom_css', '' ) );
		if ( '' !== $css && wp_style_is( 'cbt-main', 'enqueued' ) ) {
			wp_add_inline_style( 'cbt-main', $css );
		}
	}

	/* ---------- تعریف فیلدها ---------- */

	public static function schema() {
		static $s = null;
		if ( null !== $s ) {
			return $s;
		}

		$general = array(
			array( 'key' => 'topbar_on', 'type' => 'checkbox', 'label' => 'نمایش نوار بالای سایت', 'default' => '1' ),
			array( 'key' => 'topbar_text', 'type' => 'text', 'label' => 'متن نوار بالا', 'default' => 'ارسال به سراسر ایران  •  قیمت نهایی هر سفارش در فاکتور تأیید می‌شود' ),
			array( 'key' => 'logo', 'type' => 'image', 'label' => 'لوگو', 'help' => 'خالی بگذارید تا نام سایت به‌صورت نوشته نمایش داده شود.' ),
			array( 'key' => 'font_url', 'type' => 'url', 'label' => 'آدرس فایل فونت (woff2)', 'help' => 'فایل فونت فارسی (مثلاً Vazirmatn) را با مدیریت فایل هاست در wp-content/uploads بگذارید و آدرسش را اینجا بنویسید.' ),
			array( 'key' => 'phone', 'type' => 'text', 'label' => 'تلفن' ),
			array( 'key' => 'email', 'type' => 'text', 'label' => 'ایمیل نمایشی' ),
			array( 'key' => 'address', 'type' => 'textarea', 'label' => 'آدرس' ),
			array( 'key' => 'hours', 'type' => 'text', 'label' => 'ساعت کاری', 'default' => 'شنبه تا پنجشنبه، ۹ تا ۱۸' ),
			array( 'key' => 'instagram', 'type' => 'url', 'label' => 'لینک اینستاگرام' ),
			array( 'key' => 'telegram', 'type' => 'url', 'label' => 'لینک تلگرام' ),
			array( 'key' => 'whatsapp', 'type' => 'url', 'label' => 'لینک واتساپ' ),
			array( 'key' => 'footer_about', 'type' => 'textarea', 'label' => 'متن معرفی در پایین سایت', 'default' => 'چاکلت بازار؛ انتخابی از بهترین شکلات‌ها و هدیه‌های خوشمزه با کیفیت و قیمت مناسب.' ),
			array( 'key' => 'enamad', 'type' => 'html', 'label' => 'کد اینماد / نمادها', 'help' => 'کد نماد را همان‌طور که از سایت اینماد گرفته‌اید اینجا بچسبانید.' ),
			array( 'key' => 'copyright', 'type' => 'text', 'label' => 'متن حقوق (پایین‌ترین خط)', 'default' => '© تمامی حقوق برای چاکلت بازار محفوظ است.' ),
			array( 'key' => 'contact_intro', 'type' => 'textarea', 'label' => 'متن بالای صفحه تماس', 'default' => 'سؤال یا پیشنهادی دارید؟ پیام بگذارید؛ در اسرع وقت پاسخ می‌دهیم.' ),
			array( 'key' => 'contact_to', 'type' => 'text', 'label' => 'ایمیل دریافت پیام‌های تماس', 'help' => 'خالی = ایمیل مدیر سایت. پیام‌ها همیشه در «پیام‌های تماس» ذخیره می‌شوند.' ),
			array( 'key' => 'map_embed', 'type' => 'url', 'label' => 'آدرس نقشه (src بخش iframe)', 'help' => 'اختیاری؛ فقط آدرس داخل src را بگذارید.' ),
			array( 'key' => 'custom_css', 'type' => 'css', 'label' => 'CSS سفارشی', 'help' => 'تغییرات ظاهری خودتان را اینجا بنویسید؛ با به‌روزرسانی قالب پاک نمی‌شود (برخلاف ویرایش مستقیم main.css).' ),
		);

		$trust_defaults = array(
			array( 'ارسال سفارش', 'به سراسر کشور' ),
			array( 'تنوع محصولات', 'برای هر سلیقه' ),
			array( 'خرید مطمئن', 'پرداخت کارت‌به‌کارت پس از تأیید قیمت' ),
			array( 'پشتیبانی', 'همراه شما در خرید' ),
		);

		$title_help = 'برای رفتن به خط بعد از | و برای رنگ طلایی از {{ و }} استفاده کنید. مثال: لحظه‌هات رو|{{شیرین‌تر کن!}}';

		$home = array(
			array( 'key' => 'use_page_content', 'type' => 'checkbox', 'label' => 'استفاده از محتوای خود برگه‌ی صفحه اصلی', 'default' => '0', 'help' => 'فقط اگر صفحه اصلی را با المنتور یا کد HTML خودتان ساخته‌اید فعال کنید؛ آن‌وقت بخش‌های آماده‌ی زیر نمایش داده نمی‌شود.' ),

			array( 'key' => 'hero_on', 'type' => 'checkbox', 'label' => 'نمایش بخش اصلی (هیرو)', 'default' => '1' ),
			array( 'key' => 'hero_kicker', 'type' => 'text', 'label' => 'هیرو - متن کوچک بالای عنوان', 'default' => 'به دنیای شیرین شکلات خوش آمدید' ),
			array( 'key' => 'hero_title', 'type' => 'text', 'label' => 'هیرو - عنوان اصلی', 'default' => 'لحظه‌هات رو|{{شیرین‌تر کن!}}', 'help' => $title_help ),
			array( 'key' => 'hero_sub', 'type' => 'textarea', 'label' => 'هیرو - متن زیر عنوان', 'default' => 'از شکلات‌های محبوب و تنقلات خوشمزه تا نوشیدنی‌های خاص؛ همه را در شکلات‌بازار پیدا کن.' ),
			array( 'key' => 'hero_btn1_text', 'type' => 'text', 'label' => 'هیرو - دکمه اول (متن)', 'default' => 'مشاهده محصولات' ),
			array( 'key' => 'hero_btn1_url', 'type' => 'url', 'label' => 'هیرو - دکمه اول (لینک)', 'help' => 'خالی = صفحه فروشگاه' ),
			array( 'key' => 'hero_btn2_text', 'type' => 'text', 'label' => 'هیرو - دکمه دوم (متن)', 'default' => 'دسته‌بندی محصولات' ),
			array( 'key' => 'hero_btn2_url', 'type' => 'url', 'label' => 'هیرو - دکمه دوم (لینک)', 'default' => '#cbt-categories', 'help' => '#cbt-categories = رفتن به بخش دسته‌بندی‌ها در همین صفحه' ),
			array( 'key' => 'hero_image', 'type' => 'image', 'label' => 'هیرو - تصویر ثابت (اگر صحنه‌ی متحرک خاموش است)' ),
			array( 'key' => 'scene_on', 'type' => 'checkbox', 'label' => 'کره‌ی متحرک محصولات (در بنر پایین صفحه)', 'default' => '1', 'help' => 'با رفتن موس روی شکلات، آیتم‌های اطرافش تکان می‌خورند. در موبایل با لمس شکلات.' ),
			array( 'key' => 'scene_main', 'type' => 'image', 'label' => 'صحنه - تصویر شکلات وسط', 'help' => 'PNG یا WebP با پس‌زمینه‌ی شفاف. خالی = طرح پیش‌فرض.' ),
			array( 'key' => 'scene_item1', 'type' => 'image', 'label' => 'صحنه - آیتم بالا چپ (مثلاً آب‌نبات چوبی)', 'help' => 'تصویر شفاف و جدا از بقیه. خالی = طرح پیش‌فرض.' ),
			array( 'key' => 'scene_item2', 'type' => 'image', 'label' => 'صحنه - آیتم بالا راست (مثلاً آب‌نبات)' ),
			array( 'key' => 'scene_item3', 'type' => 'image', 'label' => 'صحنه - آیتم پایین راست (مثلاً کلوچه)' ),
			array( 'key' => 'scene_item4', 'type' => 'image', 'label' => 'صحنه - محصول اضافی 1', 'help' => 'اختیاری؛ تصویر شفاف. هر تصویری که اینجا بگذارید دور کره اضافه می‌شود (تا ۸ محصول در مجموع).' ),
			array( 'key' => 'scene_item5', 'type' => 'image', 'label' => 'صحنه - محصول اضافی 2', 'help' => 'اختیاری؛ تصویر شفاف. هر تصویری که اینجا بگذارید دور کره اضافه می‌شود (تا ۸ محصول در مجموع).' ),
			array( 'key' => 'scene_item6', 'type' => 'image', 'label' => 'صحنه - محصول اضافی 3', 'help' => 'اختیاری؛ تصویر شفاف. هر تصویری که اینجا بگذارید دور کره اضافه می‌شود (تا ۸ محصول در مجموع).' ),
			array( 'key' => 'scene_item7', 'type' => 'image', 'label' => 'صحنه - محصول اضافی 4', 'help' => 'اختیاری؛ تصویر شفاف. هر تصویری که اینجا بگذارید دور کره اضافه می‌شود (تا ۸ محصول در مجموع).' ),
			array( 'key' => 'scene_item8', 'type' => 'image', 'label' => 'صحنه - محصول اضافی 5', 'help' => 'اختیاری؛ تصویر شفاف. هر تصویری که اینجا بگذارید دور کره اضافه می‌شود (تا ۸ محصول در مجموع).' ),
			array( 'key' => 'scene_main_size', 'type' => 'number', 'label' => 'صحنه - اندازه‌ی شکلات وسط (درصد)', 'default' => '64', 'min' => 30, 'max' => 100, 'help' => 'اگر تصویر وسط کوچک دیده می‌شود، عدد را بیشتر کنید.' ),
			array( 'key' => 'scene_item_size', 'type' => 'number', 'label' => 'صحنه - اندازه‌ی آیتم‌های اطراف (درصد)', 'default' => '24', 'min' => 10, 'max' => 45 ),

			array( 'key' => 'trust_on', 'type' => 'checkbox', 'label' => 'نمایش نوار مزیت‌ها', 'default' => '1' ),
		);
		$slide_fields = array(
			array( 'key' => 'slider_on', 'type' => 'checkbox', 'label' => 'اسلایدر بنر بالای صفحه', 'default' => '1', 'help' => 'اگر هیچ اسلایدی فعال نباشد، به‌جای اسلایدر همان هیروی متنی (فیلدهای «هیرو» پایین‌تر) نمایش داده می‌شود.' ),
			array( 'key' => 'slider_autoplay', 'type' => 'number', 'label' => 'اسلایدر - مدت نمایش هر اسلاید (ثانیه)', 'default' => '6', 'min' => 0, 'max' => 30, 'help' => '۰ = بدون پخش خودکار' ),
		);
		for ( $n = 1; $n <= 6; $n++ ) {
			$slide_fields[] = array( 'key' => 'slide' . $n . '_on', 'type' => 'checkbox', 'label' => 'اسلاید ' . $n . ' - فعال', 'default' => '0' );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_image', 'type' => 'image', 'label' => 'اسلاید ' . $n . ' - تصویر پس‌زمینه', 'help' => 'پیشنهاد: عرض ۱۹۲۰ و ارتفاع حدود ۷۰۰ پیکسل. خالی = پس‌زمینه‌ی شکلاتی.' );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_title', 'type' => 'text', 'label' => 'اسلاید ' . $n . ' - عنوان', 'help' => $title_help );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_text', 'type' => 'textarea', 'label' => 'اسلاید ' . $n . ' - متن' );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_btn_text', 'type' => 'text', 'label' => 'اسلاید ' . $n . ' - متن دکمه', 'help' => 'خالی = بدون دکمه' );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_btn_url', 'type' => 'url', 'label' => 'اسلاید ' . $n . ' - لینک دکمه', 'help' => 'خالی = صفحه فروشگاه' );
			$slide_fields[] = array( 'key' => 'slide' . $n . '_btn_color', 'type' => 'color', 'label' => 'اسلاید ' . $n . ' - رنگ دکمه', 'default' => '#c9a24a', 'help' => 'رنگ نوشته‌ی دکمه خودکار (روشن یا تیره) انتخاب می‌شود.' );
		}
		array_splice( $home, 1, 0, $slide_fields );

		foreach ( $trust_defaults as $i => $t ) {
			$n      = $i + 1;
			$home[] = array( 'key' => 'trust' . $n . '_title', 'type' => 'text', 'label' => 'مزیت ' . $n . ' - عنوان', 'default' => $t[0] );
			$home[] = array( 'key' => 'trust' . $n . '_text', 'type' => 'text', 'label' => 'مزیت ' . $n . ' - توضیح', 'default' => $t[1] );
			$home[] = array( 'key' => 'trust' . $n . '_icon', 'type' => 'image', 'label' => 'مزیت ' . $n . ' - آیکن/لوگوی دلخواه', 'help' => 'اختیاری؛ تصویر مربعی (PNG/SVG/WebP). خالی = آیکن پیش‌فرض.' );
		}

		$home = array_merge( $home, array(
			array( 'key' => 'cats_on', 'type' => 'checkbox', 'label' => 'نمایش دسته‌بندی‌ها', 'default' => '1' ),
			array( 'key' => 'cats_kicker', 'type' => 'text', 'label' => 'دسته‌بندی‌ها - متن کوچک', 'default' => 'دنیای خوشمزه‌ها' ),
			array( 'key' => 'cats_title', 'type' => 'text', 'label' => 'دسته‌بندی‌ها - عنوان', 'default' => 'دسته‌بندی محصولات' ),
			array( 'key' => 'cats_sub', 'type' => 'text', 'label' => 'دسته‌بندی‌ها - توضیح', 'default' => 'محصول مورد علاقه‌ات را راحت‌تر پیدا کن.' ),
			array( 'key' => 'cats_map', 'type' => 'catmap', 'label' => 'دسته‌بندی‌های نمایشی', 'help' => 'تیک بزنید کدام دسته‌ها نمایش داده شوند، «نام نمایشی» (مثلاً شکلات‌ها) و ترتیب را بنویسید. اگر هیچ‌کدام تیک نخورد، همه‌ی دسته‌های اصلی نمایش داده می‌شود. تصویر هر دسته را از محصولات > دسته‌ها بگذارید.' ),

			array( 'key' => 'banner_on', 'type' => 'checkbox', 'label' => 'نمایش بنر میانی', 'default' => '1' ),
			array( 'key' => 'banner_kicker', 'type' => 'text', 'label' => 'بنر - متن کوچک', 'default' => 'انتخابی برای عاشقان شکلات' ),
			array( 'key' => 'banner_title', 'type' => 'text', 'label' => 'بنر - عنوان', 'default' => 'یک دنیای شکلاتی|منتظر توست!', 'help' => $title_help ),
			array( 'key' => 'banner_text', 'type' => 'text', 'label' => 'بنر - متن', 'default' => 'طعم‌های محبوبت را کشف کن و از خریدت لذت ببر.' ),
			array( 'key' => 'banner_btn_text', 'type' => 'text', 'label' => 'بنر - دکمه (متن)', 'default' => 'خرید شکلات‌ها' ),
			array( 'key' => 'banner_btn_url', 'type' => 'url', 'label' => 'بنر - دکمه (لینک)', 'help' => 'خالی = صفحه فروشگاه' ),
			array( 'key' => 'banner_image', 'type' => 'image', 'label' => 'بنر - تصویر پس‌زمینه', 'help' => 'خالی = طرح شکلات پیش‌فرض' ),

			array( 'key' => 'best_on', 'type' => 'checkbox', 'label' => 'نمایش پرفروش‌ترین‌ها', 'default' => '1' ),
			array( 'key' => 'best_kicker', 'type' => 'text', 'label' => 'پرفروش‌ترین‌ها - متن کوچک', 'default' => 'محبوب مشتری‌ها' ),
			array( 'key' => 'best_title', 'type' => 'text', 'label' => 'پرفروش‌ترین‌ها - عنوان', 'default' => 'پرفروش‌ترین محصولات' ),
			array( 'key' => 'best_sub', 'type' => 'text', 'label' => 'پرفروش‌ترین‌ها - توضیح', 'default' => 'محصولاتی که بیشتر از همه دوست داشته شده‌اند.' ),
			array( 'key' => 'best_count', 'type' => 'number', 'label' => 'پرفروش‌ترین‌ها - تعداد', 'default' => '8', 'min' => 8, 'max' => 24, 'help' => 'اسلایدر ۴تا ۴تا نشان می‌دهد؛ برای دیدن بقیه حداقل ۸ بگذارید.' ),

			array( 'key' => 'new_on', 'type' => 'checkbox', 'label' => 'نمایش جدیدترین محصولات', 'default' => '1' ),
			array( 'key' => 'new_kicker', 'type' => 'text', 'label' => 'جدیدترین‌ها - متن کوچک', 'default' => 'تازه‌های شکلات‌بازار' ),
			array( 'key' => 'new_title', 'type' => 'text', 'label' => 'جدیدترین‌ها - عنوان', 'default' => 'جدیدترین محصولات' ),
			array( 'key' => 'new_sub', 'type' => 'text', 'label' => 'جدیدترین‌ها - توضیح', 'default' => 'تازه به فروشگاه اضافه شده‌اند.' ),
			array( 'key' => 'new_count', 'type' => 'number', 'label' => 'جدیدترین‌ها - تعداد', 'default' => '8', 'min' => 8, 'max' => 24 ),

			array( 'key' => 'sale_on', 'type' => 'checkbox', 'label' => 'نمایش تخفیف‌های ویژه', 'default' => '0' ),
			array( 'key' => 'sale_kicker', 'type' => 'text', 'label' => 'تخفیف‌ها - متن کوچک', 'default' => 'فرصت‌های ویژه' ),
			array( 'key' => 'sale_title', 'type' => 'text', 'label' => 'تخفیف‌ها - عنوان', 'default' => 'تخفیف‌های ویژه' ),
			array( 'key' => 'sale_sub', 'type' => 'text', 'label' => 'تخفیف‌ها - توضیح', 'default' => 'تا تمام نشده، از دستشان ندهید.' ),
			array( 'key' => 'sale_count', 'type' => 'number', 'label' => 'تخفیف‌ها - تعداد', 'default' => '8', 'min' => 8, 'max' => 24 ),

			array( 'key' => 'cta_on', 'type' => 'checkbox', 'label' => 'نمایش کادر پایانی صفحه', 'default' => '1' ),
			array( 'key' => 'cta_title', 'type' => 'text', 'label' => 'کادر پایانی - عنوان', 'default' => 'شیرینی لحظه‌ها با شکلات‌بازار' ),
			array( 'key' => 'cta_text', 'type' => 'text', 'label' => 'کادر پایانی - متن', 'default' => 'محصول مورد علاقه‌ات فقط چند کلیک با تو فاصله دارد.' ),
			array( 'key' => 'cta_btn_text', 'type' => 'text', 'label' => 'کادر پایانی - دکمه (متن)', 'default' => 'شروع خرید' ),
			array( 'key' => 'cta_btn_url', 'type' => 'url', 'label' => 'کادر پایانی - دکمه (لینک)', 'help' => 'خالی = صفحه فروشگاه' ),

			array( 'key' => 'about_on', 'type' => 'checkbox', 'label' => 'نمایش بخش درباره‌ی ما', 'default' => '0' ),
			array( 'key' => 'about_title', 'type' => 'text', 'label' => 'درباره‌ی ما - عنوان', 'default' => 'چاکلت بازار' ),
			array( 'key' => 'about_text', 'type' => 'textarea', 'label' => 'درباره‌ی ما - متن', 'default' => 'ما شکلات‌های باکیفیت را با دقت انتخاب می‌کنیم و با بسته‌بندی مناسب به دست شما می‌رسانیم. قیمت‌های سایت تقریبی است و قیمت نهایی هر سفارش پیش از پرداخت در فاکتور برای شما تأیید می‌شود.' ),
			array( 'key' => 'about_image', 'type' => 'image', 'label' => 'درباره‌ی ما - تصویر' ),
		) );

		$s = array(
			'general' => array( 'title' => 'تنظیمات عمومی', 'fields' => $general ),
			'home'    => array( 'title' => 'صفحه اصلی', 'fields' => $home ),
		);
		return $s;
	}

	public static function defaults( $group ) {
		$out = array();
		$s   = self::schema();
		if ( isset( $s[ $group ] ) ) {
			foreach ( $s[ $group ]['fields'] as $f ) {
				$out[ $f['key'] ] = isset( $f['default'] ) ? $f['default'] : ( in_array( $f['type'], array( 'catlist', 'catmap' ), true ) ? array() : '' );
			}
		}
		if ( 'filters' === $group ) {
			$out = array( 'category' => '1', 'price' => '1', 'stock' => '1', 'sale' => '0', 'tags' => '0', 'attrs' => array() );
		}
		return $out;
	}

	/* ---------- منو ---------- */

	public static function menu() {
		add_menu_page( 'چاکلت بازار', 'چاکلت بازار', 'manage_options', 'cb-store', array( __CLASS__, 'page_general' ), 'dashicons-store', 58 );
		add_submenu_page( 'cb-store', 'تنظیمات عمومی', 'تنظیمات عمومی', 'manage_options', 'cb-store', array( __CLASS__, 'page_general' ) );
		add_submenu_page( 'cb-store', 'صفحه اصلی', 'صفحه اصلی', 'manage_options', 'cb-store-home', array( __CLASS__, 'page_home' ) );
	}

	public static function register() {
		foreach ( array( 'general', 'home' ) as $group ) {
			register_setting( 'cb_store_' . $group, 'cb_store_' . $group, array(
				'sanitize_callback' => function ( $in ) use ( $group ) {
					return CB_Store_Settings::sanitize( $group, $in );
				},
			) );
		}
	}

	public static function sanitize( $group, $in ) {
		$in  = is_array( $in ) ? $in : array();
		$s   = self::schema();
		$out = array();
		if ( ! isset( $s[ $group ] ) ) {
			return $out;
		}
		foreach ( $s[ $group ]['fields'] as $f ) {
			$k   = $f['key'];
			$raw = isset( $in[ $k ] ) ? $in[ $k ] : null;
			switch ( $f['type'] ) {
				case 'checkbox':
					$out[ $k ] = ! empty( $raw ) ? '1' : '0';
					break;
				case 'number':
					$n         = is_numeric( $raw ) ? (int) $raw : (int) $f['default'];
					$out[ $k ] = (string) max( (int) $f['min'], min( (int) $f['max'], $n ) );
					break;
				case 'color':
					$hex       = is_string( $raw ) ? sanitize_hex_color( $raw ) : '';
					$out[ $k ] = $hex ? $hex : (string) $f['default'];
					break;
				case 'url':
				case 'image':
					$out[ $k ] = is_string( $raw ) ? esc_url_raw( $raw ) : '';
					break;
				case 'textarea':
					$out[ $k ] = is_string( $raw ) ? sanitize_textarea_field( $raw ) : '';
					break;
				case 'css':
					$raw       = is_string( $raw ) ? $raw : '';
					$out[ $k ] = str_ireplace( '</style', '', wp_strip_all_tags( $raw ) );
					break;
				case 'html':
					$raw       = is_string( $raw ) ? $raw : '';
					$out[ $k ] = current_user_can( 'unfiltered_html' ) ? $raw : wp_kses_post( $raw );
					break;
				case 'catlist':
					$out[ $k ] = is_array( $raw ) ? array_values( array_filter( array_map( 'absint', $raw ) ) ) : array();
					break;
				case 'catmap':
					$out[ $k ] = array();
					if ( is_array( $raw ) ) {
						foreach ( $raw as $tid => $row ) {
							$tid = (int) $tid;
							if ( ! $tid || ! is_array( $row ) || ! term_exists( $tid, 'product_cat' ) ) {
								continue;
							}
							$out[ $k ][ $tid ] = array(
								'on'    => ! empty( $row['on'] ) ? '1' : '0',
								'label' => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
								'order' => isset( $row['order'] ) ? (int) $row['order'] : 10,
							);
						}
					}
					break;
				default:
					$out[ $k ] = is_string( $raw ) ? sanitize_text_field( $raw ) : '';
			}
		}
		return $out;
	}

	/* ---------- فایل‌های مدیریت ---------- */

	public static function assets( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, array( 'cb-store', 'cb-store-home' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_register_script( 'cb-store-admin', false, array( 'jquery' ), CB_CORE_VERSION, true );
		wp_enqueue_script( 'cb-store-admin' );
		wp_add_inline_script( 'cb-store-admin', "jQuery(function($){\n$(document).on('click','.cb-media-btn',function(e){e.preventDefault();var w=$(this).closest('.cb-media');var f=wp.media({multiple:false,library:{type:'image'}});f.on('select',function(){var a=f.state().get('selection').first().toJSON();w.find('input[type=url]').val(a.url);w.find('img').attr('src',a.url).show();});f.open();});\n$(document).on('click','.cb-media-clear',function(e){e.preventDefault();var w=$(this).closest('.cb-media');w.find('input[type=url]').val('');w.find('img').hide();});\n});" );
	}

	/* ---------- نمایش فرم‌ها ---------- */

	public static function page_general() {
		self::render( 'general' );
	}

	public static function page_home() {
		self::render( 'home' );
	}

	private static function render( $group ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s     = self::schema();
		$opt   = 'cb_store_' . $group;
		$saved = get_option( $opt, null );
		$def   = self::defaults( $group );
		?>
		<div class="wrap" dir="rtl">
			<h1><?php echo esc_html( $s[ $group ]['title'] ); ?></h1>
			<?php if ( 'general' === $group ) : self::classic_box(); endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( $opt ); ?>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $s[ $group ]['fields'] as $f ) {
						$val = ( is_array( $saved ) && array_key_exists( $f['key'], $saved ) ) ? $saved[ $f['key'] ] : $def[ $f['key'] ];
						self::row( $opt, $f, $val );
					}
					?>
				</table>
				<?php submit_button( 'ذخیره تغییرات' ); ?>
			</form>
		</div>
		<?php
	}

	private static function classic_box() {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=cb_classic_pages' ), 'cb_classic_pages' );
		?>
		<div class="notice notice-info inline" style="padding:12px 16px">
			<p><strong>سبد خرید و پرداخت:</strong> برای اینکه طراحی جدید و فیلدهای ساده‌شده‌ی پرداخت (بدون ایمیل، با آدرس ثبت‌شده) اعمال شود، صفحه‌های «سبد خرید» و «پرداخت» باید به حالت کلاسیک باشند. محتوای قبلی این دو صفحه پشتیبان‌گیری می‌شود.</p>
			<p><a class="button button-primary" href="<?php echo esc_url( $url ); ?>">تبدیل سبد خرید و پرداخت به حالت کلاسیک</a></p>
			<?php if ( isset( $_GET['cb_done'] ) ) : ?>
				<p><strong>انجام شد.</strong></p>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function row( $opt, $f, $val ) {
		$name = esc_attr( $opt . '[' . $f['key'] . ']' );
		$id   = esc_attr( 'cb-f-' . $f['key'] );
		echo '<tr><th scope="row"><label for="' . $id . '">' . esc_html( $f['label'] ) . '</label></th><td>';
		switch ( $f['type'] ) {
			case 'checkbox':
				echo '<label><input type="checkbox" id="' . $id . '" name="' . $name . '" value="1"' . checked( '1', (string) $val, false ) . '> فعال</label>';
				break;
			case 'color':
				echo '<input type="color" id="' . $id . '" name="' . $name . '" value="' . esc_attr( (string) $val ) . '" style="width:64px;height:38px;padding:2px">';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="3" id="' . $id . '" name="' . $name . '">' . esc_textarea( (string) $val ) . '</textarea>';
				break;
			case 'css':
				echo '<textarea class="large-text code" rows="10" dir="ltr" id="' . $id . '" name="' . $name . '" placeholder=".cbt-hero p { color: #d9bf8a; }">' . esc_textarea( (string) $val ) . '</textarea>';
				break;
			case 'html':
				echo '<textarea class="large-text code" rows="4" dir="ltr" id="' . $id . '" name="' . $name . '">' . esc_textarea( (string) $val ) . '</textarea>';
				break;
			case 'number':
				echo '<input type="number" min="' . (int) $f['min'] . '" max="' . (int) $f['max'] . '" id="' . $id . '" name="' . $name . '" value="' . esc_attr( (string) $val ) . '">';
				break;
			case 'url':
				// type=text تا لینک‌های نسبی مثل /shop/ و #cbt-categories هم پذیرفته شود
				echo '<input type="text" inputmode="url" class="regular-text" dir="ltr" id="' . $id . '" name="' . $name . '" value="' . esc_attr( (string) $val ) . '" placeholder="https://... یا /shop/">';
				break;
			case 'image':
				echo '<div class="cb-media"><input type="url" class="regular-text" dir="ltr" id="' . $id . '" name="' . $name . '" value="' . esc_attr( (string) $val ) . '" placeholder="https://..."> ';
				echo '<button type="button" class="button cb-media-btn">انتخاب از رسانه</button> <button type="button" class="button cb-media-clear">حذف</button><br>';
				echo '<img src="' . esc_url( (string) $val ) . '" alt="" style="max-width:200px;max-height:120px;margin-top:8px;' . ( $val ? '' : 'display:none' ) . '"></div>';
				break;
			case 'catmap':
				$val   = is_array( $val ) ? $val : array();
				$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name', 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					echo '<em>هنوز دسته‌بندی محصولی ساخته نشده است.</em>';
				} else {
					echo '<table class="widefat striped" style="max-width:680px"><thead><tr><th>نمایش</th><th>دسته</th><th>نام نمایشی</th><th>ترتیب</th></tr></thead><tbody>';
					$i = 0;
					foreach ( $terms as $t ) {
						$i++;
						$row = isset( $val[ $t->term_id ] ) && is_array( $val[ $t->term_id ] ) ? $val[ $t->term_id ] : array( 'on' => '0', 'label' => '', 'order' => $i * 10 );
						$nm  = $name . '[' . (int) $t->term_id . ']';
						echo '<tr><td><input type="checkbox" name="' . esc_attr( $nm ) . '[on]" value="1"' . checked( '1', (string) $row['on'], false ) . '></td>';
						echo '<td>' . ( $t->parent ? '— ' : '' ) . esc_html( $t->name ) . '</td>';
						echo '<td><input type="text" name="' . esc_attr( $nm ) . '[label]" value="' . esc_attr( $row['label'] ) . '" placeholder="' . esc_attr( $t->name ) . '"></td>';
						echo '<td><input type="number" style="width:70px" name="' . esc_attr( $nm ) . '[order]" value="' . esc_attr( (string) $row['order'] ) . '"></td></tr>';
					}
					echo '</tbody></table>';
				}
				break;
			case 'catlist':
				$val   = is_array( $val ) ? array_map( 'intval', $val ) : array();
				$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0 ) );
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					echo '<em>هنوز دسته‌بندی محصولی ساخته نشده است.</em>';
				} else {
					foreach ( $terms as $t ) {
						echo '<label style="display:inline-block;margin:0 0 6px 16px"><input type="checkbox" name="' . $name . '[]" value="' . (int) $t->term_id . '"' . checked( in_array( (int) $t->term_id, $val, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
					}
				}
				break;
			default:
				echo '<input type="text" class="regular-text" id="' . $id . '" name="' . $name . '" value="' . esc_attr( (string) $val ) . '">';
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</td></tr>';
	}
}

/**
 * خواندن یک تنظیم: cb_opt( 'general', 'phone' )
 */
if ( ! function_exists( 'cb_opt' ) ) {
	function cb_opt( $group, $key, $default = '' ) {
		static $cache = array();
		if ( ! isset( $cache[ $group ] ) ) {
			$cache[ $group ] = get_option( 'cb_store_' . $group, null );
		}
		$saved = $cache[ $group ];
		if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
			return $saved[ $key ];
		}
		$d = CB_Store_Settings::defaults( $group );
		return array_key_exists( $key, $d ) ? $d[ $key ] : $default;
	}
}
