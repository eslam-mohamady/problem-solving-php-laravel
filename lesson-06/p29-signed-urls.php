<?php
/**
 * الدرس 6 - مسألة 29: الـ signed URLs وحماية الـ replay
 *
 * القصة: لينك تحميل فاتورة اتبعت بالغلط واتفتح من ناس غير العميل
 * لأسابيع.
 *
 * الحل: لينك موقع:
 * 1) فيه user id وتاريخ انتهاء: ينتهي بعد ساعة مثلًا.
 * 2) مرتبط بالمستخدم: التوقيع بيتعمل على (user + file + expiry).
 * 3) يتستخدم مرة واحدة: بعد أول استخدام نسجل الـ signature في جدول
 *    مستخدمات اللينكات ونرفض تكرارها.
 * 4) المقارنة بـ hash_equals: مقارنة آمنة ضد timing attacks
 *    (المقارنة العادية بـ == بتقف عند أول حرف مختلف، فالمهاجم يقدر
 *    يقيس الزمن ويخمن التوقيع حرف حرف).
 */

class SignedUrls
{
    private string $secret = 'مفتاح-سري-في-السيرفر-بس';
    private array $used = []; // التواقيع المستخدمة

    public function make(int $userId, string $file, int $ttlSeconds = 3600): string
    {
        $expires = time() + $ttlSeconds;
        // التوقيع = HMAC على كل البيانات المهمة مع بعض
        $payload = "$userId|$file|$expires";
        $signature = hash_hmac('sha256', $payload, $this->secret);
        return "https://app.example/download?user=$userId&file=$file&expires=$expires&sig=$signature";
    }

    public function verify(int $userId, string $file, int $expires, string $sig): string
    {
        // 1) انتهى؟
        if ($expires < time()) {
            return 'مرفوض: اللينك انتهى';
        }
        // 2) التوقيع صح؟ (مقارنة آمنة ضد التوقيت)
        $expected = hash_hmac('sha256', "$userId|$file|$expires", $this->secret);
        if (!hash_equals($expected, $sig)) {
            return 'مرفوض: التوقيع مش صح';
        }
        // 3) اتستخدم قبل كده؟
        if (isset($this->used[$sig])) {
            return 'مرفوض: اللينك ده اتستخدم مرة واحدة وخلاص';
        }
        $this->used[$sig] = true;
        return "مسموح: تحميل $file";
    }
}

$urls = new SignedUrls();
$parts = [];
// عميل 7 طلب لينك فاتورته
$url = $urls->make(7, 'invoice-100.pdf');
parse_str(parse_url($url, PHP_URL_QUERY), $parts);

echo $urls->verify(7, 'invoice-100.pdf', (int)$parts['expires'], $parts['sig']), "\n"; // مسموح
echo $urls->verify(7, 'invoice-100.pdf', (int)$parts['expires'], $parts['sig']), "\n"; // مرفوض: مكرر
echo $urls->verify(8, 'invoice-100.pdf', (int)$parts['expires'], $parts['sig']), "\n"; // مرفوض: مستخدم تاني
echo $urls->verify(7, 'invoice-100.pdf', (int)$parts['expires'], 'توقيع-مزور'), "\n"; // مرفوض
