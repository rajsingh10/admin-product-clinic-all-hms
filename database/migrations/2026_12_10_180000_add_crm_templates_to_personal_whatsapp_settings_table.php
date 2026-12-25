<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('personal_whatsapp_settings')) {
            return;
        }

        Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('personal_whatsapp_settings', 'lead_message_enabled')) {
                $table->boolean('lead_message_enabled')->default(true)->after('attach_pdf');
            }
            if (!Schema::hasColumn('personal_whatsapp_settings', 'lead_message_template')) {
                $table->text('lead_message_template')->nullable()->after('lead_message_enabled');
            }
            if (!Schema::hasColumn('personal_whatsapp_settings', 'followup_message_enabled')) {
                $table->boolean('followup_message_enabled')->default(true)->after('lead_message_template');
            }
            if (!Schema::hasColumn('personal_whatsapp_settings', 'followup_message_template')) {
                $table->text('followup_message_template')->nullable()->after('followup_message_enabled');
            }
            if (!Schema::hasColumn('personal_whatsapp_settings', 'meeting_message_enabled')) {
                $table->boolean('meeting_message_enabled')->default(true)->after('followup_message_template');
            }
            if (!Schema::hasColumn('personal_whatsapp_settings', 'meeting_message_template')) {
                $table->text('meeting_message_template')->nullable()->after('meeting_message_enabled');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('personal_whatsapp_settings')) {
            return;
        }

        Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
            $cols = [
                'lead_message_enabled',
                'lead_message_template',
                'followup_message_enabled',
                'followup_message_template',
                'meeting_message_enabled',
                'meeting_message_template',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('personal_whatsapp_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
