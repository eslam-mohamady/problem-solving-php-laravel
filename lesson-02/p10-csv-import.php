<?php
/**
 * الدرس 2 - مسألة 10: استيراد CSV بدون رفض الملف كله
 *
 * القصة: عميل بيرفع CSV فيه 20 ألف مستخدم، والنسخة الأولى كانت
 * بترفض الملف كله لو صف واحد غلط.
 *
 * المطلوب: import يحفظ الصفوف السليمة حتى لو فيه صفوف إيميلها غلط
 * أو مكرر مع الداتابيز، ويرجع تقرير: كام صف اتضاف، وكام اترفض
 * مع رقم السطر والسبب. الملف كبير ومينفعش يتحمل كله في الذاكرة.
 *
 * الفكرة (من الصفر):
 * - نقرأ الملف سطر سطر بـ fgets/fgetcsv بدل file_get_contents:
 *   الذاكرة تفضل ثابتة مهما كان حجم الملف.
 * - كل صف يتفحص لوحده: صح يتحفظ، غلط يتسجل في التقرير ونكمل.
 * - الداتابيز هنا محاكاة بـ array عشان المثال يشتغل لوحده.
 */

function importUsersCsv(string $csvPath, array &$db): array
{
    $report = ['added' => 0, 'rejected' => []];
    $handle = fopen($csvPath, 'r');
    $lineNo = 0;

    // نلف سطر سطر: الذاكرة ثابتة مهما كبر الملف
    while (($line = fgets($handle)) !== false) {
        $lineNo++;
        $line = trim($line);
        if ($line === '') continue; // سطر فاضي: نتجاهله

        // الصيغة المتوقعة: name,email
        $parts = explode(',', $line);
        if (count($parts) !== 2) {
            $report['rejected'][] = ['line' => $lineNo, 'reason' => 'صيغة غلط: المفروض name,email'];
            continue;
        }
        [$name, $email] = array_map('trim', $parts);

        // فحص الإيميل
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $report['rejected'][] = ['line' => $lineNo, 'reason' => "إيميل غلط: $email"];
            continue;
        }

        // فحص التكرار مع اللي في الداتابيز
        if (isset($db[$email])) {
            $report['rejected'][] = ['line' => $lineNo, 'reason' => "إيميل مكرر: $email"];
            continue;
        }

        // صف سليم: يتحفظ
        $db[$email] = ['name' => $name, 'email' => $email];
        $report['added']++;
    }

    fclose($handle);
    return $report;
}

// ---------- تجربة ----------
// نعمل ملف CSV مؤقت للتجربة
$csv = "/tmp/test-users.csv";
file_put_contents($csv, "أحمد,ahmed@mail.com\nسارا,sara@mail.com\nإيميل غلط,not-an-email\nمكرر,ahmed@mail.com\n");
$db = ['existing@mail.com' => ['name' => 'قديم', 'email' => 'existing@mail.com']];
print_r(importUsersCsv($csv, $db));
/* المتوقع: added=2 (أحمد وسارا)، مرفوض سطر 3 (إيميل غلط) وسطر 4 (مكرر) */
