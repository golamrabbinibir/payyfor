<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empty (null) means the owner, who can do everything. A team member has a list.
        Schema::table('users', fn (Blueprint $table) => $table->json('permissions')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('permissions'));
    }
};
