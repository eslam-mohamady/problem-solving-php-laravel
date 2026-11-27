<?php
/**
 * الدرس 4 - مسألة 16: أرقام الفواتير تحت الطلبات المتزامنة
 *
 * القصة: شركتين طلعوا فاتورتين بنفس الرقم لأن طلبين جم في نفس اللحظة.
 *
 * المشكلة في الكود القديم: "اقرأ أكبر رقم، زوّد واحد، احفظ".
 * لو طلبين قروا نفس الرقم في نفس اللحظة، الاتنين هيطلعوا نفس الرقم الجديد.
 *
 * الحل: نخلي الداتابيز نفسها هي اللي بتضمن عدم التكرار:
 * 1) جدول counters فيه صف واحد لكل سنة.
 * 2) UPDATE counters SET value = value + 1 ... داخل transaction:
 *    الـ UPDATE بياخد lock على الصف لحد ما الـ transaction تخلص،
 *    فمستحيل طلبين ياخدوا نفس الرقم، حتى على أكتر من سيرفر.
 * 3) unique index على رقم الفاتورة كخط دفاع أخير.
 *
 * ملحوظة الفجوات: لو transaction اترفضت (rollback) الرقم اللي اتاخد
 * بيتحرق. ده مقبول قانونيًا في معظم البلاد طالما التسلسل متفق عليه،
 * والمهم مفيش تكرار أبدًا.
 */

// ---------- محاكاة بـ PHP ----------
// بنحاكي الداتابيز بجلسة SQLite... مش متاحة هنا، فبنمثلها بـ array مع lock وهمي
class CounterTable
{
    private array $rows = []; // year => ['value' => n, 'locked' => bool]

    // محاكاة: UPDATE counters SET value = value + 1 WHERE year = ?
    // الـ row lock بيخلي التنفيذ متسلسل: طلب واحد بس في نفس اللحظة
    public function increment(int $year): int
    {
        if (!isset($this->rows[$year])) {
            $this->rows[$year] = 0;
        }
        return ++$this->rows[$year]; // في الداتابيز الحقيقية ده atomic
    }
}

function nextInvoiceNumber(CounterTable $counters, int $year): string
{
    $seq = $counters->increment($year);
    // تنسيق الرقم: INV-2026-000123
    return sprintf('INV-%d-%06d', $year, $seq);
}

$counters = new CounterTable();
// 3 طلبات "متزامنة" (في الحقيقة الداتابيز بتسلسلهم بالـ row lock)
echo nextInvoiceNumber($counters, 2026), "\n"; // INV-2026-000001
echo nextInvoiceNumber($counters, 2026), "\n"; // INV-2026-000002
echo nextInvoiceNumber($counters, 2026), "\n"; // INV-2026-000003

/* SQL الجدول:
   CREATE TABLE counters (year INT PRIMARY KEY, value INT NOT NULL DEFAULT 0);
   CREATE UNIQUE INDEX invoices_number_unique ON invoices(number);

   وفي Laravel داخل DB::transaction:
   $seq = DB::table('counters')->where('year', $year)
       ->lockForUpdate()->value('value');
   DB::table('counters')->where('year', $year)->update(['value' => $seq + 1]);
*/
