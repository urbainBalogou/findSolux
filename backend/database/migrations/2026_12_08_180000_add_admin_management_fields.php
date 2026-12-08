<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable();
            $table->string('invited_google_email')->nullable()->unique();
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->text('admin_note')->nullable();
        });

        Schema::table('wallet_entries', function (Blueprint $table) {
            $table->foreignId('adjusted_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wallet_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('adjusted_by_admin_id');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn('admin_note');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['invited_google_email']);
            $table->dropColumn(['disabled_at', 'invited_google_email']);
        });
    }
};
