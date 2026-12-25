<?php

namespace App\Services;

use App\Models\FacebookAppConfiguration;
use App\Models\WhatsappConfig;
use App\Models\WhatsAppMessageTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WhatsappTemplateSyncService
{
    private function httpClient(bool $verifySsl = true)
    {
        $client = Http::timeout(20)
            ->withOptions([
                'proxy' => '',
                'curl' => [CURLOPT_PROXY => ''],
            ])
            ->retry(1, 250);

        if (!$verifySsl || app()->environment(['local', 'development'])) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    public function currentBusinessAccountId(): ?string
    {
        $id = WhatsappConfig::current()?->business_account_id;

        return filled($id) ? (string) $id : null;
    }

    public function isConfigured(): bool
    {
        $config = WhatsappConfig::current();

        return $config
            && filled($config->access_token)
            && filled($config->business_account_id);
    }

    /**
     * Fetch templates from Meta for the connected account and store them in the database.
     */
    public function syncFromMeta(): array
    {
        $config = WhatsappConfig::current();
        $businessAccountId = $this->currentBusinessAccountId();

        if (!$this->isConfigured() || !$businessAccountId) {
            return [
                'success' => false,
                'message' => 'WhatsApp configuration is incomplete. Save Business Account ID and Access Token in Settings.',
                'synced' => 0,
                'approved' => 0,
            ];
        }

        try {
            $response = $this->fetchTemplatesFromMeta($config, false);
        } catch (\Throwable $e) {
            if (!str_contains(strtolower($e->getMessage()), 'ssl certificate')) {
                Log::error('WhatsApp template sync failed', ['error' => $e->getMessage()]);

                return [
                    'success' => false,
                    'message' => 'Could not reach WhatsApp API.',
                    'synced' => 0,
                    'approved' => $this->getApprovedTemplates()->count(),
                ];
            }

            try {
                $response = $this->fetchTemplatesFromMeta($config, true);
            } catch (\Throwable $retryException) {
                Log::error('WhatsApp template sync failed', ['error' => $retryException->getMessage()]);

                return [
                    'success' => false,
                    'message' => 'Could not reach WhatsApp API.',
                    'synced' => 0,
                    'approved' => $this->getApprovedTemplates()->count(),
                ];
            }
        }

        if (!$response->successful()) {
            $details = $response->json('error.message') ?? json_encode($response->json());

            Log::warning('WhatsApp template sync API error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return [
                'success' => false,
                'message' => 'WhatsApp API error: ' . $details,
                'synced' => 0,
                'approved' => $this->getApprovedTemplates()->count(),
            ];
        }

        $templates = $response->json('data') ?? [];
        $synced = 0;
        $approvedCount = 0;
        $syncedTemplateIds = [];

        $fbConfig = FacebookAppConfiguration::query()
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            })
            ->where('whatsapp_business_account_id', $businessAccountId)
            ->orderByDesc('id')
            ->first();

        try {
            foreach ($templates as $tpl) {
                $name = trim((string) ($tpl['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $language = $tpl['language'] ?? 'en';
                $status = strtoupper(trim((string) ($tpl['status'] ?? 'PENDING')));

                $lookup = [
                    'name' => $name,
                    'language' => $language,
                ];

                if ($this->hasBusinessAccountColumn()) {
                    $lookup['business_account_id'] = $businessAccountId;
                }

                $template = WhatsAppMessageTemplate::firstOrNew($lookup);

                $wasNew = !$template->exists;

                if ($this->hasBusinessAccountColumn()) {
                    $template->business_account_id = $businessAccountId;
                }

                if ($fbConfig) {
                    $template->facebook_app_configuration_id = $fbConfig->id;
                    $template->branch_id = $fbConfig->branch_id;
                }

                if (!empty($tpl['id'])) {
                    $template->template_id = (string) $tpl['id'];
                }

                $template->status = $status;
                $template->category = $tpl['category'] ?? $template->category;
                $template->components = $tpl['components'] ?? $template->components;
                $template->isDeleted = 0;

                if ($wasNew && $status === 'APPROVED') {
                    $template->on_off = 'active';
                }

                $template->save();
                $syncedTemplateIds[] = $template->id;
                $synced++;

                if ($status === 'APPROVED') {
                    $approvedCount++;
                }
            }

            $this->archiveMissingTemplatesForAccount($businessAccountId, $syncedTemplateIds);
            $this->deactivateTemplatesOutsideCurrentSync($syncedTemplateIds);
        } catch (\Throwable $e) {
            Log::error('WhatsApp template sync save failed', [
                'error' => $e->getMessage(),
                'business_account_id' => $businessAccountId,
            ]);

            return [
                'success' => false,
                'message' => 'Failed to save templates. Please run database migrations on the server.',
                'synced' => $synced,
                'approved' => $this->getApprovedTemplates()->count(),
            ];
        }

        return [
            'success' => true,
            'message' => "Synced {$synced} template(s). {$approvedCount} approved for this WhatsApp account.",
            'synced' => $synced,
            'approved' => $approvedCount,
        ];
    }

    public function getApprovedTemplates(): Collection
    {
        $businessAccountId = $this->currentBusinessAccountId();

        if (!$businessAccountId) {
            return collect();
        }

        $query = WhatsAppMessageTemplate::approved()
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            });

        if ($this->hasBusinessAccountColumn()) {
            $query->where('business_account_id', $businessAccountId);
        }

        return $query
            ->orderBy('name')
            ->orderBy('language')
            ->get();
    }

    public function templateBelongsToCurrentAccount(WhatsAppMessageTemplate $template): bool
    {
        if (!$this->hasBusinessAccountColumn()) {
            return strtoupper(trim((string) $template->status)) === 'APPROVED';
        }

        return $template->belongsToCurrentAccount();
    }

    private function fetchTemplatesFromMeta(WhatsappConfig $config, bool $skipSslVerify)
    {
        return $this->httpClient(!$skipSslVerify)->get(
            "https://graph.facebook.com/v19.0/{$config->business_account_id}/message_templates",
            [
                'access_token' => $config->access_token,
                'limit' => 250,
                'fields' => 'id,name,language,status,category,components',
            ]
        );
    }

    private function archiveMissingTemplatesForAccount(string $businessAccountId, array $syncedTemplateIds): void
    {
        if (!$this->hasBusinessAccountColumn()) {
            return;
        }

        $query = WhatsAppMessageTemplate::query()
            ->where('business_account_id', $businessAccountId);

        if (!empty($syncedTemplateIds)) {
            $query->whereNotIn('id', $syncedTemplateIds);
        }

        $query->update([
            'status' => 'REMOVED',
            'on_off' => 'inactive',
        ]);
    }

    /**
     * Hide templates from other WhatsApp accounts so bulk messaging only shows the connected account list.
     */
    private function deactivateTemplatesOutsideCurrentSync(array $syncedTemplateIds): void
    {
        if (empty($syncedTemplateIds)) {
            return;
        }

        WhatsAppMessageTemplate::query()
            ->whereNotIn('id', $syncedTemplateIds)
            ->whereRaw("UPPER(TRIM(status)) = 'APPROVED'")
            ->update([
                'status' => 'REMOVED',
                'on_off' => 'inactive',
            ]);
    }

    private function hasBusinessAccountColumn(): bool
    {
        return Schema::hasColumn('whatsapp_message_templates', 'business_account_id');
    }
}
