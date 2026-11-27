<?php
/**
 * الدرس 6 - مسألة 28: الـ rate limiter لكل مستخدم ولكل IP
 *
 * القصة: موقع اتضرب brute force على صفحة تسجيل الدخول:
 * 200 ألف محاولة في ساعة.
 *
 * المطلوب: نافذة منزلقة بحدين (لكل مستخدم ولكل IP)، تشتغل على
 * عدة سيرفرات، وترجع Retry-After صح.
 *
 * الفكرة (من الصفر):
 * لكل مفتاح (user:1 أو ip:1.2.3.4) نحتفظ بقائمة timestamps المحاولات
 * الأخيرة. كل محاولة: نشيل اللي خارج النافذة، ونشوف العدد.
 * في الإنتاج بنخزن القوائم دي في Redis عشان تتشارك بين السيرفرات
 * (زي ما عملنا في مسألة كشف الاحتيال، نفس النافذة المنزلقة).
 */

class RateLimiter
{
    private array $hits = []; // key => قائمة timestamps

    // key: مين بنحدده، limit: كام محاولة، windowSeconds: في قد إيه
    public function attempt(string $key, int $limit, int $windowSeconds): array
    {
        $now = time();
        $this->hits[$key] ??= [];

        // شيل المحاولات الأقدم من النافذة
        $this->hits[$key] = array_values(array_filter(
            $this->hits[$key],
            fn($ts) => $ts > $now - $windowSeconds
        ));

        if (count($this->hits[$key]) >= $limit) {
            // أقدم محاولة في النافذة هي اللي بتحدد إمتى يقدر يحاول تاني
            $retryAfter = $this->hits[$key][0] + $windowSeconds - $now;
            return ['allowed' => false, 'retry_after' => $retryAfter];
        }

        $this->hits[$key][] = $now;
        return ['allowed' => true, 'retry_after' => 0];
    }
}

$limiter = new RateLimiter();

// حد تسجيل الدخول: 5 محاولات في 10 دقايق لكل مستخدم، و20 لكل IP
for ($i = 1; $i <= 7; $i++) {
    $user = $limiter->attempt('user:ahmed@mail.com', 5, 600);
    $ip = $limiter->attempt('ip:41.33.10.5', 20, 600);
    $allowed = $user['allowed'] && $ip['allowed'];
    echo "محاولة $i: ", $allowed ? 'مسموحة' : "مرفوضة، Retry-After: {$user['retry_after']} ثانية", "\n";
}
/* المتوقع: أول 5 مسموحة، السادسة والسابعة مرفوضة */
