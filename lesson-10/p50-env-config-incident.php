<?php
/**
 * الدرس 10 - مسألة 50: حادثة env و config — "بيشتغل عندي"
 *
 * القصة: الكود شغال محليًا وبيقع في الإنتاج لأن config:cache اتعمل
 * ووقتها env() رجعت null.
 *
 * ليه؟ بعد config:cache، Laravel بتقرأ ملف الـ cache بس ومبتقراش
 * ملف .env خالص. أي استدعاء env() خارج ملفات الـ config هيرجع null.
 *
 * القاعدة الصح:
 * - env() يتستخدم جوه ملفات config/ بس.
 * - باقي الكود كله يستخدم config('...') اللي بتقرأ من الـ cache.
 */

// ---------- محاكاة ----------
// ملف config/services.php المفروض يبقى:
//   'payment_key' => env('PAYMENT_KEY'),
// env() هنا بس. الكود بقى يستخدم config('services.payment_key').

class Config
{
    private array $cached;

    // محاكاة config:cache — بيقرأ ملفات config مرة واحدة ويخزنها
    public function loadAndCache(array $env): void
    {
        $this->cached = [
            'services' => ['payment_key' => $env['PAYMENT_KEY'] ?? null], // env هنا بس
            'app' => ['name' => $env['APP_NAME'] ?? 'تطبيق'],
        ];
    }

    public function get(string $key): mixed
    {
        $parts = explode('.', $key);
        $value = $this->cached;
        foreach ($parts as $p) {
            $value = $value[$p] ?? null;
        }
        return $value;
    }
}

// بيئة الإنتاج
$env = ['PAYMENT_KEY' => 'sk_live_123', 'APP_NAME' => 'متجري'];
$config = new Config();
$config->loadAndCache($env);

// الصح: من الـ cache
echo "المفتاح من config: ", $config->get('services.payment_key'), "\n";

// الغلط: env('PAYMENT_KEY') جوه كود التطبيق بعد الـ cache = null
// (هنا بنحاكيه: الـ env مش متاح للكود بعد الـ caching)

// إزاي تكتشف الفرق بين البيئات قبل الإنتاج:
// 1) شغل config:cache محليًا قبل الـ push وشوف لو حاجة وقعت.
// 2) grep عن env( في app/: أي استخدام بره config/ خطر.
// 3) test بسيط في الـ CI بيتأكد إن القيم الأساسية مش null بعد الـ caching.
