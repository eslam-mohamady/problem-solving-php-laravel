<?php
/**
 * الدرس 8 - مسألة 38: طابور jobs مع retries و dead-letter
 *
 * القصة: job بيفشل باستمرار وبيعطل الطابور كله ومحدش يعرف.
 *
 * الحل من الصفر:
 * 1) حد أقصى للمحاولات (مثلًا 3) مع backoff بينهم.
 * 2) لو فشل نهائي: يتحرك لـ dead-letter queue (قائمة منفصلة للفاشل)
 *    بدل ما يفضل يعيد للأبد ويعطل الطابور.
 * 3) تنبيه فوري عند أول job يوصل للـ DLQ.
 * 4) إعادة تشغيل آمنة: نرجع job من الـ DLQ للطابور بعد ما نصلح السبب.
 */

class JobQueue
{
    private array $pending = [];
    private array $deadLetter = [];
    public array $alerts = [];

    public function push(string $name, callable $work): void
    {
        $this->pending[] = ['name' => $name, 'work' => $work, 'attempts' => 0];
    }

    public function process(int $maxAttempts = 3): void
    {
        while ($this->pending !== []) {
            $job = array_shift($this->pending);
            $job['attempts']++;
            try {
                ($job['work'])();
                echo "نجح: {$job['name']}\n";
            } catch (Throwable $e) {
                if ($job['attempts'] < $maxAttempts) {
                    // يتعاد (في الحقيقة: release مع backoff متزايد)
                    $this->pending[] = $job;
                    echo "فشلت محاولة {$job['attempts']} لـ {$job['name']}: {$e->getMessage()} — هيتعاد\n";
                } else {
                    // فشل نهائي: dead-letter + تنبيه
                    $job['error'] = $e->getMessage();
                    $this->deadLetter[] = $job;
                    $this->alerts[] = "تنبيه: {$job['name']} وصل للـ DLQ بعد {$job['attempts']} محاولات";
                    echo "اتنقل للـ DLQ: {$job['name']}\n";
                }
            }
        }
    }

    // إعادة تشغيل آمنة من الـ DLQ بعد إصلاح السبب
    public function replayDeadLetter(string $name, callable $fixedWork): void
    {
        foreach ($this->deadLetter as $i => $job) {
            if ($job['name'] === $name) {
                unset($this->deadLetter[$i]);
                $this->push($name, $fixedWork); // يرجع للطابور بمحاولات جديدة
                echo "اتعاد تشغيل: $name\n";
                return;
            }
        }
    }

    public function deadLetterCount(): int
    {
        return count($this->deadLetter);
    }
}

// ---------- تجربة ----------
$q = new JobQueue();
$q->push('إرسال فواتير', fn() => print("اتبعتت\n"));
$q->push('مزامنة مخزون', function () { throw new RuntimeException('الخدمة الخارجية واقعة'); });
$q->process();
print_r($q->alerts);
echo "في DLQ: {$q->deadLetterCount()} job\n";

// بعد ما صلحنا الخدمة الخارجية:
$q->replayDeadLetter('مزامنة مخزون', fn() => print("المزامنة تمت\n"));
$q->process();
