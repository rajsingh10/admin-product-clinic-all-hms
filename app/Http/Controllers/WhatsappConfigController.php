<?php

namespace App\Http\Controllers;

use App\Models\WhatsappConfig;
use App\Models\WhatsappLog;
use App\Models\WhatsappMessageTemplate;
use App\Services\WhatsAppService;
use App\Services\WhatsappTemplateSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhatsappConfigController extends Controller
{
    public function show()
    {
        $config = WhatsappConfig::current();
        $data = $config ? $config->toArray() : [];

        if (empty($data['webhook_url'])) {
            $data['webhook_url'] = WhatsappConfig::webhookCallbackUrl();
        }

        if (empty($data['verify_token'])) {
            $data['verify_token'] = config('services.whatsapp.verify_token', '');
        }

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        $config = WhatsappConfig::current();

        // Validation: App Secret is required only when it doesn't exist yet
        $rules = [
            'app_id' => 'required|string',
            'phone_number_id' => 'required|string',
            'business_account_id' => 'required|string',
            'access_token' => 'required|string',
            'webhook_url' => 'nullable|string',
            'verify_token' => 'nullable|string',
        ];

        if (!$config || !$config->app_secret) {
            $rules['app_secret'] = 'required|string';
        } else {
            $rules['app_secret'] = 'nullable|string';
        }

        $data = $request->validate($rules);

        if (empty($data['webhook_url'])) {
            $data['webhook_url'] = WhatsappConfig::webhookCallbackUrl();
        }

        if (!$config) {
            $data['created_by'] = $userId;
            $data['modified_by'] = $userId;
            $config = WhatsappConfig::create($data);
        } else {
            if (!empty($data['app_secret'])) {
                $config->app_secret = $data['app_secret'];
            }

            $config->fill(collect($data)->except('app_secret')->toArray());
            $config->modified_by = $userId;
            $config->save();
        }

        try {
            app(WhatsappTemplateSyncService::class)->syncFromMeta();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auto template sync after WhatsApp config save failed', ['error' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Refresh WhatsApp message templates from Meta API and store in DB.
     */
    public function refreshTemplates(WhatsappTemplateSyncService $templateSyncService)
    {
        $result = $templateSyncService->syncFromMeta();

        if (!$result['success']) {
            if (app()->environment(['local', 'development'])) {
                return response()->json([
                    'message' => $result['message'] . ' Showing cached templates from database.',
                    'warning' => true,
                    'templates' => WhatsappMessageTemplate::visibleForSettings()->orderBy('name')->get(),
                ]);
            }

            return response()->json([
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'message' => $result['message'],
            'templates' => WhatsappMessageTemplate::visibleForSettings()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update "Use For Module" mapping for a template.
     */
    public function updateTemplateModule(WhatsappMessageTemplate $template, Request $request)
    {
        $data = $request->validate([
            'use_for_module' => 'nullable|string|max:255',
        ]);

        $template->use_for_module = $data['use_for_module'] ?? null;
        $template->save();

        try {
            app(WhatsappTemplateSyncService::class)->syncFromMeta();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auto template sync after WhatsApp config save failed', ['error' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Update active / inactive status for a template.
     */
    public function updateTemplateStatus(WhatsappMessageTemplate $template, Request $request)
    {
        $data = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $template->is_active = (bool) $data['is_active'];
        $template->save();

        try {
            app(WhatsappTemplateSyncService::class)->syncFromMeta();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Auto template sync after WhatsApp config save failed', ['error' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'to_number' => 'required|string',
            'template_name' => 'required|string',
            'variables' => 'nullable|array',
            'module' => 'nullable|string',
            'module_id' => 'nullable|integer',
        ]);

        $service = app(WhatsAppService::class);

        if (!$service->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'WhatsApp is not configured.'], 422);
        }

        $sent = $service->sendTemplate(
            $data['to_number'],
            $data['template_name'],
            $data['variables'] ?? [],
            $data['module'] ?? null,
            $data['module_id'] ?? null
        );

        return response()->json([
            'success' => $sent,
            'message' => $sent ? 'Message sent successfully.' : 'Failed to send message.',
        ], $sent ? 200 : 500);
    }

    public function logs(Request $request)
    {
        $logs = WhatsappLog::with('sender')
            ->when($request->module, fn($query) => $query->where('module', $request->module))
            ->latest()
            ->paginate(20);

        return response()->json($logs);
    }
}
