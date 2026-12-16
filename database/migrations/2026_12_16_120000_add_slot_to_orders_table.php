<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fascia di ritiro (ricreazione / pausa pranzo): un ordine per fascia al giorno,
 * e la lista "Da scaldare" del bar tenuta separata per fascia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('slot', 20)->default('ricreazione')->after('service_date');
        });
        Schema::table('orders', function (Blueprint $table) {
            // Prima il nuovo indice, poi si toglie il vecchio (in MySQL serve alla chiave esterna su user_id).
            $table->unique(['user_id', 'service_date', 'slot']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'service_date']);
        });

        Schema::table('prep_statuses', function (Blueprint $table) {
            $table->string('slot', 20)->default('ricreazione')->after('service_date');
        });
        Schema::table('prep_statuses', function (Blueprint $table) {
            $table->unique(['service_date', 'slot', 'product_id']);
        });
        Schema::table('prep_statuses', function (Blueprint $table) {
            $table->dropUnique(['service_date', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::table('prep_statuses', function (Blueprint $table) {
            $table->unique(['service_date', 'product_id']);
        });
        Schema::table('prep_statuses', function (Blueprint $table) {
            $table->dropUnique(['service_date', 'slot', 'product_id']);
            $table->dropColumn('slot');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique(['user_id', 'service_date']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'service_date', 'slot']);
            $table->dropColumn('slot');
        });
    }
};
