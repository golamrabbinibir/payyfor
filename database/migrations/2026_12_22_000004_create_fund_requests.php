<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->string('ad_account_id', 40);
            $table->string('ad_account_name');
            $table->unsignedBigInteger('dollar_cents');
            $table->string('note', 500)->nullable();
            $table->string('status', 10)->default('pending')->index();
            $table->string('reason')->nullable();
            $table->foreignId('entry_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_requests');
    }
};
