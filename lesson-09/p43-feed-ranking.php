<?php
/**
 * الدرس 9 - مسألة 43: ترتيب الـ feed
 *
 * القصة: الـ feed بيعرض الأحدث فقط، والمستخدمين مش بيشوفوا المحتوى المهم.
 *
 * المطلوب: دالة scoring تجمع الحداثة والتفاعل والعلاقة،
 * مع الحفاظ على التنوع، وسريعة لآلاف العناصر.
 *
 * الفكرة:
 * score = (وزن × تفاعل) + (وزن × علاقة) - (وزن × عمر المنشور بالساعات)
 * الحداثة بتقل مع الوقت بدل ما تبقى الفيصل الوحيد.
 * التنوع: بعد الترتيب نمنع أكتر من منشورين متتاليين من نفس الكاتب.
 */

function scorePost(array $post, array $userFriends, int $now): float
{
    $ageHours = ($now - $post['created_at']) / 3600;
    $engagement = $post['likes'] * 1.0 + $post['comments'] * 2.0; // التعليق أثقل
    $relationship = in_array($post['author'], $userFriends, true) ? 50.0 : 0.0;
    $recency = 100.0 / (1 + $ageHours); // بتقل مع العمر، مش صفر أبدًا

    return $engagement + $relationship + $recency;
}

function rankFeed(array $posts, array $userFriends): array
{
    $now = time();

    // حساب النقاط لكل منشور (لفة واحدة: سريع لآلاف العناصر)
    foreach ($posts as &$post) {
        $post['score'] = scorePost($post, $userFriends, $now);
    }
    usort($posts, fn($a, $b) => $b['score'] <=> $a['score']);

    // التنوع: منشورين متتاليين من نفس الكاتب كحد أقصى
    $result = [];
    $deferred = [];
    $lastAuthors = [];
    foreach ($posts as $post) {
        $recentSame = count(array_filter($lastAuthors, fn($a) => $a === $post['author']));
        if ($recentSame >= 2) {
            $deferred[] = $post; // أجله شوية
            continue;
        }
        $result[] = $post;
        $lastAuthors = array_slice(array_merge($lastAuthors, [$post['author']]), -2);
    }
    return array_merge($result, $deferred); // المؤجلين في الآخر
}

// ---------- تجربة ----------
$posts = [
    ['author' => 'شركة إعلانات', 'likes' => 5,  'comments' => 0, 'created_at' => time()],
    ['author' => 'شركة إعلانات', 'likes' => 5,  'comments' => 0, 'created_at' => time()],
    ['author' => 'شركة إعلانات', 'likes' => 5,  'comments' => 0, 'created_at' => time()],
    ['author' => 'أحمد (صديق)', 'likes' => 10, 'comments' => 4, 'created_at' => time() - 7200],
    ['author' => 'حساب مشهور',   'likes' => 200, 'comments' => 30, 'created_at' => time() - 86400],
];
foreach (rankFeed($posts, ['أحمد (صديق)']) as $p) {
    printf("%-20s score=%.1f\n", $p['author'], $p['score']);
}
