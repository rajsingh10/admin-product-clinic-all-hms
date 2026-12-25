<?php

namespace App\Services;

use App\Models\WhatsappMediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class WhatsappMediaLibraryService
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    private const MAX_VIDEO_BYTES = 16 * 1024 * 1024;

    private const MAX_DOCUMENT_BYTES = 100 * 1024 * 1024;

    private const UPLOAD_DIR = 'uploads/whatsapp/media';

    public function store(UploadedFile $file, ?int $userId = null, ?string $headerFormat = null): array
    {
        $resolved = $this->resolveMediaType($file);
        $format = strtoupper((string) $headerFormat);

        if ($format !== '' && !$this->formatMatchesType($format, $resolved['type'])) {
            return [
                'success' => false,
                'message' => 'Expected ' . strtolower($format) . ' file. Please upload a matching file type.',
            ];
        }

        $maxBytes = match ($resolved['type']) {
            'image' => self::MAX_IMAGE_BYTES,
            'video' => self::MAX_VIDEO_BYTES,
            default => self::MAX_DOCUMENT_BYTES,
        };

        if ($file->getSize() > $maxBytes) {
            return [
                'success' => false,
                'message' => match ($resolved['type']) {
                    'image' => 'Image must be 5 MB or smaller.',
                    'video' => 'Video must be 16 MB or smaller.',
                    default => 'Document must be 100 MB or smaller.',
                },
            ];
        }

        $directory = public_path(self::UPLOAD_DIR);
        File::ensureDirectoryExists($directory);

        $originalName = $file->getClientOriginalName();
        $fileSize = (int) $file->getSize();
        $storedName = Str::uuid() . '.' . $resolved['extension'];
        $file->move($directory, $storedName);

        $relativePath = self::UPLOAD_DIR . '/' . $storedName;
        $mediaFormat = strtoupper($resolved['type'] === 'image' ? 'IMAGE' : ($resolved['type'] === 'video' ? 'VIDEO' : 'DOCUMENT'));

        $media = WhatsappMediaLibrary::create([
            'name' => $originalName,
            'type' => $resolved['type'],
            'format' => $mediaFormat,
            'mime_type' => $resolved['mime'],
            'file_path' => $relativePath,
            'file_size' => $fileSize,
            'uploaded_by' => $userId,
        ]);

        return [
            'success' => true,
            'message' => 'Media uploaded successfully.',
            'media' => $this->serializeMedia($media),
        ];
    }

    public function delete(WhatsappMediaLibrary $media): array
    {
        $media->deleteStoredFile();
        $media->delete();

        return [
            'success' => true,
            'message' => 'Media deleted successfully.',
        ];
    }

    public function serializeMedia(WhatsappMediaLibrary $media): array
    {
        return [
            'id' => $media->id,
            'name' => $media->name,
            'type' => $media->type,
            'format' => $media->format,
            'mime_type' => $media->mime_type,
            'url' => $media->url,
            'file_size' => $media->file_size,
            'human_size' => $media->human_size,
            'uploaded_by' => $media->uploaded_by,
            'uploader_name' => $media->uploader?->name,
            'created_at' => $media->created_at?->toDateTimeString(),
        ];
    }

    /**
     * @return array{type: string, mime: string, extension: string}
     */
    private function resolveMediaType(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mimeType = strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));

        $extensionMimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'mp4' => 'video/mp4',
            '3gp' => 'video/3gpp',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt' => 'text/plain',
        ];

        if (
            in_array($mimeType, ['application/octet-stream', 'binary/octet-stream', ''], true)
            && isset($extensionMimeMap[$extension])
        ) {
            $mimeType = $extensionMimeMap[$extension];
        }

        if (str_starts_with($mimeType, 'image/')) {
            $type = 'image';
        } elseif (str_starts_with($mimeType, 'video/') || in_array($extension, ['mp4', '3gp', 'mov', 'webm'], true)) {
            $type = 'video';
            if (!str_starts_with($mimeType, 'video/')) {
                $mimeType = $extensionMimeMap[$extension] ?? 'video/mp4';
            }
        } else {
            $type = 'document';
        }

        if ($type === 'video') {
            $extension = in_array($extension, ['mp4', '3gp', 'mov', 'webm'], true) ? $extension : 'mp4';
            if ($extension === 'mp4') {
                $mimeType = 'video/mp4';
            }
        } elseif ($extension === '' || $extension === 'bin') {
            $extension = match ($type) {
                'image' => 'jpg',
                default => 'pdf',
            };
        }

        return [
            'type' => $type,
            'mime' => $mimeType,
            'extension' => $extension,
        ];
    }

    private function formatMatchesType(string $format, string $type): bool
    {
        return match ($format) {
            'IMAGE' => $type === 'image',
            'VIDEO' => $type === 'video',
            'DOCUMENT' => $type === 'document',
            default => true,
        };
    }
}
