<?php
/**
 * الدرس 10 - مسألة 48: bug المناطق الزمنية والـ DST في الفواتير
 *
 * القصة: عملاء اتحاسبوا على يوم زيادة في آخر الشهر،
 * واتفاتتهم ساعة في تغيير التوقيت الصيفي.
 *
 * الأسباب:
 * - تخزين الأوقات بالتوقيت المحلي بدل UTC: لما التوقيت يتغير
 *   (DST) نفس اللحظة المحلية تتكرر أو تختفي.
 * - حساب "آخر الشهر" بتوقيت السيرفر مش بتوقيت العميل.
 *
 * القواعد الصح:
 * 1) خزّن دايمًا UTC في الداتابيز.
 * 2) حوّل للتوقيت المحلي عند العرض فقط.
 * 3) حدود الشهر تتحسب بتوقيت العميل وبعدين تتحول لـ UTC للاستعلام.
 */

// ---------- تطبيق ----------
date_default_timezone_set('UTC'); // السيرفر كله UTC

// حدود شهر نوفمبر 2026 بتوقيت عميل في القاهرة
function monthBoundsForCustomer(string $customerTz, int $year, int $month): array
{
    $tz = new DateTimeZone($customerTz);
    // بداية الشهر ونهايته بتوقيت العميل
    $start = new DateTimeImmutable("$year-$month-01 00:00:00", $tz);
    $end = $start->modify('last day of this month')->setTime(23, 59, 59);
    // نحولهم لـ UTC عشان نستعلم بيهم في الداتابيز
    return [
        $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        $end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    ];
}

[$from, $to] = monthBoundsForCustomer('Africa/Cairo', 2026, 11);
echo "حدود الشهر بـ UTC: من $from إلى $to\n";
// لاحظ: البداية 30 أكتوبر 22:00 UTC لأن القاهرة UTC+2 — لو حسبناها
// UTC مباشرة كنا هناخد يوم من شهر تاني (ده كان الـ bug!)

// العرض: حوّل للمحلي في آخر لحظة بس
$storedUtc = new DateTimeImmutable('2026-11-27 22:30:00', new DateTimeZone('UTC'));
echo "للعرض في القاهرة: ", $storedUtc->setTimezone(new DateTimeZone('Africa/Cairo'))->format('Y-m-d H:i'), "\n";

/* اختبارات الـ DST المطلوبة: لحظة تقديم الساعة ولحظة تأخيرها،
   وتاريخ آخر الشهر عند عميل في توقيت بعيد عن السيرفر.
   في Laravel: Carbon::parse($date, 'Africa/Cairo')->utc() */
