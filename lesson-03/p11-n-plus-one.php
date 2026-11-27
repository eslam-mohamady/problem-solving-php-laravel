<?php
/**
 * الدرس 3 - مسألة 11: الـ N+1 اللي كان مخلي الداشبورد 40 ثانية
 *
 * القصة: داشبورد بيعرض 500 عميل مع آخر طلب وعدد الطلبات لكل واحد،
 * وبياخد 40 ثانية.
 *
 * المطلوب: نفس الداتا بعدد ثابت من الـ queries مش بيزيد مع عدد العملاء.
 *
 * المشكلة أصلًا (N+1):
 *   $customers = Customer::all();            // query رقم 1
 *   foreach ($customers as $c) {
 *       $c->orders()->latest()->first();     // query لكل عميل! (500 query)
 *       $c->orders()->count();               // و query تانية لكل عميل! (500 كمان)
 *   }
 * يعني 1 + 500 + 500 = 1001 query. عشان كده 40 ثانية.
 *
 * الحل في Laravel (3 queries بس مهما زاد عدد العملاء):
 */

// لو عندك Laravel حقيقي، الكود ده:
/*
$customers = Customer::query()
    ->withCount('orders')          // عدد الطلبات في نفس الـ query (subquery)
    ->with(['latestOrder'])        // eager load لآخر طلب
    ->get();

// وفي الموديل Customer:
public function latestOrder()
{
    // hasOne مع latestOfMany بترجع آخر طلب بـ join واحد
    return $this->hasOne(Order::class)->latestOfMany();
}
*/

// ---------- محاكاة الفرق بـ PHP نقي ----------
// عندنا "داتابيز" وهمية: عداد بيعد كام query اتنفذت
class FakeDb
{
    public int $queryCount = 0;
    public array $customers;
    public array $orders; // customer_id => قائمة طلباته

    public function queryAllCustomers(): array
    {
        $this->queryCount++;
        return $this->customers;
    }
    public function queryLatestOrderFor(int $customerId): ?array
    {
        $this->queryCount++; // دي الـ N+1: query لكل عميل
        $orders = $this->orders[$customerId] ?? [];
        return $orders ? end($orders) : null;
    }
    public function queryOrderCountFor(int $customerId): int
    {
        $this->queryCount++; // ودي كمان
        return count($this->orders[$customerId] ?? []);
    }
    // الحل: query واحدة تجيب كل المجاميع مرة واحدة (زي withCount)
    public function queryAllOrderCounts(): array
    {
        $this->queryCount++;
        return array_map('count', $this->orders);
    }
    public function queryAllLatestOrders(): array
    {
        $this->queryCount++;
        return array_map(fn($o) => $o ? end($o) : null, $this->orders);
    }
}

$db = new FakeDb();
$db->customers = array_map(fn($i) => ['id' => $i, 'name' => "عميل $i"], range(1, 500));
foreach (range(1, 500) as $i) {
    $db->orders[$i] = [['total' => 100], ['total' => 200]]; // كل عميل طلبين
}

// الطريقة الغلط: N+1
$db->queryCount = 0;
foreach ($db->queryAllCustomers() as $c) {
    $db->queryLatestOrderFor($c['id']);
    $db->queryOrderCountFor($c['id']);
}
echo "الطريقة الغلط (N+1): {$db->queryCount} queries\n"; // 1001

// الطريقة الصح: عدد ثابت
$db->queryCount = 0;
$db->queryAllCustomers();
$db->queryAllOrderCounts();
$db->queryAllLatestOrders();
echo "الطريقة الصح: {$db->queryCount} queries\n"; // 3

/* إزاي تكتشف المشكلة قبل الإنتاج:
   - DB::enableQueryLog() أو Laravel Debugbar / Telescope محليًا:
     هتلاقي مئات الـ queries المتكررة لنفس الصفحة.
   - راقب زمن الصفحة مع بيانات بحجم الإنتاج مش بيانات تجريبية صغيرة.
*/
