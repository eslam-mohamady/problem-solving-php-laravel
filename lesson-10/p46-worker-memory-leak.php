<?php
/**
 * الدرس 10 - مسألة 46: memory leak في worker شغال طول الوقت
 *
 * القصة: الـ queue worker بيستهلك ذاكرة أكتر كل ساعة لحد ما الـ OS يقتله.
 *
 * الأسباب المحتملة في Laravel:
 * 1) Static properties/arrays بتكبر مع كل job (مش بتتنضف بين الـ jobs
 *    لأن الـ process واحد عايش طول الوقت).
 * 2) Event listeners بتتسجل تاني وتالت مع كل job.
 * 3) Query log شغال (DB::enableQueryLog) فبيحتفظ بكل query في الذاكرة.
 * 4) Log writers أو collections كبيرة بتتجمع.
 *
 * الملف ده بيوضح المشكلة والقياس والحل:
 */

// ---------- محاكاة الـ leak ----------
class LeakyWorker
{
    private static array $processedLog = []; // static: بتفضل عايشة بين الـ jobs!

    public function handle(array $job): void
    {
        // كل job بتسجل بيانات في الـ static array — ودي بتكبر للأبد
        self::$processedLog[] = str_repeat('x', 200000); // محاكاة بيانات (200 كيلو لكل job)
    }

    public static function leakedCount(): int
    {
        return count(self::$processedLog);
    }
}

for ($i = 0; $i < 5; $i++) {
    (new LeakyWorker())->handle(['id' => $i]);
    // memory_get_usage: القياس الحقيقي للذاكرة
    printf("بعد %d jobs: الذاكرة %.2f MB — عناصر متسربة: %d\n",
        $i + 1, memory_get_usage() / 1048576, LeakyWorker::leakedCount());
}

/* القياس في الإنتاج:
   - memory_get_usage() في أول وآخر كل job واطبع الفرق في الـ log.
   - راقب منحنى الذاكرة في أداة مراقبة (هيطلع خط صاعد ثابت).

   الحلول:
   1) متخزنش حالة في static/live properties بين الـ jobs.
   2) DB::disableQueryLog() في الـ workers، ومتشغلش Telescope في الإنتاج.
   3) الحماية الأهم: إعادة تشغيل منظمة:
      php artisan queue:work --max-jobs=1000 --max-time=3600
      الـ worker يعيد تشغيل نفسه بعد 1000 job أو ساعة، فالذاكرة
      بتترجع للصفر دوريًا مهما كان فيه leak.
*/
