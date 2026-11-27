<?php
// قلب النظام: نفس منطق OrderSystem في نسخة PHP، بس بأدوات لارافيل
namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class OrderService
{
    // كل طلب ليه key فريد: لو اتسجل قبل كده نرجع نفس النتيجة من غير تأثير جديد
    public function placeOrder(string $idempotencyKey, int $walletId, string $itemName, int $qty): string
    {
        $existing = Order::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return "طلب مكرر: نفس الـ key — رجعنا نفس النتيجة من غير ما نسجل تاني";
        }

        $product = Product::findByName($itemName);
        if (!$product) {
            return "مرفوض: المنتج مش موجود";
        }
        $total = $product->price_cents * $qty;

        // جوه الـ transaction: قفل الصف + حجز المخزون + تسجيل الطلب
        return DB::transaction(function () use ($idempotencyKey, $walletId, $product, $qty, $total) {
            $locked = Product::where('id', $product->id)->lockForUpdate()->first();

            if ($locked->stock < $qty) {
                return "مرفوض: المخزون مش كفاية (متاح {$locked->stock})";
            }
            $locked->decrement('stock', $qty);

            // بره الحجز: الدفع. لو فشل نرجع المخزون فورًا — مفيش حالة نص كم
            if (!Wallet::debit($walletId, $total)) {
                $locked->increment('stock', $qty);
                return "مرفوض: رصيد المحفظة مش كفاية — المخزون اترجع";
            }

            $order = Order::create([
                'idempotency_key' => $idempotencyKey,
                'product_name' => $locked->name,
                'qty' => $qty,
                'total_cents' => $total,
            ]);

            return "تم: طلب رقم {$order->id} ({$locked->name} × {$qty}) بمبلغ " . ($total / 100) . " جنيه";
        });
    }
}
