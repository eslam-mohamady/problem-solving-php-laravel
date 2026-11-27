<?php
/**
 * الدرس 5 - مسألة 22: الـ saga للطلب والدفع والشحن
 *
 * القصة: الطلب والدفع والشحن في 3 خدمات منفصلة، ولما الشحن فشل
 * الفلوس فضلت متخصومة.
 *
 * الحل: الـ Saga — كل خطوة ليها "عملية تعويض" (compensation) بترجعها:
 *   إنشاء طلب   <-> إلغاء الطلب
 *   خصم الدفع   <-> رد المبلغ (refund)
 *   بدء الشحن   <-> إلغاء الشحنة
 * لو خطوة فشلت، ننفذ التعويضات بالترتيب العكسي لكل اللي نجح قبلها.
 *
 * حالة الـ saga بتتحفظ في جدول بعد كل خطوة، عشان لو السيرفر وقع
 * نعرف وصلنا لفين ونكمل (أو نعوض) من نفس النقطة.
 */

class Saga
{
    private array $log = []; // سجل الخطوات اللي نجحت (في الحقيقة: جدول saga_state)

    public function run(array $steps): string
    {
        $completed = [];
        foreach ($steps as $name => $step) {
            try {
                $step['do']();
                $completed[] = $name;
                $this->log[] = "نجحت: $name"; // يتحفظ في الداتابيز
            } catch (Throwable $e) {
                // فشلت خطوة: عوض كل اللي نجح بالترتيب العكسي
                foreach (array_reverse($completed) as $doneName) {
                    $steps[$doneName]['undo']();
                    $this->log[] = "اتعوضت: $doneName";
                }
                return "فشلت خطوة $name: {$e->getMessage()} — وكل اللي قبلها اتعوض";
            }
        }
        return "الـ saga خلصت بنجاح";
    }

    public function log(): array
    {
        return $this->log;
    }
}

// ---------- تجربة: الشحن هيفشل ----------
$state = ['order' => false, 'paid' => false, 'shipped' => false];
$saga = new Saga();
$result = $saga->run([
    'order' => [
        'do'   => function () use (&$state) { $state['order'] = true; },
        'undo' => function () use (&$state) { $state['order'] = false; }, // إلغاء الطلب
    ],
    'payment' => [
        'do'   => function () use (&$state) { $state['paid'] = true; },
        'undo' => function () use (&$state) { $state['paid'] = false; },  // refund
    ],
    'shipping' => [
        'do'   => function () { throw new RuntimeException('شركة الشحن مش بترد'); },
        'undo' => function () {}, // مش هتوصل
    ],
]);

echo $result, "\n";
print_r($saga->log());
print_r($state); // كل حاجة رجعت زي الأول: مفيش فلوس متخصومة من غير شحن
