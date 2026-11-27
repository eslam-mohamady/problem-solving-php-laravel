<?php
/**
 * الدرس 9 - مسألة 41: مختصر الروابط
 *
 * القصة: شركة عايزة مختصر روابط داخلي بملايين الروابط.
 *
 * التصميم:
 * 1) توليد كود قصير فريد: نحفظ الـ URL وناخد الـ id بتاعه (رقم
 *    متزايد) ونحوله لـ base62 (حروف وأرقام): 1 => "b"، مليون => "c2Ea".
 *    مفيش تصادم أصلًا لأن الـ id فريد.
 * 2) التوجيه السريع: جدول code => url عليه index، وكاش للأكثر استخدامًا.
 * 3) الإحصائيات: ماتتكتبش في نفس request التوجيه! نسجل حدث في
 *    queue وjob يجمعها، فالتحويل يفضل أسرع ما يمكن.
 */

class UrlShortener
{
    private array $urls = [];   // id => url
    private array $clicks = []; // code => عدد النقرات
    // حروف base62: أرقام + حروف صغيرة + كبيرة
    private const ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    // تحويل رقم لكود base62
    private function encode(int $id): string
    {
        $code = '';
        do {
            $code = self::ALPHABET[$id % 62] . $code;
            $id = intdiv($id, 62);
        } while ($id > 0);
        return $code;
    }

    public function shorten(string $url): string
    {
        $id = count($this->urls) + 1; // في الحقيقة: AUTO_INCREMENT id
        $this->urls[$id] = $url;
        return 'https://sho.rt/' . $this->encode($id);
    }

    public function redirect(string $code): ?string
    {
        // فك الترميز: base62 => id
        $id = 0;
        foreach (str_split($code) as $ch) {
            $id = $id * 62 + strpos(self::ALPHABET, $ch);
        }
        if (!isset($this->urls[$id])) return null;

        // الإحصائية: في الحقيقة تتبعت لـ queue مش تتكتب هنا
        $this->clicks[$code] = ($this->clicks[$code] ?? 0) + 1;
        return $this->urls[$id];
    }

    public function stats(string $code): int
    {
        return $this->clicks[$code] ?? 0;
    }
}

$s = new UrlShortener();
$link1 = $s->shorten('https://example.com/products/123');
$link2 = $s->shorten('https://example.com/very/long/url');
echo "$link1\n$link2\n"; // أكواد قصيرة وفريدة

$code = basename($link1);
echo $s->redirect($code), "\n";
$s->redirect($code);
echo "نقرات $code: {$s->stats($code)}\n"; // 2
