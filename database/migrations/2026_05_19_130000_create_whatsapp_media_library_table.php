<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_media_library')) {
            Schema::create('whatsapp_media_library', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->enum('type', ['image', 'video', 'document']);
                $table->enum('format', ['IMAGE', 'VIDEO', 'DOCUMENT']);
                $table->string('mime_type', 120)->nullable();
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
    
                $table->index(['type', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_media_library');
    }
};
