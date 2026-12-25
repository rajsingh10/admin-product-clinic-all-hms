<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\LeadSource;
use App\Models\LeadTag;
use App\Models\Setting;
use App\Models\Stage;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Models\WhatsappFollowup;
use App\Models\WhatsappMessage;
use App\Models\WhatsappMessageTemplate;
use App\Services\WhatsAppInboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhatsappInboxController extends Controller
{
    public function __construct(private WhatsAppInboxService $inboxService) {}

    /**
     * WhatsApp Chat Inbox
     */
    public function inbox(Request $request)
    {
        return view('whatsapp_bulk.inbox', $this->buildInboxViewData($request));
    }

    /**
     * Show a single conversation inside the inbox split view.
     */
    public function conversation(Request $request, WhatsappConversation $conversation)
    {
        $originalId = $conversation->id;
        $conversation = WhatsappConversation::resolveCanonical($conversation);

        if ($conversation->id !== $originalId) {
            return redirect()->route('whatsapp.conversation', $conversation);
        }

        return view('whatsapp.inbox', $this->buildInboxViewData($request, $conversation));
    }

    private function buildInboxViewData(Request $request, ?WhatsappConversation $conversation = null): array
    {
        $filter = $request->get('status', WhatsappConversation::STATUS_OPEN);

        $conversations = WhatsappConversation::with(['lead', 'assignedUser', 'latestMessage'])
            ->inboxFilter($filter)
            ->when($request->assigned_to, fn ($q) => $q->where('assigned_user_id', $request->assigned_to))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('contact_name', 'like', "%{$request->search}%")
                        ->orWhere('phone_number', 'like', "%{$request->search}%");
                });
            })
            ->orderByDesc('last_message_at')
            ->paginate(30);

        $users = User::orderBy('name')->get();
        $totalUnread = WhatsappConversation::where('unread_count', '>', 0)->sum('unread_count');

        $data = compact('conversations', 'users', 'totalUnread', 'filter');

        if (!$conversation) {
            return $data;
        }

        $conversation->load(['lead', 'assignedUser', 'followups.assignedUser']);
        $conversation->setRelation(
            'messages',
            $conversation->messages()
                ->where('message_type', '!=', 'reaction')
                ->reorder()
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(150)
                ->get()
                ->reverse()
                ->values()
        );
        $conversation->markAsRead();

        $data['conversation'] = $conversation;
        $data['templates'] = WhatsappMessageTemplate::where('is_active', true)
            ->whereRaw("UPPER(TRIM(status)) = 'APPROVED'")
            ->orderBy('name')
            ->get();
        $data['stages'] = Stage::orderBy('name')->get();
        $data['sources'] = LeadSource::orderBy('name')->get();
        $data['whatsappAutoAiEnabled'] = Setting::isEnabled('whatsapp_auto_ai_enabled', true);

        return $data;
    }

    /**
     * Send a message in a conversation
     */
    public function sendMessage(Request $request, WhatsappConversation $conversation)
    {
        $request->validate([
            'message' => 'required_without:template_name|nullable|string|max:4096',
            'template_name' => 'required_without:message|nullable|string',
            'variables' => 'nullable|array',
            'reply_to_message_id' => 'nullable|integer|exists:whatsapp_messages,id',
        ]);

        $replyTo = null;
        if ($request->filled('reply_to_message_id')) {
            $replyTo = WhatsappMessage::query()
                ->where('id', $request->integer('reply_to_message_id'))
                ->where('conversation_id', $conversation->id)
                ->first();
        }

        if ($request->template_name) {
            $message = $this->inboxService->sendTemplateMessage(
                $conversation,
                $request->template_name,
                $request->variables ?? [],
                Auth::id()
            );
        } else {
            $sendError = null;
            $message = $this->inboxService->sendTextMessage(
                $conversation,
                $request->message,
                Auth::id(),
                $sendError,
                $replyTo
            );
        }

        if (!$message) {
            return response()->json([
                'success' => false,
                'message' => $sendError ?? 'Failed to send message. Check WhatsApp settings (Phone Number ID must match Meta).',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
        ]);
    }

    /**
     * Upload and send an image or document in a conversation.
     */
    public function sendMedia(Request $request, WhatsappConversation $conversation)
    {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:16384',
                function (string $attribute, $file, \Closure $fail): void {
                    $allowedExtensions = [
                        'jpg', 'jpeg', 'png', 'webp', 'gif',
                        'mp4', '3gp', 'mov', 'webm',
                        'mp3', 'm4a', 'aac', 'amr', 'ogg', 'opus',
                        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv',
                    ];
                    $mimeType = strtolower((string) ($file->getMimeType() ?: ''));
                    $extension = strtolower((string) $file->getClientOriginalExtension());

                    $isVideoMime = str_starts_with($mimeType, 'video/');
                    $isImageMime = str_starts_with($mimeType, 'image/');
                    $isAudioMime = str_starts_with($mimeType, 'audio/');
                    $isAllowedExt = in_array($extension, $allowedExtensions, true);

                    // WhatsApp downloads often arrive as application/octet-stream with .mp4 extension.
                    if (! $isVideoMime && ! $isImageMime && ! $isAudioMime && ! $isAllowedExt) {
                        $fail('The attachment must be an image, video (.mp4/.3gp), audio, or document file.');
                    }
                },
            ],
            'caption' => 'nullable|string|max:1024',
        ]);

        $sendError = null;
        $message = $this->inboxService->sendMediaMessage(
            $conversation,
            $validated['file'],
            $validated['caption'] ?? null,
            Auth::id(),
            $sendError
        );

        if (! $message) {
            return response()->json([
                'success' => false,
                'message' => $sendError ?? 'Failed to send attachment.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
        ]);
    }

    /**
     * Send a WhatsApp location pin in a conversation.
     */
    public function sendLocation(Request $request, WhatsappConversation $conversation)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1024',
        ]);

        $sendError = null;
        $message = $this->inboxService->sendLocationMessage(
            $conversation,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['name'] ?? null,
            $validated['address'] ?? null,
            Auth::id(),
            $sendError
        );

        if (! $message) {
            return response()->json([
                'success' => false,
                'message' => $sendError ?? 'Failed to send location.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
        ]);
    }

    /**
     * Display locally retained outbound media without relying on the server's public web root.
     */
    public function media(string $filename)
    {
        abort_unless(preg_match('/^[a-f0-9-]+\.[a-z0-9]{1,12}$/i', $filename), 404);

        $path = public_path('uploads/whatsapp/' . $filename);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Resolve inbound Meta media (legacy media_id rows) and stream/cache locally.
     */
    public function metaMedia(WhatsappMessage $message)
    {
        $url = $this->inboxService->resolveIncomingMedia($message);
        abort_unless(filled($url), 404);

        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        if (preg_match('#/whatsapp/inbox/media/([a-f0-9-]+\.[a-z0-9]+)$#i', $path, $matches)) {
            return $this->media($matches[1]);
        }

        return redirect($url);
    }

    /**
     * Get messages for a conversation (AJAX polling)
     */
    public function getMessages(WhatsappConversation $conversation, Request $request)
    {
        $conversation = WhatsappConversation::resolveCanonical($conversation);

        $query = $conversation->messages()
            ->where('message_type', '!=', 'reaction')
            ->with([]);

        if ($request->after_id) {
            $query->where('id', '>', $request->after_id);
        }

        $messages = $query->reorder()->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        // Only write unread state when needed — polling used to UPDATE every few seconds.
        $hasNewIncoming = $messages->contains(fn ($m) => $m->direction === 'incoming');
        if ($hasNewIncoming || (int) $conversation->unread_count > 0) {
            $conversation->markAsRead();
        }

        $reactionUpdates = collect();
        $revokedUpdates = collect();
        if ($request->filled('since')) {
            try {
                $since = \Carbon\Carbon::parse($request->get('since'));
                $reactionUpdates = $conversation->messages()
                    ->where('message_type', '!=', 'reaction')
                    ->where('updated_at', '>=', $since)
                    ->when($request->after_id, fn ($q) => $q->where('id', '<=', (int) $request->after_id))
                    ->orderBy('id')
                    ->get()
                    ->filter(fn ($m) => ! empty($m->metadata['reactions']))
                    ->map(fn ($m) => [
                        'id' => $m->id,
                        'reactions' => $m->reactionEmojis(),
                    ])
                    ->values();

                $revokedUpdates = $conversation->messages()
                    ->where('message_type', 'revoked')
                    ->where('updated_at', '>=', $since)
                    ->when($request->after_id, fn ($q) => $q->where('id', '<=', (int) $request->after_id))
                    ->orderBy('id')
                    ->get(['id', 'message', 'message_type'])
                    ->map(fn ($m) => [
                        'id' => $m->id,
                        'revoked' => true,
                        'message' => $m->message,
                    ])
                    ->values();
            } catch (\Throwable $e) {
                $reactionUpdates = collect();
                $revokedUpdates = collect();
            }
        }

        return response()->json([
            'messages' => $messages->map(fn($m) => $this->formatMessage($m)),
            'reaction_updates' => $reactionUpdates,
            'revoked_updates' => $revokedUpdates,
            'unread_count' => 0,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Delete a message from the CRM inbox (WhatsApp-style delete).
     */
    public function deleteMessage(Request $request, WhatsappConversation $conversation, WhatsappMessage $message)
    {
        if ($message->conversation_id !== $conversation->id) {
            abort(404);
        }

        if (! $this->inboxService->deleteMessage($message, Auth::id())) {
            return response()->json([
                'success' => false,
                'message' => 'Could not delete this message.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message_id' => $message->id,
        ]);
    }

    /**
     * Assign conversation to a user
     */
    public function assign(Request $request, WhatsappConversation $conversation)
    {
        $request->validate(['user_id' => 'nullable|exists:users,id']);

        $conversation->update(['assigned_user_id' => $request->user_id]);

        return response()->json(['success' => true]);
    }

    /**
     * Update conversation status (open / closed / archived)
     */
    public function updateStatus(Request $request, WhatsappConversation $conversation)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', WhatsappConversation::STATUSES),
        ]);

        $conversation->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
            'tags' => $conversation->activeTags(),
        ]);
    }

    /**
     * Toggle a conversation tag (important / pending_payment / paid).
     */
    public function toggleTag(Request $request, WhatsappConversation $conversation)
    {
        $request->validate([
            'tag' => 'required|in:' . implode(',', WhatsappConversation::TAGS),
        ]);

        $enabled = $conversation->toggleTag($request->string('tag')->toString());
        $conversation->refresh();

        return response()->json([
            'success' => true,
            'tag' => $request->string('tag')->toString(),
            'enabled' => $enabled,
            'tag_label' => $conversation->tagLabel($request->string('tag')->toString()),
            'tags' => $conversation->activeTags(),
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
        ]);
    }

    /**
     * Turn per-chat automatic replies on or off.
     */
    public function setAiReplyPreference(Request $request, WhatsappConversation $conversation)
    {
        $request->validate(['ai_reply_enabled' => 'required|boolean']);

        $enabled = $request->boolean('ai_reply_enabled');
        if ($enabled && ! Setting::isEnabled('whatsapp_auto_ai_enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Auto AI is disabled for the full WhatsApp inbox.',
            ], 422);
        }

        if (! $enabled) {
            $this->inboxService->clearPendingAiDeferral($conversation);
        }

        $meta = $conversation->metadata ?? [];
        if ($enabled) {
            unset($meta['ai_reply_disabled']);
        } else {
            $meta['ai_reply_disabled'] = true;
        }
        $conversation->update(['metadata' => $meta]);

        return response()->json([
            'success' => true,
            'ai_reply_enabled' => $enabled,
        ]);
    }

    /**
     * Create a lead from a conversation
     */
    public function createLead(Request $request, WhatsappConversation $conversation)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:255',
            'lead_source_id' => 'nullable|exists:lead_sources,id',
            'lead_stage_id' => 'nullable|exists:stages,id',
            'assigned_user_id' => 'nullable|exists:users,id',
            'status' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        if ($conversation->lead_id) {
            return response()->json(['success' => false, 'message' => 'Conversation already linked to a lead.'], 422);
        }

        $lead = Lead::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'whatsapp' => $request->phone,
            'lead_source_id' => $request->lead_source_id,
            'lead_stage_id' => $request->lead_stage_id,
            'assigned_user_id' => $request->assigned_user_id,
            'status' => $request->status ?: 'new',
            'user_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        if ($request->filled('notes')) {
            LeadNote::create([
                'lead_id' => $lead->id,
                'note' => $request->notes,
                'created_by' => Auth::id(),
            ]);
        }

        $conversation->update(['lead_id' => $lead->id, 'contact_name' => $request->name]);

        return response()->json([
            'success' => true,
            'lead_id' => $lead->id,
            'lead_url' => route('leads.show', $lead),
        ]);
    }

    /**
     * Book a demo from a WhatsApp conversation
     */
    public function bookDemo(Request $request, WhatsappConversation $conversation)
    {
        $request->validate([
            'demo_datetime'    => 'required|date',
            'assigned_user_id' => 'nullable|exists:users,id',
            'meeting_type'     => 'required|in:online,offline',
            'notes'            => 'nullable|string|max:1000',
        ]);

        if (!$conversation->lead_id) {
            return response()->json(['success' => false, 'message' => 'Please create a lead first before booking a demo.'], 422);
        }

        $demoAt = \Carbon\Carbon::parse($request->demo_datetime);
        $contactName = $conversation->contact_name ?? $conversation->phone_number;

        $followup = WhatsappFollowup::create([
            'lead_id'          => $conversation->lead_id,
            'conversation_id'  => $conversation->id,
            'title'            => 'Demo – ' . $contactName,
            'description'      => $request->notes,
            'due_date'         => $demoAt,
            'assigned_user_id' => $request->assigned_user_id,
            'status'           => 'pending',
            'created_by'       => Auth::id(),
            'metadata'         => [
                'type'         => 'demo',
                'meeting_type' => $request->meeting_type,
                'notes'        => $request->notes,
            ],
        ]);

        $followup->load(['lead', 'assignedUser']);

        return response()->json([
            'success'            => true,
            'followup_id'        => $followup->id,
            'demo_datetime_fmt'  => $demoAt->format('d M Y, h:i A'),
            'meeting_type'       => $request->meeting_type,
            'assigned_to'        => $followup->assignedUser?->name ?? 'Unassigned',
        ]);
    }

    /**
     * Get conversation list for sidebar (AJAX)
     */
    public function conversationList(Request $request)
    {
        $filter = $request->get('status', WhatsappConversation::STATUS_OPEN);

        $conversations = WhatsappConversation::with(['lead', 'latestMessage'])
            ->inboxFilter($filter)
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('contact_name', 'like', "%{$request->search}%")
                        ->orWhere('phone_number', 'like', "%{$request->search}%");
                });
            })
            ->orderByDesc('last_message_at')
            ->limit(50)
            ->get();

        return response()->json([
            'conversations' => $conversations->map(fn($c) => $this->formatConversation($c)),
        ]);
    }

    private function formatMessage(WhatsappMessage $message): array
    {
        $displayTime = $message->created_at?->copy()->timezone(
            config('services.whatsapp.display_timezone', 'Asia/Kolkata')
        );

        return [
            'id' => $message->id,
            'direction' => $message->direction,
            'message' => $message->message,
            'message_type' => $message->message_type,
            'media_url' => $message->displayMediaUrl(),
            'media_type' => $message->media_type,
            'status' => $message->status,
            'reactions' => $message->reactionEmojis(),
            'location' => $message->message_type === 'location' ? $message->locationData() : null,
            'contacts' => $message->message_type === 'contacts' ? $message->contactsData() : [],
            'revoked' => $message->isRevoked(),
            'reply_to' => $message->replyContext(),
            'template_preview' => $message->message_type === 'template' ? $message->templatePreview() : null,
            'meta_message_id' => $message->meta_message_id,
            'created_at' => $displayTime?->format('Y-m-d H:i:s'),
            'time' => $displayTime?->format('h:i A'),
            'date' => $displayTime?->format('d M Y'),
        ];
    }

    private function formatConversation(WhatsappConversation $conversation): array
    {
        $latest = $conversation->relationLoaded('latestMessage')
            ? $conversation->latestMessage
            : $conversation->latestMessage()->where('message_type', '!=', 'reaction')->first();

        $preview = null;
        if ($latest) {
            $preview = $latest->message_type === 'template'
                ? $latest->templatePreviewSummary()
                : $latest->message;
            $reactions = $latest->reactionEmojis();
            if ($reactions) {
                $preview = trim(($preview ?: '') . ' ' . implode('', $reactions));
            }
        }

        return [
            'id' => $conversation->id,
            'phone_number' => $conversation->phone_number,
            'contact_name' => $conversation->contact_name ?? $conversation->phone_number,
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
            'tags' => $conversation->activeTags(),
            'unread_count' => $conversation->unread_count,
            'last_message_at' => $conversation->last_message_at?->diffForHumans(),
            'last_message' => $preview,
            'lead_id' => $conversation->lead_id,
            'lead_name' => $conversation->lead?->name,
            'url' => route('whatsapp.conversation', $conversation),
        ];
    }

    /**
     * Initiate or open a conversation — kept for backward compat (redirects only, no invoice send).
     */
    public function initiate(Request $request)
    {
        $phone = preg_replace('/[^0-9]/', '', $request->query('phone') ?? '');
        if (!$phone) {
            return redirect()->route('whatsapp.inbox')->with('error', 'Valid phone number is required.');
        }

        $conversation = WhatsappConversation::findOrCreateByPhone(
            $phone,
            ['contact_name' => $request->query('name') ?: $phone]
        );

        return redirect()->route('whatsapp.conversation', $conversation->id);
    }

    /**
     * Generate invoice PDF and send it to the customer via WhatsApp — JSON API (no redirect).
     */
    public function sendInvoiceViaWhatsApp(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|integer|exists:invoices,id',
        ]);

        $invoice = \App\Models\Invoice::with(['customer', 'currency', 'items', 'creator'])
            ->findOrFail($request->input('invoice_id'));

        // Resolve customer phone
        $customer = $invoice->customer;
        $phoneRaw = $customer?->whatsapp ?: $customer?->phone ?? '';
        $phone    = preg_replace('/[^0-9]/', '', $phoneRaw);

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'No valid WhatsApp/phone number found for this customer.',
            ], 422);
        }

        // Find or create WhatsApp conversation
        $conversation = WhatsappConversation::findOrCreateByPhone(
            $phone,
            ['contact_name' => $customer?->name ?: $phone]
        );

        try {
            // Generate PDF
            $companyName    = Setting::getValue('company_name', 'Fablead CRM');
            $companyAddress = Setting::getValue('company_address');
            $companyEmail   = Setting::getValue('company_email') ?: ($invoice->creator?->email ?? '');

            $companyLogoPath    = Setting::getValue('company_logo_path');
            $companyLogoAbsPath = $companyLogoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($companyLogoPath)
                ? \Illuminate\Support\Facades\Storage::disk('public')->path($companyLogoPath)
                : public_path('logo/fableadcrmLogo.png');

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('crm.invoices.pdf', compact(
                'invoice',
                'companyName',
                'companyAddress',
                'companyEmail',
                'companyLogoAbsPath'
            ))
            ->setPaper('a4', 'portrait')
            ->setOption('convert_entities', false)
            ->setOption('defaultFont', 'DejaVu Sans');

            $filename = 'invoice-' . ($invoice->number ?: $invoice->id) . '.pdf';
            $tmpPath  = sys_get_temp_dir() . '/' . uniqid('inv_', true) . '.pdf';
            file_put_contents($tmpPath, $pdf->output());

            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tmpPath,
                $filename,
                'application/pdf',
                null,
                true  // test mode — allows non-HTTP-uploaded files
            );

            $customerName   = $customer?->name ?: 'Customer';
            $currencySymbol = $invoice->currency?->symbol ?? '';
            $caption = "Hello {$customerName},\n\nPlease find your invoice #{$invoice->number} attached.\nTotal Amount Due: {$currencySymbol}{$invoice->total}";

            $error   = null;
            $message = $this->inboxService->sendMediaMessage(
                $conversation,
                $uploadedFile,
                $caption,
                Auth::id(),
                $error
            );

            @unlink($tmpPath);

            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => $error ?? 'WhatsApp API rejected the attachment. Please check your WhatsApp configuration.',
                ], 422);
            }

            return response()->json([
                'success'         => true,
                'message'         => 'Invoice sent successfully via WhatsApp!',
                'conversation_url' => route('whatsapp.conversation', $conversation->id),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('sendInvoiceViaWhatsApp failed', [
                'invoice_id' => $invoice->id,
                'error'      => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate/send invoice PDF. Please try again.',
            ], 500);
        }
    }
    public function sendQuotationViaWhatsApp(Request $request)
    {
        $request->validate([
            'quotation_id' => 'required|integer|exists:quotations,id',
        ]);

        $quotation = \App\Models\Quotation::with(['customer', 'currency', 'items', 'creator'])
            ->findOrFail($request->input('quotation_id'));

        // Resolve customer phone
        $customer = $quotation->customer;
        $phoneRaw = $customer?->whatsapp ?: $customer?->phone ?? '';
        $phone    = preg_replace('/[^0-9]/', '', $phoneRaw);

        if (!$phone) {
            return response()->json([
                'success' => false,
                'message' => 'No valid WhatsApp/phone number found for this customer.',
            ], 422);
        }

        // Find or create WhatsApp conversation
        $conversation = WhatsappConversation::findOrCreateByPhone(
            $phone,
            ['contact_name' => $customer?->name ?: $phone]
        );

        try {
            // Generate PDF
            $companyName    = Setting::getValue('company_name', 'Fablead CRM');
            $companyAddress = Setting::getValue('company_address');
            $companyEmail   = Setting::getValue('company_email') ?: ($quotation->creator?->email ?? '');

            $companyLogoPath    = Setting::getValue('company_logo_path');
            $companyLogoAbsPath = $companyLogoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($companyLogoPath)
                ? \Illuminate\Support\Facades\Storage::disk('public')->path($companyLogoPath)
                : public_path('logo/fableadcrmLogo.png');

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('crm.quotations.pdf', compact(
                'quotation',
                'companyName',
                'companyAddress',
                'companyEmail',
                'companyLogoAbsPath'
            ))
            ->setPaper('a4', 'portrait')
            ->setOption('convert_entities', false)
            ->setOption('defaultFont', 'DejaVu Sans');

            $filename = 'quotation-' . ($quotation->number ?: $quotation->id) . '.pdf';
            $tmpPath  = sys_get_temp_dir() . '/' . uniqid('quot_', true) . '.pdf';
            file_put_contents($tmpPath, $pdf->output());

            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tmpPath,
                $filename,
                'application/pdf',
                null,
                true  // test mode ?" allows non-HTTP-uploaded files
            );

            $customerName   = $customer?->name ?: 'Customer';
            $currencySymbol = $quotation->currency?->symbol ?? '';
            $caption = "Hello {$customerName},\n\nPlease find your quotation #{$quotation->number} attached.\nTotal Amount: {$currencySymbol}{$quotation->grand_total}";

            $error   = null;
            $message = $this->inboxService->sendMediaMessage(
                $conversation,
                $uploadedFile,
                $caption,
                Auth::id(),
                $error
            );

            @unlink($tmpPath);

            if (!$message) {
                return response()->json([
                    'success' => false,
                    'message' => $error ?? 'WhatsApp API rejected the attachment. Please check your WhatsApp configuration.',
                ], 422);
            }

            return response()->json([
                'success'         => true,
                'message'         => 'Quotation sent successfully via WhatsApp!',
                'conversation_url' => route('whatsapp.conversation', $conversation->id),
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('sendQuotationViaWhatsApp failed', [
                'quotation_id' => $quotation->id,
                'error'      => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate/send quotation PDF. Please try again.',
            ], 500);
        }
    }
}
