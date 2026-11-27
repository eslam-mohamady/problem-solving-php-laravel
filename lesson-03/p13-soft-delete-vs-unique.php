<?php
/**
 * الدرس 3 - مسألة 13: الـ soft delete وتعارض الـ unique
 *
 * القصة: مستخدم اتمسح (soft delete) وبعدين حاول يسجل بنفس الإيميل
 * فوقع بـ duplicate key.
 *
 * ليه حصل؟ الـ unique index على عمود email بيمنع التكرار في الجدول كله،
 * والصف الممسوح soft لسه موجود في الجدول (بس deleted_at مش فاضي).
 *
 * الحل: نخلي الـ unique على (email, deleted_at) مش على email لوحده.
 *
 * الـ migration في Laravel:
 */
/*
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropUnique(['email']);                 // نشيل القيد القديم
        $table->unique(['email', 'deleted_at']);       // قيد جديد مركب
    });
}
// كده:
// - مستخدم نشط (deleted_at = NULL) بنفس الإيميل: ممنوع التكرار بين النشطين
//   لأن MySQL بيعتبر كل NULL قيمة مختلفة... انتبه! ده مش كفاية لوحده.
//   الأضمن: عمود active_email مولد:
*/
/*
// الحل الأضمن على MySQL: generated column
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropUnique(['email']);
        // عمود مولد: بياخد الإيميل لو المستخدم نشط، و NULL لو ممسوح
        DB::statement("ALTER TABLE users
            ADD COLUMN active_email VARCHAR(255)
            GENERATED ALWAYS AS (IF(deleted_at IS NULL, email, NULL)) VIRTUAL");
        $table->unique('active_email');
        // NULL في الـ unique بيسمح بالتكرار، يعني الممسوحين مبيقفلش الطريق
    });
}
*/

// ---------- محاكاة بـ PHP ----------
$users = [
    // deleted_at = null يعني نشط
    ['id' => 1, 'email' => 'ahmed@mail.com', 'deleted_at' => '2026-10-01'], // ممسوح
];

function register(array &$users, string $email): string
{
    // القاعدة: ممنوع إيميل مكرر بين النشطين بس
    foreach ($users as $u) {
        if ($u['email'] === $email && $u['deleted_at'] === null) {
            return "مرفوض: الإيميل $email مستخدم من حساب نشط";
        }
    }
    $users[] = ['id' => count($users) + 1, 'email' => $email, 'deleted_at' => null];
    return "اتسجل حساب جديد بـ $email وتاريخ الحساب القديم محفوظ";
}

echo register($users, 'ahmed@mail.com'), "\n"; // مسموح: القديم ممسوح
echo register($users, 'ahmed@mail.com'), "\n"; // مرفوض: الجديد نشط
print_r($users); // 3 صفوف: القديم محفوظ بتاريخه
