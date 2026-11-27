<?php
/**
 * الدرس 6 - مسألة 26: صلاحيات بوراثة الأدوار
 *
 * القصة: نظام فيه أدوار (admin يرث manager يرث editor)
 * والصلاحيات بتتفحص في آلاف المواضع.
 *
 * المطلوب: can(user, permission) تدعم الوراثة المتعددة والصلاحيات
 * المرفوضة صراحة (deny)، وتتعامل مع الدورات في الوراثة
 * (A يرث B وB يرث A غلط إعدادات لكن ميعلقش النظام)، وتتخزن في cache.
 *
 * الفكرة:
 * 1) لكل دور مجموعة صلاحيات مباشرة + أدوار بيرث منها.
 * 2) نمشي في شجرة الوراثة بحث (BFS) ونجمع كل الصلاحيات.
 * 3) مجموعة "زيارة" تمنع اللفة اللانهائية لو فيه دورة.
 * 4) الـ deny بيكسب على الـ allow دائمًا.
 */

class PermissionSystem
{
    // دور => ['allows' => [...], 'denies' => [...], 'inherits' => [...]]
    private array $roles = [
        'editor'  => ['allows' => ['post.create', 'post.edit'], 'denies' => [], 'inherits' => []],
        'manager' => ['allows' => ['post.publish'], 'denies' => [], 'inherits' => ['editor']],
        'admin'   => ['allows' => ['user.manage'], 'denies' => ['post.publish'], 'inherits' => ['manager']],
        // admin ورث كل حاجة بس ممنوع منه صراحة post.publish (مثال على deny)
    ];
    private array $cache = []; // تخزين نتيجة كل دور: ماتحسبش تاني

    private function permissionsOf(string $role): array
    {
        if (isset($this->cache[$role])) {
            return $this->cache[$role];
        }
        $allows = [];
        $denies = [];
        $queue = [$role];
        $visited = []; // ضد الدورات: A يرث B يرث A

        while ($queue !== []) {
            $current = array_shift($queue);
            if (isset($visited[$current]) || !isset($this->roles[$current])) {
                continue;
            }
            $visited[$current] = true;
            $r = $this->roles[$current];
            $allows = array_merge($allows, $r['allows']);
            $denies = array_merge($denies, $r['denies']);
            foreach ($r['inherits'] as $parent) {
                $queue[] = $parent;
            }
        }

        // الـ deny بيكسب: نشيل أي صلاحية مرفوضة صراحة
        $result = array_values(array_diff(array_unique($allows), array_unique($denies)));
        return $this->cache[$role] = $result;
    }

    public function can(string $userRole, string $permission): bool
    {
        return in_array($permission, $this->permissionsOf($userRole), true);
    }
}

$ps = new PermissionSystem();
var_dump($ps->can('editor', 'post.create'));   // true
var_dump($ps->can('manager', 'post.create'));  // true (ورثها من editor)
var_dump($ps->can('admin', 'user.manage'));    // true
var_dump($ps->can('admin', 'post.publish'));   // false (deny كسب على الوراثة)
var_dump($ps->can('editor', 'user.manage'));   // false
