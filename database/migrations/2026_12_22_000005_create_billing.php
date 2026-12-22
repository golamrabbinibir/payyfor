<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Our own receiving accounts, shown to customers when they pay.
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->default('Bank');
            $table->string('bank_name', 100);
            $table->string('account_name', 150);
            $table->string('account_number', 60);
            $table->string('branch', 150)->nullable();
            $table->string('note')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('bank_account_id')->nullable();
            // The bills this money was meant for; empty means oldest first.
            $table->text('entry_ids')->nullable();
        });

        // What a customer says they paid. Counts only after the admin approves it.
        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained();
            $table->unsignedBigInteger('amount');
            $table->text('entry_ids')->nullable();
            $table->string('txn_ref', 80)->nullable();
            $table->string('proof_path');
            $table->string('status', 10)->default('pending')->index();
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['bank_account_id', 'entry_ids']));
        Schema::dropIfExists('bank_accounts');
    }
};
