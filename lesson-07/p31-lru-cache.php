<?php
/**
 * الدرس 7 - مسألة 31: الـ LRU cache للبيانات الساخنة
 *
 * القصة: API بيحسب نفس النتايج الغالية باستمرار والذاكرة محدودة.
 *
 * المطلوب: LRU cache بسعة ثابتة وعمليات get و put في O(1).
 * LRU = Least Recently Used: لما تمتلئ، نشيل العنصر الأقدم استخدامًا.
 *
 * الفكرة (من الصفر):
 * في PHP الـ associative array بتحافظ على ترتيب الإدخال!
 * - get: نقرأ القيمة، نشيلها ونحطها في الآخر (بقت الأحدث استخدامًا).
 * - put: نفس الحركة، ولو المقاس زاد عن السعة نشيل أول عنصر (الأقدم).
 * كل العمليات دي O(1) لأنها على مفاتيح array.
 */

class LruCache
{
    private array $data = []; // key => value، مرتبة من الأقدم للأحدث استخدامًا

    public function __construct(private int $capacity) {}

    public function get(string $key): mixed
    {
        if (!array_key_exists($key, $this->data)) {
            return null;
        }
        // حرك العنصر للآخر: بقى الأحدث استخدامًا
        $value = $this->data[$key];
        unset($this->data[$key]);
        $this->data[$key] = $value;
        return $value;
    }

    public function put(string $key, mixed $value): void
    {
        unset($this->data[$key]); // لو موجود، شيله (هنحطه في الآخر تحت)
        $this->data[$key] = $value;

        if (count($this->data) > $this->capacity) {
            // السعة زادت: شيل أول عنصر = الأقدم استخدامًا
            $oldestKey = array_key_first($this->data);
            unset($this->data[$oldestKey]);
        }
    }

    public function keys(): array
    {
        return array_keys($this->data); // من الأقدم للأحدث
    }
}

// ---------- تجربة ----------
$cache = new LruCache(3);
$cache->put('a', 1);
$cache->put('b', 2);
$cache->put('c', 3);
$cache->get('a');            // استخدمنا a: بقت الأحدث
$cache->put('d', 4);         // السعة فاضت: b (الأقدم) اتشالت
print_r($cache->keys());     // ['c', 'a', 'd']
var_dump($cache->get('b'));  // null: اتشالت
