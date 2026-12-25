<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            // Card fee the supplier charges, in hundredths of a percent: 300 is 3%.
            $table->unsignedInteger('fee_rate')->nullable();
            $table->boolean('fee_hidden')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('entries', fn (Blueprint $table) => $table->dropColumn(['fee_rate', 'fee_hidden']));
    }
};
