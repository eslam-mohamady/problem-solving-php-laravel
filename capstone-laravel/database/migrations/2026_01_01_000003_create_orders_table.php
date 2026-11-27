<?php
// جدول الطلبات: مفتاح منع التكرار unique — دي حماية الـ idempotency على مستوى الداتابيز
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->unique(); // نفس الـ key = نفس الطلب
            $table->string('product_name');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('total_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
