<?php
/**
 * الدرس 5 - مسألة 25: الـ optimistic locking للتعديلات
 *
 * القصة: موظفين فتحوا نفس الطلب وعّدلوه، وتعديل واحد فيهم اتمسح
 * من غير ما حد يعرف (آخر كاتب كسب من غير ما يعرف إن حد كتب قبله).
 *
 * الحل: عمود version في الجدول.
 * 1) لما نقرأ الصف نقرأ معاه الـ version (وليكن 5).
 * 2) عند الحفظ: UPDATE ... WHERE id = ? AND version = 5
 *    لو صف اتأثر: تمام، ونزود version لـ 6.
 *    لو صفر صفوف: حد غّير الصف بين القراءة والكتابة — نرفض التعديل
 *    ونرجع للمستخدم النسخة الجديدة يقارن.
 * اسمه "متفائل" لأننا مش بنقفل الصف، بنتفائل إن محدش هيمسكه
 * وبنكتشف التعارض لو حصل.
 */

class OptimisticTable
{
    // محاكاة جدول: id => ['data' => ..., 'version' => n]
    private array $rows = [1 => ['data' => 'طلب قيد التجهيز', 'version' => 5]];

    public function read(int $id): array
    {
        return $this->rows[$id];
    }

    // بيرجع true لو الحفظ تم، false لو فيه تعارض
    public function update(int $id, string $newData, int $expectedVersion): bool
    {
        // في الداتابيز: UPDATE orders SET data=?, version=version+1
        //               WHERE id=? AND version=?
        if ($this->rows[$id]['version'] !== $expectedVersion) {
            return false; // حد عدل بين القراءة والكتابة
        }
        $this->rows[$id] = ['data' => $newData, 'version' => $expectedVersion + 1];
        return true;
    }
}

$table = new OptimisticTable();

// الموظف الأول قرأ
$v1 = $table->read(1);
// الموظف التاني قرأ نفس النسخة
$v2 = $table->read(1);

// الأول حفظ بنجاح
var_dump($table->update(1, 'طلب اتشحن', $v1['version'])); // true

// التاني حاول يحفظ بنفس النسخة القديمة: مرفوض!
var_dump($table->update(1, 'طلب اتلغى', $v2['version'])); // false
$latest = $table->read(1);
echo "النسخة الحالية: v{$latest['version']} = {$latest['data']}\n";
// الواجهة بتقول للموظف التاني: "الطلب اتعدل، ده أحدث محتوى، قارن وحاول تاني"
