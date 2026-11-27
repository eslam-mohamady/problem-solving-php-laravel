<?php
/**
 * الدرس 8 - مسألة 39: الـ distributed lock لمنع الحجز المزدوج
 *
 * القصة: اتنين حجزوا نفس الكرسي في نفس اللحظة من سيرفرين مختلفين.
 * الـ lock المحلي (في نفس السيرفر) مش بيحمي من سيرفر تاني.
 *
 * الحل: lock موزع (Redis مثلًا):
 * 1) SET key token NX EX 30 — يعني: "حط القيمة لو المفتاح مش موجود"
 *    بشكل atomic. اللي ياخد الـ SET بنجاح هو صاحب الـ lock.
 * 2) الـ token قيمة عشوائية لكل محاولة: عشان محدش يفك lock غيره.
 * 3) المهلة (EX 30): لو صاحب الـ lock وقع، الـ lock يفك نفسه.
 * 4) الفك بيكون بمقارنة الـ token قبل المسح (Lua script في Redis).
 */

// ---------- محاكاة Redis بـ PHP ----------
class FakeRedis
{
    private array $store = []; // key => ['token' => ..., 'expires_at' => ...]

    // محاكاة: SET key token NX EX ttl — atomic في Redis الحقيقي
    public function setNx(string $key, string $token, int $ttl): bool
    {
        $this->sweepExpired();
        if (isset($this->store[$key])) {
            return false; // المفتاح موجود: حد تاني ماسك الـ lock
        }
        $this->store[$key] = ['token' => $token, 'expires_at' => time() + $ttl];
        return true;
    }

    // الفك الآمن: نمسح بس لو احنا صاحب الـ token
    public function releaseIfOwner(string $key, string $token): bool
    {
        $this->sweepExpired();
        if (($this->store[$key]['token'] ?? null) === $token) {
            unset($this->store[$key]);
            return true;
        }
        return false;
    }

    private function sweepExpired(): void
    {
        foreach ($this->store as $k => $v) {
            if ($v['expires_at'] <= time()) unset($this->store[$k]); // صاحبه وقع؟ يفك لوحده
        }
    }
}

function bookSeat(FakeRedis $redis, int $seatId, string $who): string
{
    $token = bin2hex(random_bytes(8)); // هوية المحاولة دي
    if (!$redis->setNx("lock:seat:$seatId", $token, 30)) {
        return "$who: الكرسي $seatId محجوز دلوقتي، جرب بعدين";
    }
    try {
        // هنا الشغل الفعلي: إنشاء الحجز في الداتابيز
        return "$who: حجز الكرسي $seatId بنجاح";
    } finally {
        $redis->releaseIfOwner("lock:seat:$seatId", $token); // فك آمن مهما حصل
    }
}

$redis = new FakeRedis();
echo bookSeat($redis, 15, 'أحمد'), "\n";
echo bookSeat($redis, 15, 'سارة'), "\n"; // بعد ما أحمد فك: ينجح
/* ملاحظة مهمة: لو الحجز فيه unique constraint في الداتابيز على seat_id،
   الـ constraint أبسط وأضمن من أي lock — استخدمه الأول. */
