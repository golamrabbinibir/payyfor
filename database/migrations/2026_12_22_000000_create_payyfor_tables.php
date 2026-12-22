<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 10)->default('client')->index();
            $table->string('phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->boolean('must_change_password')->default(true);
            $table->boolean('active')->default(true);
        });

        // Money is stored as whole cents / poisha, never as floats.
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->date('entry_date')->index();
            $table->foreignId('client_id')->constrained('users');
            $table->foreignId('vendor_id')->constrained('users');
            $table->string('ad_account_name');
            $table->string('ad_account_id', 40);
            $table->string('bm_name')->nullable();
            $table->string('bm_id', 40)->nullable();
            $table->unsignedBigInteger('dollar_cents');
            $table->text('card_number'); // encrypted
            $table->string('card_last4', 4);
            $table->unsignedInteger('buy_rate')->nullable(); // poisha per dollar
            $table->unsignedInteger('sell_rate');            // poisha per dollar
            $table->string('status', 10)->default('done');
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users'); // client: received, vendor: paid
            $table->date('paid_on');
            $table->unsignedBigInteger('amount'); // poisha
            $table->string('method', 30);
            $table->string('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('entries');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone', 'company', 'must_change_password', 'active']);
        });
    }
};
