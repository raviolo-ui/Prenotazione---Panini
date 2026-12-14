<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('service_date');
            $table->unsignedInteger('number');
            $table->unsignedInteger('total_cents');
            $table->string('note', 200)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'service_date']);
            $table->unique(['service_date', 'number']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('drink_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name');            // nome al momento dell'ordine
            $table->string('drink_name')->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price_cents');
            $table->timestamps();
        });

        // "Fatto / Pronti" della lista Da scaldare, per giorno e prodotto.
        Schema::create('prep_statuses', function (Blueprint $table) {
            $table->id();
            $table->date('service_date');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();

            $table->unique(['service_date', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prep_statuses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
