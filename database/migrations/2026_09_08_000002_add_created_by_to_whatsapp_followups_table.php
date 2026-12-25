<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('whatsapp_followups', 'created_by')) {
            Schema::table('whatsapp_followups', function (Blueprint $table) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('assigned_user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('whatsapp_followups', 'created_by')) {
            Schema::table('whatsapp_followups', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};