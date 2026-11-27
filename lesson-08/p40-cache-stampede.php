<?php
/**
 * الدرس 8 - مسألة 40: حماية من الـ cache stampede
 *
 * القصة: كاش الصفحة الرئيسية انتهى، و 3000 طلب حسبوه في نفس اللحظة
 * ووقعوا الداتابيز.
 *
 * الحل بـ 3 طبقات:
 * 1) Lock على إعادة الحساب: أول طلب يلاقي الكاش فاضي ياخد lock
 *    ويحسب، والباقي يستنى/ياخد القيمة القديمة.
 * 2) Stale-while-revalidate: نخزن القيمة مع وقت انتهاء "منطقي" أبكر
 *    من انتهائها الفعلي. اللي يلاقيها منتهية منطقيًا يعيد الحساب،
 *    والباقي ياخد القديمة لحد ما الجديدة تجهز.
 * 3) Jitter في أوقات الانتهاء: بدل ما كل المفاتيح تنتهي في نفس
 *    اللحظة، نضيف عشوائية ±10% فالانتهاءات تتوزع.
 */

class StampedeSafeCache
{
    private array $store = [];   // key => ['value', 'stale_at', 'expires_at']
    private array $locks = [];   // key => true
    public int $dbCalls = 0;     // عداد: كام مرة حسبنا فعليًا

    // valueComputer: الدالة الغالية (زي query الداتابيز)
    public function remember(string $key, int $ttl, callable $valueComputer): mixed
    {
        $now = time();
        $entry = $this->store[$key] ?? null;

        // موجودة وطازجة: رجعها فورًا
        if ($entry && $now < $entry['stale_at']) {
            return $entry['value'];
        }

        // منتهية منطقيًا: حد لازم يعيد الحساب
        if (!isset($this->locks[$key])) {
            $this->locks[$key] = true; // أول واحد بس ياخد الـ lock
            try {
                $this->dbCalls++;
                $value = $valueComputer();
                // jitter: انتهاء عشوائي بين 90% و110% من الـ ttl
                $jitteredTtl = (int) ($ttl * (0.9 + mt_rand(0, 20) / 100));
                $this->store[$key] = [
                    'value' => $value,
                    'stale_at' => $now + $jitteredTtl,        // الانتهاء المنطقي
                    'expires_at' => $now + $jitteredTtl * 2,  // الفعلي (للـ stale)
                ];
                return $value;
            } finally {
                unset($this->locks[$key]);
            }
        }

        // حد تاني بيحسب: قدّم القيمة القديمة لو لسه صالحة فعليًا
        if ($entry && $now < $entry['expires_at']) {
            return $entry['value']; // stale-while-revalidate
        }
        // مفيش ولا قديمة: استنى شوية وحاول تاني (في الحقيقة: usleep)
        return $valueComputer();
    }
}

// ---------- تجربة ----------
$cache = new StampedeSafeCache();
$expensiveQuery = fn() => 'نتيجة غالية من الداتابيز';

echo $cache->remember('homepage', 60, $expensiveQuery), "\n"; // حسبها
echo $cache->remember('homepage', 60, $expensiveQuery), "\n"; // من الكاش
echo $cache->remember('homepage', 60, $expensiveQuery), "\n"; // من الكاش
echo "عدد المرات اللي الداتابيز اتضربت فيها: {$cache->dbCalls}\n"; // 1 بس!
