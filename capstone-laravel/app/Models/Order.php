<?php
// موديل الطلب
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['idempotency_key', 'product_name', 'qty', 'total_cents'];

    // عرض الطلبات بـ keyset pagination: اللي بعد id معين بس (نفس درس 3)
    public static function page(?int $afterId, int $size)
    {
        return self::when($afterId, fn($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit($size)
            ->get();
    }
}
