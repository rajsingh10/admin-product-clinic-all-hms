@extends('layout.app')

@section('title', 'Bulk Campaigns')

@section('content')
<style>
    .wa-campaigns-wrapper {
        padding: 18px 22px 32px;
        background-color: #f8fafc;
        min-height: calc(100vh - 80px);
    }

    .wa-campaigns-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        padding: 20px 22px;
    }

    .wa-campaigns-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }

    .wa-campaigns-title-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .wa-campaigns-title {
        font-size: 16.5px;
        font-weight: 700;
        color: #1e293b;
        margin: 0 6px 0 0;
    }

    .wa-pill {
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
    }

    .wa-pill.gray { background-color: #f1f5f9; color: #475569; }
    .wa-pill.green { background-color: #dcfce7; color: #16a34a; }
    .wa-pill.yellow { background-color: #fef3c7; color: #d97706; }
    .wa-pill.red { background-color: #fee2e2; color: #dc2626; }

    .wa-new-bulk-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background-color: #16a34a;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        padding: 8px 15px;
        border-radius: 7px;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }

    .wa-new-bulk-btn:hover {
        background-color: #15803d;
        color: #ffffff;
    }

    .wa-camp-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .wa-camp-filter .form-control,
    .wa-camp-filter .form-select {
        font-size: 13px;
        height: 36px;
        border-radius: 6px;
        border-color: #cbd5e1;
    }

    .wa-camp-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 18px;
        margin-bottom: 12px;
        background-color: #ffffff;
    }

    .wa-camp-name {
        font-size: 14px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 3px;
    }

    .wa-camp-meta {
        font-size: 12.5px;
        color: #64748b;
    }

    .wa-camp-right {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .wa-camp-completed {
        background-color: #16a34a;
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 6px;
    }

    .wa-camp-view-btn {
        border: 1px solid #3b82f6;
        color: #2563eb;
        background-color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 6px;
        text-decoration: none;
    }

    .wa-camp-view-btn:hover {
        background-color: #eff6ff;
        color: #1d4ed8;
    }
</style>

<div class="wa-campaigns-wrapper">
    <div class="wa-campaigns-card">
        <div class="wa-campaigns-header">
            <div class="wa-campaigns-title-group">
                <h5 class="wa-campaigns-title">Bulk Campaigns</h5>
                <span class="wa-pill gray">2 campaigns</span>
                <span class="wa-pill green">2 sent</span>
                <span class="wa-pill yellow">0 partial</span>
                <span class="wa-pill red">0 failed</span>
            </div>

            <a href="{{ url('/whatsapp/bulk-message') }}" class="wa-new-bulk-btn">
                <i class="fas fa-paper-plane"></i>
                New Bulk Message
            </a>
        </div>

        <div class="wa-camp-filter">
            <input type="text" class="form-control" style="flex: 2; min-width: 220px;" placeholder="Search campaign or template...">
            <select class="form-select" style="width: 170px;">
                <option>All statuses</option>
                <option>Completed</option>
                <option>Partial</option>
                <option>Failed</option>
            </select>
            <button type="button" class="btn btn-primary btn-sm px-3" style="height: 36px; font-weight: 600;">Filter</button>
            <button type="button" class="btn btn-outline-secondary btn-sm px-3" style="height: 36px; font-weight: 600;">Reset</button>
        </div>

        <div class="wa-camp-item">
            <div>
                <div class="wa-camp-name">utility_text - 11 Aug 2026, 09:08 AM</div>
                <div class="wa-camp-meta">utility_text &middot; CRM-Fablead &middot; 11 Aug 2026, 09:08 AM</div>
            </div>
            <div class="wa-camp-right">
                <span class="wa-pill gray">1 leads</span>
                <span class="wa-pill green">1 sent</span>
                <span class="wa-camp-completed">Completed</span>
                <a href="javascript:void(0);" class="wa-camp-view-btn">View</a>
            </div>
        </div>

        <div class="wa-camp-item mb-0">
            <div>
                <div class="wa-camp-name">utility_poster - 10 Aug 2026, 02:53 PM</div>
                <div class="wa-camp-meta">utility_poster &middot; CRM-Fablead &middot; 10 Aug 2026, 02:53 PM</div>
            </div>
            <div class="wa-camp-right">
                <span class="wa-pill gray">1 leads</span>
                <span class="wa-pill green">1 sent</span>
                <span class="wa-camp-completed">Completed</span>
                <a href="javascript:void(0);" class="wa-camp-view-btn">View</a>
            </div>
        </div>
    </div>
</div>
@endsection
