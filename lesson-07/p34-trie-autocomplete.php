<?php
/**
 * الدرس 7 - مسألة 34: الـ autocomplete بـ trie
 *
 * القصة: مربع بحث لازم يقترح أشهر 5 منتجات لكل حرف يتكتب
 * في أقل من 50ms.
 *
 * الفكرة (من الصفر): الـ Trie شجرة حروف:
 * كل حرف عقدة، وكل مسار من الجذر يكون كلمة. البحث عن prefix
 * معناه ننزل المسار بتاعه بس — مش بنلف على كل المنتجات.
 * وفي كل عقدة نخزن أشهر 5 كلمات تحتها، فالاقتراحات جاهزة فورًا.
 */

class TrieNode
{
    public array $children = []; // حرف => TrieNode
    public array $top = [];      // أشهر 5 اقتراحات تحت العقدة دي: [كلمة => شعبية]
}

class AutocompleteTrie
{
    private TrieNode $root;

    public function __construct()
    {
        $this->root = new TrieNode();
    }

    public function insert(string $word, int $popularity): void
    {
        $node = $this->root;
        $this->updateTop($node, $word, $popularity);
        // mb_str_split عشان العربي يتعامل حرف حرف صح
        foreach (mb_str_split(mb_strtolower($word)) as $char) {
            $node->children[$char] ??= new TrieNode();
            $node = $node->children[$char];
            $this->updateTop($node, $word, $popularity);
        }
    }

    // نخلي كل عقدة شايلة أشهر 5 بس تحتها
    private function updateTop(TrieNode $node, string $word, int $popularity): void
    {
        $node->top[$word] = $popularity;
        arsort($node->top);
        $node->top = array_slice($node->top, 0, 5, true);
    }

    public function suggest(string $prefix): array
    {
        $node = $this->root;
        foreach (mb_str_split(mb_strtolower($prefix)) as $char) {
            if (!isset($node->children[$char])) {
                return []; // مفيش حاجة بتبدأ بالـ prefix ده
            }
            $node = $node->children[$char];
        }
        return array_keys($node->top); // جاهزة: مفيش حساب وقت البحث
    }
}

// ---------- تجربة ----------
$trie = new AutocompleteTrie();
$trie->insert('شاورما فراخ', 900);
$trie->insert('شاورما لحمة', 800);
$trie->insert('شاي', 500);
$trie->insert('شيبسي', 300);

print_r($trie->suggest('شا'));  // [شاورما فراخ, شاورما لحمة, شاي]
print_r($trie->suggest('شاي')); // [شاي]
print_r($trie->suggest('xyz')); // []
