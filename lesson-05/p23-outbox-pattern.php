<?php
/**
 * الدرس 5 - مسألة 23: الـ outbox pattern للـ events
 *
 * القصة: الطلب اتحفظ بس الـ event ما اتبعتش للـ queue
 * (السيرفر وقع بين العمليتين)، فالمخزن ما عرفش يجهز الطلب.
 *
 * المشكلة: مفيش طريقة تضمن "حفظ في الداتابيز" و"إرسال للـ queue"
 * مع بعض كعملية واحدة — مفيش transaction بين الاتنين.
 *
 * الحل: الـ Outbox
 * 1) بدل ما نبعت للـ queue مباشرة، نحفظ الـ event في جدول outbox
 *    جوه نفس الـ transaction بتاعة الطلب: يتثبتوا مع بعض أو يرجعوا مع بعض.
 * 2) عامل منفصل (relay) يقرأ الأحداث غير المنشورة ويبعتها للـ queue
 *    ويعلمها published. ضمان at-least-once: لو وقع بعد الإرسال قبل
 *    التعليم، هيبعتها تاني — عادي.
 * 3) عشان كده المستقبل لازم يتعامل مع التكرار (idempotent - مسألة 20).
 */

// ---------- محاكاة ----------
class Outbox
{
    public array $orders = [];
    public array $events = [];   // جدول outbox: ['id', 'type', 'payload', 'published']
    private int $nextEventId = 1;

    // إنشاء طلب + حدثه في "نفس الـ transaction"
    public function createOrder(int $userId, int $total): int
    {
        // DB::transaction(function () {
        $orderId = count($this->orders) + 1;
        $this->orders[$orderId] = ['user' => $userId, 'total' => $total];
        $this->events[] = [
            'id' => $this->nextEventId++,
            'type' => 'order.created',
            'payload' => ['order_id' => $orderId],
            'published' => false,
        ];
        // });
        return $orderId;
    }

    // الـ relay: بينشر الأحداث المعلّقة (بيشتغل كل ثانية مثلًا بـ cron)
    public function relay(callable $publish): int
    {
        $sent = 0;
        foreach ($this->events as &$event) {
            if (!$event['published']) {
                $publish($event); // بعت للـ queue
                $event['published'] = true;
                $sent++;
            }
        }
        return $sent;
    }
}

$outbox = new Outbox();
$outbox->createOrder(1, 500);
$outbox->createOrder(2, 300);

// المستقبل (المخزن): idempotent — بيتجاهل الرسالة المكررة
$received = [];
$consumer = function (array $event) use (&$received) {
    $key = $event['id'];
    if (isset($received[$key])) return; // مكررة: تجاهل
    $received[$key] = true;
    echo "المخزن استلم: {$event['type']} للطلب {$event['payload']['order_id']}\n";
};

$sent = $outbox->relay($consumer);
echo "اتنشر $sent حدث\n";
$sent2 = $outbox->relay($consumer); // مفيش جديد: 0
echo "المرة التانية اتنشر $sent2 حدث\n";
