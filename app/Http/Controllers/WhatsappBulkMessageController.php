<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use App\Models\WhatsAppMessageTemplate;
use App\Services\BulkMessageService;
use App\Services\WhatsappTemplateSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class WhatsappBulkMessageController extends Controller
{
    public function __construct(
        private BulkMessageService $bulkMessageService,
        private WhatsappTemplateSyncService $templateSyncService
    ) {
    }

    public function index(Request $request)
    {
        try {
            $this->templateSyncService->syncFromMeta();
            $templates = $this->templateSyncService->getApprovedTemplates();
        } catch (\Throwable $e) {
            Log::error('Bulk WhatsApp page failed to load templates', ['error' => $e->getMessage()]);
            $templates = collect();
        }

        try {
            $statuses = Lead::statusOptions();
            $staff = User::query()
                ->where(function ($q) {
                    $q->where('isDeleted', 0)->orWhereNull('isDeleted');
                })
                ->orderBy('name')
                ->get(['id', 'name']);
        } catch (\Throwable $e) {
            Log::error('Bulk WhatsApp page failed to load filters', ['error' => $e->getMessage()]);
            $statuses = collect();
            $staff = collect();
        }

        $preselectedIds = collect(explode(',', (string) $request->get('ids', '')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $templatesPayload = collect();
        foreach ($templates as $template) {
            try {
                $templatesPayload->put($template->id, $template->toBulkMessageStructure());
            } catch (\Throwable $e) {
                Log::warning('Bulk WhatsApp template structure skipped', [
                    'template_id' => $template->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return view('whatsapp_bulk.bulk-message', [
            'templates' => $templates,
            'templatesPayload' => $templatesPayload,
            'statuses' => $statuses,
            'staff' => $staff,
            'fieldOptions' => BulkMessageService::LEAD_FIELD_OPTIONS,
            'preselectedIds' => $preselectedIds,
            'mediaLibraryListUrl' => $this->safeRoute('whatsapp.media_library.list', 'whatsapp-bulk/media-library/list'),
            'mediaLibraryIndexUrl' => $this->safeRoute('whatsapp.media_library', 'whatsapp-bulk/media-library'),
        ]);
    }

    public function refreshTemplates()
    {
        try {
            $this->templateSyncService->syncFromMeta();
        } catch (\Throwable $e) {
            Log::warning('Bulk WhatsApp refreshTemplates sync failed', ['error' => $e->getMessage()]);
        }

        $templates = $this->templateSyncService->getApprovedTemplates();

        return response()->json([
            'success' => true,
            'message' => $templates->count() . ' approved template(s) loaded.',
            'templates' => $templates->map(
                fn (WhatsAppMessageTemplate $template) => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'language' => $template->language,
                    'category' => $template->category,
                    'label' => $template->name . ' (' . ($template->category ?: 'general') . ', ' . ($template->language ?: 'en') . ')',
                    'structure' => $template->toBulkMessageStructure(),
                ]
            )->values(),
        ]);
    }

    public function leads(Request $request)
    {
        try {
            $filters = $request->only(['recipient_type', 'search', 'status', 'assigned_user_id', 'page']);
            $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

            $leads = $this->bulkMessageService->getRecipientsForBulk($filters, $perPage, $this->resolveBranchId());

            return response()->json([
                'success' => true,
                'data' => $leads,
                'total_matching' => $leads->total(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Bulk WhatsApp leads load failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load recipients.',
            ], 500);
        }
    }

    public function leadIds(Request $request)
    {
        try {
            $filters = $request->only(['recipient_type', 'search', 'status', 'assigned_user_id']);
            $ids = $this->bulkMessageService->getRecipientKeysForBulk($filters, $this->resolveBranchId());

            return response()->json([
                'success' => true,
                'total' => count($ids),
                'ids' => $ids,
            ]);
        } catch (\Throwable $e) {
            Log::error('Bulk WhatsApp lead IDs load failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load recipient IDs.',
            ], 500);
        }
    }

    public function template(WhatsAppMessageTemplate $template)
    {
        if (strtoupper(trim((string) $template->status)) !== 'APPROVED') {
            return response()->json([
                'success' => false,
                'message' => 'Only approved templates can be used for bulk messaging.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'template' => $template->toBulkMessageStructure(),
            'field_options' => BulkMessageService::LEAD_FIELD_OPTIONS,
        ]);
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'template_id' => 'required|exists:whatsapp_message_templates,id',
            'lead_id' => 'nullable|string',
            'config' => 'nullable|array',
        ]);

        $template = WhatsAppMessageTemplate::findOrFail($data['template_id']);
        $record = $this->bulkMessageService->resolveRecipientByKey($data['lead_id'] ?? null);

        return response()->json([
            'success' => true,
            'preview' => $this->bulkMessageService->previewForRecipient(
                $template,
                $record,
                $data['config'] ?? []
            ),
        ]);
    }

    public function send(Request $request)
    {
        try {
            $data = $request->validate([
                'template_id' => 'required|exists:whatsapp_message_templates,id',
                'lead_ids' => 'required|array|min:1',
                'lead_ids.*' => 'required',
                'config' => 'nullable|array',
                'config.header_media_url' => 'nullable|url',
                'config.header_field' => 'nullable|string',
                'config.header_custom' => 'nullable|string',
                'config.body_fields' => 'nullable|array',
                'config.body_custom' => 'nullable|array',
                'config.button_fields' => 'nullable|array',
                'config.button_custom' => 'nullable|array',
                'campaign_name' => 'nullable|string|max:255',
                'filters' => 'nullable|array',
            ]);

            $results = $this->bulkMessageService->sendToRecipients(
                $data['lead_ids'],
                (int) $data['template_id'],
                $data['config'] ?? [],
                $data['campaign_name'] ?? null,
                $data['filters'] ?? []
            );

            $success = $results['sent'] > 0;
            $firstError = $results['errors'][0]['message'] ?? null;

            return response()->json([
                'success' => $success,
                'message' => $success
                    ? "Sent to {$results['sent']} recipient(s). Failed: {$results['failed']}, Skipped: {$results['skipped']}."
                    : ($firstError ?: 'No messages were sent.'),
                'results' => $results,
            ], $success ? 200 : 422);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Bulk WhatsApp send endpoint failed', [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? $exception->getMessage()
                    : 'Bulk send failed. Please check storage/logs/laravel.log.',
            ], 500);
        }
    }

    private function getApprovedTemplates(bool $autoSyncIfEmpty = true)
    {
        $query = fn () => WhatsAppMessageTemplate::approved()
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            })
            ->orderBy('name')
            ->get();

        $templates = $query();

        if ($templates->isEmpty() && $autoSyncIfEmpty) {
            try {
                $syncService = app(\App\Services\WhatsappTemplateSyncService::class);
                if ($syncService->isConfigured()) {
                    $syncService->syncFromMeta();
                    $templates = $query();
                }
            } catch (\Throwable $e) {
                Log::warning('Bulk WhatsApp auto-sync templates failed', ['error' => $e->getMessage()]);
            }
        }

        return $templates;
    }

    private function resolveBranchId(): ?int
    {
        $user = Auth::user();

        if ($user && !in_array($user->role ?? '', ['super_admin', 'admin'], true)) {
            return $user->branch_id ? (int) $user->branch_id : null;
        }

        return null;
    }

    private function safeRoute(string $name, string $fallbackPath): string
    {
        try {
            if (Route::has($name)) {
                return route($name);
            }
        } catch (\Throwable $e) {
            Log::warning('Bulk WhatsApp route unavailable', [
                'route' => $name,
                'error' => $e->getMessage(),
            ]);
        }

        return url($fallbackPath);
    }
}
