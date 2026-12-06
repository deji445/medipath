<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_users') || Schema::hasColumn('staff_users', 'remember_token')) {
            return;
        }

        Schema::table('staff_users', function (Blueprint $table): void {
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        // Retain authentication state during routine rollback.
    }
};
