<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('kind')->default('item'); // item | menu | drink
            $table->string('name');                  // "Margherita"
            $table->string('label')->nullable();     // "Pizzetta Margherita" (bar e riepiloghi)
            $table->string('category')->nullable();  // "Pizzette"
            $table->string('description')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('badge')->nullable();      // "Nuovo", "La più amata"...
            $table->string('badge_tone')->nullable(); // lime | light | brand
            $table->string('gift')->nullable();       // "fusotti" -> "(+ fusotti)"
            $table->boolean('is_hot')->default(true); // va scaldato
            $table->boolean('is_featured')->default(false); // offerta del giorno
            $table->boolean('is_available')->default(true);
            $table->foreignId('includes_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
