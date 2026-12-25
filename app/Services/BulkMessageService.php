<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\WhatsappBulkCampaign;
use App\Models\WhatsappBulkCampaignRecipient;
use App\Models\WhatsAppMessageTemplate;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BulkMessageService
{
    public const LEAD_FIELD_OPTIONS = [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp Number',
        'company_name' => 'Company Name',
        'address' => 'Address',
        'lead_source' => 'Source',
        'lead_status' => 'Status',
        'assigned_user' => 'Assigned Staff Name',
        'lead_id' => 'Record ID',
    ];

    public function getRecipientsForBulk(array $filters = [], int $perPage = 10, ?int $branchId = null): LengthAwarePaginator
    {
        $all = $this->collectRecipients($filters, $branchId);
        $page = max((int) ($filters['page'] ?? request()->get('page', 1)), 1);
        $total = $all->count();
        $items = $all->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    /**
     * @return string[]
     */
    public function getRecipientKeysForBulk(array $filters = [], ?int $branchId = null): array
    {
        return $this->collectRecipients($filters, $branchId)
            ->pluck('key')
            ->values()
            ->all();
    }

    private function collectRecipients(array $filters = [], ?int $branchId = null): Collection
    {
        $type = strtolower(trim((string) ($filters['recipient_type'] ?? 'lead')));
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $assignedUserId = $filters['assigned_user_id'] ?? null;

        $items = collect();

        if ($type === 'lead' || $type === 'all') {
            $leadQuery = Lead::query()
                ->with('assignedUser')
                ->where(function ($q) {
                    $q->where('isDeleted', 0)->orWhereNull('isDeleted');
                })
                ->where(function ($q) {
                    $q->where(function ($inner) {
                        $inner->whereNotNull('whatsapp')->where('whatsapp', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('phone')->where('phone', '!=', '');
                    });
                });

            if ($branchId) {
                $leadQuery->where('branch_id', $branchId);
            }

            if ($search !== '') {
                $leadQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%");
                });
            }

            if ($status !== '') {
                $leadQuery->where('lead_status', $status);
            }

            if (!empty($assignedUserId)) {
                $leadQuery->where('assigned_to', $assignedUserId);
            }

            $leadQuery->latest()->get()->each(function (Lead $lead) use ($items) {
                $items->push([
                    'key' => 'lead:' . $lead->id,
                    'id' => $lead->id,
                    'type' => 'lead',
                    'type_label' => 'Lead',
                    'name' => $lead->name ?: 'Unnamed',
                    'whatsapp' => $lead->whatsapp ?: $lead->phone,
                    'phone' => $lead->phone,
                    'status' => $lead->lead_status ?: '-',
                    'company_name' => $lead->company_name ?: '-',
                ]);
            });
        }

        if ($type === 'customer' || $type === 'all') {
            $items = $items->merge($this->queryUsers('customer', 'Customer', $search, $branchId));
        }

        if ($type === 'staff' || $type === 'all') {
            $items = $items->merge($this->queryUsers('staff', 'Staff', $search, $branchId));
        }

        return $items->values();
    }

    private function queryUsers(string $role, string $typeLabel, string $search, ?int $branchId): Collection
    {
        $query = User::query()
            ->where('role', $role)
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            })
            ->where(function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNotNull('whatsapp')->where('whatsapp', '!=', '');
                })->orWhere(function ($inner) {
                    $inner->whereNotNull('phone')->where('phone', '!=', '');
                });
            });

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('whatsapp', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        return $query->latest()->get()->map(function (User $user) use ($role, $typeLabel) {
            return [
                'key' => $role . ':' . $user->id,
                'id' => $user->id,
                'type' => $role,
                'type_label' => $typeLabel,
                'name' => $user->name ?: 'Unnamed',
                'whatsapp' => $user->whatsapp ?: $user->phone,
                'phone' => $user->phone,
                'status' => $typeLabel,
                'company_name' => $user->company_name ?: '-',
            ];
        });
    }

    public function sendToRecipients(
        array $recipientKeys,
        int $templateId,
        array $config = [],
        ?string $campaignName = null,
        array $filters = []
    ): array {
        $template = WhatsAppMessageTemplate::approved()->findOrFail($templateId);
        $records = $this->resolveRecipientModels($recipientKeys);
        $defaultBranchId = Auth::user()->branch_id ?? Auth::id();
        $campaign = $this->createCampaignRecord($template, $records->count(), $config, $filters, $campaignName);

        $results = [
            'campaign_id' => $campaign?->id,
            'total' => $records->count(),
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        foreach ($records as $record) {
            $phone = $this->resolvePhone($record);

            if (!$phone) {
                $results['skipped']++;
                $results['errors'][] = [
                    'name' => $record->name ?? 'Unknown',
                    'message' => 'No WhatsApp or phone number',
                ];
                $this->recordCampaignRecipient($campaign, $record, null, 'skipped', 'No WhatsApp or phone number');
                continue;
            }

            try {
                $components = $this->buildMetaComponents($template, $record, $config);
                $branchId = $record->branch_id ?: $defaultBranchId;

                $sent = WhatsAppService::sendTemplateMessage(
                    $branchId,
                    $phone,
                    $template->name,
                    [],
                    $template->language ?: 'en',
                    $components
                );

                if (is_array($sent) && ($sent['success'] ?? false)) {
                    $results['sent']++;
                    $this->recordCampaignRecipient(
                        $campaign,
                        $record,
                        $phone,
                        'sent',
                        null,
                        $sent['message_id'] ?? null
                    );
                } else {
                    $results['failed']++;
                    $errorMessage = is_array($sent)
                        ? ($sent['error'] ?? $sent['message'] ?? 'Send failed')
                        : 'Send failed';
                    $results['errors'][] = [
                        'name' => $record->name ?? 'Unknown',
                        'message' => $errorMessage,
                    ];
                    $this->recordCampaignRecipient($campaign, $record, $phone, 'failed', $errorMessage);
                }
            } catch (\Throwable $exception) {
                $results['failed']++;
                $results['errors'][] = [
                    'name' => $record->name ?? 'Unknown',
                    'message' => $exception->getMessage() ?: 'Send failed',
                ];
                $this->recordCampaignRecipient($campaign, $record, $phone, 'failed', $exception->getMessage() ?: 'Send failed');

                Log::error('Bulk WhatsApp send failed for recipient', [
                    'recipient_id' => $record->id,
                    'template_id' => $template->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($campaign) {
            $campaign->update([
                'status' => $this->resolveCampaignStatus($results),
                'sent_count' => $results['sent'],
                'failed_count' => $results['failed'],
                'skipped_count' => $results['skipped'],
                'completed_at' => now(),
            ]);
        }

        return $results;
    }

    private function campaignsEnabled(): bool
    {
        return Schema::hasTable('whatsapp_bulk_campaigns')
            && Schema::hasTable('whatsapp_bulk_campaign_recipients');
    }

    private function createCampaignRecord(
        WhatsAppMessageTemplate $template,
        int $recipientCount,
        array $config,
        array $filters,
        ?string $campaignName
    ): ?WhatsappBulkCampaign {
        if (!$this->campaignsEnabled()) {
            return null;
        }

        return WhatsappBulkCampaign::create([
            'name' => $campaignName ?: ($template->name . ' - ' . now()->format('d M Y, h:i A')),
            'template_id' => $template->id,
            'status' => 'completed',
            'total_recipients' => $recipientCount,
            'config' => $config,
            'filters' => $filters,
            'started_at' => now(),
            'created_by' => Auth::id(),
        ]);
    }

    private function resolveCampaignStatus(array $results): string
    {
        if (($results['sent'] ?? 0) === 0) {
            return 'failed';
        }

        if (($results['failed'] ?? 0) > 0 || ($results['skipped'] ?? 0) > 0) {
            return 'partial';
        }

        return 'completed';
    }

    private function recordCampaignRecipient(
        ?WhatsappBulkCampaign $campaign,
        Lead|User $record,
        ?string $phone,
        string $status,
        ?string $errorMessage = null,
        ?string $metaMessageId = null
    ): void {
        if (!$campaign || !$this->campaignsEnabled()) {
            return;
        }

        WhatsappBulkCampaignRecipient::create([
            'bulk_campaign_id' => $campaign->id,
            'lead_id' => $record instanceof Lead ? $record->id : null,
            'phone' => $phone,
            'lead_name' => $record->name,
            'status' => $status,
            'error_message' => $errorMessage,
            'meta_message_id' => $metaMessageId,
        ]);
    }

    public function resolveRecipientByKey(?string $key): Lead|User|null
    {
        if (!$key) {
            return null;
        }

        if (str_contains($key, ':')) {
            [$type, $id] = explode(':', $key, 2);
            $id = (int) $id;
            if ($type === 'lead') {
                return Lead::with('assignedUser')->find($id);
            }
            if (in_array($type, ['customer', 'staff'], true)) {
                return User::find($id);
            }
        }

        return Lead::with('assignedUser')->find((int) $key);
    }

    private function resolveRecipientModels(array $keys): Collection
    {
        $leadIds = [];
        $userIds = [];

        foreach ($keys as $key) {
            $keyStr = (string) $key;
            if (str_contains($keyStr, ':')) {
                [$type, $id] = explode(':', $keyStr, 2);
                if ($type === 'lead') {
                    $leadIds[] = (int) $id;
                } else {
                    $userIds[] = (int) $id;
                }
            } else {
                $leadIds[] = (int) $keyStr;
            }
        }

        $records = collect();
        if (!empty($leadIds)) {
            $records = $records->merge(Lead::with('assignedUser')->whereIn('id', $leadIds)->get());
        }
        if (!empty($userIds)) {
            $records = $records->merge(User::whereIn('id', $userIds)->get());
        }

        return $records;
    }

    public function previewForRecipient(WhatsAppMessageTemplate $template, Lead|User|null $record = null, array $config = []): array
    {
        $structure = $template->toBulkMessageStructure();

        $headerText = $structure['header']['text'] ?? null;
        if (($structure['header']['has_text_variable'] ?? false) && is_string($headerText)) {
            $value = $this->resolveConfiguredValue(
                $config['header_field'] ?? null,
                $config['header_custom'] ?? null,
                $record,
                '{{1}}'
            );
            $headerText = str_replace('{{1}}', $value, $headerText);
        }

        $bodyText = $structure['body']['text'] ?? '';
        $count = (int) ($structure['body']['placeholder_count'] ?? 0);
        for ($i = 1; $i <= $count; $i++) {
            $field = $config['body_fields'][$i] ?? null;
            $custom = $config['body_custom'][$i] ?? null;
            $fallback = $structure['body']['examples'][$i - 1] ?? ('{{' . $i . '}}');
            $value = $this->resolveConfiguredValue($field, $custom, $record, (string) $fallback);
            $bodyText = str_replace('{{' . $i . '}}', $value, $bodyText);
        }

        $buttons = [];
        foreach ($structure['buttons'] as $button) {
            $url = $button['url'] ?? null;
            if (!empty($button['dynamic']) && is_string($url)) {
                $idx = $button['index'];
                $field = $config['button_fields'][$idx] ?? null;
                $custom = $config['button_custom'][$idx] ?? null;
                $value = $this->resolveConfiguredValue($field, $custom, $record, '{{1}}');
                $url = str_replace('{{1}}', $value, $url);
            }
            $buttons[] = array_merge($button, ['resolved_url' => $url]);
        }

        return [
            'header' => [
                'format' => $structure['header']['format'] ?? 'TEXT',
                'text' => $headerText,
                'media_url' => $config['header_media_url'] ?? ($structure['header']['example'] ?? null),
            ],
            'body' => $bodyText,
            'footer' => $structure['footer']['text'] ?? null,
            'buttons' => $buttons,
        ];
    }

    public function buildMetaComponents(WhatsAppMessageTemplate $template, Lead|User $record, array $config = []): array
    {
        $structure = $template->toBulkMessageStructure();
        $components = [];

        $headerFormat = $structure['header']['format'] ?? 'TEXT';
        if (!empty($structure['header']['has_media'])) {
            $mediaUrl = trim((string) ($config['header_media_url'] ?? ''));
            if ($mediaUrl !== '') {
                $mediaKey = strtolower($headerFormat);
                $components[] = [
                    'type' => 'header',
                    'parameters' => [
                        [
                            'type' => $mediaKey,
                            $mediaKey => ['link' => $mediaUrl],
                        ],
                    ],
                ];
            }
        } elseif (!empty($structure['header']['has_text_variable'])) {
            $value = $this->resolveConfiguredValue(
                $config['header_field'] ?? null,
                $config['header_custom'] ?? null,
                $record,
                $record->name ?? 'Customer'
            );
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'text',
                        'text' => $value,
                    ],
                ],
            ];
        }

        $bodyCount = (int) ($structure['body']['placeholder_count'] ?? 0);
        if ($bodyCount > 0) {
            $bodyParams = [];
            for ($i = 1; $i <= $bodyCount; $i++) {
                $field = $config['body_fields'][$i] ?? null;
                $custom = $config['body_custom'][$i] ?? null;
                $fallback = $structure['body']['examples'][$i - 1] ?? '-';
                $value = $this->resolveConfiguredValue($field, $custom, $record, (string) $fallback);
                $bodyParams[] = [
                    'type' => 'text',
                    'text' => $value,
                ];
            }
            $components[] = [
                'type' => 'body',
                'parameters' => $bodyParams,
            ];
        }

        foreach ($structure['buttons'] as $button) {
            if (empty($button['dynamic'])) {
                continue;
            }
            $idx = $button['index'];
            $field = $config['button_fields'][$idx] ?? null;
            $custom = $config['button_custom'][$idx] ?? null;
            $value = $this->resolveConfiguredValue($field, $custom, $record, (string) $record->id);
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => (string) $idx,
                'parameters' => [
                    [
                        'type' => 'text',
                        'text' => $value,
                    ],
                ],
            ];
        }

        return $components;
    }

    private function resolveConfiguredValue(?string $field, ?string $custom, Lead|User|null $record, string $fallback = ''): string
    {
        if ($field === '__custom__') {
            $val = trim((string) $custom);
            return $val !== '' ? $val : $fallback;
        }

        if ($field && $record) {
            $val = $this->resolveFieldValue($record, $field);
            if ($val !== '') {
                return $val;
            }
        }

        if ($custom !== null && trim((string) $custom) !== '') {
            return trim((string) $custom);
        }

        return $fallback;
    }

    private function resolveFieldValue(Lead|User $record, string $field): string
    {
        return match ($field) {
            'name' => (string) ($record->name ?? ''),
            'email' => (string) ($record->email ?? ''),
            'phone' => (string) ($record->phone ?? ''),
            'whatsapp' => (string) ($record->whatsapp ?? $record->phone ?? ''),
            'company_name' => (string) ($record->company_name ?? ''),
            'address' => (string) ($record->address ?? ''),
            'lead_source' => (string) ($record->lead_source ?? ''),
            'lead_status' => (string) ($record->lead_status ?? ($record->role ?? '')),
            'assigned_user' => (string) ($record instanceof Lead ? ($record->assignedUser?->name ?? '') : ''),
            'lead_id' => (string) $record->id,
            default => '',
        };
    }

    private function resolvePhone(Lead|User $record): ?string
    {
        $raw = trim((string) ($record->whatsapp ?: $record->phone));
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (!$digits) {
            return null;
        }

        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }
}
