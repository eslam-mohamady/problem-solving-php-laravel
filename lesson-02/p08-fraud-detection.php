<?php
/**
 * الدرس 2 - مسألة 8: كشف الاحتيال
 *
 * القصة: بنك بيعمل كشف احتيال على ملايين العمليات.
 *
 * المطلوب: لو نفس الكارت اتسحب منه أكتر من 5 عمليات في أي نافذة
 * 10 دقايق، يتعلم مشبوه. الدالة تاخد عمليات (رقم كارت + timestamp)
 * مرتبة بالوقت وترجع الكروت المشبوهة. ممنوع loop جوه loop.
 *
 * الفكرة (من الصفر): النافذة المنزلقة (Sliding Window).
 * لكل كارت نحتفظ بصف (queue) فيه آخر عملياته. كل عملية جديدة:
 * - نشيل من أول الصف أي عملية أقدم من 10 دقايق.
 * - نضيف العملية الجديدة.
 * - لو الصف بقى فيه أكتر من 5، الكارت مشبوه.
 * كل عملية بتتضاف وبتتشال مرة واحدة بس، يعني الحل خطي O(n).
 */

function suspiciousCards(array $transactions): array
{
    $windowSeconds = 10 * 60; // 10 دقايق
    $limit = 5;
    $queues = [];   // card => قائمة timestamps الأخيرة
    $flagged = [];  // card => true (عشان ميكررش)

    foreach ($transactions as $tx) {
        $card = $tx['card'];
        $ts = $tx['ts'];
        $queues[$card] ??= [];

        // شيل العمليات اللي خارج النافذة من أول الصف
        while ($queues[$card] !== [] && $queues[$card][0] <= $ts - $windowSeconds) {
            array_shift($queues[$card]);
        }

        $queues[$card][] = $tx['ts'];

        if (count($queues[$card]) > $limit && !isset($flagged[$card])) {
            $flagged[$card] = true;
        }
    }

    return array_keys($flagged);
}

// ---------- تجربة ----------
$base = strtotime('2026-11-27 12:00:00');
$txs = [];
// كارت A: 6 عمليات في 5 دقايق => مشبوه
for ($i = 0; $i < 6; $i++) {
    $txs[] = ['card' => 'A', 'ts' => $base + $i * 60];
}
// كارت B: 6 عمليات على مدار ساعة => سليم
for ($i = 0; $i < 6; $i++) {
    $txs[] = ['card' => 'B', 'ts' => $base + $i * 600];
}
// ترتيب مدمج بالوقت زي ما البنك بيبعت
usort($txs, fn($a, $b) => $a['ts'] <=> $b['ts']);
print_r(suspiciousCards($txs));
/* المتوقع: ['A'] بس */
