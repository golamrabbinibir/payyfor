<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Suppliers the owner trusts to type their own USDT rate, and when one did.
        Schema::table('users', fn (Blueprint $table) => $table->boolean('can_rate')->default(false));
        Schema::table('entries', fn (Blueprint $table) => $table->timestamp('supplier_rate_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('can_rate'));
        Schema::table('entries', fn (Blueprint $table) => $table->dropColumn('supplier_rate_at'));
    }
};
