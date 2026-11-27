<?php
/**
 * الدرس 9 - مسألة 45: الـ audit log على نطاق كبير
 *
 * القصة: مطلوب سجل تدقيق لكل تعديل على الفواتير،
 * وحجمه 200 مليون صف في السنة.
 *
 * التصميم:
 * 1) Immutable: السجل ميتعدلش وميتمسحش أبدًا (INSERT بس).
 *    أي "تعديل" على الفاتورة بينزل صف جديد فيه القيمة قبل وبعد.
 * 2) Partitioning بالزمن: جدول مقسم بالشهر. البحث في شهر واحد
 *    بيقرأ قسم واحد مش 200 مليون، والأرشفة بنقل قسم قديم لـ
 *    تخزين بارد بدل مسح صفوف.
 * 3) مش بيبطئ العمليات: التسجيل بيحصل async بـ queue:
 *    العملية الأساسية ترجع فورًا، وjob يكتب السجل.
 * 4) Searchable: index على (invoice_id, created_at).
 */

// ---------- محاكاة ----------
class AuditLog
{
    private array $partitions = []; // "2026-11" => قائمة صفوف

    // كتابة حدث تدقيق (في الحقيقة: job من الـ queue)
    public function record(int $invoiceId, string $action, array $before, array $after): void
    {
        $month = date('Y-m');
        // القيم قبل وبعد بتتخزن JSON: السجل كامل مش بس "اتعدل"
        $this->partitions[$month][] = [
            'invoice_id' => $invoiceId,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'at' => date('c'),
        ];
    }

    // البحث في شهر محدد: قسم واحد بس
    public function historyOf(int $invoiceId, string $month): array
    {
        return array_values(array_filter(
            $this->partitions[$month] ?? [],
            fn($row) => $row['invoice_id'] === $invoiceId
        ));
    }

    // الأرشفة: نقل قسم قديم للتخزين البارد (ملف مثلًا)
    public function archiveMonth(string $month): string
    {
        $file = "/tmp/audit-archive-$month.json";
        file_put_contents($file, json_encode($this->partitions[$month] ?? [], JSON_UNESCAPED_UNICODE));
        unset($this->partitions[$month]);
        return $file;
    }
}

$log = new AuditLog();
$log->record(100, 'update', ['total' => 500], ['total' => 550]);
$log->record(100, 'update', ['status' => 'draft'], ['status' => 'sent']);
print_r($log->historyOf(100, date('Y-m')));

/* SQL التقسيم في MySQL:
   CREATE TABLE invoice_audit (
     id BIGINT AUTO_INCREMENT,
     invoice_id BIGINT NOT NULL,
     action VARCHAR(20) NOT NULL,
     before_json JSON, after_json JSON,
     created_at DATETIME NOT NULL,
     PRIMARY KEY (id, created_at),
     KEY idx_invoice (invoice_id, created_at)
   ) PARTITION BY RANGE (TO_DAYS(created_at)) (
     PARTITION p202611 VALUES LESS THAN (TO_DAYS('2026-12-01')),
     PARTITION p202612 VALUES LESS THAN (TO_DAYS('2027-01-01'))
   );
*/
