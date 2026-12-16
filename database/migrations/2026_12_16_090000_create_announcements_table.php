<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->string('body', 400)->nullable();
            $table->string('tone')->default('info'); // info | warning | promo
            $table->date('starts_on')->nullable();   // vuoto = da subito
            $table->date('ends_on')->nullable();     // vuoto = senza scadenza
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
