<?php
// موديل المحفظة: الخصم atomic — الفحص والخصم عملية واحدة في الداتابيز
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = ['balance_cents'];

    // بيرجع true لو اتخصم، false لو الرصيد مش كفاية — مستحيل رصيد بالسالب
    // WHERE id = ? AND balance_cents >= ? ثم UPDATE في نفس الأمر
    public static function debit(int $walletId, int $amount): bool
    {
        return self::where('id', $walletId)
            ->where('balance_cents', '>=', $amount)
            ->decrement('balance_cents', $amount) === 1;
    }

    public function balancePounds(): float
    {
        return $this->balance_cents / 100;
    }
}
