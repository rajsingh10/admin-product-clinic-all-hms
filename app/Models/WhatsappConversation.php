<?php

namespace App\Models;

use App\Support\WhatsappPhoneNormalizer;
use App\Traits\Blameable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class WhatsappConversation extends Model
{

    
    use SoftDeletes, Blameable;

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
        self::STATUS_ARCHIVED,
    ];

    public const TAG_PENDING_PAYMENT = 'pending_payment';

    public const TAG_PAID = 'paid';

    public const TAG_IMPORTANT = 'important';

    public const TAGS = [
        self::TAG_PENDING_PAYMENT,
        self::TAG_PAID,
        self::TAG_IMPORTANT,
    ];

    protected $table = 'whatsapp_conversations';

    protected $fillable = [
        'lead_id',
        'phone_number',
        'whatsapp_phone_id',
        'contact_name',
        'profile_picture',
        'status',
        'assigned_user_id',
        'unread_count',
        'last_message_at',
        'last_read_at',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_message_at' => 'datetime',
        'last_read_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function messages()
    {
        return $this->hasMany(WhatsappMessage::class, 'conversation_id')->orderBy('created_at', 'asc');
    }

    public function latestMessage()
    {
        return $this->hasOne(WhatsappMessage::class, 'conversation_id')
            ->where('message_type', '!=', 'reaction')
            ->latestOfMany();
    }

    public function followups()
    {
        return $this->hasMany(WhatsappFollowup::class, 'conversation_id');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeUnread($query)
    {
        return $query->where('unread_count', '>', 0);
    }

    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_user_id', $userId);
    }

    public function scopeHasTag($query, string $tag)
    {
        return $query->where('metadata->tags->'.$tag, true);
    }

    public function scopeInboxFilter($query, ?string $filter)
    {
        if ($filter === 'unread') {
            return $query->where('unread_count', '>', 0);
        }

        if ($filter === '' || $filter === 'all') {
            return $query;
        }

        if (in_array($filter, self::TAGS, true)) {
            return $query->hasTag($filter);
        }

        if (in_array($filter, self::STATUSES, true)) {
            return $query->where('status', $filter);
        }

        return $query->where('status', self::STATUS_OPEN);
    }

    public function hasTag(string $tag): bool
    {
        return (bool) (($this->metadata['tags'][$tag] ?? false));
    }

    public function toggleTag(string $tag): bool
    {
        if (! in_array($tag, self::TAGS, true)) {
            return false;
        }

        $meta = $this->metadata ?? [];
        $tags = is_array($meta['tags'] ?? null) ? $meta['tags'] : [];
        $enabled = ! (bool) ($tags[$tag] ?? false);

        if ($enabled) {
            $tags[$tag] = true;

            // Payment tags are mutually exclusive.
            if ($tag === self::TAG_PAID) {
                unset($tags[self::TAG_PENDING_PAYMENT]);
            } elseif ($tag === self::TAG_PENDING_PAYMENT) {
                unset($tags[self::TAG_PAID]);
            }
        } else {
            unset($tags[$tag]);
        }

        $meta['tags'] = $tags;
        $this->update(['metadata' => $meta]);

        return $enabled;
    }

    public function activeTags(): array
    {
        $tags = [];
        foreach (self::TAGS as $tag) {
            if ($this->hasTag($tag)) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    public function tagLabel(string $tag): string
    {
        return match ($tag) {
            self::TAG_PENDING_PAYMENT => 'Pending (Payment)',
            self::TAG_PAID => 'Paid',
            self::TAG_IMPORTANT => 'Important',
            default => ucfirst(str_replace('_', ' ', $tag)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_CLOSED => 'Closed',
            self::STATUS_ARCHIVED => 'Archived',
            default => 'Open',
        };
    }

    public function markAsRead()
    {
        $this->update([
            'unread_count' => 0,
            'last_read_at' => now(),
        ]);
    }

    /**
     * Whether delayed AI auto-reply is allowed for this chat (per-contact override).
     */
    public function aiReplyEnabled(): bool
    {
        return ! (bool) ($this->metadata['ai_reply_disabled'] ?? false);
    }

    public function incrementUnread()
    {
        $this->increment('unread_count');
        $this->touch('last_message_at');
    }

    public static function findByPhone(string $phone): ?self
    {
        $variants = WhatsappPhoneNormalizer::variants($phone);

        return static::whereIn('phone_number', $variants)
            ->orderByDesc('last_message_at')
            ->first();
    }

    public static function findOrCreateByPhone(string $phone, array $attributes = []): self
    {
        $canonical = WhatsappPhoneNormalizer::normalize($phone);
        $variants = WhatsappPhoneNormalizer::variants($phone);

        /** @var Collection<int, self> $matches */
        $matches = static::whereIn('phone_number', $variants)
            ->orderByDesc('last_message_at')
            ->get();

        if ($matches->count() > 1) {
            $conversation = $matches->first();
            foreach ($matches->skip(1) as $duplicate) {
                static::mergeInto($duplicate, $conversation);
            }
        } elseif ($matches->count() === 1) {
            $conversation = $matches->first();
        } else {
            return static::create(array_merge([
                'phone_number' => $canonical,
            ], $attributes));
        }

        if ($conversation->phone_number !== $canonical) {
            $existingCanonical = static::where('phone_number', $canonical)
                ->where('id', '!=', $conversation->id)
                ->first();

            if ($existingCanonical) {
                static::mergeInto($conversation, $existingCanonical);
                $conversation = $existingCanonical;
            } else {
                $conversation->update(['phone_number' => $canonical]);
            }
        }

        if ($attributes !== []) {
            $updates = [];
            foreach ($attributes as $key => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $current = $conversation->{$key} ?? null;
                if ($current === null || $current === '') {
                    $updates[$key] = $value;
                }
            }

            if ($updates !== []) {
                $conversation->update($updates);
            }
        }

        return $conversation->fresh();
    }

    public static function resolveCanonical(self $conversation): self
    {
        return static::findOrCreateByPhone($conversation->phone_number);
    }

    public static function mergeInto(self $from, self $into): void
    {
        if ($from->id === $into->id) {
            return;
        }

        WhatsappMessage::where('conversation_id', $from->id)
            ->update(['conversation_id' => $into->id]);

        WhatsappFollowup::where('conversation_id', $from->id)
            ->update(['conversation_id' => $into->id]);

        $intoLastMessageAt = $into->last_message_at;
        $fromLastMessageAt = $from->last_message_at;
        $latestMessageAt = $intoLastMessageAt && $fromLastMessageAt
            ? max($intoLastMessageAt, $fromLastMessageAt)
            : ($fromLastMessageAt ?: $intoLastMessageAt);

        $into->update([
            'unread_count' => (int) $into->unread_count + (int) $from->unread_count,
            'last_message_at' => $latestMessageAt,
            'lead_id' => $into->lead_id ?: $from->lead_id,
            'contact_name' => $into->contact_name ?: $from->contact_name,
            'assigned_user_id' => $into->assigned_user_id ?: $from->assigned_user_id,
        ]);

        $from->delete();
    }
}
