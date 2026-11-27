<?php
/**
 * الدرس 1 - مسألة 5: مطابقة الفواتير والدفعات
 *
 * القصة: أرقام المحاسبة مش بتطابق في آخر الشهر.
 *
 * المطلوب: دالة تاخد فواتير ودفعات (كل واحد فيه reference ومبلغ) وترجع:
 *   - فواتير اتدفعت بالظبط
 *   - دفعات ملهاش فاتورة
 *   - فواتير مش مدفوعة
 * لحد مليون سجل، والمبالغ بالجنيه والقروش.
 *
 * الفكرة (من الصفر):
 * 1) الفلوس ميتعاملش بـ float أبدًا! 0.1 + 0.2 مش بتساوي 0.3 في الكمبيوتر.
 *    نحول كل مبلغ لقروش (عدد صحيح) ونقارن أرقام صحيحة.
 * 2) نبني خريطة (hash map) من الـ reference للمبلغ، وبعدين المطابقة
 *    تبقى بحث مباشر بدل مقارنة كل فاتورة بكل دفعة.
 */

// تحويل "123.45" لقروش: 12345 (عدد صحيح)
function toCents(string $amount): int
{
    return (int) round(((float) $amount) * 100);
}

function reconcile(array $invoices, array $payments): array
{
    // خريطة الفواتير: reference => مبلغ بالقروش
    $invoiceMap = [];
    foreach ($invoices as $inv) {
        $invoiceMap[$inv['ref']] = toCents($inv['amount']);
    }

    $matched = [];         // فواتير اتدفعت بالظبط
    $orphanPayments = [];  // دفعات ملهاش فاتورة أو مبلغها مختلف
    $paidRefs = [];        // عشان نعرف مين اتدفع

    foreach ($payments as $pay) {
        $ref = $pay['ref'];
        $cents = toCents($pay['amount']);
        if (isset($invoiceMap[$ref]) && $invoiceMap[$ref] === $cents) {
            $matched[] = $ref;
            $paidRefs[$ref] = true;
        } else {
            $orphanPayments[] = $pay;
        }
    }

    // الفواتير اللي محصلش عليها دفع مطابق
    $unpaid = [];
    foreach ($invoices as $inv) {
        if (!isset($paidRefs[$inv['ref']])) {
            $unpaid[] = $inv;
        }
    }

    return [
        'matched'          => $matched,
        'orphan_payments'  => $orphanPayments,
        'unpaid_invoices'  => $unpaid,
    ];
}

// ---------- تجربة ----------
$invoices = [
    ['ref' => 'INV-1', 'amount' => '100.50'],
    ['ref' => 'INV-2', 'amount' => '200.00'],
    ['ref' => 'INV-3', 'amount' => '75.25'],
];
$payments = [
    ['ref' => 'INV-1', 'amount' => '100.50'], // مطابق تمامًا
    ['ref' => 'INV-2', 'amount' => '200.01'], // فرق قرش: مش مطابق
    ['ref' => 'INV-9', 'amount' => '50.00'],  // دفعة ملهاش فاتورة
];
print_r(reconcile($invoices, $payments));
/* المتوقع: matched = [INV-1]، orphan = [INV-2 بمبلغ مختلف، INV-9]، unpaid = [INV-2, INV-3] */
