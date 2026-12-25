@extends('layout.app')

@section('title', 'Media Library')

@section('content')
<div class="content">
<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body p-4">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Header Row --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 fw-bold me-2" style="color: #1e293b;">Media Library</h5>
                <span class="badge rounded-pill px-2 py-1" style="background-color: #f1f5f9; color: #475569; font-weight: 500;">{{ number_format($stats['total']) }} total</span>
                <span class="badge rounded-pill px-2 py-1" style="background-color: #dcfce7; color: #166534; font-weight: 500;">{{ number_format($stats['images']) }} images</span>
                <span class="badge rounded-pill px-2 py-1" style="background-color: #e0f2fe; color: #0369a1; font-weight: 500;">{{ number_format($stats['videos']) }} videos</span>
                <span class="badge rounded-pill px-2 py-1" style="background-color: #f1f5f9; color: #475569; font-weight: 500;">{{ number_format($stats['documents']) }} docs</span>
            </div>
            <a href="{{ route('whatsapp.bulk_message') }}" class="btn btn-success btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" style="border-radius: 8px; background-color: #16a34a; border-color: #16a34a;">
                <i class="fas fa-paper-plane"></i>
                <span>Bulk Message</span>
            </a>
        </div>

        {{-- Upload Row --}}
        <form action="{{ route('whatsapp.media_library.store') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2 pb-3 mb-3 border-bottom">
            @csrf
            <div class="flex-grow-1" style="max-width: 380px;">
                <input type="file" name="file" class="form-control form-control-sm" id="mediaUploadInput" required style="border-radius: 6px; padding: 6px 10px;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" style="border-radius: 6px; background-color: #1d6ef2; border-color: #1d6ef2;">
                <i class="fas fa-cloud-upload-alt"></i>
                <span>Upload</span>
            </button>
            <small class="text-muted ms-1">JPG/PNG/WEBP 5MB &middot; MP4 16MB &middot; Documents 100MB</small>
        </form>

        {{-- Filter Row --}}
        <form action="{{ route('whatsapp.media_library') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-4">
            <div class="flex-grow-1" style="max-width: 380px;">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" id="mediaSearchInput" placeholder="Search file name..." style="border-radius: 6px; padding: 7px 12px;">
            </div>
            <div style="width: 190px;">
                <select name="type" class="form-select form-select-sm" id="mediaTypeFilter" style="border-radius: 6px; padding: 7px 12px;">
                    <option value="" {{ empty($type) ? 'selected' : '' }}>All types</option>
                    <option value="image" {{ $type === 'image' ? 'selected' : '' }}>Images</option>
                    <option value="video" {{ $type === 'video' ? 'selected' : '' }}>Videos</option>
                    <option value="document" {{ $type === 'document' ? 'selected' : '' }}>Documents</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm px-3 py-2" style="border-radius: 6px; background-color: #1d6ef2; border-color: #1d6ef2;">
                Filter
            </button>
            <a href="{{ route('whatsapp.media_library') }}" class="btn btn-light btn-sm border px-3 py-2" style="border-radius: 6px; color: #475569;">
                Reset
            </a>
        </form>

        {{-- Media Grid --}}
        <div class="row g-3">
            @forelse($mediaItems as $item)
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6" id="media-card-{{ $item->id }}">
                    <div class="card h-100 border" style="border-radius: 10px; overflow: hidden; border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-center bg-light" style="height: 135px; border-bottom: 1px solid #e2e8f0; overflow: hidden;">
                            @if($item->type === 'image')
                                <img src="{{ $item->url }}" alt="{{ $item->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                            @elseif($item->type === 'video')
                                <video controls preload="metadata" style="width: 100%; height: 100%; object-fit: cover; background-color: #000;">
                                    <source src="{{ $item->url }}" type="{{ $item->mime_type ?: 'video/mp4' }}">
                                </video>
                            @else
                                <div class="text-center text-muted p-2">
                                    <i class="fas {{ $item->typeIcon() }} fa-2x mb-1 d-block" style="color: #94a3b8;"></i>
                                    <span class="small text-truncate d-block" style="max-width: 130px;">{{ $item->name }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="card-body" style="padding: 10px 12px;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                @php
                                    $badgeColor = match($item->type) {
                                        'video' => '#0284c7',
                                        'document' => '#64748b',
                                        default => '#16a34a',
                                    };
                                @endphp
                                <span class="badge" style="background-color: {{ $badgeColor }}; color: #fff; font-size: 10px; letter-spacing: 0.4px; padding: 3px 6px;">{{ $item->format }}</span>
                                <small class="text-muted" style="font-size: 11px;">{{ $item->human_size }}</small>
                            </div>
                            <div class="fw-semibold text-truncate" style="font-size: 13px; color: #1e293b;" title="{{ $item->name }}">
                                {{ $item->name }}
                            </div>
                            <div class="text-muted mb-2" style="font-size: 11px;">
                                {{ $item->created_at?->format('d M Y, h:i A') }}
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" onclick="copyMediaUrl('{{ $item->url }}', this)" class="btn btn-outline-primary btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 12px; border-radius: 6px; padding: 4px 8px;">
                                    <i class="far fa-copy"></i>
                                    <span>Copy URL</span>
                                </button>
                                <button type="button" onclick="deleteMedia({{ $item->id }}, '{{ route('whatsapp.media_library.destroy', $item->id) }}')" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center justify-content-center" style="border-radius: 6px; padding: 4px 8px;" title="Delete">
                                    <i class="far fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5 text-muted">
                    <i class="far fa-folder-open fa-3x mb-2 d-block" style="color: #cbd5e1;"></i>
                    <div>No media files found. Upload your first image, video, or document above.</div>
                </div>
            @endforelse
        </div>

        @if($mediaItems->hasPages())
            <div class="mt-4">
                {{ $mediaItems->links() }}
            </div>
        @endif

    </div>
</div>
</div>

<script>
function copyMediaUrl(url, btn) {
    navigator.clipboard.writeText(url).then(function () {
        const span = btn.querySelector('span');
        const original = span.textContent;
        span.textContent = 'Copied!';
        setTimeout(() => { span.textContent = original; }, 1500);
    });
}

function deleteMedia(id, deleteUrl) {
    if (!confirm('Are you sure you want to delete this media file?')) return;

    fetch(deleteUrl, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const card = document.getElementById('media-card-' + id);
            if (card) card.remove();
            window.location.reload();
        } else {
            alert(data.message || 'Failed to delete media.');
        }
    })
    .catch(() => alert('Failed to delete media.'));
}
</script>
@endsection
