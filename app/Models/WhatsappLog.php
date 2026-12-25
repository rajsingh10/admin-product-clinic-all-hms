<?php

namespace App\Models;

use App\Traits\Blameable;
use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    use Blameable;

    protected $fillable = [
        'to_number',
        'template_name',
        'module',
        'module_id',
        'variables',
        'status',
        'error_message',
        'meta_message_id',
        'sent_by',
        'setting_id', 'event', 'recipient_type', 'recipient_id', 'scheduled_at', 'sent_at',
        'attempts', 'last_attempt_at', 'next_retry_at', 'idempotency_key',
    ];

    protected $casts = [
        'variables' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'last_attempt_at' => 'datetime',
        'next_retry_at' => 'datetime',
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
