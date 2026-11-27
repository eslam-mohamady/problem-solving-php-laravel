<?php
/**
 * الدرس 7 - مسألة 32: أقصر مسار لتوصيل الطلبات (Dijkstra)
 *
 * القصة: تطبيق توصيل عايز أسرع طريق بين مطعم وعميل على شبكة شوارع
 * بأوقات مختلفة.
 *
 * المطلوب: Dijkstra بـ priority queue، ويرجع المسار نفسه مش بس الزمن،
 * ويتعامل مع حالة عدم وجود طريق.
 *
 * الفكرة (من الصفر):
 * 1) كل مكان ليه "أقل وقت وصلناه لحد دلوقتي"، بيبدأ بلا نهاية.
 * 2) نبدأ من المطعم (وقته صفر)، وكل مرة ناخد المكان صاحب أقل وقت
 *    ونجرب نحسّن جيرانه.
 * 3) نسجل "وصلنا منين" لكل مكان عشان نرجع المسار في الآخر.
 */

function dijkstra(array $graph, string $start, string $goal): array
{
    $dist = [$start => 0];        // مكان => أقل وقت
    $prev = [];                   // مكان => جينا منين
    $todo = [[0, $start]];        // priority queue بسيطة: [وقت, مكان]

    while ($todo !== []) {
        // ناخد أقل عنصر (في الكود الحقيقي: SplPriorityQueue أو min-heap)
        usort($todo, fn($a, $b) => $a[0] <=> $b[0]);
        [$time, $place] = array_shift($todo);

        if ($place === $goal) break;
        if ($time > ($dist[$place] ?? PHP_INT_MAX)) continue; // نسخة قديمة، تجاهل

        foreach ($graph[$place] ?? [] as $neighbor => $weight) {
            $newTime = $time + $weight;
            if ($newTime < ($dist[$neighbor] ?? PHP_INT_MAX)) {
                $dist[$neighbor] = $newTime;
                $prev[$neighbor] = $place;
                $todo[] = [$newTime, $neighbor];
            }
        }
    }

    if (!isset($dist[$goal])) {
        return ['time' => null, 'path' => []]; // مفيش طريق
    }

    // نرجع المسار: من الهدف للبداية ونعكسه
    $path = [];
    for ($at = $goal; $at !== null; $at = $prev[$at] ?? null) {
        $path[] = $at;
    }
    return ['time' => $dist[$goal], 'path' => array_reverse($path)];
}

// ---------- تجربة ----------
// شبكة شوارع: مكان => [جار => دقايق]
$city = [
    'مطعم'    => ['شارع أ' => 5, 'شارع ب' => 2],
    'شارع ب'  => ['ميدان' => 2],
    'شارع أ'  => ['ميدان' => 10],
    'ميدان'   => ['عميل' => 3],
    'عميل'    => [],
];
$r = dijkstra($city, 'مطعم', 'عميل');
echo "أسرع طريق: ", implode(' -> ', $r['path']), " ({$r['time']} دقيقة)\n";
// المتوقع: مطعم -> شارع ب -> ميدان -> عميل (7 دقايق)
