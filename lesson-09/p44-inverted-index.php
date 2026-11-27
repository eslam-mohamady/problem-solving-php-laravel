<?php
/**
 * الدرس 9 - مسألة 44: بحث بـ inverted index
 *
 * القصة: LIKE '%كلمة%' على مليون مقال بقى بطيء جدًا
 * (بيقرأ كل صف ويدور جواه: full table scan).
 *
 * الحل: الـ Inverted Index — نفس فكرة فهرس آخر الكتاب:
 * بدل ما تدور في كل صفحة، الفهرس بيقولك الكلمة في أنهي صفحات.
 * كلمة => قائمة المقالات اللي فيها.
 *
 * الترتيب بـ TF-IDF:
 * - TF: الكلمة اتكررت قد إيه في المقال ده (كل ما زاد، أهم).
 * - IDF: الكلمة نادرة قد إيه في كل المقالات (النادرة أهم من الشائعة).
 * - score = TF × IDF لكل كلمة في الاستعلام، ونجمع.
 */

class InvertedIndex
{
    private array $index = [];      // كلمة => [docId => تكرار]
    private array $docLengths = []; // docId => عدد كلماته
    private int $docCount = 0;
    // كلمات شائعة متهملة (stop words)
    private array $stopWords = ['في', 'من', 'على', 'إلى', 'the', 'a', 'is', 'و'];

    private function tokenize(string $text): array
    {
        $text = mb_strtolower($text);
        $words = preg_split('/[\s،.!؟?]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_diff($words, $this->stopWords));
    }

    public function addDocument(int $docId, string $text): void
    {
        $this->docCount++;
        $words = $this->tokenize($text);
        $this->docLengths[$docId] = max(count($words), 1);
        foreach (array_count_values($words) as $word => $count) {
            $this->index[$word][$docId] = $count;
        }
    }

    public function search(string $query): array
    {
        $scores = [];
        foreach ($this->tokenize($query) as $word) {
            $docs = $this->index[$word] ?? [];
            if ($docs === []) continue;
            // IDF: log(عدد المقالات / عدد المقالات اللي فيها الكلمة)
            $idf = log($this->docCount / count($docs));
            foreach ($docs as $docId => $count) {
                // TF مقسمة على طول المقال عشان المقال الطويل ميكسبش بالطول
                $tf = $count / $this->docLengths[$docId];
                $scores[$docId] = ($scores[$docId] ?? 0) + $tf * $idf;
            }
        }
        arsort($scores);
        return $scores;
    }
}

// ---------- تجربة ----------
$idx = new InvertedIndex();
$idx->addDocument(1, 'وصفة شاورما الفراخ في البيت خطوة خطوة');
$idx->addDocument(2, 'أفضل مطاعم الشاورما في القاهرة');
$idx->addDocument(3, 'طريقة عمل الكشري المصري');
foreach ($idx->search('شاورما') as $doc => $score) {
    printf("مقال %d: score=%.4f\n", $doc, $score);
}
// المتوقع: مقال 1 و 2 بس، ومقال 3 ميطلعش
