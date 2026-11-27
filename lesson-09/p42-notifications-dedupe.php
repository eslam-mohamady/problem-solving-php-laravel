<?php
/**
 * الدرس 9 - مسألة 42: نظام إشعارات بدون تكرار وبدمج
 *
 * القصة: مستخدم استقبل 40 إشعار في دقيقة على نفس الحدث.
 *
 * التصميم من الصفر:
 * 1) منع التكرار: dedupe key = مستخدم + نوع + الحدث. نعمل
 *    SET NX في Redis بمهلة: أول إشعار يعدي، المكرر يتجاهل.
 * 2) الدمج (batching): الإشعارات المتشابهة تتجمع في ملخص واحد
 *    ("أحمد و 9 آخرين علقوا على منشورك") بدل 10 إشعارات.
 * 3) تفضيلات المستخدم: قناة الإرسال (push/email/off) وساعات الهدوء
 *    (من 11 مساءً لـ 8 صباحًا: نأجل للصبح).
 */

class NotificationService
{
    private array $dedupeKeys = [];    // key => وقت انتهاء صلاحيته
    private array $batches = [];       // user|type => قائمة أحداث مجمعة
    private array $prefs = [];         // user => ['channel' => ..., 'quiet_from' => 23, 'quiet_to' => 8]
    public array $sent = [];

    public function setPrefs(int $user, string $channel, int $quietFrom, int $quietTo): void
    {
        $this->prefs[$user] = ['channel' => $channel, 'quiet_from' => $quietFrom, 'quiet_to' => $quietTo];
    }

    public function notify(int $user, string $type, string $eventId, string $text): string
    {
        // 1) منع التكرار
        $key = "$user|$type|$eventId";
        if (isset($this->dedupeKeys[$key])) {
            return "اتجاهل: مكرر ($key)";
        }
        $this->dedupeKeys[$key] = time() + 300; // 5 دقايق حماية

        // 2) ساعات الهدوء
        $prefs = $this->prefs[$user] ?? ['channel' => 'push', 'quiet_from' => 23, 'quiet_to' => 8];
        $hour = (int) date('G');
        $quiet = $prefs['quiet_from'] > $prefs['quiet_to']
            ? ($hour >= $prefs['quiet_from'] || $hour < $prefs['quiet_to']) // ليل بيعبر منتصف الليل
            : ($hour >= $prefs['quiet_from'] && $hour < $prefs['quiet_to']);
        if ($quiet) {
            $this->batches["$user|$type"][] = $text;
            return "اتأجل لساعات الهدوء وهيتبعت مع الملخص";
        }

        // 3) الدمج: ضيف للـ batch وابعت ملخص واحد كل 5 دقايق
        $this->batches["$user|$type"][] = $text;
        return "اتجمع في الملخص ({$prefs['channel']})";
    }

    // job بيشتغل كل 5 دقايق: يبعت الملخصات
    public function flushBatches(): void
    {
        foreach ($this->batches as $key => $texts) {
            [$user, $type] = explode('|', $key);
            $count = count($texts);
            $summary = $count === 1 ? $texts[0] : "{$texts[0]} و " . ($count - 1) . " إشعارات مشابهة";
            $this->sent[] = "للمستخدم $user [$type]: $summary";
        }
        $this->batches = [];
    }
}

// ---------- تجربة ----------
$ns = new NotificationService();
$ns->setPrefs(1, 'push', 23, 8);
// نفس الحدث 40 مرة (زي القصة)
for ($i = 0; $i < 40; $i++) {
    $ns->notify(1, 'comment', 'event-55', 'أحمد علق على منشورك');
}
// أحداث مختلفة
$ns->notify(1, 'comment', 'event-56', 'سارة علقت على منشورك');
$ns->flushBatches();
print_r($ns->sent);
// المتوقع: إشعار واحد أو اتنين بس مش 40!
