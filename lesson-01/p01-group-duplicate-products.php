<?php
/**
 * الدرس 1 - مسألة 1: تجميع المنتجات المتكررة
 *
 * القصة: متجر عنده نفس المنتج متسجل بأسماء مختلفة شوية:
 * "Red Shirt" و "shirt red" و "RED SHIRT" كلهم نفس المنتج.
 *
 * المطلوب: دالة تاخد array أسماء منتجات وترجع المتكرر متجمع في مجموعات.
 * تشتغل لحد 100 ألف اسم، والأسماء ممكن عربي أو إنجليزي.
 *
 * الفكرة (من الصفر):
 * لو رتبنا حروف كل اسم بعد ما ننضفه، الأسماء اللي فيها نفس الحروف
 * هتدينا نفس "المفتاح". يبقى نستخدم المفتاح ده كمفتاح في array،
 * وكل اسم يتضاف للمجموعة بتاعته. نفس فكرة مسألة Group Anagrams.
 */

// دالة صغيرة بتنضف الاسم وترجع مفتاحه الموحد
function productKey(string $name): string
{
    // mb_strtolower: تحويل الحروف الكبيرة لصغيرة، وبتفهم العربي كمان
    $name = mb_strtolower(trim($name));

    // نشيل كل المسافات والشرطات عشان "red shirt" و "red-shirt" يبقوا واحد
    $name = preg_replace('/[\s\-_]+/u', '', $name);

    // نقسم الاسم لحروف (mb_str_split بتحافظ على حروف العربي)
    $letters = mb_str_split($name);
    sort($letters);              // نرتب الحروف أبجديًا
    return implode('', $letters); // "ردشيرت" مثلًا تبقى الحروف مرتبة
}

function groupDuplicateProducts(array $names): array
{
    $groups = []; // المفتاح الموحد => قائمة الأسماء الأصلية

    foreach ($names as $name) {
        $key = productKey($name);
        $groups[$key][] = $name; // نضيف الاسم لمجموعته
    }

    // نرجع بس المجموعات اللي فيها أكتر من اسم (دي المتكررة فعلًا)
    return array_values(array_filter($groups, fn($g) => count($g) > 1));
}

// ---------- تجربة ----------
$products = [
    'Red Shirt', 'shirt red', 'RED SHIRT',   // مجموعة 1
    'Blue Jeans', 'jeans blue',              // مجموعة 2
    'Green Hat',                             // ملهاش تكرار
    'قميص أحمر', 'أحمر قميص',                // مجموعة عربية
];

print_r(groupDuplicateProducts($products));
/* الناتج المتوقع: 3 مجموعات:
   [Red Shirt, shirt red, RED SHIRT]
   [Blue Jeans, jeans blue]
   [قميص أحمر, أحمر قميص]
*/
