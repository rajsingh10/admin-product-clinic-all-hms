<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\WhatsappMessage;
use App\Models\WhatsappMessageTemplate;

class WhatsappTemplatePreviewService
{
    public function buildFromComponents(WhatsappMessageTemplate $template, array $components): array
    {
        $structure = $template->toBulkMessageStructure();

        $headerMedia = null;
        $headerText = null;
        $bodyParams = [];
        $buttonParams = [];

        foreach ($components as $component) {
            $type = strtolower((string) ($component['type'] ?? ''));

            if ($type === 'header') {
                foreach ($component['parameters'] ?? [] as $param) {
                    $paramType = strtolower((string) ($param['type'] ?? ''));
                    if ($paramType === 'text') {
                        $headerText = (string) ($param['text'] ?? '');
                    }
                    if (in_array($paramType, ['image', 'video', 'document'], true)) {
                        $headerMedia = $param[$paramType]['link'] ?? null;
                    }
                }
            }

            if ($type === 'body') {
                foreach ($component['parameters'] ?? [] as $param) {
                    if (strtolower((string) ($param['type'] ?? '')) === 'text') {
                        $bodyParams[] = (string) ($param['text'] ?? '');
                    }
                }
            }

            if ($type === 'button') {
                $index = (int) ($component['index'] ?? 0);
                foreach ($component['parameters'] ?? [] as $param) {
                    if (strtolower((string) ($param['type'] ?? '')) === 'text') {
                        $buttonParams[$index] = (string) ($param['text'] ?? '');
                    }
                }
            }
        }

        return $this->assemblePreview($structure, $template->name, $headerMedia, $headerText, $bodyParams, $buttonParams);
    }

    public function previewForMessage(WhatsappMessage $message): ?array
    {
        if ($message->message_type !== 'template') {
            return null;
        }

        $meta = $message->metadata ?? [];

        if (!empty($meta['preview']) && is_array($meta['preview'])) {
            return $meta['preview'];
        }

        $templateName = $meta['template'] ?? null;
        if (!$templateName) {
            return null;
        }

        $template = WhatsappMessageTemplate::where('name', $templateName)->first();
        if (!$template) {
            return [
                'template_name' => $templateName,
                'header_media_url' => null,
                'header_format' => 'TEXT',
                'header_text' => null,
                'body_lines' => preg_replace('/^\[Template:\s*(.+?)\]$/', '$1', (string) $message->message),
                'footer' => null,
                'buttons' => [],
            ];
        }

        $components = is_array($meta['components'] ?? null) ? $meta['components'] : [];

        if ($components !== []) {
            return $this->buildFromComponents($template, $components);
        }

        $bodyParams = array_values(array_map('strval', $meta['variables'] ?? []));

        return $this->assemblePreview(
            $template->toBulkMessageStructure(),
            $template->name,
            null,
            null,
            $bodyParams,
            []
        );
    }

  /**
     * @param  array<string, mixed>  $structure
     * @param  list<string>  $bodyParams
     * @param  array<int, string>  $buttonParams
     */
    private function assemblePreview(
        array $structure,
        string $templateName,
        ?string $headerMedia,
        ?string $headerText,
        array $bodyParams,
        array $buttonParams
    ): array {
        $header = $structure['header'] ?? [];
        $bodyText = (string) ($structure['body']['text'] ?? '');

        if ($headerText === null && !($header['has_text_variable'] ?? false)) {
            $headerText = $header['text'] ?? null;
        } elseif ($headerText === null && ($header['has_text_variable'] ?? false)) {
            $headerText = $this->applyParams((string) ($header['text'] ?? ''), array_slice($bodyParams, 0, 1));
        }

        if (!$headerMedia && ($header['has_media'] ?? false)) {
            $headerMedia = $header['example'] ?? null;
        }

        $bodyLines = $bodyParams === [] && $bodyText !== ''
            ? $bodyText
            : $this->applyParams($bodyText, $bodyParams);

        $buttons = [];
        foreach ($structure['buttons'] ?? [] as $button) {
            $url = (string) ($button['url'] ?? '');
            if (($button['dynamic'] ?? false) && $url !== '' && isset($buttonParams[$button['index']])) {
                $url = preg_replace('/\{\{\d+\}\}/', $buttonParams[$button['index']], $url);
            }

            $buttons[] = [
                'text' => $button['text'] ?? '',
                'url' => $url !== '' ? $url : null,
                'type' => $button['type'] ?? 'URL',
            ];
        }

        return [
            'template_name' => $templateName,
            'header_media_url' => $headerMedia,
            'header_format' => $header['format'] ?? 'TEXT',
            'header_text' => $headerText,
            'body_lines' => $bodyLines,
            'footer' => $structure['footer']['text'] ?? null,
            'buttons' => $buttons,
        ];
    }

    /**
     * @param  list<string>  $params
     */
    private function applyParams(string $text, array $params): string
    {
        $rendered = $text;
        foreach ($params as $index => $value) {
            $rendered = str_replace('{{' . ($index + 1) . '}}', $value, $rendered);
        }

        return $rendered;
    }

    public function summaryText(?array $preview): string
    {
        if (!$preview) {
            return '';
        }

        $parts = array_filter([
            $preview['header_text'] ?? null,
            $preview['body_lines'] ?? null,
            $preview['footer'] ?? null,
        ]);

        if ($parts !== []) {
            return \Illuminate\Support\Str::limit(implode(' ', $parts), 160);
        }

        return '[Template: ' . ($preview['template_name'] ?? 'message') . ']';
    }
}
