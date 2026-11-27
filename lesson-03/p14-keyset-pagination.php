<?php
/**
 * الدرس 3 - مسألة 14: الـ pagination على 50 مليون صف
 *
 * القصة: صفحة الـ logs بتستخدم OFFSET والصفحات البعيدة بتاخد دقايق.
 *
 * ليه OFFSET بطيء؟ OFFSET 1000000 LIMIT 20 معناها:
 * الداتابيز بتقرأ مليون صف وترميهم عشان توصل لصفحتك. كل ما تبعد أبطأ.
 *
 * الحل: Keyset (Cursor) Pagination
 * بدل "عدّي أول مليون" نقول "هات اللي بعد آخر صف شفته":
 *   WHERE (created_at, id) < (آخر created_at شفناها, آخر id شفناه)
 *   ORDER BY created_at DESC, id DESC
 *   LIMIT 20
 * الداتابيز بتستخدم الـ index وتوصل للصفحة في نفس الوقت مهما بعدت.
 *
 * ليه بنضيف id؟ عشان صفوف كتير ممكن يكون ليها نفس created_at،
 * والـ id يضمن ترتيب ثابت ومفيش صف يضيع أو يتكرر.
 */

// ---------- محاكاة بـ PHP ----------
// جدول logs: مترتب created_at DESC, id DESC
$logs = [
    ['id' => 100, 'created_at' => '2026-11-27 10:00:00'],
    ['id' => 99,  'created_at' => '2026-11-27 09:59:00'],
    ['id' => 98,  'created_at' => '2026-11-27 09:59:00'], // نفس التوقيت
    ['id' => 97,  'created_at' => '2026-11-27 09:58:00'],
    ['id' => 96,  'created_at' => '2026-11-27 09:57:00'],
    ['id' => 95,  'created_at' => '2026-11-27 09:56:00'],
];
$pageSize = 2;

function nextPage(array $logs, ?array $cursor, int $size): array
{
    $page = [];
    foreach ($logs as $row) {
        if ($cursor !== null) {
            // شرط الـ keyset: اللي أقدم من المؤشر (بالترتيب المركب)
            $older = ($row['created_at'] < $cursor['created_at'])
                || ($row['created_at'] === $cursor['created_at'] && $row['id'] < $cursor['id']);
            if (!$older) continue;
        }
        $page[] = $row;
        if (count($page) === $size) break;
    }
    // المؤشر الجديد = آخر صف في الصفحة
    $nextCursor = $page ? end($page) : null;
    return ['rows' => $page, 'cursor' => $nextCursor];
}

// صفحة 1
$r1 = nextPage($logs, null, $pageSize);
echo "صفحة 1: ", implode(',', array_column($r1['rows'], 'id')), "\n"; // 100,99
// صفحة 2 (بالمؤشر مش بـ offset)
$r2 = nextPage($logs, $r1['cursor'], $pageSize);
echo "صفحة 2: ", implode(',', array_column($r2['rows'], 'id')), "\n"; // 98,97
// صفحة 3
$r3 = nextPage($logs, $r2['cursor'], $pageSize);
echo "صفحة 3: ", implode(',', array_column($r3['rows'], 'id')), "\n"; // 96,95

/* في Laravel:
   Log::orderByDesc('created_at')->orderByDesc('id')
      ->cursorPaginate(20); // جاهزة! بتستخدم نفس الفكرة بالظبط
   والصفحة السابقة/التالية بترجع من الـ cursor links الجاهزة.
*/
