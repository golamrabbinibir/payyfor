<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Business costs and other income that go into a month's final result.
        Schema::create('cost_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->unsignedBigInteger('amount'); // poisha
            $table->date('spent_on')->index();
            $table->timestamps();
        });

        Schema::create('checked_months', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checked_months');
        Schema::dropIfExists('cost_items');
    }
};
