<?php
/**
 * الدرس 7 - مسألة 35: جدولة الفترات لتوزيع السواقين
 *
 * القصة: شركة عندها طلبات توصيل بمواعيد بداية ونهاية
 * وعدد سواقين محدود.
 *
 * المطلوب: أقل عدد سواقين يغطي كل الطلبات + توزيع كل طلب على سواق.
 *
 * الفكرة (من الصفر):
 * أقل عدد سواقين = أقصى عدد طلبات متداخلة في نفس اللحظة.
 * نمشي على الأحداث (بدايات ونهايات) مرتبة بالوقت:
 * - بداية طلب: نحتاج سواق زيادة.
 * - نهاية طلب: سواق اتحرر.
 * للتوزيع: نحتفظ بقائمة السواقين الفاضيين، وكل طلب جديد ياخد
 * أول سواق فاضي، أو سواق جديد لو مفيش.
 */

function assignDrivers(array $jobs): array
{
    // نرتب الطلبات بوقت البداية
    usort($jobs, fn($a, $b) => $a['start'] <=> $b['start']);

    $freeDrivers = [];     // أرقام سواقين فاضيين
    $driverEnd = [];       // سواق => وقت ما يفضى
    $assignments = [];     // طلب => سواق
    $nextDriver = 1;

    foreach ($jobs as $job) {
        // حرر أي سواق خلص قبل بداية الطلب ده
        foreach ($driverEnd as $d => $end) {
            if ($end <= $job['start']) {
                $freeDrivers[] = $d;
                unset($driverEnd[$d]);
            }
        }

        if ($freeDrivers !== []) {
            $driver = array_pop($freeDrivers); // فيه سواق فاضي
        } else {
            $driver = $nextDriver++;           // محتاجين سواق جديد
        }

        $driverEnd[$driver] = $job['end'];
        $assignments[$job['id']] = $driver;
    }

    return [
        'drivers_needed' => $nextDriver - 1,
        'assignments' => $assignments,
    ];
}

// ---------- تجربة ----------
$jobs = [
    ['id' => 'طلب1', 'start' => 9,  'end' => 11],
    ['id' => 'طلب2', 'start' => 10, 'end' => 12], // متداخل مع 1
    ['id' => 'طلب3', 'start' => 11, 'end' => 13], // يقدر ياخد سواق طلب1
    ['id' => 'طلب4', 'start' => 12, 'end' => 14],
];
print_r(assignDrivers($jobs));
/* المتوقع: سواقين بس:
   طلب1 -> سواق1، طلب2 -> سواق2، طلب3 -> سواق1، طلب4 -> سواق2
*/
