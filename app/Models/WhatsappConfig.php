<?php

namespace App\Models;

use App\Traits\Blameable;
use Illuminate\Database\Eloquent\Model;

class WhatsappConfig extends Model
{
    use Blameable;

    
    protected $table = 'whatsapp_config';

    protected $fillable = [
        'app_id',
        'app_secret',
        'phone_number_id',
        'business_account_id',
        'access_token',
        'webhook_url',
        'verify_token',
        'created_by',
        'modified_by',
    ];

    public static function current(): ?self
    {
        $config = static::first();
        if ($config && filled($config->business_account_id) && filled($config->access_token)) {
            return $config;
        }

        $fbConfig = FacebookAppConfiguration::query()
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            })
            ->whereNotNull('whatsapp_business_account_id')
            ->where('whatsapp_business_account_id', '!=', '')
            ->whereNotNull('access_token')
            ->where('access_token', '!=', '')
            ->orderByDesc('id')
            ->first();

        if ($fbConfig) {
            return new static([
                'app_id' => $fbConfig->facebook_app_id,
                'app_secret' => $fbConfig->facebook_app_secret,
                'phone_number_id' => $fbConfig->phone_number_id,
                'business_account_id' => $fbConfig->whatsapp_business_account_id,
                'access_token' => $fbConfig->access_token,
                'webhook_url' => $fbConfig->webhook_url,
            ]);
        }

        return $config;
    }

    public static function webhookCallbackUrl(): string
    {
        return url('/whatsapp-configration/webhook');
    }

    /**
     * Token Meta sends on webhook GET verify — settings DB first, then .env.
     */
    public static function resolveWebhookVerifyToken(): string
    {
        $fromDb = static::query()->value('verify_token');

        if (filled($fromDb)) {
            return (string) $fromDb;
        }

        return (string) config('services.whatsapp.verify_token', 'fablead_whatsapp_verify');
    }
}
