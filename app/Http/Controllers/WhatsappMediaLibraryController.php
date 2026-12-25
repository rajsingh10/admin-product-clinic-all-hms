<?php

namespace App\Http\Controllers;

use App\Models\WhatsappMediaLibrary;
use App\Services\WhatsappMediaLibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WhatsappMediaLibraryController extends Controller
{
    public function __construct(
        private WhatsappMediaLibraryService $mediaLibraryService
    ) {
    }

    public function index(Request $request)
    {
        $type = $request->query('type');

        $mediaItems = WhatsappMediaLibrary::with('uploader')
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $stats = [
            'total' => WhatsappMediaLibrary::count(),
            'images' => WhatsappMediaLibrary::where('type', 'image')->count(),
            'videos' => WhatsappMediaLibrary::where('type', 'video')->count(),
            'documents' => WhatsappMediaLibrary::where('type', 'document')->count(),
        ];

        return view('whatsapp_bulk.media_library', compact('mediaItems', 'stats', 'type'));
    }

    public function list(Request $request)
    {
        $format = strtoupper((string) $request->query('format', ''));
        $type = match ($format) {
            'IMAGE' => 'image',
            'VIDEO' => 'video',
            'DOCUMENT' => 'document',
            default => $request->query('type'),
        };

        $items = WhatsappMediaLibrary::query()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->limit(60)
            ->get()
            ->map(fn (WhatsappMediaLibrary $media) => $this->mediaLibraryService->serializeMedia($media));

        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'file' => 'required|file',
                'header_format' => 'nullable|in:IMAGE,VIDEO,DOCUMENT',
            ]);

            $result = $this->mediaLibraryService->store(
                $request->file('file'),
                $request->user()?->id,
                $data['header_format'] ?? null
            );

            if (!$request->expectsJson()) {
                if ($result['success'] ?? false) {
                    return redirect()
                        ->route('whatsapp.media_library')
                        ->with('success', $result['message'] ?? 'Media uploaded successfully.');
                }

                return back()->with('error', $result['message'] ?? 'Upload failed.');
            }

            return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
        } catch (ValidationException $exception) {
            if (!$request->expectsJson()) {
                return back()
                    ->withErrors($exception->errors())
                    ->with('error', $exception->getMessage());
            }

            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('WhatsApp media library upload failed', [
                'message' => $exception->getMessage(),
            ]);

            if (!$request->expectsJson()) {
                return back()->with('error', 'Upload failed. Please check folder permissions and try again.');
            }

            return response()->json([
                'success' => false,
                'message' => 'Upload failed. Please check folder permissions and try again.',
            ], 500);
        }
    }

    public function file(WhatsappMediaLibrary $mediaLibrary)
    {
        $path = ltrim((string) $mediaLibrary->file_path, '/');

        if ($path === '') {
            abort(404);
        }

        $publicFullPath = public_path($path);
        if (file_exists($publicFullPath) && is_file($publicFullPath)) {
            $mimeType = $mediaLibrary->mime_type ?: (mime_content_type($publicFullPath) ?: 'application/octet-stream');

            return response()->file($publicFullPath, [
                'Content-Type' => $mimeType,
            ]);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            $storageFullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
            $mimeType = $mediaLibrary->mime_type ?: (\Illuminate\Support\Facades\Storage::disk('public')->mimeType($path) ?: 'application/octet-stream');

            return response()->file($storageFullPath, [
                'Content-Type' => $mimeType,
            ]);
        }

        abort(404);
    }

    public function destroy(WhatsappMediaLibrary $mediaLibrary)
    {
        $result = $this->mediaLibraryService->delete($mediaLibrary);

        return response()->json($result);
    }
}
