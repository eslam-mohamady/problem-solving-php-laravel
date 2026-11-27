<?php
/**
 * الدرس 2 - مسألة 9: تقرير الـ Pivot
 *
 * القصة: مدير مبيعات عايز تقرير pivot: منتجات في الصفوف وشهور في الأعمدة.
 *
 * المطلوب: من عمليات (منتج، شهر، مبلغ) نرجع جدول خلاياه مجموع المبيعات
 * (الخلية الفاضية صفر)، مع صف إجمالي وعمود إجمالي.
 * الشهور مش معروفة مقدمًا.
 *
 * الفكرة (من الصفر):
 * 1) لفة واحدة نجمع فيها المجاميع في خريطة: product => month => sum،
 *    ونسجل كل الشهور اللي ظهرت.
 * 2) نبني الجدول: صف لكل منتج وعمود لكل شهر، والفاضي صفر.
 * 3) نحسب الإجماليات من نفس الخريطة.
 */

function pivotReport(array $sales): array
{
    $cells = [];   // product => month => مجموع
    $months = [];  // month => true (عشان نعرف الأعمدة)

    foreach ($sales as $s) {
        $p = $s['product'];
        $m = $s['month'];
        $months[$m] = true;
        $cells[$p][$m] = ($cells[$p][$m] ?? 0) + $s['amount'];
    }

    $monthList = array_keys($months);
    sort($monthList); // نرتب الشهور عشان الأعمدة تطلع مظبوطة

    $table = [];
    $grandTotal = 0;
    $monthTotals = array_fill_keys($monthList, 0);

    foreach ($cells as $product => $row) {
        $line = ['product' => $product];
        $rowTotal = 0;
        foreach ($monthList as $m) {
            $val = $row[$m] ?? 0; // الخلية الفاضية صفر
            $line[$m] = $val;
            $rowTotal += $val;
            $monthTotals[$m] += $val;
        }
        $line['total'] = $rowTotal; // عمود الإجمالي
        $grandTotal += $rowTotal;
        $table[] = $line;
    }

    // صف الإجمالي في الآخر
    $totalRow = ['product' => 'TOTAL'];
    foreach ($monthList as $m) {
        $totalRow[$m] = $monthTotals[$m];
    }
    $totalRow['total'] = $grandTotal;
    $table[] = $totalRow;

    return $table;
}

// ---------- تجربة ----------
$sales = [
    ['product' => 'شاورما', 'month' => '2026-10', 'amount' => 100],
    ['product' => 'شاورما', 'month' => '2026-11', 'amount' => 150],
    ['product' => 'برجر',   'month' => '2026-11', 'amount' => 200],
];
print_r(pivotReport($sales));
/* المتوقع:
   شاورما: 10=100, 11=150, total=250
   برجر:   10=0,   11=200, total=200
   TOTAL:  10=100, 11=350, total=450
*/
