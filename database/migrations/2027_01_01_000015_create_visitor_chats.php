<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Live chat with people on the website who have no account.
        Schema::create('visitor_chats', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });
        Schema::create('visitor_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_chat_id')->constrained()->cascadeOnDelete();
            $table->boolean('from_team')->default(false);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_messages');
        Schema::dropIfExists('visitor_chats');
    }
};
