<?php
/**
 * الدرس 3 - مسألة 12: أفضل عميل في كل شهر
 *
 * القصة: الإدارة عايزة تقرير بأكتر عميل صرف في كل شهر في السنة.
 *
 * المطلوب: من جدول orders (customer_id, total, created_at) نرجع
 * صف واحد لكل شهر فيه أفضل عميل ومجموع صرفه، ونعالج التعادل بقاعدة واضحة.
 *
 * الحل بـ SQL (MySQL 8+): window function
 *
 *   WITH monthly AS (
 *     SELECT customer_id,
 *            DATE_FORMAT(created_at, '%Y-%m') AS month,
 *            SUM(total) AS spent
 *     FROM orders
 *     GROUP BY customer_id, month
 *   ),
 *   ranked AS (
 *     SELECT *,
 *       ROW_NUMBER() OVER (PARTITION BY month ORDER BY spent DESC, customer_id ASC) AS rn
 *       -- التعادل: عند نفس المبلغ نختار أصغر customer_id (قاعدة واضحة وثابتة)
 *     FROM monthly
 *   )
 *   SELECT month, customer_id, spent FROM ranked WHERE rn = 1;
 *
 * تحت محاكاة بنفس المنطق بـ PHP نقي عشان تشتغل من غير داتابيز:
 */

$orders = [
    ['customer_id' => 1, 'total' => 100, 'created_at' => '2026-01-15'],
    ['customer_id' => 2, 'total' => 300, 'created_at' => '2026-01-20'],
    ['customer_id' => 1, 'total' => 250, 'created_at' => '2026-02-10'],
    ['customer_id' => 2, 'total' => 250, 'created_at' => '2026-02-11'], // تعادل في فبراير
];

// 1) تجميع صرف كل عميل لكل شهر
$monthly = [];
foreach ($orders as $o) {
    $month = substr($o['created_at'], 0, 7); // '2026-01'
    $key = $month . '|' . $o['customer_id'];
    $monthly[$key] = ($monthly[$key] ?? 0) + $o['total'];
}

// 2) نختار الأعلى لكل شهر، وعند التعادل أصغر customer_id
$best = [];
foreach ($monthly as $key => $spent) {
    [$month, $cid] = explode('|', $key);
    if (!isset($best[$month])
        || $spent > $best[$month]['spent']
        || ($spent === $best[$month]['spent'] && (int)$cid < $best[$month]['customer_id'])) {
        $best[$month] = ['customer_id' => (int)$cid, 'spent' => $spent];
    }
}
ksort($best);
print_r($best);
/* المتوقع:
   2026-01 => عميل 2 (300)
   2026-02 => عميل 1 (250، التعادل انحسم لأصغر id)
*/
