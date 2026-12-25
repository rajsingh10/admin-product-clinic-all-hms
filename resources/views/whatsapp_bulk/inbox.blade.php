@extends('layout.app')

@section('title', 'WhatsApp Inbox')
@section('hide_footer', true)

@push('css')
<style>
:root {
    --crm-border: #e5e7eb;
    --crm-bg-card: #ffffff;
    --crm-bg-input: #f9fafb;
    --crm-bg-soft: #f3f4f6;
    --crm-bg-page: #f0f2f5;
    --crm-text-body: #111827;
    --crm-text-muted: #6b7280;
}

    
.wa-inbox-wrap { display: flex; height: calc(100vh - 70px); overflow: hidden; border-radius: 12px; }
.wa-sidebar { width: 340px; min-width: 280px; flex-shrink: 0; position: relative; z-index: 2; border-right: 1px solid var(--crm-border); display: flex; flex-direction: column; background: var(--crm-bg-card); }
.wa-sidebar-header { padding: 16px; border-bottom: 1px solid var(--crm-border); }
.wa-search { position: relative; }
.wa-search input { padding-left: 36px; border-radius: 20px; background: var(--crm-bg-input); border: 1px solid var(--crm-border); color: var(--crm-text-body); }
.wa-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #9ca3af; pointer-events: none; }
.wa-conv-list { flex: 1; overflow-y: auto; }
.wa-conv-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; cursor: pointer; border-bottom: 1px solid var(--crm-border); transition: background .15s; text-decoration: none; color: inherit; }
.wa-conv-item:hover, .wa-conv-item.active { background: var(--crm-bg-soft); }
.wa-conv-avatar { width: 46px; height: 46px; border-radius: 50%; background: #25d366; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 18px; flex-shrink: 0; }
.wa-conv-info { flex: 1; min-width: 0; }
.wa-conv-name { font-weight: 600; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.wa-conv-preview { font-size: 12px; color: #6b7280; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.wa-conv-meta { text-align: right; flex-shrink: 0; }
.wa-conv-time { font-size: 11px; color: #9ca3af; }
.wa-badge { background: #25d366; color: #fff; border-radius: 999px; min-width: 20px; height: 20px; padding: 0 6px; font-size: 11px; font-weight: 700; line-height: 1; display: inline-flex; align-items: center; justify-content: center; margin-left: auto; margin-top: 4px; box-shadow: 0 1px 3px rgba(0,0,0,.18); }
.wa-main { flex: 1; min-width: 0; display: flex; align-items: center; justify-content: center; background: var(--crm-bg-page); position: relative; z-index: 1; }
.wa-main--chat { padding: 0; align-items: stretch; justify-content: stretch; }
.wa-main-chat { flex: 1; display: flex; min-width: 0; min-height: 0; height: 100%; width: 100%; }
.wa-empty { text-align: center; color: #9ca3af; }
.wa-empty i { font-size: 64px; color: #d1d5db; }
/* Tab bar scroll wrapper */
.wa-tabs-wrapper { position: relative; border-bottom: 1px solid var(--crm-border); }
.wa-status-tabs { display: flex; gap: 4px; padding: 8px 12px; overflow-x: auto; scrollbar-width: none; -ms-overflow-style: none; scroll-behavior: smooth; }
.wa-status-tabs::-webkit-scrollbar { display: none; }
.wa-status-tab { flex: 0 0 auto; white-space: nowrap; padding: 4px 12px; border-radius: 20px; font-size: 12px; cursor: pointer; border: 1px solid var(--crm-border); background: var(--crm-bg-card); color: var(--crm-text-muted); transition: background .15s, color .15s; }
.wa-status-tab.active { background: #25d366; color: #fff; border-color: #25d366; }
/* Scroll arrow buttons */
.wa-tab-arrow { position: absolute; top: 50%; transform: translateY(-50%); z-index: 5; width: 26px; height: 26px; border-radius: 50%; border: 1px solid var(--crm-border); background: var(--crm-bg-card); color: var(--crm-text-muted); display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 13px; box-shadow: 0 1px 4px rgba(0,0,0,.12); transition: opacity .2s, background .15s; opacity: 0; pointer-events: none; }
.wa-tab-arrow:hover { background: var(--crm-bg-soft); color: var(--crm-text-body); }
.wa-tab-arrow.visible { opacity: 1; pointer-events: auto; }
.wa-tab-arrow-left { left: 2px; }
.wa-tab-arrow-right { right: 2px; }
/* Fade-out gradient edges when arrows are visible */
.wa-tabs-wrapper::before, .wa-tabs-wrapper::after { content: ''; position: absolute; top: 0; bottom: 0; width: 32px; pointer-events: none; z-index: 4; transition: opacity .2s; opacity: 0; }
.wa-tabs-wrapper::before { left: 0; background: linear-gradient(to right, var(--crm-bg-card) 40%, transparent); }
.wa-tabs-wrapper::after { right: 0; background: linear-gradient(to left, var(--crm-bg-card) 40%, transparent); }
.wa-tabs-wrapper.show-left::before { opacity: 1; }
.wa-tabs-wrapper.show-right::after { opacity: 1; }
.wa-conv-tag {
    display: inline-block;
    font-size: 10px;
    font-weight: 700;
    line-height: 1;
    padding: 2px 6px;
    border-radius: 999px;
    margin-left: 6px;
    vertical-align: middle;
}
.wa-conv-tag.pending { background: #fff3cd; color: #856404; }
.wa-conv-tag.paid { background: #d1f4e0; color: #0f5132; }
.wa-conv-tag.important { background: #fde8e8; color: #b42318; }
[data-theme="dark"] .wa-conv-tag.pending { background: rgba(255, 193, 7, 0.18); color: #ffc107; }
[data-theme="dark"] .wa-conv-tag.paid { background: rgba(37, 211, 102, 0.18); color: #25d366; }
[data-theme="dark"] .wa-conv-tag.important { background: rgba(220, 53, 69, 0.18); color: #ff6b6b; }

/* Custom Scrollbars */
.wa-conv-list::-webkit-scrollbar, .wa-main::-webkit-scrollbar { width: 6px; }
.wa-conv-list::-webkit-scrollbar-track, .wa-main::-webkit-scrollbar-track { background: transparent; }
.wa-conv-list::-webkit-scrollbar-thumb, .wa-main::-webkit-scrollbar-thumb { background-color: rgba(0, 0, 0, 0.2); border-radius: 10px; }
[data-theme="dark"] .wa-conv-list::-webkit-scrollbar-thumb, [data-theme="dark"] .wa-main::-webkit-scrollbar-thumb { background-color: rgba(255, 255, 255, 0.2); }

@media (max-width: 767.98px) {
    .wa-sidebar {
        width: 100%;
        min-width: 0;
        border-right: 0;
        border-radius: 0;
        min-height: 0;
        flex: 1 1 auto;
    }

    .wa-main {
        display: none;
    }

    .wa-main.wa-main--chat {
        display: flex;
        width: 100%;
    }

    .wa-inbox-wrap:has(.wa-main--chat) .wa-sidebar {
        display: none;
    }

    .wa-sidebar-header {
        padding: 14px;
    }

    .wa-status-tabs {
        padding: 8px 10px;
    }

    .wa-tab-arrow {
        width: 22px;
        height: 22px;
        font-size: 11px;
    }

    .wa-conv-item {
        padding: 12px 14px;
    }
}
</style>
@endpush

@section('content')
<div class="wa-inbox-wrap">
    <!-- Sidebar: Conversation List -->
    <div class="wa-sidebar">
        <div class="wa-sidebar-header">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0 fw-bold">
                    <i class="fab fa-whatsapp text-success me-2"></i>WhatsApp Inbox
                    @if($totalUnread > 0)
                        <span class="badge bg-success ms-1">{{ $totalUnread }}</span>
                    @endif
                </h6>
                <!-- <a href="{{ route('whatsapp.analytics') }}" class="btn btn-sm btn-outline-secondary" title="Analytics">
                    <i class="bi bi-bar-chart"></i>
                </a> -->
            </div>
            <div class="wa-search">
                <i class="fas fa-search"></i>
                <input type="text" class="form-control form-control-sm" id="convSearch" placeholder="Search conversations...">
            </div>
        </div>

        <div class="wa-tabs-wrapper" id="waTabsWrapper">
            <button class="wa-tab-arrow wa-tab-arrow-left" id="waTabArrowLeft" aria-label="Scroll tabs left" title="Scroll left">
                <i class="fas fa-chevron-left"></i>
            </button>
            <div class="wa-status-tabs" id="waStatusTabs">
                <button class="wa-status-tab {{ ($filter ?? 'open') === 'open' ? 'active' : '' }}" data-status="open">Open</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'unread' ? 'active' : '' }}" data-status="unread">Unread</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'pending_payment' ? 'active' : '' }}" data-status="pending_payment">Pending (Payment)</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'paid' ? 'active' : '' }}" data-status="paid">Paid</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'important' ? 'active' : '' }}" data-status="important">Important</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'closed' ? 'active' : '' }}" data-status="closed">Closed</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'archived' ? 'active' : '' }}" data-status="archived">Archived</button>
                <button class="wa-status-tab {{ ($filter ?? '') === 'all' ? 'active' : '' }}" data-status="all">All</button>
            </div>
            <button class="wa-tab-arrow wa-tab-arrow-right" id="waTabArrowRight" aria-label="Scroll tabs right" title="Scroll right">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <div class="wa-conv-list" id="convList">
            @forelse($conversations as $conv)
            <a href="{{ route('whatsapp.conversation', $conv) }}" class="wa-conv-item {{ isset($conversation) && $conversation->id === $conv->id ? 'active' : '' }}">
                <div class="wa-conv-avatar">
                    {{ strtoupper(substr($conv->contact_name ?? $conv->phone_number, 0, 1)) }}
                </div>
                <div class="wa-conv-info">
                    <div class="wa-conv-name">
                        {{ $conv->contact_name ?? $conv->phone_number }}
                        @if($conv->hasTag('pending_payment'))
                            <span class="wa-conv-tag pending">Pending</span>
                        @endif
                        @if($conv->hasTag('paid'))
                            <span class="wa-conv-tag paid">Paid</span>
                        @endif
                        @if($conv->hasTag('important'))
                            <span class="wa-conv-tag important">Important</span>
                        @endif
                    </div>
                    <div class="wa-conv-preview">
                        @if($conv->latestMessage?->message_type === 'reaction')
                            Reacted {{ $conv->latestMessage->message }}
                        @else
                            {{ $conv->latestMessage?->message ?? 'No messages yet' }}@if($conv->latestMessage && count($conv->latestMessage->reactionEmojis())) {{ implode('', $conv->latestMessage->reactionEmojis()) }}@endif
                        @endif
                    </div>
                </div>
                <div class="wa-conv-meta">
                    <div class="wa-conv-time">{{ $conv->last_message_at?->diffForHumans(null, true) }}</div>
                    @if($conv->unread_count > 0)
                        <div class="wa-badge" title="{{ $conv->unread_count }} unread messages" aria-label="{{ $conv->unread_count }} unread messages">
                            {{ $conv->unread_count > 99 ? '99+' : $conv->unread_count }}
                        </div>
                    @endif
                </div>
            </a>
            @empty
            <div class="text-center px-4 py-5 text-muted">
                <i class="fab fa-whatsapp fa-3x mb-3 d-block" style="color:#d1d5db"></i>
                <p>No conversations yet</p>
                <small>Messages will appear here when customers contact you on WhatsApp</small>
            </div>
            @endforelse
        </div>

        {{ $conversations->links('pagination::simple-bootstrap-5') }}
    </div>

    <!-- Main: Chat or empty state -->
    <div class="wa-main {{ isset($conversation) && $conversation ? 'wa-main--chat' : '' }}" id="waMainPanel">
        @if(isset($conversation) && $conversation)
            @include('whatsapp.partials.conversation-panel')
        @else
        <div class="wa-empty">
            <i class="fab fa-whatsapp d-block mb-3"></i>
            <h5>Select a conversation</h5>
            <p class="text-muted">Choose a conversation from the left to start chatting</p>
        </div>
        @endif
    </div>
</div>
@endsection

@push('js')
<script>
var currentStatus = @json($filter ?? 'open');
var activeConversationId = @json(isset($conversation) ? $conversation->id : null);
var inboxPollInFlight = false;
var INBOX_POLL_MS = 60000;

document.querySelectorAll('.wa-status-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.wa-status-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        currentStatus = this.dataset.status;
        loadConversations();
    });
});

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function statusTagHtml(tags) {
    const list = Array.isArray(tags) ? tags : [];
    let html = '';
    if (list.includes('pending_payment')) {
        html += '<span class="wa-conv-tag pending">Pending</span>';
    }
    if (list.includes('paid')) {
        html += '<span class="wa-conv-tag paid">Paid</span>';
    }
    if (list.includes('important')) {
        html += '<span class="wa-conv-tag important">Important</span>';
    }
    return html;
}

var searchTimeout;
document.getElementById('convSearch').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(loadConversations, 300);
});

function loadConversations() {
    if (inboxPollInFlight) return;
    inboxPollInFlight = true;

    const search = document.getElementById('convSearch').value;
    const params = new URLSearchParams({ status: currentStatus, search });

    fetch(`{{ route('whatsapp.conversations.list') }}?${params}`)
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('convList');
            if (!data.conversations.length) {
                list.innerHTML = `<div class="text-center py-5 text-muted"><i class="fab fa-whatsapp fa-3x mb-3 d-block" style="color:#d1d5db"></i><p>No conversations found</p></div>`;
                return;
            }
            list.innerHTML = data.conversations.map(c => `
                <a href="${escapeHtml(c.url)}" class="wa-conv-item ${Number(c.id) === Number(activeConversationId) ? 'active' : ''}">
                    <div class="wa-conv-avatar">${escapeHtml((c.contact_name || c.phone_number).charAt(0).toUpperCase())}</div>
                    <div class="wa-conv-info">
                        <div class="wa-conv-name">${escapeHtml(c.contact_name || c.phone_number)}${statusTagHtml(c.tags)}</div>
                        <div class="wa-conv-preview">${escapeHtml(c.last_message || 'No messages yet')}</div>
                    </div>
                    <div class="wa-conv-meta">
                        <div class="wa-conv-time">${escapeHtml(c.last_message_at || '')}</div>
                        ${Number(c.unread_count) > 0 ? `<div class="wa-badge" title="${escapeHtml(c.unread_count)} unread messages" aria-label="${escapeHtml(c.unread_count)} unread messages">${Number(c.unread_count) > 99 ? '99+' : c.unread_count}</div>` : ''}
                    </div>
                </a>
            `).join('');
        })
        .catch(() => {})
        .finally(() => { inboxPollInFlight = false; });
}

function pollInboxConversations() {
    if (document.hidden) return;
    loadConversations();
}

// Live refresh (slow + paused when tab is hidden to protect Hostinger max processes)
if (window.inboxPollInterval) clearInterval(window.inboxPollInterval);
window.inboxPollInterval = setInterval(pollInboxConversations, INBOX_POLL_MS);

document.addEventListener('visibilitychange', () => {
    if (!document.hidden) pollInboxConversations();
});
/* ── Tab bar scroll arrows ─────────────────────────── */
(function () {
    const wrapper   = document.getElementById('waTabsWrapper');
    const tabs      = document.getElementById('waStatusTabs');
    const arrowLeft = document.getElementById('waTabArrowLeft');
    const arrowRight= document.getElementById('waTabArrowRight');
    if (!wrapper || !tabs) return;

    const STEP = 120; // px scrolled per arrow click

    function updateArrows() {
        const scrollLeft  = tabs.scrollLeft;
        const maxScroll   = tabs.scrollWidth - tabs.clientWidth;
        const canLeft     = scrollLeft > 2;
        const canRight    = scrollLeft < maxScroll - 2;

        arrowLeft.classList.toggle('visible', canLeft);
        arrowRight.classList.toggle('visible', canRight);
        wrapper.classList.toggle('show-left',  canLeft);
        wrapper.classList.toggle('show-right', canRight);
    }

    tabs.addEventListener('scroll', updateArrows, { passive: true });
    window.addEventListener('resize', updateArrows);

    arrowLeft.addEventListener('click', () => {
        tabs.scrollBy({ left: -STEP, behavior: 'smooth' });
    });
    arrowRight.addEventListener('click', () => {
        tabs.scrollBy({ left: STEP, behavior: 'smooth' });
    });

    // Scroll active tab into view on load
    const activeTab = tabs.querySelector('.wa-status-tab.active');
    if (activeTab) {
        setTimeout(() => {
            activeTab.scrollIntoView({ inline: 'nearest', block: 'nearest' });
            updateArrows();
        }, 50);
    } else {
        updateArrows();
    }
})();
</script>
@endpush
