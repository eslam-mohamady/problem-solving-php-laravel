<?php
/**
 * الدرس 8 - مسألة 36: ملف CSV بـ 5 مليون صف بالـ generators
 *
 * القصة: استيراد ملف 5 مليون صف بيوقع بـ Allowed memory size exhausted.
 *
 * الحل: الـ Generator.
 * الدالة العادية بترجع كل النتايج مرة واحدة (تتخزن كلها في الذاكرة).
 * الـ generator بيرجع صف واحد كل مرة بـ yield: الذاكرة ثابتة
 * مهما كان حجم الملف.
 */

// قارئ الملف: بيرجع سطر سطر من غير ما يحمل الملف كله
function readRows(string $path): Generator
{
    $handle = fopen($path, 'r');
    $lineNo = 0;
    while (($line = fgets($handle)) !== false) {
        $lineNo++;
        // نرجع رقم السطر معاه: ده اللي بيخلّينا نكمل بعد انقطاع
        yield $lineNo => str_getcsv(trim($line), ',', '"', '');
    }
    fclose($handle);
}

// محوّل: بياخد صفوف ويرجعها متنضفة (generator هو كمان)
function transformRows(Generator $rows): Generator
{
    foreach ($rows as $lineNo => $row) {
        if (count($row) !== 2 || !filter_var($row[1], FILTER_VALIDATE_EMAIL)) {
            continue; // صف غلط: نتخطاه
        }
        yield $lineNo => ['name' => trim($row[0]), 'email' => strtolower(trim($row[1]))];
    }
}

// الحفظ على دفعات + حفظ التقدم عشان الاستكمال
function importLargeCsv(string $path, string $progressFile): void
{
    // نكمل من آخر سطر وصلناه لو فيه انقطاع سابق
    $startAfter = file_exists($progressFile) ? (int) file_get_contents($progressFile) : 0;
    $batch = [];
    $saved = 0;

    foreach (transformRows(readRows($path)) as $lineNo => $clean) {
        if ($lineNo <= $startAfter) continue; // اتحفظ قبل كده
        $batch[] = $clean;

        if (count($batch) === 1000) {
            // في الحقيقة: insert جماعي للدفعة دي
            $saved += count($batch);
            file_put_contents($progressFile, $lineNo); // نحفظ التقدم
            $batch = []; // الذاكرة بتتفضى بعد كل دفعة
            echo "اتحفظ $saved صف لحد سطر $lineNo\n";
        }
    }
    if ($batch !== []) {
        $saved += count($batch);
        file_put_contents($progressFile, $lineNo ?? $startAfter);
    }
    echo "خلصنا: $saved صف اتحفظوا بذاكرة ثابتة\n";
}

// ---------- تجربة ----------
$csv = '/tmp/big.csv';
file_put_contents($csv, "أحمد,ahmed@mail.com\nسارا,sara@mail.com\nغلط,not-an-email\n");
importLargeCsv($csv, '/tmp/big.progress');
unlink('/tmp/big.progress');
