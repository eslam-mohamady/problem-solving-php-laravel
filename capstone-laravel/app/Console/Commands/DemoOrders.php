<?php
// أمر artisan بيشغل نفس سيناريو نسخة PHP: محفظة 200 جنيه، 4 محاولات ورا بعض
// التشغيل: php artisan demo:orders
namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use App\Models\Wallet;
use App\Services\OrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\RateLimiter;

class DemoOrders extends Command
{
    protected $signature = 'demo:orders';
    protected $description = 'تشغيل سيناريو المشروع النهائي: نفس 4 محاولات نسخة PHP';

    public function handle(OrderService $orders): int
    {
        // تجهيز المنيو والمحفظة (بنمسح القديم عشان كل تشغيلة نضيفة)
        Order::truncate();
        Product::truncate();
        Wallet::truncate();

        Product::addItem('شاورما فراخ', 6000, 5);
        Product::addItem('برجر', 4500, 5);
        $wallet = Wallet::create(['balance_cents' => 20000]); // 200 جنيه

        RateLimiter::clear('demo:user:1');

        for ($i = 1; $i <= 4; $i++) {
            // نفس النافذة المنزلقة: 3 طلبات في الدقيقة
            $allowed = RateLimiter::attempt("demo:user:1", 3, fn() => true, 60);
            if (!$allowed) {
                $this->line("محاولة $i: rate limited");
                continue;
            }
            $message = $orders->placeOrder("key-$i", $wallet->id, 'شاورما فراخ', 2);
            $this->line("محاولة $i: $message");
        }

        $this->line('تكرار نفس الطلب الأول: ' . $orders->placeOrder('key-1', $wallet->id, 'شاورما فراخ', 2));
        $this->line('الرصيد الباقي: ' . $wallet->fresh()->balancePounds() . ' جنيه');

        foreach (Order::page(null, 10) as $o) {
            $this->line("طلب #{$o->id}: {$o->product_name} × {$o->qty} = " . ($o->total_cents / 100) . ' جنيه');
        }

        return self::SUCCESS;
    }
}
