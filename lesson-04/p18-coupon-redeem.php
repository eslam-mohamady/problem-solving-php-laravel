<?php
/**
 * الدرس 4 - مسألة 18: الكوبون اتستخدم مرتين
 *
 * القصة: كوبون "استخدام واحد لكل عميل" اتستخدم 3 مرات في نفس الثانية.
 *
 * الحل من الصفر: قيد unique في الداتابيز + إدخال أولًا وفحص ثانيًا.
 * 1) جدول coupon_redemptions عليه unique (coupon_id, customer_id):
 *    مستحيل نفس العميل يستخدم الكوبون مرتين مهما تزامن.
 * 2) العدّاد الإجمالي للكوبون بـ UPDATE شرطي (زي مسألة المحفظة).
 * 3) كل حالة رفض ليها رسالة واضحة.
 */

class CouponStore
{
    public array $redemptions = []; // "coupon|customer" => true
    public array $usageCount = [];  // coupon => عدد الاستخدامات
    public array $caps = ['SAVE50' => 2]; // حد أقصى إجمالي لكل كوبون

    public function redeem(string $coupon, int $customerId): string
    {
        if (!isset($this->caps[$coupon])) {
            return "مرفوض: الكوبون $coupon مش موجود";
        }

        // 1) فحص الاستخدام المسبق — في الحقيقة ده unique index بيرمي exception
        $key = "$coupon|$customerId";
        if (isset($this->redemptions[$key])) {
            return "مرفوض: استخدمت الكوبون ده قبل كده";
        }

        // 2) فحص الحد الأقصى الإجمالي — في الحقيقة UPDATE شرطي atomic
        $used = $this->usageCount[$coupon] ?? 0;
        if ($used >= $this->caps[$coupon]) {
            return "مرفوض: الكوبون ده خلص (وصل للحد الأقصى)";
        }

        // 3) التسجيل
        $this->redemptions[$key] = true;
        $this->usageCount[$coupon] = $used + 1;
        return "تم: الكوبون اتحسب لحسابك";
    }
}

$store = new CouponStore();
echo $store->redeem('SAVE50', 1), "\n";  // تم
echo $store->redeem('SAVE50', 1), "\n";  // مرفوض: مكرر لنفس العميل
echo $store->redeem('SAVE50', 2), "\n";  // تم (آخر واحد في الحد)
echo $store->redeem('SAVE50', 3), "\n";  // مرفوض: الحد الأقصى خلص

/* SQL:
   CREATE TABLE coupon_redemptions (
     coupon_id INT, customer_id INT,
     UNIQUE KEY uniq_redemption (coupon_id, customer_id)
   );
   UPDATE coupons SET used = used + 1 WHERE code = ? AND used < max_uses;
   في Laravel: امسك QueryException برقم 23000 (انتهاك unique) وارجع
   رسالة "استخدمت الكوبون قبل كده".
*/
