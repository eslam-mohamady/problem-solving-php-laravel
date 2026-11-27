<?php
/**
 * الدرس 10 - مسألة 49: deploy بوظ الجلسات
 *
 * القصة: بعد deploy كل المستخدمين اتسجل خروجهم، والأسوأ إن بعضهم
 * شاف داتا مستخدم تاني.
 *
 * الأسباب المحتملة:
 * 1) APP_KEY اتغير: كل الكوكيز والجلسات المشفرة بقت مشفرة بمفتاح
 *    قديم مفقود => الكل اتسجل خروجه.
 * 2) session driver اتغير (من redis لملفات مثلًا): الجلسات القديمة
 *    "موجودة" بس في مكان تاني.
 * 3) كاش مشترك بين بيئتين (staging وproduction بنفس الـ Redis بدون
 *    prefix): داتا مستخدمين بتتلخبط — دي خطورة أمنية.
 * 4) opcache قديم بيشغل كود قديم بعد الـ deploy.
 *
 * الملف ده فيه الـ checklist الآمن وخطة الـ rollback:
 */

$deployChecklist = [
    '1. تأكد إن APP_KEY ثابت بين النسخ. لو لازم يتغير، حط القديم في APP_PREVIOUS_KEYS',
    '2. راجع SESSION_DRIVER و CACHE_PREFIX: كل بيئة ليها prefix منفصل',
    '3. php artisan config:cache بعد التأكد إن مفيش env() خارج ملفات config',
    '4. php artisan queue:restart عشان الـ workers تقرأ الكود الجديد',
    '5. امسح الـ opcache أو اعمل reload للـ php-fpm بعد الـ deploy',
    '6. شغل الـ migrations في خطوة منفصلة قبل الكود الجديد لو فيها تغييرات كاسرة',
    '7. جرب تسجيل دخول على staging بنفس نسخة الداتابيز قبل الإنتاج',
];

$rollbackPlan = [
    '1. رجّع الكود للنسخة السابقة (git revert أو إعادة deploy للـ release اللي قبلها)',
    '2. لو فيه migrations خطيرة: لازم تكون ليها down() مختبرة، أو رجّع نسخة الداتابيز',
    '3. queue:restart و config:cache تاني بعد الرجوع',
    '4. راقب الـ logs 15 دقيقة: نسبة الأخطاء وطلبات تسجيل الدخول',
    '5. لوصل المشكلة لمستخدمين: بيان واضح إن فيه مشكلة اتصلحت ومطلوب إعادة دخول',
];

echo "=== checklist الـ deploy الآمن ===\n";
echo implode("\n", $deployChecklist), "\n\n";
echo "=== خطة الـ rollback ===\n";
echo implode("\n", $rollbackPlan), "\n";
