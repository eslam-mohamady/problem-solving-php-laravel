<?php
// موديل المنتج: نفس فكرة كلاس Menu في نسخة PHP — تنضيف الاسم قبل التخزين والبحث
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['name', 'key', 'price_cents', 'stock'];

    // تطبيع الاسم: حروف صغيرة + شيل المسافات والشرط — "شاورما  فراخ" = "شاورما فراخ"
    public static function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));
        return preg_replace('/[\s\-_]+/u', '', $name);
    }

    // إضافة منتج: المفتاح الموحد بيتخزن في عمود key
    public static function addItem(string $name, int $priceCents, int $stock): self
    {
        return self::create([
            'name' => $name,
            'key' => self::normalize($name),
            'price_cents' => $priceCents,
            'stock' => $stock,
        ]);
    }

    public static function findByName(string $name): ?self
    {
        return self::where('key', self::normalize($name))->first();
    }
}
