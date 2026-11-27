<?php
/**
 * الدرس 3 - مسألة 15: تحديث جماعي آمن من غير ما تقفل الجدول
 *
 * القصة: محتاجين نحّدث حالة 8 مليون طلب في جدول شغال،
 * وUPDATE واحد قفل التطبيق.
 *
 * الحل من الصفر:
 * - نحدث على دفعات صغيرة (chunks) بـ keyset: كل دفعة 1000 صف مثلًا
 *   بدل 8 مليون مرة واحدة، فالـ lock بيتمسك كسر ثانية لكل دفعة.
 * - نحفظ آخر id اتحدث في ملف تقدم: لو السكريبت وقف، يكمل منه.
 * - في الآخر نعد الصفوف اللي لسه اتحدثتش ونتأكد إنها صفر.
 */

// ---------- محاكاة ----------
// "جدول" orders: id => status
$orders = [];
for ($i = 1; $i <= 10000; $i++) {
    $orders[$i] = 'pending';
}
$progressFile = '/tmp/bulk-update-progress.txt';
$batchSize = 1000;

// دالة بتنفذ دفعة واحدة وترجع آخر id اتحدث فيها
function updateBatch(array &$orders, int $afterId, int $batchSize): int
{
    $done = 0;
    $lastId = $afterId;
    foreach ($orders as $id => $status) {
        if ($id <= $afterId || $status !== 'pending') continue; // keyset
        $orders[$id] = 'archived';
        $lastId = $id;
        if (++$done === $batchSize) break;
    }
    return $done ? $lastId : -1; // -1 يعني خلصنا
}

// الحلقة الرئيسية: آمنة للإيقاف والتشغيل تاني
$lastId = file_exists($progressFile) ? (int) file_get_contents($progressFile) : 0;
echo "بنكمل من بعد id = $lastId\n";

while (true) {
    $lastId = updateBatch($orders, $lastId, $batchSize);
    if ($lastId === -1) break;
    file_put_contents($progressFile, $lastId); // نحفظ التقدم بعد كل دفعة
    // في الحقيقة: usleep(100000) بين الدفعات عشان نسيب نفس للجدول
    echo "اتحدثت دفعة لحد id = $lastId\n";
}

// التحقق النهائي: مفيش صف اتفّوت
$remaining = array_count_values($orders)['pending'] ?? 0;
echo $remaining === 0 ? "تمام: كل الصفوف اتحدثت\n" : "فضل $remaining صف!\n";
unlink($progressFile);
