<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    private string $apiKey;
    private string $baseUrl;
public function __construct()
{
    $this->apiKey = (string) env('GROQ_API_KEY', '');

    $this->baseUrl = "https://api.groq.com/openai/v1";

    $this->aiModel = "openai/gpt-oss-120b";
}
    public function generateReply(string $message, array $context = []): ?string
    {
        if (empty($this->apiKey)) {
            Log::warning('OpenAI API key not configured');
            return null;
        }

        $systemPrompt = $this->buildSystemPrompt($context);

        // Start with system prompt
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // Append conversation history in chronological order BEFORE the current message
        if (!empty($context['conversation_history'])) {
            foreach ($context['conversation_history'] as $historyMessage) {
                $content = $historyMessage['message'] ?? '';
                // Skip empty or placeholder messages
                if (empty(trim($content)) || in_array($content, ['[Image]', '[Video]', '[Audio]', '[Document]'])) {
                    continue;
                }
                $messages[] = [
                    'role' => $historyMessage['direction'] === 'incoming' ? 'user' : 'assistant',
                    'content' => $content,
                ];
            }
        }

        // Append the current incoming message last
        $messages[] = ['role' => 'user', 'content' => $message];

        try {
            $response = Http::timeout(30)
                ->withoutVerifying()
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->aimodel,
                    'messages' => $messages,
                    'max_tokens' => 1000,
                    'temperature' => 0.7,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $reply = $data['choices'][0]['message']['content'] ?? null;

                Log::info('AI reply generated', [
                    'model' => $this->aimodel,
                    'input_message' => $message,
                    'reply_length' => $reply ? strlen($reply) : 0,
                ]);

                return $reply;
            }

            Log::error('OpenAI API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('OpenAI service error', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function qualifyLead(string $message, array $leadInfo = []): array
    {
        if (empty($this->apiKey)) {
            return ['qualified' => false, 'reason' => 'AI not configured'];
        }

        $prompt = "Analyze this message from a potential lead and determine if they are qualified:\n\n";
        $prompt .= "Message: {$message}\n\n";
        
        if (!empty($leadInfo)) {
            $prompt .= "Lead Information:\n";
            foreach ($leadInfo as $key => $value) {
                $prompt .= "- {$key}: {$value}\n";
            }
        }

        $prompt .= "\nProvide a JSON response with:\n";
        $prompt .= "- qualified: boolean\n";
        $prompt .= "- confidence: number (0-1)\n";
        $prompt .= "- reason: string\n";
        $prompt .= "- suggested_action: string\n";

        try {
            $response = Http::timeout(30)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->aimodel,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a lead qualification assistant. Always respond with valid JSON.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'max_tokens' => 300,
                    'temperature' => 0.3,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $content = $data['choices'][0]['message']['content'] ?? '{}';
                
                $result = json_decode($content, true);
                
                return [
                    'qualified' => $result['qualified'] ?? false,
                    'confidence' => $result['confidence'] ?? 0,
                    'reason' => $result['reason'] ?? 'Unable to determine',
                    'suggested_action' => $result['suggested_action'] ?? 'Contact the lead',
                ];
            }

            return ['qualified' => false, 'reason' => 'API error'];
        } catch (\Throwable $e) {
            Log::error('OpenAI lead qualification error', ['error' => $e->getMessage()]);
            return ['qualified' => false, 'reason' => 'Service error'];
        }
    }

    public function generateFollowupSuggestion(array $leadInfo, array $conversationHistory = []): ?string
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $prompt = "Generate a follow-up message suggestion for this lead:\n\n";
        $prompt .= "Lead Information:\n";
        foreach ($leadInfo as $key => $value) {
            $prompt .= "- {$key}: {$value}\n";
        }

        if (!empty($conversationHistory)) {
            $prompt .= "\nRecent Conversation:\n";
            foreach (array_slice($conversationHistory, -5) as $message) {
                $prompt .= "- {$message['direction']}: {$message['message']}\n";
            }
        }

        $prompt .= "\nProvide a professional, friendly follow-up message (max 200 characters).";

        try {
            $response = Http::timeout(30)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->aimodel,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a helpful IT/software sales assistant. Focus on CRM, development, and technical services — not travel. Keep responses concise and professional.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'max_tokens' => 150,
                    'temperature' => 0.8,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['choices'][0]['message']['content'] ?? null;
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('OpenAI followup suggestion error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function analyzeSentiment(string $message): array
    {
        if (empty($this->apiKey)) {
            return ['sentiment' => 'neutral', 'score' => 0];
        }

        try {
            $response = Http::timeout(30)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->aimodel,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Analyze sentiment and respond with JSON: {"sentiment": "positive|negative|neutral", "score": number (-1 to 1)}'],
                        ['role' => 'user', 'content' => $message],
                    ],
                    'max_tokens' => 100,
                    'temperature' => 0.1,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $content = $data['choices'][0]['message']['content'] ?? '{}';
                $result = json_decode($content, true);

                return [
                    'sentiment' => $result['sentiment'] ?? 'neutral',
                    'score' => $result['score'] ?? 0,
                ];
            }

            return ['sentiment' => 'neutral', 'score' => 0];
        } catch (\Throwable $e) {
            Log::error('OpenAI sentiment analysis error', ['error' => $e->getMessage()]);
            return ['sentiment' => 'neutral', 'score' => 0];
        }
    }

    private function buildSystemPrompt(array $context): string
    {
        $businessName = $context['business_name'] ?? config('app.name', 'Fablead CRM');
        $companyProfile = (string) config(
            'services.whatsapp.ai_company_profile',
            'We are an IT and software company offering CRM, custom development, integrations, and technical support.'
        );

        $prompt = "You are a helpful WhatsApp assistant for {$businessName}. ";
        $prompt .= "{$companyProfile} ";
        $prompt .= "Help leads and customers with IT and software-related questions: CRM, websites, mobile apps, custom software, integrations, support, demos, project scope, and quotes. ";
        $prompt .= "Do not mention travel, tours, holidays, or vacation packages unless the customer explicitly asks about them. ";
        $prompt .= "Keep replies concise (under 300 characters when possible), friendly, and professional. ";
        $prompt .= "Do not invent pricing, timelines, or technical specs — if unsure, say a team member will follow up shortly. ";
        $prompt .= "Never ask for passwords, OTPs, or payment card details over chat.";

        if (!empty($context['lead_info']['name'])) {
            $prompt .= " You are speaking with {$context['lead_info']['name']}.";
        }

        if (!empty($context['lead_info']['status'])) {
            $prompt .= " Their current lead status is: {$context['lead_info']['status']}.";
        }

        if (!empty($context['products'])) {
            $prompt .= " Known services or solutions: " . implode(', ', $context['products']) . ".";
        }

        return $prompt;
    }
}
