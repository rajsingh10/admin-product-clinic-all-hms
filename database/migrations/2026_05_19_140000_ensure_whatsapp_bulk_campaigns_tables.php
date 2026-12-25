<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_bulk_campaigns')) {
            Schema::create('whatsapp_bulk_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('template_id')->nullable()->constrained('whatsapp_message_templates')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('status', ['completed', 'partial', 'failed'])->default('completed');
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->json('config')->nullable();
                $table->json('filters')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }

        if (!Schema::hasTable('whatsapp_bulk_campaign_recipients')) {
            Schema::create('whatsapp_bulk_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bulk_campaign_id')->constrained('whatsapp_bulk_campaigns')->cascadeOnDelete();
                $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
                $table->string('phone')->nullable();
                $table->string('lead_name')->nullable();
                $table->enum('status', ['sent', 'failed', 'skipped'])->default('sent');
                $table->text('error_message')->nullable();
                $table->string('meta_message_id')->nullable();
                $table->foreignId('whatsapp_message_id')->nullable()->constrained('whatsapp_messages')->nullOnDelete();
                $table->timestamps();

                $table->index(['bulk_campaign_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_bulk_campaign_recipients');
        Schema::dropIfExists('whatsapp_bulk_campaigns');
    }
};
