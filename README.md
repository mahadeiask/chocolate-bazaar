# Chocolate Bazaar

**A custom WordPress e-commerce project** featuring a dedicated storefront theme and a purpose-built WooCommerce extension.

**Repository visibility:** Intended to be **Private**.  
**Languages:** English / فارسی

---

## English

### Overview

Chocolate Bazaar is a custom e-commerce implementation built on WordPress and WooCommerce. This repository contains the custom theme and the `Chocolate Bazaar Core` plugin developed for the project.

The repository does **not** include WordPress core, WooCommerce, Elementor, or other third-party commercial plugins. Elementor-built page content and site-specific WooCommerce data/configuration are also outside this source package.

### Repository contents

```text
chocolate-bazaar/
├── theme/
│   └── chocolate-bazaar/
├── plugin/
│   └── chocolatebazaar-core/
├── screenshots/
├── README.md
└── .gitignore
```

### Main components

#### Custom theme — `theme/chocolate-bazaar`

- Custom storefront layout and theme templates
- Responsive styling and front-end interactions
- RTL-oriented Persian storefront presentation
- WooCommerce theme integration and selected template overrides
- Theme setup, helper functions, and storefront presentation components

#### Custom plugin — `plugin/chocolatebazaar-core`

The plugin groups project-specific functionality, including:

- Customer sign-in, registration, OTP flow, and account-related features
- Store settings and storefront filters/search
- Cart, checkout, and customer account customizations
- Order status and order-management workflows
- Invoice and payment-receipt functionality
- Custom card-transfer payment workflow and WooCommerce Blocks integration
- Admin-side store management interfaces

Feature availability depends on the active WordPress/WooCommerce setup and the required integrations.

### Requirements and integrations

- WordPress 6.0+
- PHP 7.4+
- WooCommerce 7.0+ (plugin dependency)
- The Aryabyte SMS login/membership plugin, configured with the store's SMS.ir credentials, for the SMS delivery integration referenced by the plugin
- Elementor only for pages that were separately assembled with Elementor; those page layouts are not included in this repository

The theme declares WordPress and PHP minimum versions in its stylesheet header. The plugin declares its WooCommerce dependency in its main file.

### Installation overview

1. Install and activate WordPress.
2. Install and activate a compatible WooCommerce version.
3. Install and configure the required SMS integration if SMS-based flows are to be used.
4. Copy `theme/chocolate-bazaar` into `wp-content/themes/` and activate the theme.
5. Copy `plugin/chocolatebazaar-core` into `wp-content/plugins/` and activate the plugin.
6. Configure the plugin, WooCommerce, payment methods, and any required pages in the WordPress dashboard.
7. Recreate or import separately managed Elementor page layouts as needed; they are not included here.

**Important:** Test the project on a staging site and take a full backup before installing or updating it on a live store. Payment, SMS, checkout, and order-management workflows should be tested with the actual provider configuration before production use.

### Development notes

- Do not commit production database exports, customer/order data, uploaded receipts, WordPress uploads, API credentials, or environment-specific configuration.
- Keep third-party plugins and WordPress core outside this repository unless their licenses explicitly permit redistribution and you intentionally choose to include them.
- Add project screenshots to `screenshots/` only after checking that they do not expose customer information, private admin data, or other sensitive details.

### Current source versions

- Theme: `2.0.0`
- Chocolate Bazaar Core plugin: `1.2.0`

These values are taken from the source headers included in this repository.

### License

No repository-level license file is included yet. Confirm the intended license and redistribution rights for **both** the theme and the custom plugin before adding a license or making the repository public. The theme header currently declares GPL-2.0-or-later; the plugin source does not declare a license in its main plugin header.

---

## فارسی

### معرفی پروژه

**شکلات‌بازار** یک پروژه فروشگاهی اختصاصی مبتنی بر WordPress و WooCommerce است. این مخزن شامل قالب اختصاصی و افزونه توسعه‌یافته‌ی `Chocolate Bazaar Core` است.

هسته وردپرس، ووکامرس، المنتور و افزونه‌های تجاری یا شخص ثالث در این مخزن قرار ندارند. همچنین محتوای صفحاتی که جداگانه با المنتور ساخته شده‌اند و اطلاعات اختصاصی فروشگاه (مانند محصولات، سفارش‌ها و تنظیمات محیط عملیاتی) جزو این بسته نیستند.

### ساختار مخزن

```text
chocolate-bazaar/
├── theme/
│   └── chocolate-bazaar/
├── plugin/
│   └── chocolatebazaar-core/
├── screenshots/
├── README.md
└── .gitignore
```

### بخش‌های اصلی

#### قالب اختصاصی — `theme/chocolate-bazaar`

- ساختار و چیدمان اختصاصی فروشگاه
- استایل‌دهی واکنش‌گرا و تعاملات سمت کاربر
- طراحی راست‌چین برای رابط فارسی
- یکپارچگی با ووکامرس و بازنویسی برخی قالب‌های آن
- توابع راه‌اندازی، ابزارهای کمکی و اجزای نمایشی فروشگاه

#### افزونه اختصاصی — `plugin/chocolatebazaar-core`

این افزونه امکانات اختصاصی پروژه را دربر می‌گیرد؛ از جمله:

- ورود، ثبت‌نام، فرایند کد تأیید پیامکی و امکانات مرتبط با حساب کاربری
- تنظیمات فروشگاه، فیلترها و جست‌وجوی محصولات
- سفارشی‌سازی سبد خرید، تسویه‌حساب و حساب کاربری
- گردش‌کارهای وضعیت سفارش و مدیریت سفارش‌ها
- فاکتور و قابلیت ثبت رسید پرداخت
- گردش‌کار پرداخت کارت‌به‌کارت و یکپارچگی با WooCommerce Blocks
- رابط‌های مدیریتی اختصاصی فروشگاه

فعال بودن هر قابلیت به تنظیمات وردپرس، ووکامرس و یکپارچه‌سازی‌های موردنیاز بستگی دارد.

### پیش‌نیازها و وابستگی‌ها

- WordPress نسخه 6.0 یا بالاتر
- PHP نسخه 7.4 یا بالاتر
- WooCommerce نسخه 7.0 یا بالاتر (وابستگی افزونه)
- افزونه ورود و عضویت پیامکی آریابایت، با تنظیمات معتبر sms.ir، برای ارسال پیامک در جریان‌هایی که افزونه به آن متکی است
- Elementor فقط برای صفحاتی که جداگانه با آن ساخته شده‌اند؛ چیدمان این صفحات در این مخزن قرار ندارد

حداقل نسخه‌های وردپرس و PHP در سربرگ قالب و حداقل نسخه ووکامرس در فایل اصلی افزونه تعریف شده‌اند.

### راهنمای نصب کلی

1. وردپرس را نصب و فعال کنید.
2. نسخه سازگار WooCommerce را نصب و فعال کنید.
3. در صورت نیاز به ورود و ثبت‌نام پیامکی، یکپارچه‌سازی پیامکی موردنیاز را نصب و پیکربندی کنید.
4. پوشه `theme/chocolate-bazaar` را در مسیر `wp-content/themes/` قرار دهید و قالب را فعال کنید.
5. پوشه `plugin/chocolatebazaar-core` را در مسیر `wp-content/plugins/` قرار دهید و افزونه را فعال کنید.
6. تنظیمات افزونه، ووکامرس، روش‌های پرداخت و صفحات موردنیاز را از پیشخوان انجام دهید.
7. صفحات مستقلی را که با المنتور مدیریت می‌شوند، در صورت نیاز جداگانه بازسازی یا وارد کنید؛ محتوای آن صفحات در این مخزن نیست.

**نکته مهم:** پیش از نصب یا به‌روزرسانی روی فروشگاه اصلی، از سایت نسخه پشتیبان کامل تهیه کنید و ابتدا روی محیط آزمایشی تست بگیرید. گردش‌کارهای پرداخت، پیامک، تسویه‌حساب و مدیریت سفارش باید با تنظیمات واقعی سرویس‌دهنده آزمایش شوند.

### نکات توسعه و انتشار

- خروجی دیتابیس عملیاتی، اطلاعات مشتریان و سفارش‌ها، رسیدهای بارگذاری‌شده، پوشه uploads، کلیدهای API و تنظیمات وابسته به محیط را وارد Git نکنید.
- هسته وردپرس و افزونه‌های تجاری یا شخص ثالث را فقط در صورتی وارد مخزن کنید که مجوز آن‌ها صراحتاً اجازه بازتوزیع بدهد.
- قبل از افزودن تصویر به پوشه `screenshots/` مطمئن شوید اطلاعات مشتریان، داده‌های خصوصی پیشخوان یا اطلاعات حساس در تصویر دیده نمی‌شود.

### نسخه‌های فعلی سورس

- قالب: `2.0.0`
- افزونه Chocolate Bazaar Core: `1.2.0`

این نسخه‌ها از سربرگ فایل‌های سورس همین مخزن استخراج شده‌اند.

### مجوز انتشار

فعلاً فایل مجوز کلی برای مخزن اضافه نشده است. پیش از افزودن فایل License یا عمومی کردن مخزن، مجوز موردنظر و حق بازتوزیع **هر دو بخش قالب و افزونه** را مشخص کنید. سربرگ فعلی قالب مجوز GPL-2.0-or-later را اعلام می‌کند؛ اما در سربرگ اصلی افزونه مجوزی درج نشده است.
