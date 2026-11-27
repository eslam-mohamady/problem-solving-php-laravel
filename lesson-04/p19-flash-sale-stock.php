<?php
/**
 * الدرس 4 - مسألة 19: بيع أكتر من المخزون في الـ flash sale
 *
 * القصة: منتج عليه 100 قطعة، اتباع 140، لأن آلاف الطلبات قرت نفس المخزون.
 *
 * الحل من الصفر: حجز (reservation) بخصم atomic + مهلة للحجز.
 * 1) الخصم من المخزون يحصل بـ UPDATE شرطي (WHERE stock >= qty):
 *    مستحيل نبيع أكتر من المتاح.
 * 2) الحجز مش بيع نهائي: له مهلة 10 دقايق. لو الدفع ما تمش،
 *    job بيرجع القطع للمخزون تلقائيًا.
 * 3) للضغط العالي جدًا: Redis DECRBY أسرع من الداتابيز، وبعد الدفع
 *    الناجح بنسجل في الداتابيز.
 */

class Stock
{
    public function __construct(private int $available) {}
    private array $reservations = []; // id => ['qty' => n, 'expires_at' => ts]
    private int $nextId = 1;

    // الخطوة الذرية: حجز لو متاح
    public function reserve(int $qty): ?int
    {
        $this->releaseExpired(); // نضيف أي حجوزات منتهية الأول
        if ($this->available >= $qty) {
            $this->available -= $qty; // في الحقيقة: UPDATE ... WHERE stock >= qty
            $id = $this->nextId++;
            $this->reservations[$id] = ['qty' => $qty, 'expires_at' => time() + 600];
            return $id; // رقم الحجز، العميل يدفع بيه
        }
        return null; // خلص المخزون
    }

    // الدفع نجح: الحجز يبقى بيع نهائي
    public function confirm(int $reservationId): bool
    {
        if (!isset($this->reservations[$reservationId])) return false;
        unset($this->reservations[$reservationId]);
        return true;
    }

    // حجوزات انتهت مهلتها: ترجع للمخزون
    public function releaseExpired(): void
    {
        foreach ($this->reservations as $id => $r) {
            if ($r['expires_at'] <= time()) {
                $this->available += $r['qty'];
                unset($this->reservations[$id]);
            }
        }
    }

    public function available(): int
    {
        return $this->available;
    }
}

$stock = new Stock(100);
$r1 = $stock->reserve(60);  // حجز 60
$r2 = $stock->reserve(50);  // مرفوض: فاضل 40 بس
$r3 = $stock->reserve(40);  // حجز آخر 40
var_dump([$r1, $r2, $r3]);  // 1, null, 2
$stock->confirm($r1);       // الدفع لـ 60 تم
echo "المتاح الآن: ", $stock->available(), "\n"; // 0، ومفيش oversell
