<?php
/**
 * الدرس 6 - مسألة 27: التحقق من التوكن وتدويره
 *
 * القصة: توكن اتسرّب وفضل شغال 3 شهور لأن مفيش طريقة لإبطاله.
 *
 * التصميم الصح:
 * 1) Access token عمره قصير (15 دقيقة). لو اتسرّب ضرره محدود.
 * 2) Refresh token عمره أطول (30 يوم) وبيتخزن hash بتاعه في الداتابيز،
 *    فنعرف نبطله في أي لحظة.
 * 3) Rotation: كل استخدام للـ refresh token يطلع واحد جديد ويلغي القديم.
 * 4) Reuse detection: لو حد استخدم refresh token قديم (اتلغى)، ده معناه
 *    إن حد سّرقه — نبطل الجلسة كلها فورًا (كل التوكنات).
 */

class TokenService
{
    private array $sessions = []; // session_id => ['current_token' => hash, 'revoked' => bool]
    private int $nextSession = 1;

    // تسجيل دخول: جلسة جديدة + أول refresh token
    public function login(int $userId): array
    {
        $sid = $this->nextSession++;
        $token = bin2hex(random_bytes(16));
        $this->sessions[$sid] = [
            'user' => $userId,
            'current' => hash('sha256', $token), // نخزن الـ hash مش التوكن نفسه
            'revoked' => false,
        ];
        return ['session' => $sid, 'refresh_token' => $token];
    }

    // استخدام الـ refresh token: rotation + كشف إعادة الاستخدام
    public function refresh(int $sid, string $token): array|string
    {
        $session = $this->sessions[$sid] ?? null;
        if ($session === null || $session['revoked']) {
            return 'مرفوض: الجلسة مبطولة';
        }

        if (hash('sha256', $token) !== $session['current']) {
            // توكن قديم/مسروق: أمن أولًا — أبطل الجلسة كلها
            $this->sessions[$sid]['revoked'] = true;
            return 'تحذير أمني: استخدام توكن قديم — الجلسة كلها اتبطلت';
        }

        // rotation: توكن جديد يحل محل القديم
        $newToken = bin2hex(random_bytes(16));
        $this->sessions[$sid]['current'] = hash('sha256', $newToken);
        return ['refresh_token' => $newToken, 'access_token' => 'jwt-قصير-العمر-15-دقيقة'];
    }
}

$ts = new TokenService();
$login = $ts->login(1);
$sid = $login['session'];
$old = $login['refresh_token'];

// استخدام طبيعي: rotation
$r = $ts->refresh($sid, $old);
echo "التدوير نجح: ", is_array($r) ? 'توكن جديد اتصدر' : $r, "\n";

// المهاجم حاول يستخدم التوكن القديم اللي سرقه:
echo $ts->refresh($sid, $old), "\n"; // تحذير أمني + إبطال الجلسة

// حتى التوكن الجديد الشرعي بقى مبطل: المستخدم يدخل من الأول
echo $ts->refresh($sid, $r['refresh_token']), "\n"; // مرفوض
