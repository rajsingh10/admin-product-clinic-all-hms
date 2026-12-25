@extends('layout.app')

@section('title', 'Bulk Campaigns')

@section('content')
<div class="container-fluid py-3">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h4 class="mb-0 fw-bold">Bulk Campaigns</h4>
                    <span class="badge bg-light text-dark border">{{ $stats['total'] ?? 0 }} campaigns</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $stats['messages_sent'] ?? 0 }} sent</span>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ $stats['partial'] ?? 0 }} partial</span>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $stats['failed'] ?? 0 }} failed</span>
                </div>
                <a href="{{ route('whatsapp.bulk_message') }}" class="btn btn-success btn-sm fw-semibold">
                    <i class="ti ti-send me-1"></i> New Bulk Message
                </a>
            </div>

            @if(!empty($setupRequired))
                <div class="alert alert-warning mb-3">
                    Bulk campaign tables are not set up yet. Please run <code>php artisan migrate</code>.
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger mb-3">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('whatsapp.bulk_campaigns') }}" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search campaign or template...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">Filter</button>
                    <a href="{{ route('whatsapp.bulk_campaigns') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>

            @if($campaigns->isEmpty())
                <div class="text-center text-muted py-5">
                    No bulk campaigns found.
                </div>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($campaigns as $campaign)
                        @php
                            $statusClass = match($campaign->status) {
                                'completed' => 'bg-success',
                                'partial' => 'bg-warning text-dark',
                                'failed' => 'bg-danger',
                                default => 'bg-secondary',
                            };
                        @endphp
                        <div class="border rounded p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                            <div>
                                <div class="fw-bold text-dark">
                                    {{ $campaign->name ?: ($campaign->template_name ?: 'Bulk Campaign #' . $campaign->id) }}
                                </div>
                                <div class="small text-muted">
                                    {{ $campaign->template?->name ?? $campaign->template_name ?? '-' }}
                                    &middot; {{ $campaign->creator?->name ?? 'System' }}
                                    &middot; {{ optional($campaign->created_at)->format('d M Y, h:i A') }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light text-dark border">{{ $campaign->total_leads }} leads</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $campaign->sent_count }} sent</span>
                                <span class="badge {{ $statusClass }}">{{ ucfirst($campaign->status ?: 'completed') }}</span>
                                <a href="{{ route('whatsapp.bulk_campaigns.show', $campaign->id) }}" class="btn btn-sm btn-outline-warning fw-semibold">
                                    View
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3">
                    {{ $campaigns->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
