<?php
/**
 * الدرس 4 - مسألة 17: الـ double-spend في المحفظة
 *
 * القصة: مستخدم ضغط "Pay" مرتين بسرعة، صرف رصيده مرتين،
 * والرصيد بقى بالسالب.
 *
 * المشكلة في الكود القديم:
 *   $balance = read();          // قرأ 100
 *   if ($balance >= 50) {       // الطلبين الاتنين شافوا 100!
 *       write($balance - 50);
 *   }
 *
 * الحل: UPDATE شرطي atomic، الداتابيز هي اللي بتفحص وبتخصم في خطوة واحدة:
 *   UPDATE wallets SET balance = balance - 50
 *   WHERE user_id = 1 AND balance >= 50
 * لو الصف اتأثر (rowCount = 1) يبقى الخصم تم، لو 0 يبقى الرصيد مش كفاية.
 * مستحيل رصيد ينزل تحت الصفر حتى مع مئات الطلبات المتزامنة، لأن
 * الـ UPDATE بياخد lock على الصف لحد ما يخلص.
 */

// ---------- محاكاة ----------
class Wallet
{
    public function __construct(private int $balanceCents) {}

    // بترجع true لو الخصم تم، false لو الرصيد مش كفاية
    public function debit(int $amountCents): bool
    {
        // في الداتابيز: UPDATE ... WHERE balance >= ? — فحص وخصم ذرة واحدة
        if ($this->balanceCents >= $amountCents) {
            $this->balanceCents -= $amountCents;
            return true;
        }
        return false;
    }

    public function balance(): int
    {
        return $this->balanceCents;
    }
}

$wallet = new Wallet(10000); // 100 جنيه
var_dump($wallet->debit(6000));  // true: باقي 40
var_dump($wallet->debit(6000));  // false: الرصيد مش كفاية (مش -20!)
var_dump($wallet->balance());    // 4000 قرش = 40 جنيه، مش بالسالب

/* في Laravel:
   $affected = DB::table('wallets')
       ->where('user_id', $userId)
       ->where('balance', '>=', $amount)
       ->decrement('balance', $amount);
   if ($affected === 0) { // رصيد مش كفاية }

   بديل: lockForUpdate جوه transaction لو محتاج تقرأ الرصيد قبل الخصم.
*/
