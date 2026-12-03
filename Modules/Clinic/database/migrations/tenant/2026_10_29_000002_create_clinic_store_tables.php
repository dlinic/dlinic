<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_store_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->string('name', 160);
            $table->string('name_en', 160)->nullable(); // English name
            $table->string('category', 100)->default('مستلزمات');
            $table->string('category_en', 100)->nullable(); // English category
            $table->text('description')->nullable();
            $table->text('description_en')->nullable(); // English description
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->string('image')->nullable();
            $table->json('features')->nullable();
            $table->json('features_en')->nullable(); // English features
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->index(['clinic_id', 'is_visible']);
        });

        Schema::create('clinic_store_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('order_number', 32);
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30);
            $table->text('delivery_address');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('payment_method', 40)->default('cash_on_delivery');
            $table->string('payment_status', 24)->default('unpaid');
            $table->string('status', 24)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['clinic_id', 'order_number']);
            $table->index(['clinic_id', 'patient_id', 'created_at']);
            $table->index(['clinic_id', 'status']);
        });

        Schema::create('clinic_store_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('clinic_store_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('clinic_store_products')->nullOnDelete();
            $table->string('product_name', 160);
            $table->string('product_name_en', 160)->nullable(); // English product name
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });

        Schema::create('clinic_store_favorites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('clinic_store_products')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['clinic_id', 'patient_id', 'product_id']);
        });

        Schema::create('clinic_store_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('clinic_store_products')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->unique(['clinic_id', 'patient_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_store_reviews');
        Schema::dropIfExists('clinic_store_favorites');
        Schema::dropIfExists('clinic_store_order_items');
        Schema::dropIfExists('clinic_store_orders');
        Schema::dropIfExists('clinic_store_products');
    }
};
