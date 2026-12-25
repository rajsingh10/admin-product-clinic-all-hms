<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappBulkCampaignRecipient extends Model
{
    protected $table = 'whatsapp_bulk_campaign_recipients';

    protected $fillable = [
        'bulk_campaign_id',
        'lead_id',
        'lead_name',
        'phone',
        'status',
        'meta_message_id',
        'whatsapp_message_id',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function campaign()
    {
        return $this->belongsTo(WhatsappBulkCampaign::class, 'bulk_campaign_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
