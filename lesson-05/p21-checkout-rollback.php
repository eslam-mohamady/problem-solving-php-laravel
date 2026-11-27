<?php
/**
 * الدرس 5 - مسألة 21: الـ checkout متعدد الخطوات مع rollback
 *
 * القصة: الـ checkout خصم الفلوس وبعدين فشل في حفظ الطلب،
 * فالعميل دفع من غير طلب.
 *
 * القاعدة الذهبية: الـ DB transaction للداتابيز بس!
 * جوه الـ transaction: حجز المخزون + إنشاء الطلب (يتعدوا مع بعض أو يرجعوا مع بعض).
 * بره الـ transaction: خصم الفلوس وإرسال الإيميل (عمليات خارجية مش بتتراجع بـ rollback).
 *
 * الترتيب الصح: الداتابيز الأول، الفلوس الآخر.
 * لو الدفع فشل بعد حفظ الطلب: الطلب يتعلم payment_failed ونرجع المخزون.
 * لو الطلب اتحفظ والدفع تم، الإيميل فشل مش كارثة: يتعاد بـ job.
 */

// ---------- محاكاة ----------
class Checkout
{
    public array $orders = [];
    public int $stock = 10;
    public bool $paymentGatewayDown = false;

    public function checkout(int $userId, int $qty): string
    {
        // ===== جوه الـ transaction: حجز + إنشاء طلب =====
        try {
            // DB::beginTransaction()
            if ($this->stock < $qty) {
                throw new RuntimeException('المخزون مش كفاية');
            }
            $this->stock -= $qty;
            $orderId = count($this->orders) + 1;
            $this->orders[$orderId] = ['user' => $userId, 'qty' => $qty, 'status' => 'pending_payment'];
            // DB::commit() — هنا الطلب اتثبت
        } catch (Throwable $e) {
            // DB::rollBack() — لو أي حاجة فشلت، لا حجز ولا طلب
            return "فشل قبل الدفع: {$e->getMessage()} — مفيش فلوس اتخصمت";
        }

        // ===== بره الـ transaction: الدفع =====
        if ($this->paymentGatewayDown) {
            // الطلب محفوظ بس الدفع فشل: نرجع المخزون ونعلم الطلب
            $this->stock += $qty;
            $this->orders[$orderId]['status'] = 'payment_failed';
            return "الدفع فشل: الطلب $orderId اتلغى والمخزون رجع. العميل متخصمش منه حاجة";
        }
        $this->orders[$orderId]['status'] = 'paid';

        // ===== الإيميل: job منفصل، فشله مش بيوقف الطلب =====
        // SendOrderConfirmation::dispatch($orderId);
        return "نجح: الطلب $orderId اتدفع وهيوصله إيميل تأكيد";
    }
}

$c = new Checkout();
echo $c->checkout(1, 3), "\n";             // نجح
$c->paymentGatewayDown = true;
echo $c->checkout(2, 5), "\n";             // الدفع فشل بعد الحفظ: اتدارك
echo "المخزون: {$c->stock}\n";              // 7: حجز الأولى بس
