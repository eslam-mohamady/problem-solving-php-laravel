<?php
/**
 * الدرس 6 - مسألة 30: كارثة الـ IDOR والـ mass assignment
 *
 * القصة: مستخدم غّير رقم الـ id في اللينك وشاف فواتير غيره (IDOR)،
 * وبعت role=admin في الـ request وبقى أدمن (mass assignment).
 *
 * الثغرة 1 — IDOR (Insecure Direct Object Reference):
 *   // الكود الغلط:
 *   Route::get('/invoices/{id}', fn($id) => Invoice::findOrFail($id));
 *   أي حد يغير الرقم يشوف فاتورة أي حد.
 *
 *   // الإصلاح: الاستعلام مقيد بالمستخدم الحالي
 *   Route::get('/invoices/{id}', function ($id) {
 *       return Invoice::where('user_id', auth()->id())->findOrFail($id);
 *   });
 *   // أو الأفضل: Policy
 *   // $this->authorize('view', $invoice);
 *   // وفي InvoicePolicy: return $user->id === $invoice->user_id;
 *
 * الثغرة 2 — Mass Assignment:
 *   // الكود الغلط:
 *   $user->update($request->all()); // أي حقل في الـ request بيتحفظ، حتى role!
 *
 *   // الإصلاح أ: قائمة بيضاء في الموديل
 *   protected $fillable = ['name', 'email']; // role مش فيها: ميتحفظش
 *
 *   // الإصلاح ب (الأفضل): validated بس
 *   $user->update($request->validated()); // بس الحقول اللي عدت الـ FormRequest
 */

// ---------- محاكاة ----------
class User
{
    // القائمة البيضاء: دي بس اللي مسموح تتكتب بـ update
    private array $fillable = ['name', 'email'];

    public function __construct(
        public string $name,
        public string $email,
        public string $role = 'customer',
    ) {}

    // الطريقة الآمنة: تتجاهل أي حقل مش في الـ fillable
    public function updateSafely(array $input): void
    {
        foreach ($input as $key => $value) {
            if (in_array($key, $this->fillable, true)) {
                $this->$key = $value;
            }
            // role هنا اتجاهل تمامًا
        }
    }
}

$user = new User('أحمد', 'ahmed@mail.com');
$user->updateSafely(['name' => 'أحمد محمد', 'role' => 'admin']); // هجوم
echo "الاسم: {$user->name} — الدور: {$user->role}\n";
// الاسم اتحدث، بس الدور فضل customer رغم إن المهاجم بعت admin
