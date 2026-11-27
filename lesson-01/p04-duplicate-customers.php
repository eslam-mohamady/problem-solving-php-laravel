<?php
/**
 * الدرس 1 - مسألة 4: العملاء المكررين
 *
 * القصة: نفس العميل متسجل 3 مرات، وفريق التسويق بعته نفس الرسالة 3 مرات.
 *
 * المطلوب: دالة تاخد عملاء (id, email, phone) وترجع المجموعات اللي
 * غالبًا نفس الشخص: أي عميلين بينهم إيميل مشترك أو تليفون مشترك
 * يبقوا في مجموعة واحدة، حتى لو الربط غير مباشر (أ مرتبط بـ ب،
 * وب مرتبطة بـ ج، يبقى أ وب وج كلهم مجموعة واحدة).
 *
 * الفكرة (من الصفر): Union-Find (أو دمج المجموعات).
 * كل عميل يبدأ في مجموعة لوحده. كل إيميل أو تليفون يتشاف مرتين
 * ندمج المجموعتين بتاعتهم. في الآخر كل مجموعة هي عميل واحد حقيقي.
 */

// تنضيف الإيميل: حروف صغيرة بدون مسافات
function normEmail(string $e): string
{
    return mb_strtolower(trim($e));
}

// تنضيف التليفون: نشيل المسافات والشرطات وكود الدولة
function normPhone(string $p): string
{
    $p = preg_replace('/[\s\-()]+/', '', $p);   // أرقام و + بس
    $p = preg_replace('/^\+20|^0020/', '0', $p); // كود مصر => صفر محلي
    return $p;
}

function groupDuplicateCustomers(array $customers): array
{
    $parent = []; // كل id => أبوه في شجرة المجموعة

    // دالة find: بتلاقي جذر المجموعة اللي العميل فيها
    $find = function (int $x) use (&$find, &$parent) {
        while ($parent[$x] !== $x) {
            $parent[$x] = $parent[$parent[$x]]; // اختصار الطريق للسرعة
            $x = $parent[$x];
        }
        return $x;
    };

    // دالة union: دمج مجموعتين
    $union = function (int $a, int $b) use (&$find, &$parent) {
        $parent[$find($a)] = $find($b);
    };

    // في البداية كل عميل أبوه نفسه (مجموعة لوحده)
    foreach ($customers as $c) {
        $parent[$c['id']] = $c['id'];
    }

    // نربط كل مفتاح (إيميل/تليفون) بأول عميل ظهر معاه
    $seen = []; // key => أول id شفناه
    foreach ($customers as $c) {
        foreach (['email' => normEmail($c['email']), 'phone' => normPhone($c['phone'])] as $key) {
            if ($key === '') continue;
            if (isset($seen[$key])) {
                $union($c['id'], $seen[$key]); // المفتاح اتشاف قبل كده: ادمج
            } else {
                $seen[$key] = $c['id'];
            }
        }
    }

    // نجمع العملاء حسب جذر مجموعتهم
    $groups = [];
    foreach ($customers as $c) {
        $groups[$find($c['id'])][] = $c['id'];
    }

    return array_values(array_filter($groups, fn($g) => count($g) > 1));
}

// ---------- تجربة ----------
$customers = [
    ['id' => 1, 'email' => 'Ahmed@mail.com',  'phone' => '0100 111 2233'],
    ['id' => 2, 'email' => 'ahmed@mail.com',  'phone' => '0155 444 5566'], // نفس إيميل 1
    ['id' => 3, 'email' => 'other@mail.com',  'phone' => '+20 100 111 2233'], // نفس تليفون 1 (ربط غير مباشر مع 2)
    ['id' => 4, 'email' => 'sara@mail.com',   'phone' => '0122 333 4455'], // مختلفة
];
print_r(groupDuplicateCustomers($customers));
/* الناتج المتوقع: مجموعة واحدة [1, 2, 3] لأنهم مربوطين ببعض حتى لو غير مباشر */
