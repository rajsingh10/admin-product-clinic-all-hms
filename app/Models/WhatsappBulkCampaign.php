<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappBulkCampaign extends Model
{
    protected $table = 'whatsapp_bulk_campaigns';

    protected $fillable = [
        'name',
        'template_id',
        'template_name',
        'created_by',
        'total_leads',
        'sent_count',
        'failed_count',
        'skipped_count',
        'status',
        'filters',
        'config',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'config' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(WhatsAppMessageTemplate::class, 'template_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients()
    {
        return $this->hasMany(WhatsappBulkCampaignRecipient::class, 'bulk_campaign_id');
    }
}
