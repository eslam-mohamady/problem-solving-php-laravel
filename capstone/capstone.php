<?php
/**
 * المشروع النهائي: نظام طلبات مطعم مصغر
 * بيجمع: تنضيف داتا + محفظة + checkout + idempotency + rate limiting
 * اقرأ README.md الأول.
 */

// ---------- 1) المنتجات مع تنضيف الأسماء (درس 1) ----------
class Menu
{
    private array $items = []; // المفتاح الموحد => ['name' => ..., 'price' => ...]

    private function key(string $name): string
    {
        $name = mb_strtolower(trim($name));
        return preg_replace('/[\s\-_]+/u', '', $name); // تطبيع
    }

    public function add(string $name, int $priceCents): void
    {
        $this->items[$this->key($name)] = ['name' => $name, 'price' => $priceCents];
    }

    public function find(string $name): ?array
    {
        return $this->items[$this->key($name)] ?? null;
    }
}

// ---------- 2) المحفظة بخصم atomic (درس 4) ----------
class Wallet
{
    public function __construct(private int $balanceCents) {}

    public function debit(int $amount): bool
    {
        if ($this->balanceCents < $amount) return false; // WHERE balance >= ?
        $this->balanceCents -= $amount;
        return true;
    }
    public function balance(): int { return $this->balanceCents; }
}

// ---------- 3) الـ rate limiter (درس 6) ----------
class RateLimiter
{
    private array $hits = [];
    public function allow(string $key, int $limit, int $windowSec): bool
    {
        $now = time();
        $this->hits[$key] = array_filter($this->hits[$key] ?? [], fn($t) => $t > $now - $windowSec);
        if (count($this->hits[$key]) >= $limit) return false;
        $this->hits[$key][] = $now;
        return true;
    }
}

// ---------- 4) نظام الطلبات: checkout + idempotency (دروس 4 و 5) ----------
class OrderSystem
{
    private int $stock = 5;
    private array $orders = [];
    private array $idempotencyKeys = [];

    public function __construct(private Menu $menu) {}

    // idempotency key بيمنع تسجيل نفس الطلب مرتين لو العميل ضغط مرتين
    public function placeOrder(string $idempotencyKey, Wallet $wallet, string $itemName, int $qty): string
    {
        if (isset($this->idempotencyKeys[$idempotencyKey])) {
            return "طلب مكرر: نفس الـ key — رجعنا نفس النتيجة من غير ما نسجل تاني";
        }

        $item = $this->menu->find($itemName);
        if (!$item) return "مرفوض: المنتج مش موجود";
        $total = $item['price'] * $qty;

        // جوه الـ transaction: حجز المخزون + إنشاء الطلب
        if ($this->stock < $qty) return "مرفوض: المخزون مش كفاية (متاح {$this->stock})";
        $this->stock -= $qty;
        $orderId = count($this->orders) + 1;

        // بره الـ transaction: الدفع. لو فشل نرجع المخزون
        if (!$wallet->debit($total)) {
            $this->stock += $qty;
            return "مرفوض: رصيد المحفظة مش كفاية — المخزون اترجع";
        }

        $this->orders[$orderId] = ['item' => $item['name'], 'qty' => $qty, 'total' => $total];
        $this->idempotencyKeys[$idempotencyKey] = $orderId;
        return "تم: طلب رقم $orderId ({$item['name']} × $qty) بمبلغ " . ($total / 100) . " جنيه";
    }

    // عرض الطلبات بـ keyset pagination (درس 3)
    public function ordersPage(?int $afterId, int $size): array
    {
        $page = [];
        foreach ($this->orders as $id => $o) {
            if ($afterId !== null && $id <= $afterId) continue;
            $page[$id] = $o;
            if (count($page) === $size) break;
        }
        return $page;
    }
}

// ---------- السيناريو ----------
$menu = new Menu();
$menu->add('شاورما فراخ', 6000);
$menu->add('برجر', 4500);
$wallet = new Wallet(20000); // 200 جنيه
$limiter = new RateLimiter();
$system = new OrderSystem($menu);

for ($i = 1; $i <= 4; $i++) {
    if (!$limiter->allow('user:1', 3, 60)) {
        echo "محاولة $i: rate limited\n";
        continue;
    }
    echo "محاولة $i: ", $system->placeOrder("key-$i", $wallet, 'شاورما فراخ', 2), "\n";
}
echo "تكرار نفس الطلب الأول: ", $system->placeOrder('key-1', $wallet, 'شاورما فراخ', 2), "\n";
echo "الرصيد الباقي: ", $wallet->balance() / 100, " جنيه\n";
print_r($system->ordersPage(null, 10));
