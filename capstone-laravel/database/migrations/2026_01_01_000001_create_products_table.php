<?php
// جدول المنتجات: الاسم + المفتاح الموحد + السعر بالقروش + المخزون
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');            // الاسم الأصلي للعرض
            $table->string('key')->unique();   // الاسم بعد التنضيف (مفتاح البحث)
            $table->unsignedInteger('price_cents'); // السعر بالقروش زي مسألة الفلوس
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
