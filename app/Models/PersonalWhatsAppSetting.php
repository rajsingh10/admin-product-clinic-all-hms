<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PersonalWhatsAppSetting extends Model
{
    protected $table = 'personal_whatsapp_settings';

    public const SEND_API = 'api';
    public const SEND_PERSONAL = 'personal';
    public const DAILY_LIMIT = 100;
    public const DAILY_SEND_LIMIT = 95;

    public const DEFAULT_TEMPLATE = "Greetings from {Firm_Name}\nWe are pleased to have you as a valuable customer. Please find the details of your transaction.\n\n{Transaction_Type} :\nInvoice Amount: {Invoice_Amount}\nBalance: {Transaction_Balance}\n\nThanks for doing business with us.\nRegards,\n{Firm_Name}";

    public const DEFAULT_LEAD_TEMPLATE = "Hello {Staff_Name},\nA new lead has been assigned to you:\nName: {Lead_Name}\nPhone: {Lead_Phone}\nEmail: {Lead_Email}\nSource: {Lead_Source}\n- {Firm_Name}";

    public const DEFAULT_FOLLOWUP_TEMPLATE = "Hello {Staff_Name},\nA new follow-up has been scheduled:\nLead/Client: {Client_Name}\nDate: {Followup_Date}\nNotes: {Notes}\n- {Firm_Name}";

    public const DEFAULT_MEETING_TEMPLATE = "Hello {Staff_Name},\nA new meeting has been scheduled:\nTitle: {Title}\nDate/Time: {Meeting_Date}\nLocation: {Location}\n- {Firm_Name}";

    protected $fillable = [
        'branch_id',
        'send_method',
        'instance_id',
        'api_token',
        'api_url',
        'media_url',
        'connected_phone',
        'message_template',
        'send_to_party',
        'copy_to_self',
        'attach_pdf',
        'lead_message_enabled',
        'lead_message_template',
        'followup_message_enabled',
        'followup_message_template',
        'meeting_message_enabled',
        'meeting_message_template',
        'daily_sent_count',
        'daily_sent_date',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected $casts = [
        'send_to_party' => 'boolean',
        'copy_to_self' => 'boolean',
        'attach_pdf' => 'boolean',
        'lead_message_enabled' => 'boolean',
        'followup_message_enabled' => 'boolean',
        'meeting_message_enabled' => 'boolean',
        'daily_sent_count' => 'integer',
    ];

    public static function ensureTable(): void
    {
        if (Schema::hasTable('personal_whatsapp_settings')) {
            self::ensureDailyUsageColumns();
            return;
        }

        try {
            Schema::create('personal_whatsapp_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->unique();
                $table->string('send_method', 20)->default('api');
                $table->string('instance_id')->nullable();
                $table->text('api_token')->nullable();
                $table->string('api_url')->nullable();
                $table->string('media_url')->nullable();
                $table->string('connected_phone')->nullable();
                $table->text('message_template')->nullable();
                $table->boolean('send_to_party')->default(true);
                $table->boolean('copy_to_self')->default(false);
                $table->boolean('attach_pdf')->default(true);
                $table->unsignedInteger('daily_sent_count')->default(0);
                $table->date('daily_sent_date')->nullable();
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            Log::error('Could not create personal_whatsapp_settings table', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public static function ensureDailyUsageColumns(): void
    {
        try {
            if (! Schema::hasColumn('personal_whatsapp_settings', 'daily_sent_count')) {
                Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
                    $table->unsignedInteger('daily_sent_count')->default(0);
                });
            }
            if (! Schema::hasColumn('personal_whatsapp_settings', 'daily_sent_date')) {
                Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
                    $table->date('daily_sent_date')->nullable();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Could not add daily usage columns to personal_whatsapp_settings', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function dailyUsage(): array
    {
        $today = now()->toDateString();
        $sent = ($this->daily_sent_date === $today) ? (int) $this->daily_sent_count : 0;
        $limit = self::DAILY_LIMIT;
        $remaining = max(0, $limit - $sent);

        return [
            'limit' => $limit,
            'sent' => $sent,
            'remaining' => $remaining,
            'resets_at' => now()->addDay()->startOfDay()->format('d M Y, g:i a'),
        ];
    }

    public function canSendDaily(): bool
    {
        return $this->dailyUsage()['sent'] < self::DAILY_SEND_LIMIT;
    }

    public function dailyLimitReachedMessage(): string
    {
        return "Today's Personal WhatsApp daily limit (" . self::DAILY_SEND_LIMIT . " messages) has been reached. WhatsApp sending will reset tomorrow at 12:00 am.";
    }

    public function incrementDailySent(int $count = 1): void
    {
        $today = now()->toDateString();
        if ($this->daily_sent_date !== $today) {
            $this->daily_sent_date = $today;
            $this->daily_sent_count = $count;
        } else {
            $this->daily_sent_count = (int) $this->daily_sent_count + $count;
        }
        $this->save();
    }

    public function isPersonalSelected(): bool
    {
        return ($this->send_method ?: self::SEND_API) === self::SEND_PERSONAL;
    }

    public function hasCredentials(): bool
    {
        // Free local Baileys: session id is enough. Legacy Wasender used api_token.
        return ! empty($this->instance_id) || ! empty($this->api_token);
    }

    public function sessionId(): string
    {
        if (! empty($this->instance_id) && str_starts_with((string) $this->instance_id, 'wa_sess_')) {
            return (string) $this->instance_id;
        }

        return 'wa_sess_branch_'.(int) $this->branch_id;
    }

    public function templateText(): string
    {
        $text = trim((string) $this->message_template);

        return $text !== '' ? $this->message_template : self::DEFAULT_TEMPLATE;
    }
}
