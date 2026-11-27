# المشروع النهائي — نسخة Laravel: نظام طلبات مطعم

نفس نظام `capstone/` بتاع PHP الخالص، بس مبني كتطبيق Laravel حقيقي:
راوتس وكنترولر وموديلز ومايجريشنز وقاعدة بيانات.

## الفرق عن نسخة PHP
| الحاجز | نسخة PHP | نسخة Laravel |
|---|---|---|
| تنضيف اسم المنتج | `Menu::key()` | `Product::normalize()` + عمود `key` |
| المحفظة | `$balanceCents` في الذاكرة | جدول `wallets` + خصم atomic بـ `where >=` |
| الـ rate limiter | كلاس `RateLimiter` | `RateLimiter` facade + `throttle:3,1` |
| منع التكرار | array `$idempotencyKeys` | عمود `idempotency_key` unique |
| المخزون والتراجع | `$stock` و rollback يدوي | `DB::transaction` + `lockForUpdate` |

## التشغيل من الصفر
```bash
composer create-project laravel/laravel orders-app
cd orders-app
php artisan install:api        # يجهز routes/api.php
# انسخ ملفات الفولدر ده فوق المشروع (نفس المسارات)
# في .env خلي قاعدة البيانات sqlite:
#   DB_CONNECTION=sqlite
# واعمل ملف فاضي: database/database.sqlite
php artisan migrate
php artisan demo:orders        # يشغل السيناريو الجاهز
php artisan serve              # وشغل الـ API على /api/orders
```

## الناتج المتوقع من demo:orders
```
محاولة 1: تم: طلب رقم 1 (شاورما فراخ × 2) بمبلغ 120 جنيه
محاولة 2: مرفوض: رصيد المحفظة مش كفاية — المخزون اترجع
محاولة 3: مرفوض: رصيد المحفظة مش كفاية — المخزون اترجع
محاولة 4: rate limited
تكرار نفس الطلب الأول: طلب مكرر: نفس الـ key — رجعنا نفس النتيجة من غير ما نسجل تاني
الرصيد الباقي: 80 جنيه
طلب #1: شاورما فراخ × 2 = 120 جنيه
```

## الملفات
- `database/migrations/` — تلات جداول: products, wallets, orders
- `app/Models/` — Product (تطبيع الاسم)، Wallet (خصم atomic)، Order (keyset pagination)
- `app/Services/OrderService.php` — قلب النظام: الحواجز الخمسة
- `app/Http/Controllers/OrderController.php` — استقبال الـ API
- `routes/api.php` — الراوتس مع throttle
- `app/Console/Commands/DemoOrders.php` — سيناريو التشغيل الجاهز
