<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('treasury_pin')->nullable());

        // "start" is the opening total; "add" and "withdraw" are money moved by hand.
        Schema::create('treasury_moves', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->unsignedBigInteger('amount'); // poisha
            $table->date('moved_on');
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_moves');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('treasury_pin'));
    }
};
