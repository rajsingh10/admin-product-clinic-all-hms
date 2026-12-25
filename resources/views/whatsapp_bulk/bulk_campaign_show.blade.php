@extends('layout.app')

@section('title', 'Campaign Details')

@section('content')
<div class="container-fluid py-3">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h4 class="mb-1 fw-bold">{{ $campaign->name ?: ($campaign->template_name ?: 'Bulk Campaign #' . $campaign->id) }}</h4>
                    <div class="small text-muted">
                        Template: <strong>{{ $campaign->template?->name ?? $campaign->template_name ?? '-' }}</strong>
                        &middot; Created by {{ $campaign->creator?->name ?? 'System' }}
                        &middot; {{ optional($campaign->created_at)->format('d M Y, h:i A') }}
                    </div>
                </div>
                <a href="{{ route('whatsapp.bulk_campaigns') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="ti ti-arrow-left me-1"></i> Back to Campaigns
                </a>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-light text-dark border">Total: {{ $campaign->total_leads }}</span>
                <span class="badge bg-success">Sent: {{ $campaign->sent_count }}</span>
                <span class="badge bg-danger">Failed: {{ $campaign->failed_count }}</span>
                <span class="badge bg-secondary">Skipped: {{ $campaign->skipped_count }}</span>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="GET" action="{{ route('whatsapp.bulk_campaigns.show', $campaign->id) }}" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search lead name or phone...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="skipped" {{ request('status') === 'skipped' ? 'selected' : '' }}>Skipped</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">Filter</button>
                    <a href="{{ route('whatsapp.bulk_campaigns.show', $campaign->id) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Lead</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Error</th>
                            <th>Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recipients as $recipient)
                            <tr>
                                <td class="fw-semibold">{{ $recipient->lead_name ?: '-' }}</td>
                                <td>{{ $recipient->phone ?: '-' }}</td>
                                <td>
                                    @if($recipient->status === 'sent')
                                        <span class="badge bg-success">Sent</span>
                                    @elseif($recipient->status === 'failed')
                                        <span class="badge bg-danger">Failed</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($recipient->status) }}</span>
                                    @endif
                                </td>
                                <td class="small text-danger">{{ $recipient->error_message ?: '-' }}</td>
                                <td class="small text-muted">{{ optional($recipient->sent_at)->format('d M Y, h:i A') ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No recipients found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $recipients->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
