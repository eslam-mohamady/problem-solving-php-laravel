<?php
/**
 * الدرس 8 - مسألة 37: تصدير كبير بدون OOM
 *
 * القصة: زر Export على 3 مليون طلب بيوّقع السيرفر.
 *
 * الحل من الصفر:
 * 1) ميتعملش في request عادي: job في الـ queue بوقت مفتوح.
 * 2) بنقرأ الداتابيز بـ cursor/chunks (1000 صف كل مرة) مش all().
 * 3) بنكتب على ملف مباشرة (stream) مش نبني string ضخم في الذاكرة.
 * 4) لما يخلص نرفعه للـ storage ونبعت للمستخدم لينك تحميل.
 */

// ---------- محاكاة ----------
class Exporter
{
    // محاكاة الداتابيز: generator بيرجع "صفوف" على دفعات
    private function fetchChunk(int $afterId, int $size): array
    {
        static $total = 3500; // تخيل 3 مليون
        $rows = [];
        for ($i = $afterId + 1; $i <= min($afterId + $size, $total); $i++) {
            $rows[] = ['id' => $i, 'total' => $i * 10, 'status' => 'paid'];
        }
        return $rows;
    }

    public function export(string $outputPath): int
    {
        $out = fopen($outputPath, 'w');
        fputcsv($out, ['id', 'total', 'status'], ',', '"', ''); // رؤوس الأعمدة

        $lastId = 0;
        $written = 0;
        // chunking: نجيب 1000 صف كل مرة بدل كل الجدول
        while (($chunk = $this->fetchChunk($lastId, 1000)) !== []) {
            foreach ($chunk as $row) {
                fputcsv($out, $row, ',', '"', ''); // كتابة مباشرة على الملف
                $lastId = $row['id'];
                $written++;
            }
        }
        fclose($out);
        return $written;
    }
}

$exporter = new Exporter();
$count = $exporter->export('/tmp/orders-export.csv');
echo "اتصدر $count صف\n";
echo "أول سطرين من الملف:\n", implode('', array_slice(file('/tmp/orders-export.csv'), 0, 3));

/* في Laravel الحقيقي:
   class ExportOrders implements ShouldQueue {
       public function handle() {
           $path = "exports/orders-" . now()->timestamp . ".csv";
           $stream = Storage::disk('local')->writeStream($path);
           Order::cursor()->each(fn($o) => fputcsv($stream, $o->toArray()));
           fclose($stream);
           // ونبعت للمستخدم notification بلينك التحميل
       }
   }
*/
