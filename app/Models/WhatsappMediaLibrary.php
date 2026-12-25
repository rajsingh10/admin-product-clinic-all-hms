<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\File;

class WhatsappMediaLibrary extends Model
{
    protected $table = 'whatsapp_media_library';

    protected $fillable = [
        'name',
        'type',
        'format',
        'mime_type',
        'file_path',
        'file_size',
        'uploaded_by',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        if (\Illuminate\Support\Facades\Route::has('whatsapp.media_library.file') && $this->id) {
            return route('whatsapp.media_library.file', $this->id);
        }

        return asset('storage/' . ltrim((string) $this->file_path, '/'));
    }

    public function getHumanSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'video' => 'bi-film',
            'document' => 'bi-file-earmark-text',
            default => 'bi-image',
        };
    }

    public function typeBadgeClass(): string
    {
        return match ($this->type) {
            'video' => 'bg-info',
            'document' => 'bg-secondary',
            default => 'bg-success',
        };
    }

    public function deleteStoredFile(): void
    {
        $fullPath = public_path($this->file_path);

        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}
