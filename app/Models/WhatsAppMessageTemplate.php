<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppMessageTemplate extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_message_templates';

    protected $fillable = [
        'facebook_app_configuration_id',
        'branch_id',
        'template_id',
        'name',
        'status',
        'on_off',
        'use_for_template',
        'language',
        'category',
        'sub_category',
        'components',
        'isDeleted',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'components' => 'array',
    ];

    // Relationship with FacebookAppConfiguration
    public function facebookAppConfiguration()
    {
        return $this->belongsTo(FacebookAppConfiguration::class, 'facebook_app_configuration_id');
    }

    // Relationship with User (Branch)
    public function branch()
    {
        return $this->belongsTo(User::class, 'branch_id');
    }

    public function scopeApproved($query)
    {
        return $query->whereRaw("UPPER(TRIM(status)) = 'APPROVED'");
    }

    public function getComponents(): array
    {
        return is_array($this->components) ? $this->components : [];
    }

    public function findComponent(string $type): ?array
    {
        $type = strtoupper($type);

        foreach ($this->getComponents() as $component) {
            if (strtoupper((string) ($component['type'] ?? '')) === $type) {
                return $component;
            }
        }

        return null;
    }

    public static function countPlaceholders(?string $text): int
    {
        if (!$text) {
            return 0;
        }

        preg_match_all('/\{\{(\d+)\}\}/', $text, $matches);

        return empty($matches[1]) ? 0 : (int) max(array_map('intval', $matches[1]));
    }

    public function toBulkMessageStructure(): array
    {
        $header = $this->findComponent('HEADER');
        $body = $this->findComponent('BODY');
        $footer = $this->findComponent('FOOTER');
        $buttonsComponent = $this->findComponent('BUTTONS');

        $headerFormat = strtoupper((string) ($header['format'] ?? 'TEXT'));
        $headerText = $header['text'] ?? null;
        $headerExample = $header['example']['header_handle'][0]
            ?? $header['example']['header_text'][0]
            ?? null;

        $bodyText = $body['text'] ?? '';
        $bodyExamples = $body['example']['body_text'][0] ?? [];

        $buttons = [];
        foreach ($buttonsComponent['buttons'] ?? [] as $index => $button) {
            $buttonType = strtoupper((string) ($button['type'] ?? ''));
            $url = $button['url'] ?? null;
            $buttons[] = [
                'index' => $index,
                'type' => $buttonType,
                'text' => $button['text'] ?? '',
                'url' => $url,
                'phone_number' => $button['phone_number'] ?? null,
                'dynamic' => $buttonType === 'URL' && is_string($url) && str_contains($url, '{{'),
                'placeholder_count' => self::countPlaceholders($url),
            ];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'language' => $this->language,
            'category' => $this->category,
            'header' => [
                'format' => $headerFormat,
                'text' => $headerText,
                'example' => $headerExample,
                'has_media' => in_array($headerFormat, ['IMAGE', 'VIDEO', 'DOCUMENT'], true),
                'has_text_variable' => $headerFormat === 'TEXT' && self::countPlaceholders($headerText) > 0,
                'placeholder_count' => self::countPlaceholders($headerText),
            ],
            'body' => [
                'text' => $bodyText,
                'examples' => $bodyExamples,
                'placeholder_count' => self::countPlaceholders($bodyText),
            ],
            'footer' => [
                'text' => $footer['text'] ?? null,
            ],
            'buttons' => $buttons,
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = Carbon::now('Asia/Kolkata');
            $model->updated_at = Carbon::now('Asia/Kolkata');
        });

        static::updating(function ($model) {
            $model->updated_at = Carbon::now('Asia/Kolkata');
        });
    }
}
