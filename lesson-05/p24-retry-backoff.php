<?php
/**
 * الدرس 5 - مسألة 24: إعادة المحاولة مع exponential backoff و jitter
 *
 * القصة: خدمة خارجية وقعت دقيقتين، و 5000 job فضلوا يعيدوا في نفس
 * اللحظة ووقعوها تاني (ده اسمه thundering herd).
 *
 * الحل:
 * 1) Exponential backoff: كل محاولة تستنى ضعف اللي قبلها
 *    (1 ثانية، 2، 4، 8...) عشان ندي الخدمة وقت تلحق.
 * 2) Jitter: نضيف عشوائية لكل انتظار عشان الـ 5000 job مايعيدوش
 *    كلهم في نفس اللحظة.
 * 3) حد أقصى للمحاولات + تمييز الأخطاء:
 *    خطأ شبكة/500: يتعاد. خطأ 404/validation: أل، ميتحلش بإعادة.
 */

class RetryableException extends RuntimeException {}     // خطأ يستاهل إعادة
class NonRetryableException extends RuntimeException {}  // خطأ إعادته عبث

function withRetry(callable $work, int $maxAttempts = 5): mixed
{
    $attempt = 0;
    while (true) {
        $attempt++;
        try {
            return $work($attempt);
        } catch (NonRetryableException $e) {
            echo "محاولة $attempt: خطأ نهائي ({$e->getMessage()}) — مش هنعيد\n";
            throw $e; // رمي فورًا من غير إعادة
        } catch (RetryableException $e) {
            if ($attempt >= $maxAttempts) {
                echo "محاولة $attempt: فشلت ووصلنا للحد الأقصى\n";
                throw $e;
            }
            // backoff: 2^attempt ثانية + jitter عشوائي لحد ثانية
            $wait = (2 ** $attempt) + (mt_rand(0, 1000) / 1000);
            echo "محاولة $attempt فشلت، هنعيد بعد {$wait} ثانية\n";
            // في الحقيقة: usleep((int)($wait * 1_000_000));
            // في Laravel queue: ->backoff([1, 2, 4, 8]) بدل النوم هنا
        }
    }
}

// ---------- تجربة: خدمة بتفشل مرتين وتنجح ----------
$attempts = 0;
try {
    $result = withRetry(function () use (&$attempts) {
        $attempts++;
        if ($attempts < 3) {
            throw new RetryableException('timeout في الاتصال');
        }
        return 'الخدمة ردت بنجاح';
    });
    echo "النتيجة: $result بعد $attempts محاولات\n";
} catch (Throwable $e) {
    echo "استسلمنا: {$e->getMessage()}\n";
}
