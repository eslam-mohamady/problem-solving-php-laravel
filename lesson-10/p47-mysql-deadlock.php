<?php
/**
 * الدرس 10 - مسألة 47: deadlock في MySQL تحت الحمل
 *
 * القصة: في ساعة الذروة بتظهر أخطاء Deadlock found عشوائية في الطلبات.
 *
 * إزاي بيحصل؟ مثال حقيقي:
 *   transaction أ: قفلت صف الطلب 1 وبعدين عايزة الطلب 2.
 *   transaction ب: قفلت صف الطلب 2 وبعدين عايزة الطلب 1.
 *   كل واحدة مستنية التانية للأبد => MySQL بتقتل واحدة فيهم.
 *
 * القراءة: SHOW ENGINE INNODB STATUS بيعرض آخر deadlock:
 * مين ماسك إيه ومين مستني إيه، وإيه الـ queries المتسببة.
 *
 * التقليل:
 * 1) ترتيب ثابت للـ locks: الكل يقفل الصفوف بنفس الترتيب (مرتبة بالـ id مثلًا).
 * 2) transactions أقصر: متمسكش lock وانت بتعمل حاجة بطيئة.
 * 3) إعادة محاولة آمنة: الـ deadlock متوقع تحت الحمل، أعد الـ transaction.
 */

// ---------- محاكاة الترتيب الثابت ----------
function updateOrdersSafely(array $orderIds, callable $update): void
{
    sort($orderIds); // القاعدة: قفل بترتيب ثابت (تصاعدي بالـ id) عند الكل
    foreach ($orderIds as $id) {
        $update($id); // في الحقيقة: SELECT ... FOR UPDATE بالترتيب ده
    }
}

// إعادة المحاولة الآمنة عند deadlock
function withDeadlockRetry(callable $tx, int $maxAttempts = 3): mixed
{
    $attempt = 0;
    while (true) {
        $attempt++;
        try {
            return $tx();
        } catch (RuntimeException $e) {
            // كود MySQL للـ deadlock: 1213
            if (!str_contains($e->getMessage(), '1213') || $attempt >= $maxAttempts) {
                throw $e; // مش deadlock أو خلصنا المحاولات
            }
            usleep(100000 * $attempt); // استنى شوية متزايدة وأعد
        }
    }
}

// تجربة
updateOrdersSafely([5, 2, 8], fn($id) => print("اتقفل الطلب $id\n")); // 2, 5, 8
$r = withDeadlockRetry(function () {
    static $fail = 2;
    if ($fail-- > 0) throw new RuntimeException('SQLSTATE[40001]: 1213 Deadlock found');
    return 'نجحت بعد إعادة';
});
echo "$r\n";
