<?php
/**
 * الدرس 4 - مسألة 20: معالج الـ webhook الـ idempotent
 *
 * القصة: بوابة الدفع بعتت نفس الـ webhook أربع مرات،
 * والعميل اتشحن له الطلب 4 مرات.
 *
 * الحل من الصفر:
 * 1) كل event ليها id فريد من البوابة. نحفظه في جدول عليه unique:
 *    أول مرة تتسجل وتتعالج، التكرار بينزل على الـ unique ومرفوض.
 * 2) الأحداث ممكن توصل بترتيب غلط (paid قبل created مثلًا):
 *    نخزن الحالة، والحدث اللي جه بدري يتسجل كـ pending ويتعالج لما
 *    السابق يوصل، أو نتجاهله لو الحالة الحالية أحدث.
 * 3) نرد 200 بسرعة للبوابة عشان متعيدش الإرسال.
 */

class WebhookHandler
{
    private array $processed = [];  // event_id => نتيجة المعالجة
    private array $orderState = []; // order_id => الحالة الحالية
    // ترتيب الحالات: الرقم الأكبر = أحدث
    private array $rank = ['created' => 1, 'paid' => 2, 'shipped' => 3];

    public function handle(string $eventId, string $orderId, string $type): string
    {
        // idempotency: نفس الـ event ماتعالجش مرتين
        if (isset($this->processed[$eventId])) {
            return "تم تجاهلها: الحدث $eventId اتعالج قبل كده";
        }

        // ترتيب غلط: حدث أقدم من الحالة الحالية يتجاهل
        $current = $this->orderState[$orderId] ?? null;
        if ($current !== null && $this->rank[$type] <= $this->rank[$current]) {
            $this->processed[$eventId] = true; // سجلناه عشان لو اتبعت تاني
            return "تم تجاهلها: الطلب $orderId أصلاً في حالة أحدث ($current)";
        }

        // المعالجة الفعلية (هنا بنغير الحالة بس — في الحقيقة: شحن، إيميل...)
        $this->orderState[$orderId] = $type;
        $this->processed[$eventId] = true;
        return "اتعالجت: الطلب $orderId بقى $type";
    }
}

$h = new WebhookHandler();
echo $h->handle('e1', 'ORD-1', 'created'), "\n"; // اتعالجت
echo $h->handle('e2', 'ORD-1', 'paid'), "\n";    // اتعالجت
echo $h->handle('e2', 'ORD-1', 'paid'), "\n";    // تجاهل: مكرر
echo $h->handle('e3', 'ORD-1', 'created'), "\n"; // تجاهل: ترتيب غلط
echo $h->handle('e4', 'ORD-1', 'shipped'), "\n"; // اتعالجت
/* المتوقع: الشحن حصل مرة واحدة بس مهما البوابة عيدت */
