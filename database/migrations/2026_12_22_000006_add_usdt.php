<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            // USDT per dollar, four decimals: 1.03 is stored as 10300.
            $table->unsignedInteger('usdt_rate')->nullable();
            // Taka price of one USDT, in poisha. Used only to work out our cost.
            $table->unsignedInteger('usdt_bdt')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('currency', 4)->default('BDT');
        });
    }

    public function down(): void
    {
        Schema::table('entries', fn (Blueprint $table) => $table->dropColumn(['usdt_rate', 'usdt_bdt']));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('currency'));
    }
};
